<?php

declare(strict_types=1);

$roleAktif   = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? 'user'))));
$namaLengkap = (string) ($namaLengkap ?? ($_SESSION['nama_lengkap'] ?? ($_SESSION['username'] ?? 'Pengguna')));

$escape = static function (string $teks): string {
    return function_exists('escapeHtml') ? escapeHtml($teks) : htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
};

$pdoKoneksi = (isset($pdo) && $pdo instanceof PDO) ? $pdo : null;

$adaTabel = static function (?PDO $dbConn, string $tabel): bool {
    if (!($dbConn instanceof PDO) || !preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
        return false;
    }
    try {
        $stmt = $dbConn->query("SHOW TABLES LIKE " . $dbConn->quote($tabel));
        return (bool) ($stmt && $stmt->fetchColumn());
    } catch (Throwable $e) {
        return false;
    }
};

$ambilKolom = static function (?PDO $dbConn, string $tabel): array {
    if (!($dbConn instanceof PDO) || !preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
        return [];
    }
    try {
        $kolom = [];
        $stmt  = $dbConn->query("SHOW COLUMNS FROM `{$tabel}`");
        if ($stmt) {
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                if (!empty($row['Field'])) {
                    $kolom[] = (string) $row['Field'];
                }
            }
        }
        return $kolom;
    } catch (Throwable $e) {
        return [];
    }
};

$hitungBarisAman = static function (?PDO $dbConn, array $kandidatTabel, string $whereSql = '') use ($adaTabel): ?int {
    if (!($dbConn instanceof PDO)) {
        return null;
    }
    foreach ($kandidatTabel as $tabel) {
        if ($adaTabel($dbConn, $tabel)) {
            try {
                $sql  = "SELECT COUNT(*) FROM `{$tabel}`" . ($whereSql !== '' ? " WHERE {$whereSql}" : '');
                $stmt = $dbConn->query($sql);
                if ($stmt) {
                    return (int) $stmt->fetchColumn();
                }
            } catch (Throwable $e) {
                // Coba kandidat berikutnya
            }
        }
    }
    return null;
};

// Hitung antrean persetujuan akun (status_akun = 'menunggu') atau reset password bila ada
$jmlAntreanAcc = 0;
if ($pdoKoneksi instanceof PDO && $adaTabel($pdoKoneksi, 'users')) {
    $kolomUsers = $ambilKolom($pdoKoneksi, 'users');
    if (in_array('status_akun', $kolomUsers, true)) {
        $val = $hitungBarisAman($pdoKoneksi, ['users'], "status_akun = 'menunggu'");
        if ($val !== null) {
            $jmlAntreanAcc += $val;
        }
    }
}

$jmlResetMenunggu = null;
if ($pdoKoneksi instanceof PDO && $adaTabel($pdoKoneksi, 'permintaan_reset_password')) {
    $kolomReset = $ambilKolom($pdoKoneksi, 'permintaan_reset_password');
    if (in_array('status_verifikasi', $kolomReset, true)) {
        $jmlResetMenunggu = $hitungBarisAman($pdoKoneksi, ['permintaan_reset_password'], "status_verifikasi = 'menunggu'") ?? 0;
    }
}

$jmlTotalUsers = $hitungBarisAman($pdoKoneksi, ['users']);
$jmlSiswa      = $hitungBarisAman($pdoKoneksi, ['siswa', 'data_siswa', 'students']);
$jmlGuru       = $hitungBarisAman($pdoKoneksi, ['guru', 'data_guru', 'teachers']);
$jmlWaliMurid  = $hitungBarisAman($pdoKoneksi, ['wali_murid', 'data_wali_murid', 'orang_tua']);
$jmlKelas      = $hitungBarisAman($pdoKoneksi, ['kelas', 'data_kelas', 'rombel']);
$jmlMapel      = $hitungBarisAman($pdoKoneksi, ['mata_pelajaran', 'mapel', 'subjects']);
$jmlPenugasan  = $hitungBarisAman($pdoKoneksi, ['penugasan_guru', 'penugasan', 'pengajaran', 'guru_kelas']);
$jmlNilai      = $hitungBarisAman($pdoKoneksi, ['nilai', 'nilai_siswa', 'laporan_akademik', 'rapor']);

$formatJumlah = static function (?int $angka, string $kosongLabel = 'Belum ada tabel'): string {
    if ($angka === null) {
        return $kosongLabel;
    }
    return number_format($angka, 0, ',', '.');
};

$kartuStatistik = [
    [
        'judul'     => 'Antrean Persetujuan (ACC)',
        'nilai'     => $formatJumlah($jmlAntreanAcc, '0'),
        'satuan'    => 'akun menunggu',
        'ikon'      => 'bi-person-check',
        'aksen'     => 'text-warning',
        'url'       => 'index.php?halaman=persetujuan_akun',
        'teks_link' => 'Kelola Persetujuan',
    ],
    [
        'judul'     => 'Total Akun Pengguna',
        'nilai'     => $formatJumlah($jmlTotalUsers),
        'satuan'    => 'akun terdaftar',
        'ikon'      => 'bi-person-lines-fill',
        'aksen'     => 'text-tosca-primary',
        'url'       => 'index.php?halaman=persetujuan_akun',
        'teks_link' => 'Lihat Akun',
    ],
    [
        'judul'     => 'Data Siswa',
        'nilai'     => $formatJumlah($jmlSiswa),
        'satuan'    => 'siswa tercatat',
        'ikon'      => 'bi-people',
        'aksen'     => 'text-tosca-primary',
        'url'       => 'index.php?halaman=siswa',
        'teks_link' => 'Buka Data Siswa',
    ],
    [
        'judul'     => 'Data Guru',
        'nilai'     => $formatJumlah($jmlGuru),
        'satuan'    => 'guru tercatat',
        'ikon'      => 'bi-person-badge',
        'aksen'     => 'text-tosca-primary',
        'url'       => 'index.php?halaman=guru',
        'teks_link' => 'Buka Data Guru',
    ],
    [
        'judul'     => 'Data Wali Murid',
        'nilai'     => $formatJumlah($jmlWaliMurid),
        'satuan'    => 'wali murid',
        'ikon'      => 'bi-person-hearts',
        'aksen'     => 'text-tosca-primary',
        'url'       => 'index.php?halaman=wali_murid',
        'teks_link' => 'Buka Wali Murid',
    ],
    [
        'judul'     => 'Data Kelas',
        'nilai'     => $formatJumlah($jmlKelas),
        'satuan'    => 'kelas / rombel',
        'ikon'      => 'bi-building',
        'aksen'     => 'text-tosca-primary',
        'url'       => 'index.php?halaman=kelas',
        'teks_link' => 'Buka Data Kelas',
    ],
    [
        'judul'     => 'Mata Pelajaran',
        'nilai'     => $formatJumlah($jmlMapel),
        'satuan'    => 'mapel aktif',
        'ikon'      => 'bi-journal-bookmark',
        'aksen'     => 'text-tosca-primary',
        'url'       => 'index.php?halaman=mata_pelajaran',
        'teks_link' => 'Buka Mapel',
    ],
    [
        'judul'     => 'Penugasan & Nilai',
        'nilai'     => $formatJumlah($jmlNilai ?? $jmlPenugasan, '0'),
        'satuan'    => $jmlNilai !== null ? 'catatan nilai' : 'penugasan aktif',
        'ikon'      => 'bi-file-earmark-bar-graph',
        'aksen'     => 'text-tosca-primary',
        'url'       => 'index.php?halaman=laporan',
        'teks_link' => 'Buka Laporan',
    ],
];
?>

<div class="card akademika-card ak-reveal mb-4">
  <div class="card-body p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div>
        <h1 class="h4 fw-bold text-tosca-dark mb-1">Selamat Datang, <?= $escape($namaLengkap); ?></h1>
        <p class="text-muted small mb-0">Ringkasan informasi sistem berdasarkan data yang tersimpan di AKADEMIKA</p>
      </div>
      <span class="badge rounded-pill text-bg-light border text-tosca-primary px-3 py-2">
        Peran Aktif: <?= $escape($roleAktif); ?>
      </span>
    </div>

    <?php if ($roleAktif === 'admin'): ?>
      <div class="p-3 rounded-3 bg-light border d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <div class="fw-semibold text-tosca-dark">Status Antrean Sistem</div>
          <div class="small text-muted">
            Terdapat <strong><?= (int) $jmlAntreanAcc; ?></strong> akun berstatus menunggu persetujuan<?php if ($jmlResetMenunggu !== null): ?> dan <strong><?= (int) $jmlResetMenunggu; ?></strong> pengajuan lupa password menunggu verifikasi<?php endif; ?>.
          </div>
        </div>
        <a href="index.php?halaman=persetujuan_akun" class="btn btn-tosca btn-sm px-3 py-2 fw-semibold">
          <i class="bi bi-person-check me-1"></i>Buka Halaman ACC
        </a>
      </div>
    <?php else: ?>
      <p class="text-muted mb-0">
        Akun Anda telah aktif dan siap digunakan sesuai peran <strong><?= $escape($roleAktif); ?></strong>.
      </p>
    <?php endif; ?>
  </div>
</div>

<div class="card akademika-card ak-reveal">
  <div class="card-body p-4">
    <div class="mb-3 pb-2 border-bottom">
      <h2 class="h5 fw-bold text-tosca-dark mb-0">Sekumpulan Informasi Data Sistem</h2>
      <small class="text-muted">Angka diambil otomatis dari data sistem yang tersedia</small>
    </div>

    <div class="row g-3">
      <?php foreach ($kartuStatistik as $kartu): ?>
        <div class="col-12 col-sm-6 col-xl-3">
          <div class="p-3 rounded-3 border bg-white akademika-card-hover h-100 d-flex flex-column justify-content-between">
            <div>
              <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="small fw-semibold text-muted"><?= $escape($kartu['judul']); ?></span>
                <i class="bi <?= $escape($kartu['ikon']); ?> fs-5 <?= $escape($kartu['aksen']); ?>"></i>
              </div>
              <div class="fs-4 fw-bold text-tosca-dark lh-sm"><?= $escape($kartu['nilai']); ?></div>
              <div class="small text-muted mb-3"><?= $escape($kartu['satuan']); ?></div>
            </div>

            <a href="<?= $escape($kartu['url']); ?>" class="small fw-semibold text-tosca-primary text-decoration-none">
              <?= $escape($kartu['teks_link']); ?> <i class="bi bi-arrow-right-short"></i>
            </a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>