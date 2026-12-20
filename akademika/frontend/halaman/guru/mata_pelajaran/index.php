<?php

declare(strict_types=1);

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if (!in_array($roleCek, ['guru', 'admin'], true)) {
    echo '<div class="alert alert-danger rounded-3">Akses ditolak. Halaman ini khusus Guru.</div>';
    return;
}

if (!isset($pdo) || !($pdo instanceof PDO)) {
    echo '<div class="alert alert-danger rounded-3">Koneksi database tidak tersedia.</div>';
    return;
}

$escape = static function (?string $teks): string {
    return function_exists('escapeHtml')
        ? escapeHtml($teks)
        : htmlspecialchars((string) $teks, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$adaTabel = static function (PDO $dbConn, string $tabel): bool {
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
        return false;
    }
    try {
        $stmt = $dbConn->query('SHOW TABLES LIKE ' . $dbConn->quote($tabel));
        return (bool) ($stmt && $stmt->fetchColumn());
    } catch (Throwable) {
        return false;
    }
};

$ambilKolom = static function (PDO $dbConn, string $tabel): array {
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
        return [];
    }
    $kolom = [];
    try {
        $stmt = $dbConn->query("SHOW COLUMNS FROM `{$tabel}`");
        if ($stmt) {
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                if (!empty($row['Field'])) {
                    $kolom[] = (string) $row['Field'];
                }
            }
        }
    } catch (Throwable) {
        return [];
    }
    return $kolom;
};

$userIdLogin   = (int) ($_SESSION['user_id'] ?? 0);
$usernameLogin = trim((string) ($_SESSION['username'] ?? ''));

$guruIdLogin   = 0;
$namaGuruLogin = (string) ($namaLengkap ?? ($usernameLogin !== '' ? $usernameLogin : 'Guru'));
$daftarMapel   = [];

try {
    $hasGuru  = $adaTabel($pdo, 'guru');
    $kolGuru  = $hasGuru ? $ambilKolom($pdo, 'guru') : [];
    $hasMapel = $adaTabel($pdo, 'mata_pelajaran');
    $kolMapel = $hasMapel ? $ambilKolom($pdo, 'mata_pelajaran') : [];

    if ($hasGuru) {
        $kondisi = [];
        $params  = [];

        if ($userIdLogin > 0 && in_array('user_id', $kolGuru, true)) {
            $kondisi[]      = '`user_id` = :uid';
            $params[':uid'] = $userIdLogin;
        }
        if ($usernameLogin !== '' && in_array('nip', $kolGuru, true)) {
            $kondisi[]      = '`nip` = :nip';
            $params[':nip'] = $usernameLogin;
        }

        if ($kondisi !== []) {
            $stmtG = $pdo->prepare('SELECT * FROM `guru` WHERE ' . implode(' OR ', $kondisi) . ' LIMIT 1');
            $stmtG->execute($params);
            $rowG = $stmtG->fetch(PDO::FETCH_ASSOC);
            if (is_array($rowG)) {
                $guruIdLogin = (int) ($rowG['id'] ?? 0);
                if (!empty($rowG['nama_guru'])) {
                    $namaGuruLogin = (string) $rowG['nama_guru'];
                }
            }
        }
    }

    $pengampuByMapel = [];

    if ($hasGuru) {
        $kolNamaG = in_array('nama_guru', $kolGuru, true)
            ? 'g.`nama_guru`'
            : (in_array('nama_lengkap', $kolGuru, true) ? 'g.`nama_lengkap`' : "CONCAT('Guru #', g.`id`)");
        $kolNipG  = in_array('nip', $kolGuru, true) ? 'g.`nip`' : "''";

        foreach (['penugasan_guru', 'penugasan_mengajar', 'guru_mapel', 'pengampu_mapel', 'penugasan'] as $tblRel) {
            if (!$adaTabel($pdo, $tblRel)) {
                continue;
            }
            $kolRel = $ambilKolom($pdo, $tblRel);
            $kolMp  = in_array('mata_pelajaran_id', $kolRel, true)
                ? 'mata_pelajaran_id'
                : (in_array('mapel_id', $kolRel, true) ? 'mapel_id' : null);

            if ($kolMp !== null && in_array('guru_id', $kolRel, true)) {
                $sqlRel = "SELECT DISTINCT
                                r.`{$kolMp}` AS `mapel_id`,
                                g.`id` AS `guru_id`,
                                {$kolNamaG} AS `nama_guru`,
                                {$kolNipG} AS `nip`
                           FROM `{$tblRel}` r
                           INNER JOIN `guru` g ON g.`id` = r.`guru_id`
                           WHERE r.`{$kolMp}` IS NOT NULL";
                $stmtRel = $pdo->query($sqlRel);
                if ($stmtRel) {
                    foreach ($stmtRel->fetchAll(PDO::FETCH_ASSOC) as $rRow) {
                        $mid = (int) ($rRow['mapel_id'] ?? 0);
                        $gid = (int) ($rRow['guru_id'] ?? 0);
                        $ng  = trim((string) ($rRow['nama_guru'] ?? ''));
                        $nip = trim((string) ($rRow['nip'] ?? ''));
                        if ($mid > 0 && $ng !== '') {
                            $labelGuru = $nip !== '' ? "{$ng} ({$nip})" : $ng;
                            $pengampuByMapel[$mid]['guru'][$gid ?: $labelGuru] = $labelGuru;
                            if ($gid > 0 && $gid === $guruIdLogin) {
                                $pengampuByMapel[$mid]['diampu_saya'] = true;
                            }
                        }
                    }
                }
            }
        }

        if ($hasMapel && in_array('guru_id', $kolMapel, true)) {
            $sqlDirect = "SELECT
                              m.`id` AS `mapel_id`,
                              g.`id` AS `guru_id`,
                              {$kolNamaG} AS `nama_guru`,
                              {$kolNipG} AS `nip`
                          FROM `mata_pelajaran` m
                          INNER JOIN `guru` g ON g.`id` = m.`guru_id`";
            $stmtDir = $pdo->query($sqlDirect);
            if ($stmtDir) {
                foreach ($stmtDir->fetchAll(PDO::FETCH_ASSOC) as $dRow) {
                    $mid = (int) ($dRow['mapel_id'] ?? 0);
                    $gid = (int) ($dRow['guru_id'] ?? 0);
                    $ng  = trim((string) ($dRow['nama_guru'] ?? ''));
                    $nip = trim((string) ($dRow['nip'] ?? ''));
                    if ($mid > 0 && $ng !== '') {
                        $labelGuru = $nip !== '' ? "{$ng} ({$nip})" : $ng;
                        $pengampuByMapel[$mid]['guru'][$gid ?: $labelGuru] = $labelGuru;
                        if ($gid > 0 && $gid === $guruIdLogin) {
                            $pengampuByMapel[$mid]['diampu_saya'] = true;
                        }
                    }
                }
            }
        }
    }

    if ($hasMapel) {
        $kolNamaMp = in_array('nama_mapel', $kolMapel, true)
            ? 'nama_mapel'
            : (in_array('nama_mata_pelajaran', $kolMapel, true) ? 'nama_mata_pelajaran' : (in_array('nama', $kolMapel, true) ? 'nama' : null));
        $kolKodeMp = in_array('kode_mapel', $kolMapel, true)
            ? 'kode_mapel'
            : (in_array('kode', $kolMapel, true) ? 'kode' : null);
        $kolKkmMp  = in_array('kkm', $kolMapel, true) ? 'kkm' : null;

        $selectCols   = ['`id`'];
        $selectCols[] = $kolNamaMp !== null ? "`{$kolNamaMp}` AS `nama_mapel`" : "CONCAT('Mapel #', `id`) AS `nama_mapel`";
        $selectCols[] = $kolKodeMp !== null ? "`{$kolKodeMp}` AS `kode_mapel`" : "'' AS `kode_mapel`";
        $selectCols[] = $kolKkmMp !== null ? "`{$kolKkmMp}` AS `kkm`" : "'' AS `kkm`";

        $stmtMp = $pdo->query('SELECT ' . implode(', ', $selectCols) . ' FROM `mata_pelajaran` ORDER BY `id` ASC');
        if ($stmtMp) {
            foreach ($stmtMp->fetchAll(PDO::FETCH_ASSOC) as $mpRow) {
                $mid        = (int) ($mpRow['id'] ?? 0);
                $infoRel    = $pengampuByMapel[$mid] ?? ['guru' => [], 'diampu_saya' => false];
                $listGuru   = array_values($infoRel['guru'] ?? []);
                $daftarMapel[] = [
                    'id'          => $mid,
                    'kode_mapel'  => (string) ($mpRow['kode_mapel'] ?? ''),
                    'nama_mapel'  => (string) ($mpRow['nama_mapel'] ?? '-'),
                    'kkm'         => (string) ($mpRow['kkm'] ?? ''),
                    'guru_pengampu' => $listGuru !== [] ? implode(', ', $listGuru) : '-',
                    'diampu_saya' => (bool) ($infoRel['diampu_saya'] ?? false),
                ];
            }
        }
    }
} catch (Throwable $e) {
    echo '<div class="alert alert-warning rounded-3 small">Info data: ' . $escape($e->getMessage()) . '</div>';
}
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div>
        <h1 class="h5 fw-bold mb-0">
          <i class="bi bi-book-half me-2"></i>Mata Pelajaran
        </h1>
        <small class="text-white-50">Daftar mata pelajaran dan guru pengampu yang ditetapkan Admin</small>
      </div>
      <div class="d-flex align-items-center gap-2">
        <span class="badge rounded-pill bg-light text-tosca-dark px-3 py-2 fw-semibold">
          <?= count($daftarMapel); ?> Mata Pelajaran
        </span>
        <a href="index.php?halaman=beranda" class="btn btn-light btn-sm fw-semibold text-tosca-dark rounded-3">
          &larr; Kembali ke Beranda
        </a>
      </div>
    </div>

    <div class="card-body p-4">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th style="width: 60px;">No</th>
              <th>Kode</th>
              <th>Nama Mata Pelajaran</th>
              <th>KKM</th>
              <th>Guru Pengampu</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($daftarMapel === []): ?>
              <tr>
                <td colspan="5" class="text-center text-muted py-4">Belum ada data mata pelajaran.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($daftarMapel as $idx => $mp): ?>
                <?php
                $kodeMp     = trim((string) ($mp['kode_mapel'] ?? ''));
                $namaMp     = trim((string) ($mp['nama_mapel'] ?? '-'));
                $kkmMp      = trim((string) ($mp['kkm'] ?? ''));
                $guruAmpu   = trim((string) ($mp['guru_pengampu'] ?? '-'));
                $diampuSaya = (bool) ($mp['diampu_saya'] ?? false);
                ?>
                <tr>
                  <td><?= $idx + 1; ?></td>
                  <td><?= $escape($kodeMp !== '' ? $kodeMp : '-'); ?></td>
                  <td class="fw-bold text-tosca-dark">
                    <?= $escape($namaMp !== '' ? $namaMp : '-'); ?>
                    <?php if ($diampuSaya): ?>
                      <span class="badge rounded-pill text-bg-success ms-1">Diampu Anda</span>
                    <?php endif; ?>
                  </td>
                  <td><?= $escape($kkmMp !== '' ? $kkmMp : '-'); ?></td>
                  <td>
                    <?php if ($guruAmpu !== '' && $guruAmpu !== '-'): ?>
                      <span class="fw-semibold"><?= $escape($guruAmpu); ?></span>
                    <?php else: ?>
                      <span class="text-muted fst-italic">Belum ditetapkan</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</div>