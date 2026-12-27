<?php

declare(strict_types=1);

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

$formatNis = static function (string $nis, int $idFallback = 0): string {
    $bersih = strtoupper(trim($nis));
    if (preg_match('/^NIS[-_]?(\d+)$/i', $bersih, $m)) {
        return 'NIS-' . str_pad($m[1], 3, '0', STR_PAD_LEFT);
    }
    if ($bersih !== '' && $bersih !== '-') {
        return $bersih;
    }
    if ($idFallback > 0) {
        return 'NIS-' . str_pad((string) $idFallback, 3, '0', STR_PAD_LEFT);
    }
    return '-';
};

$formatIdKelas = static function (string $kode, int $idFallback = 0): string {
    $bersih = strtoupper(trim($kode));
    if ($bersih !== '' && $bersih !== '-') {
        return $bersih;
    }
    if ($idFallback > 0) {
        return 'KLS-' . str_pad((string) $idFallback, 3, '0', STR_PAD_LEFT);
    }
    return '-';
};

$kelasParam = isset($_GET['kelas']) && is_string($_GET['kelas']) ? trim($_GET['kelas']) : '';
$siswaParam = isset($_GET['siswa']) && is_string($_GET['siswa']) ? trim($_GET['siswa']) : '';

// Muat data kelas
$daftarKelas = [];
$kelasDipilih = null;
if ($adaTabel($pdo, 'kelas')) {
    try {
        $stmtK = $pdo->query('SELECT * FROM `kelas` ORDER BY `id` ASC');
        $daftarKelas = $stmtK ? ($stmtK->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        foreach ($daftarKelas as $kRow) {
            $kid = (int) ($kRow['id'] ?? 0);
            $namaK = trim((string) ($kRow['nama_kelas'] ?? ''));
            $kodeK = trim((string) ($kRow['kode_kelas'] ?? ''));
            if (
                $kelasParam !== ''
                && (
                    strcasecmp($kelasParam, $namaK) === 0
                    || strcasecmp($kelasParam, $kodeK) === 0
                    || (ctype_digit($kelasParam) && (int) $kelasParam === $kid)
                )
            ) {
                $kelasDipilih = $kRow;
                break;
            }
        }
    } catch (Throwable) {
        $daftarKelas = [];
    }
}

// Muat data siswa pada kelas terpilih
$daftarSiswaKelas = [];
$siswaDipilih = null;
if ($kelasDipilih !== null && $adaTabel($pdo, 'siswa')) {
    try {
        $kidDipilih = (int) ($kelasDipilih['id'] ?? 0);
        $stmtS = $pdo->prepare('SELECT * FROM `siswa` WHERE `kelas_id` = :kid ORDER BY `id` ASC');
        $stmtS->execute([':kid' => $kidDipilih]);
        $daftarSiswaKelas = $stmtS ? ($stmtS->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];

        if ($siswaParam !== '') {
            foreach ($daftarSiswaKelas as $sRow) {
                $sid = (int) ($sRow['id'] ?? 0);
                $nisRaw = trim((string) ($sRow['nis'] ?? ''));
                $nisFmt = $formatNis($nisRaw, $sid);
                if (
                    strcasecmp($siswaParam, $nisFmt) === 0
                    || ($nisRaw !== '' && strcasecmp($siswaParam, $nisRaw) === 0)
                    || (ctype_digit($siswaParam) && (int) $siswaParam === $sid)
                ) {
                    $siswaDipilih = $sRow;
                    break;
                }
            }
        }
    } catch (Throwable) {
        $daftarSiswaKelas = [];
    }
}

// Peta nama & kode mata pelajaran bila tabel mata_pelajaran tersedia
$mapelByKey = [];
if ($adaTabel($pdo, 'mata_pelajaran')) {
    try {
        $kolMp = $ambilKolom($pdo, 'mata_pelajaran');
        $stmtMp = $pdo->query('SELECT * FROM `mata_pelajaran`');
        foreach ($stmtMp?->fetchAll(PDO::FETCH_ASSOC) ?: [] as $mpRow) {
            $namaMp = trim((string) ($mpRow['nama_mapel'] ?? ($mpRow['nama_mata_pelajaran'] ?? '')));
            if ($namaMp === '') {
                continue;
            }
            if (!empty($mpRow['id'])) {
                $mapelByKey[strtoupper(trim((string) $mpRow['id']))] = $namaMp;
            }
            if (in_array('kode_mapel', $kolMp, true) && !empty($mpRow['kode_mapel'])) {
                $mapelByKey[strtoupper(trim((string) $mpRow['kode_mapel']))] = $namaMp;
            }
        }
    } catch (Throwable) {
        $mapelByKey = [];
    }
}

// Muat seluruh nilai milik siswa terpilih (semua mapel)
$daftarNilaiSiswa = [];
if ($siswaDipilih !== null && $adaTabel($pdo, 'nilai')) {
    try {
        $sidSw = (int) ($siswaDipilih['id'] ?? 0);
        $nisSwRaw = trim((string) ($siswaDipilih['nis'] ?? ''));
        $nisSwFmt = $formatNis($nisSwRaw, $sidSw);

        $kandidat = array_values(array_unique(array_filter([
            strtoupper($nisSwFmt),
            strtoupper($nisSwRaw),
            $sidSw > 0 ? (string) $sidSw : null,
        ])));

        if ($kandidat !== []) {
            $placeholders = implode(', ', array_fill(0, count($kandidat), '?'));
            $sqlN = "SELECT * FROM `nilai` WHERE UPPER(TRIM(CAST(`siswa_id` AS CHAR))) IN ({$placeholders}) ORDER BY `id` ASC";
            $stmtN = $pdo->prepare($sqlN);
            $stmtN->execute($kandidat);
            $daftarNilaiSiswa = $stmtN ? ($stmtN->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        }
    } catch (Throwable) {
        $daftarNilaiSiswa = [];
    }
}
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <?php if ($kelasDipilih === null): ?>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div>
        <h1 class="h3 fw-bold text-tosca-dark mb-1">Data Wali Kelas &amp; Siswa</h1>
        <p class="text-muted small mb-0">Pilih salah satu kotak kelas untuk membuka daftar siswa dan nilai per anak.</p>
      </div>
      <a href="index.php?halaman=beranda" class="btn btn-light btn-sm border rounded-3">&larr; Kembali ke Beranda</a>
    </div>

    <div class="card akademika-card border-0 shadow-sm rounded-4 p-4">
      <div class="row g-3">
        <?php foreach ($daftarKelas as $kRow): ?>
          <?php
          $kid = (int) ($kRow['id'] ?? 0);
          $namaK = (string) ($kRow['nama_kelas'] ?? ('Kelas #' . $kid));
          $waliK = trim((string) ($kRow['wali_kelas'] ?? ''));
          $linkK = 'index.php?halaman=kelas&kelas=' . urlencode($namaK !== '' ? $namaK : (string) $kid);
          ?>
          <div class="col-6 col-md-4 col-lg-2">
            <a href="<?= $escape($linkK); ?>" class="text-decoration-none">
              <div class="border rounded-4 p-3 h-100 text-center bg-white hover-shadow">
                <div class="fw-bold text-tosca-dark"><?= $escape($namaK); ?></div>
                <div class="small text-muted mt-1"><?= $escape($waliK !== '' ? $waliK : 'Belum ada wali kelas'); ?></div>
              </div>
            </a>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

  <?php elseif ($siswaDipilih === null): ?>
    <?php
    $namaKelasDipilih = (string) ($kelasDipilih['nama_kelas'] ?? $kelasParam);
    $idKelasDipilih = $formatIdKelas((string) ($kelasDipilih['kode_kelas'] ?? ''), (int) ($kelasDipilih['id'] ?? 0));
    $waliKelasDipilih = trim((string) ($kelasDipilih['wali_kelas'] ?? ''));
    ?>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div>
        <h1 class="h3 fw-bold text-tosca-dark mb-1">Data Siswa <?= $escape($namaKelasDipilih); ?></h1>
        <p class="text-muted small mb-0">
          ID Kelas: <strong><?= $escape($idKelasDipilih); ?></strong>
          <?php if ($waliKelasDipilih !== ''): ?>
            &middot; Wali Kelas: <strong><?= $escape($waliKelasDipilih); ?></strong>
          <?php endif; ?>
        </p>
      </div>
      <a href="index.php?halaman=kelas" class="btn btn-light btn-sm border rounded-3">&larr; Kembali ke Data Wali Kelas</a>
    </div>

    <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
      <div class="card-header bg-tosca-gradient text-white py-3 px-4 d-flex align-items-center justify-content-between">
        <div>
          <div class="fw-bold">Data Siswa <?= $escape($namaKelasDipilih); ?></div>
          <small class="text-white-50">Wali Kelas: <?= $escape($waliKelasDipilih !== '' ? $waliKelasDipilih : '-'); ?></small>
        </div>
        <span class="badge bg-light text-dark rounded-pill px-3 py-2"><?= count($daftarSiswaKelas); ?> Siswa</span>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th class="ps-4" style="width: 60px;">No</th>
                <th>NIS</th>
                <th>Nama Siswa</th>
                <th class="pe-4 text-end">Nilai Semua Mapel</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($daftarSiswaKelas === []): ?>
                <tr><td colspan="4" class="text-center text-muted py-4">Belum ada siswa di kelas ini.</td></tr>
              <?php else: ?>
                <?php foreach ($daftarSiswaKelas as $idx => $sRow): ?>
                  <?php
                  $sid = (int) ($sRow['id'] ?? 0);
                  $nisTampil = $formatNis((string) ($sRow['nis'] ?? ''), $sid);
                  $linkDetail = 'index.php?halaman=kelas&kelas=' . urlencode($namaKelasDipilih) . '&siswa=' . urlencode($nisTampil);
                  ?>
                  <tr>
                    <td class="ps-4"><?= $idx + 1; ?></td>
                    <td><?= $escape($nisTampil); ?></td>
                    <td class="fw-semibold text-tosca-dark"><?= $escape((string) ($sRow['nama_siswa'] ?? '-')); ?></td>
                    <td class="pe-4 text-end">
                      <a href="<?= $escape($linkDetail); ?>" class="btn btn-sm btn-outline-tosca fw-semibold rounded-3">
                        Lihat Nilai
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </section>

  <?php else: ?>
    <?php
    $namaKelasDipilih = (string) ($kelasDipilih['nama_kelas'] ?? $kelasParam);
    $idKelasDipilih = $formatIdKelas((string) ($kelasDipilih['kode_kelas'] ?? ''), (int) ($kelasDipilih['id'] ?? 0));
    $sidDipilih = (int) ($siswaDipilih['id'] ?? 0);
    $nisDipilih = $formatNis((string) ($siswaDipilih['nis'] ?? ''), $sidDipilih);
    $namaSiswaDipilih = (string) ($siswaDipilih['nama_siswa'] ?? 'Siswa');
    $linkKembaliKelas = 'index.php?halaman=kelas&kelas=' . urlencode($namaKelasDipilih);
    ?>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div>
        <h1 class="h3 fw-bold text-tosca-dark mb-1">Nilai Per Mapel &mdash; <?= $escape($namaSiswaDipilih); ?></h1>
        <p class="text-muted small mb-0">
          NIS: <strong><?= $escape($nisDipilih); ?></strong>
          &middot; ID Kelas: <strong><?= $escape($idKelasDipilih); ?></strong>
          &middot; Kelas: <strong><?= $escape($namaKelasDipilih); ?></strong>
        </p>
      </div>
      <a href="<?= $escape($linkKembaliKelas); ?>" class="btn btn-light btn-sm border rounded-3">
        &larr; Kembali ke Data Siswa <?= $escape($namaKelasDipilih); ?>
      </a>
    </div>

    <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
      <div class="card-header bg-tosca-gradient text-white py-3 px-4">
        <h2 class="h6 fw-bold mb-0">Daftar Nilai Semua Mata Pelajaran</h2>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th class="ps-4" style="width: 60px;">No</th>
                <th>ID Nilai</th>
                <th>ID Kelas</th>
                <th>Mata Pelajaran</th>
                <th class="text-center">Nilai Tugas</th>
                <th class="text-center">Nilai UTS</th>
                <th class="text-center">Nilai UAS</th>
                <th class="text-center">Nilai Akhir</th>
                <th class="text-center">Predikat</th>
                <th class="pe-4 text-center">Status KKM</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($daftarNilaiSiswa === []): ?>
                <tr>
                  <td colspan="10" class="text-center text-muted py-4">
                    Belum ada nilai mata pelajaran yang tercatat untuk siswa ini.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($daftarNilaiSiswa as $idx => $nRow): ?>
                  <?php
                  $rawIdNilai = trim((string) ($nRow['id'] ?? ''));
                  $nisAngka = preg_match('/(\d+)$/', $nisDipilih, $mNis)
                      ? str_pad($mNis[1], 3, '0', STR_PAD_LEFT)
                      : '000';
                  $idNilaiTampil = ($rawIdNilai !== '' && preg_match('/^N/i', $rawIdNilai))
                      ? strtoupper($rawIdNilai)
                      : ('N' . $nisAngka . '-' . str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT));

                  $rawMapel = trim((string) ($nRow['mata_pelajaran_id'] ?? ($nRow['mapel_id'] ?? '')));
                  $namaMapelTampil = $mapelByKey[strtoupper($rawMapel)] ?? ($rawMapel !== '' ? $rawMapel : '-');
                  ?>
                  <tr>
                    <td class="ps-4"><?= $idx + 1; ?></td>
                    <td><?= $escape($idNilaiTampil); ?></td>
                    <td><?= $escape($idKelasDipilih); ?></td>
                    <td class="fw-semibold text-tosca-dark"><?= $escape($namaMapelTampil); ?></td>
                    <td class="text-center"><?= $escape((string) ($nRow['nilai_tugas'] ?? '-')); ?></td>
                    <td class="text-center"><?= $escape((string) ($nRow['nilai_uts'] ?? '-')); ?></td>
                    <td class="text-center"><?= $escape((string) ($nRow['nilai_uas'] ?? '-')); ?></td>
                    <td class="text-center fw-bold"><?= $escape((string) ($nRow['nilai_akhir'] ?? '-')); ?></td>
                    <td class="text-center"><?= $escape((string) ($nRow['predikat'] ?? '-')); ?></td>
                    <td class="pe-4 text-center">
                      <?php $stKkm = (string) ($nRow['status_kkm'] ?? '-'); ?>
                      <span class="badge <?= strcasecmp($stKkm, 'Tercapai') === 0 ? 'bg-success' : 'bg-secondary'; ?>">
                        <?= $escape($stKkm); ?>
                      </span>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </section>
  <?php endif; ?>
</div>