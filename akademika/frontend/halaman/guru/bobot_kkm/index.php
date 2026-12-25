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

$pilihKolom = static function (array $kolom, array $kandidat): ?string {
    foreach ($kandidat as $k) {
        if (in_array($k, $kolom, true)) {
            return $k;
        }
    }
    return null;
};

$userIdLogin   = (int) ($_SESSION['user_id'] ?? 0);
$usernameLogin = trim((string) ($_SESSION['username'] ?? ''));
$namaGuruLogin = (string) ($namaLengkap ?? ($usernameLogin !== '' ? $usernameLogin : 'Guru'));

$bobotData = [
    'tugas' => 30,
    'uts'   => 30,
    'uas'   => 40,
];
$kkmDefault     = 75;
$daftarKkmMapel = [];
$daftarPredikat = [];

try {
    foreach (['bobot_nilai', 'pengaturan_bobot', 'bobot_kkm', 'konfigurasi_nilai'] as $tblBobot) {
        if ($adaTabel($pdo, $tblBobot)) {
            $kolBobot = $ambilKolom($pdo, $tblBobot);
            $kolUrutB = $pilihKolom($kolBobot, ['id', 'id_bobot', 'id_pengaturan', 'id_konfigurasi']) ?? ($kolBobot[0] ?? null);
            $orderB   = $kolUrutB !== null ? "ORDER BY `{$kolUrutB}` ASC" : '';
            $stmtB    = $pdo->query("SELECT * FROM `{$tblBobot}` {$orderB} LIMIT 1");
            $rowB     = $stmtB ? $stmtB->fetch(PDO::FETCH_ASSOC) : null;
            if (is_array($rowB)) {
                foreach (['bobot_tugas', 'tugas'] as $kT) {
                    if (isset($rowB[$kT]) && is_numeric($rowB[$kT])) {
                        $bobotData['tugas'] = (float) $rowB[$kT];
                        break;
                    }
                }
                foreach (['bobot_uts', 'uts'] as $kUts) {
                    if (isset($rowB[$kUts]) && is_numeric($rowB[$kUts])) {
                        $bobotData['uts'] = (float) $rowB[$kUts];
                        break;
                    }
                }
                foreach (['bobot_uas', 'uas'] as $kUas) {
                    if (isset($rowB[$kUas]) && is_numeric($rowB[$kUas])) {
                        $bobotData['uas'] = (float) $rowB[$kUas];
                        break;
                    }
                }
                foreach (['kkm', 'kkm_default', 'nilai_kkm'] as $kKkm) {
                    if (isset($rowB[$kKkm]) && is_numeric($rowB[$kKkm])) {
                        $kkmDefault = (float) $rowB[$kKkm];
                        break;
                    }
                }
            }
            break;
        }
    }

    if ($adaTabel($pdo, 'mata_pelajaran')) {
        $kolMapel  = $ambilKolom($pdo, 'mata_pelajaran');
        $kolPkMp   = $pilihKolom($kolMapel, ['id_mapel', 'id']);
        $kolNamaMp = $pilihKolom($kolMapel, ['nama_mapel', 'nama_mata_pelajaran', 'nama', 'mapel']);
        $kolKodeMp = $pilihKolom($kolMapel, ['kode_mapel', 'kode_mata_pelajaran', 'kode']);
        $kolKkmMp  = $pilihKolom($kolMapel, ['kkm', 'nilai_kkm']);

        if ($kolNamaMp !== null) {
            $selCols   = ["`{$kolNamaMp}` AS `nama_mapel`"];
            $selCols[] = $kolKodeMp !== null
                ? "`{$kolKodeMp}` AS `kode_mapel`"
                : ($kolPkMp !== null ? "`{$kolPkMp}` AS `kode_mapel`" : "'' AS `kode_mapel`");
            $selCols[] = $kolKkmMp !== null ? "`{$kolKkmMp}` AS `kkm_mapel`" : 'NULL AS `kkm_mapel`';

            $kolUrutMp = $kolKodeMp ?? $kolPkMp ?? $kolNamaMp;
            $stmtMp    = $pdo->query('SELECT ' . implode(', ', $selCols) . " FROM `mata_pelajaran` ORDER BY `{$kolUrutMp}` ASC");
            if ($stmtMp) {
                foreach ($stmtMp->fetchAll(PDO::FETCH_ASSOC) as $mpRow) {
                    $kkmVal = ($mpRow['kkm_mapel'] !== null && $mpRow['kkm_mapel'] !== '' && is_numeric($mpRow['kkm_mapel']))
                        ? (float) $mpRow['kkm_mapel']
                        : $kkmDefault;
                    $daftarKkmMapel[] = [
                        'kode' => trim((string) ($mpRow['kode_mapel'] ?? '')),
                        'nama' => trim((string) ($mpRow['nama_mapel'] ?? '-')),
                        'kkm'  => $kkmVal,
                    ];
                }
            }
        }
    }

    foreach (['predikat_nilai', 'predikat', 'rentang_predikat'] as $tblPred) {
        if ($adaTabel($pdo, $tblPred)) {
            $kolPred  = $ambilKolom($pdo, $tblPred);
            $kolUrutP = $pilihKolom($kolPred, ['id', 'id_predikat', 'urutan', 'minimal', 'nilai_min']) ?? ($kolPred[0] ?? null);
            $orderP   = $kolUrutP !== null ? "ORDER BY `{$kolUrutP}` ASC" : '';
            $stmtP    = $pdo->query("SELECT * FROM `{$tblPred}` {$orderP}");
            if ($stmtP) {
                $daftarPredikat = $stmtP->fetchAll(PDO::FETCH_ASSOC) ?: [];
            }
            break;
        }
    }
} catch (Throwable $e) {
    echo '<div class="alert alert-warning rounded-3 small">Info data: ' . $escape($e->getMessage()) . '</div>';
}

if ($daftarPredikat === []) {
    $daftarPredikat = [
        ['predikat' => 'A', 'minimal' => 90, 'maksimal' => 100, 'keterangan' => 'Sangat Baik'],
        ['predikat' => 'B', 'minimal' => 80, 'maksimal' => 89,  'keterangan' => 'Baik'],
        ['predikat' => 'C', 'minimal' => $kkmDefault, 'maksimal' => 79, 'keterangan' => 'Cukup'],
        ['predikat' => 'D', 'minimal' => 0,  'maksimal' => max(0, $kkmDefault - 1), 'keterangan' => 'Perlu Bimbingan'],
    ];
}

$totalBobot = (float) $bobotData['tugas'] + (float) $bobotData['uts'] + (float) $bobotData['uas'];
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div>
        <h1 class="h5 fw-bold mb-0">
          <i class="bi bi-sliders me-2"></i>Bobot, KKM &amp; Predikat
        </h1>
        <small class="text-white-50">Acuan perhitungan nilai akhir &mdash; Guru: <?= $escape($namaGuruLogin); ?></small>
      </div>
      <div class="d-flex align-items-center gap-2">
        <span class="badge rounded-pill bg-light text-tosca-dark px-3 py-2 fw-semibold">
          KKM Acuan: <?= $escape((string) $kkmDefault); ?>
        </span>
        <a href="index.php?halaman=beranda" class="btn btn-light btn-sm fw-semibold text-tosca-dark rounded-3">
          &larr; Kembali ke Beranda
        </a>
      </div>
    </div>

    <div class="card-body p-4">
      <div class="row g-3 mb-4">
        <div class="col-12 col-md-3">
          <div class="p-3 border rounded-3 bg-white h-100">
            <div class="text-muted small">Bobot Tugas</div>
            <div class="fw-bold text-tosca-dark fs-4 mt-1"><?= $escape((string) $bobotData['tugas']); ?>%</div>
          </div>
        </div>
        <div class="col-12 col-md-3">
          <div class="p-3 border rounded-3 bg-white h-100">
            <div class="text-muted small">Bobot UTS</div>
            <div class="fw-bold text-tosca-dark fs-4 mt-1"><?= $escape((string) $bobotData['uts']); ?>%</div>
          </div>
        </div>
        <div class="col-12 col-md-3">
          <div class="p-3 border rounded-3 bg-white h-100">
            <div class="text-muted small">Bobot UAS</div>
            <div class="fw-bold text-tosca-dark fs-4 mt-1"><?= $escape((string) $bobotData['uas']); ?>%</div>
          </div>
        </div>
        <div class="col-12 col-md-3">
          <div class="p-3 border rounded-3 bg-light h-100">
            <div class="text-muted small">Total Bobot</div>
            <div class="fw-bold text-tosca-dark fs-4 mt-1"><?= $escape((string) $totalBobot); ?>%</div>
          </div>
        </div>
      </div>

      <h2 class="h6 fw-bold text-tosca-dark mb-3">
        <i class="bi bi-check2-square me-1"></i>KKM Mata Pelajaran
      </h2>
      <div class="table-responsive mb-4">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th style="width: 60px;">No</th>
              <th>Kode</th>
              <th>Mata Pelajaran</th>
              <th>KKM</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($daftarKkmMapel === []): ?>
              <tr>
                <td colspan="4" class="text-center text-muted py-3">Belum ada data mata pelajaran.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($daftarKkmMapel as $idx => $itemMp): ?>
                <tr>
                  <td><?= $idx + 1; ?></td>
                  <td><?= $escape($itemMp['kode'] !== '' ? $itemMp['kode'] : '-'); ?></td>
                  <td class="fw-semibold text-tosca-dark"><?= $escape($itemMp['nama']); ?></td>
                  <td>
                    <span class="badge rounded-pill text-bg-light text-tosca-dark border px-3 py-1.5">
                      <?= $escape((string) $itemMp['kkm']); ?>
                    </span>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <h2 class="h6 fw-bold text-tosca-dark mb-3">
        <i class="bi bi-award me-1"></i>Rentang Predikat Nilai
      </h2>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th style="width: 60px;">No</th>
              <th>Predikat</th>
              <th>Rentang Nilai</th>
              <th>Keterangan</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($daftarPredikat as $idxP => $pred): ?>
              <?php
              $hurufPred = (string) ($pred['predikat'] ?? ($pred['kode_predikat'] ?? ($pred['huruf'] ?? '-')));
              $minVal    = $pred['minimal'] ?? ($pred['nilai_min'] ?? ($pred['batas_bawah'] ?? '-'));
              $maxVal    = $pred['maksimal'] ?? ($pred['nilai_max'] ?? ($pred['batas_atas'] ?? '-'));
              $ketPred   = (string) ($pred['keterangan'] ?? ($pred['deskripsi'] ?? '-'));
              ?>
              <tr>
                <td><?= $idxP + 1; ?></td>
                <td><span class="badge rounded-pill text-bg-success px-3"><?= $escape($hurufPred); ?></span></td>
                <td class="fw-semibold"><?= $escape((string) $minVal); ?> &ndash; <?= $escape((string) $maxVal); ?></td>
                <td><?= $escape($ketPred !== '' ? $ketPred : '-'); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</div>