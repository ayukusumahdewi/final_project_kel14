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

$normNama = static function (string $s): string {
    $s = strtolower(trim($s));
    return preg_replace('/\s+/', ' ', $s) ?? $s;
};

$userIdLogin   = (int) ($_SESSION['user_id'] ?? ($_SESSION['id_user'] ?? 0));
$usernameLogin = trim((string) ($_SESSION['username'] ?? ''));
$namaLogin     = trim((string) ($namaLengkap ?? ($_SESSION['nama_lengkap'] ?? ($_SESSION['nama'] ?? ''))));

$guruIdLogin   = 0;
$namaGuruLogin = $namaLogin;
$guruById      = [];
$guruByUserId  = [];
$guruByNama    = [];
$semuaDataGuru = [];

try {
    if ($adaTabel($pdo, 'guru')) {
        $kolGuru  = $ambilKolom($pdo, 'guru');
        $kolNipG  = in_array('nip', $kolGuru, true)
            ? 'nip'
            : (in_array('nip_guru', $kolGuru, true) ? 'nip_guru' : (in_array('nuptk', $kolGuru, true) ? 'nuptk' : null));
        $kolNamaG = in_array('nama_guru', $kolGuru, true)
            ? 'nama_guru'
            : (in_array('nama_lengkap', $kolGuru, true) ? 'nama_lengkap' : (in_array('nama', $kolGuru, true) ? 'nama' : null));

        $stmtAllG = $pdo->query('SELECT * FROM `guru` ORDER BY `id` ASC');
        $rowsAllG = $stmtAllG ? ($stmtAllG->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];

        foreach ($rowsAllG as $rg) {
            $gid       = (int) ($rg['id'] ?? 0);
            $uidG      = isset($rg['user_id']) ? (int) $rg['user_id'] : 0;
            $nipG      = $kolNipG !== null ? trim((string) ($rg[$kolNipG] ?? '')) : '';
            $namaBaris = $kolNamaG !== null ? trim((string) ($rg[$kolNamaG] ?? '')) : '';

            $infoG = [
                'id'        => $gid,
                'user_id'   => $uidG,
                'nip'       => $nipG,
                'nama_guru' => $namaBaris,
            ];

            $semuaDataGuru[] = $infoG;

            if ($gid > 0) {
                $guruById[$gid] = $infoG;
            }
            if ($uidG > 0) {
                $guruByUserId[$uidG] = $infoG;
            }
            if ($namaBaris !== '') {
                $guruByNama[$normNama($namaBaris)] = $infoG;
            }

            $cocokUid  = ($userIdLogin > 0 && $uidG > 0 && $uidG === $userIdLogin);
            $cocokNip  = ($usernameLogin !== '' && $nipG !== '' && strcasecmp($nipG, $usernameLogin) === 0);
            $cocokNama = ($namaLogin !== '' && $namaBaris !== '' && $normNama($namaBaris) === $normNama($namaLogin));

            if ($cocokUid || $cocokNip || $cocokNama) {
                $guruIdLogin = $gid;
                if ($namaBaris !== '') {
                    $namaGuruLogin = $namaBaris;
                }
            }
        }
    }
} catch (Throwable) {
    // Abaikan jika gagal membaca tabel guru
}

$cariGuruUntukKelas = static function (int $wkId, string $wkNama) use ($guruById, $guruByUserId, $guruByNama, $semuaDataGuru, $normNama): ?array {
    if ($wkId > 0 && isset($guruById[$wkId])) {
        return $guruById[$wkId];
    }
    if ($wkId > 0 && isset($guruByUserId[$wkId])) {
        return $guruByUserId[$wkId];
    }
    if ($wkNama !== '' && $wkNama !== '-') {
        $key = $normNama($wkNama);
        if (isset($guruByNama[$key])) {
            return $guruByNama[$key];
        }
        foreach ($semuaDataGuru as $dg) {
            $namaDg = $normNama((string) ($dg['nama_guru'] ?? ''));
            if ($namaDg !== '' && (str_contains($namaDg, $key) || str_contains($key, $namaDg))) {
                return $dg;
            }
        }
    }
    return null;
};

$daftarSemuaKelas  = [];
$daftarKelasDiampu = [];

try {
    if ($adaTabel($pdo, 'kelas')) {
        $stmtK = $pdo->query('SELECT * FROM `kelas` ORDER BY `id` ASC');
        $rowsK = $stmtK ? ($stmtK->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];

        foreach ($rowsK as $rk) {
            $kid     = (int) ($rk['id'] ?? 0);
            $kodeK   = trim((string) ($rk['kode_kelas'] ?? ''));
            $namaK   = trim((string) ($rk['nama_kelas'] ?? ($kodeK !== '' ? $kodeK : "Kelas #{$kid}")));
            $wkId    = (int) ($rk['wali_kelas_id'] ?? 0);
            $wkNmKol = trim((string) ($rk['wali_kelas'] ?? ''));

            $guruCocok = $cariGuruUntukKelas($wkId, $wkNmKol);

            $wkTampil = $wkNmKol !== ''
                ? $wkNmKol
                : (($guruCocok !== null && ($guruCocok['nama_guru'] ?? '') !== '') ? (string) $guruCocok['nama_guru'] : '-');

            $nipWk = ($guruCocok !== null && trim((string) ($guruCocok['nip'] ?? '')) !== '')
                ? trim((string) $guruCocok['nip'])
                : '-';

            $itemKelas = [
                'id'            => $kid,
                'kode_kelas'    => $kodeK,
                'nama_kelas'    => $namaK,
                'wali_kelas_id' => $wkId,
                'wali_kelas'    => $wkTampil,
                'nip_wali'      => $nipWk,
                'guru_id_cocok' => (int) ($guruCocok['id'] ?? 0),
            ];

            $daftarSemuaKelas[$kid] = $itemKelas;

            $cocokWaliId   = ($guruIdLogin > 0 && ((int) $itemKelas['guru_id_cocok'] === $guruIdLogin || $wkId === $guruIdLogin));
            $cocokWaliNama = ($namaGuruLogin !== '' && $wkTampil !== '-' && $normNama($wkTampil) === $normNama($namaGuruLogin));

            if ($roleCek === 'admin' || $cocokWaliId || $cocokWaliNama) {
                $daftarKelasDiampu[$kid] = $itemKelas;
            }
        }
    }
} catch (Throwable $e) {
    echo '<div class="alert alert-warning rounded-3 small">Info data kelas: ' . $escape($e->getMessage()) . '</div>';
}

// Jika role guru dan tidak kebagian wali kelas: tampilkan Kelas, NIP, dan Nama Wali Kelas saja
if ($roleCek === 'guru' && $daftarKelasDiampu === []) {
    $daftarWaliKelasTampil = array_filter(
        $daftarSemuaKelas,
        static fn(array $k): bool => (int) ($k['wali_kelas_id'] ?? 0) > 0 || (string) ($k['wali_kelas'] ?? '-') !== '-'
    );
    ?>
    <div class="d-flex flex-column gap-4 ak-reveal">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
          <h1 class="h3 fw-bold text-tosca-dark mb-1">Data Wali Kelas</h1>
          <p class="text-muted small mb-0">Akun Anda saat ini belum bertugas sebagai wali kelas. Berikut daftar wali kelas yang terdaftar.</p>
        </div>
        <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm fw-semibold rounded-3 px-3 py-2">
          &larr; Kembali ke Beranda
        </a>
      </div>

      <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-tosca-gradient text-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
          <div>
            <h2 class="h6 fw-bold mb-0">
              <i class="bi bi-person-check me-2"></i>Daftar Wali Kelas
            </h2>
          </div>
          <span class="badge rounded-pill bg-light text-tosca-dark px-3 py-2 fw-semibold">
            <?= count($daftarWaliKelasTampil); ?> Wali Kelas
          </span>
        </div>

        <div class="card-body p-4">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th style="width: 60px;">No</th>
                  <th>Kelas</th>
                  <th>NIP</th>
                  <th>Nama Wali Kelas</th>
                </tr>
              </thead>
              <tbody>
                <?php if ($daftarWaliKelasTampil === []): ?>
                  <tr>
                    <td colspan="4" class="text-center text-muted py-4">Belum ada guru yang ditetapkan sebagai wali kelas.</td>
                  </tr>
                <?php else: ?>
                  <?php $noUrut = 1; ?>
                  <?php foreach ($daftarWaliKelasTampil as $wk): ?>
                    <tr>
                      <td><?= $noUrut++; ?></td>
                      <td class="fw-bold text-tosca-dark"><?= $escape((string) $wk['nama_kelas']); ?></td>
                      <td><?= $escape((string) $wk['nip_wali']); ?></td>
                      <td class="fw-semibold"><?= $escape((string) $wk['wali_kelas']); ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </section>
    </div>
    <?php
    return;
}

$kelasAktifId = isset($_GET['kelas_id']) ? (int) $_GET['kelas_id'] : 0;
if ($kelasAktifId <= 0 || !isset($daftarKelasDiampu[$kelasAktifId])) {
    $kelasAktifId = (int) array_key_first($daftarKelasDiampu);
}
$kelasAktifInfo = $daftarKelasDiampu[$kelasAktifId] ?? null;

$daftarSiswaKelas = [];
try {
    if ($kelasAktifId > 0 && $adaTabel($pdo, 'siswa')) {
        $kolSiswa = $ambilKolom($pdo, 'siswa');
        if (in_array('kelas_id', $kolSiswa, true)) {
            $kolNamaS = in_array('nama_siswa', $kolSiswa, true) ? '`nama_siswa`' : "CONCAT('Siswa #', `id`)";
            $kolNisS  = in_array('nis', $kolSiswa, true) ? '`nis`' : "''";
            $kolNisnS = in_array('nisn', $kolSiswa, true) ? '`nisn`' : "''";
            $kolJkS   = in_array('jenis_kelamin', $kolSiswa, true) ? '`jenis_kelamin`' : "''";
            $kolStatS = in_array('status_aktif', $kolSiswa, true) ? '`status_aktif`' : '1';

            $sqlS = "SELECT `id`, {$kolNisS} AS `nis`, {$kolNisnS} AS `nisn`, {$kolNamaS} AS `nama_siswa`, {$kolJkS} AS `jenis_kelamin`, {$kolStatS} AS `status_aktif`
                     FROM `siswa`
                     WHERE `kelas_id` = :kid
                     ORDER BY `id` ASC";
            $stmtS = $pdo->prepare($sqlS);
            $stmtS->execute([':kid' => $kelasAktifId]);
            $daftarSiswaKelas = $stmtS->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
    }
} catch (Throwable $e) {
    echo '<div class="alert alert-warning rounded-3 small">Info siswa kelas: ' . $escape($e->getMessage()) . '</div>';
}
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div>
        <h1 class="h5 fw-bold mb-0">
          <i class="bi bi-building me-2"></i>Data Wali Kelas &mdash; Kelas <?= $escape((string) ($kelasAktifInfo['nama_kelas'] ?? '')); ?>
        </h1>
        <small class="text-white-50">
          Wali Kelas: <?= $escape((string) ($kelasAktifInfo['wali_kelas'] ?? $namaGuruLogin)); ?>
        </small>
      </div>

      <div class="d-flex flex-wrap align-items-center gap-2">
        <?php if (count($daftarKelasDiampu) > 1): ?>
          <form method="GET" class="d-flex align-items-center gap-1 m-0">
            <input type="hidden" name="halaman" value="kelas">
            <select name="kelas_id" class="form-select form-select-sm" onchange="this.form.submit()">
              <?php foreach ($daftarKelasDiampu as $dkOpt): ?>
                <?php $optKid = (int) $dkOpt['id']; ?>
                <option value="<?= $optKid; ?>" <?= $optKid === $kelasAktifId ? 'selected' : ''; ?>>
                  Kelas <?= $escape((string) $dkOpt['nama_kelas']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </form>
        <?php endif; ?>

        <span class="badge rounded-pill bg-light text-tosca-dark px-3 py-2 fw-semibold">
          <?= count($daftarSiswaKelas); ?> Siswa
        </span>
        <a href="index.php?halaman=beranda" class="btn btn-light btn-sm fw-semibold text-tosca-dark rounded-3">
          &larr; Kembali ke Beranda
        </a>
      </div>
    </div>

    <div class="card-body p-4">
      <?php if ($daftarSiswaKelas === []): ?>
        <div class="alert alert-info mb-0 rounded-3">
          Belum ada data siswa di kelas <?= $escape((string) ($kelasAktifInfo['nama_kelas'] ?? '')); ?>.
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th style="width: 60px;">No</th>
                <th>NIS</th>
                <th>NISN</th>
                <th>Nama Siswa</th>
                <th>JK</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($daftarSiswaKelas as $idx => $sw): ?>
                <?php $aktifSw = (int) ($sw['status_aktif'] ?? 1) === 1; ?>
                <tr>
                  <td><?= $idx + 1; ?></td>
                  <td class="fw-semibold"><?= $escape(trim((string) ($sw['nis'] ?? '')) !== '' ? (string) $sw['nis'] : '-'); ?></td>
                  <td><?= $escape(trim((string) ($sw['nisn'] ?? '')) !== '' ? (string) $sw['nisn'] : '-'); ?></td>
                  <td class="fw-bold text-tosca-dark"><?= $escape((string) ($sw['nama_siswa'] ?? '-')); ?></td>
                  <td><?= $escape(trim((string) ($sw['jenis_kelamin'] ?? '')) !== '' ? (string) $sw['jenis_kelamin'] : '-'); ?></td>
                  <td>
                    <span class="badge rounded-pill <?= $aktifSw ? 'bg-success' : 'bg-secondary'; ?>">
                      <?= $aktifSw ? 'Aktif' : 'Nonaktif'; ?>
                    </span>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </section>
</div>