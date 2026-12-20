<?php

declare(strict_types=1);

require_once __DIR__ . '/backend/pengolahan/bantuan/token_keamanan.php';
require_once __DIR__ . '/backend/pengolahan/bantuan/functions.php';
require_once __DIR__ . '/backend/pengolahan/konfigurasi/Database.php';
require_once __DIR__ . '/backend/pengolahan/perantara/PerantaraAutentikasi.php';

mulaiSessionAman();

if (method_exists('PerantaraAutentikasi', 'wajibLogin')) {
    PerantaraAutentikasi::wajibLogin('login.php');
} elseif (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$db  = null;
$pdo = null;
if (class_exists('Database')) {
    $db = new Database();
    if (method_exists($db, 'getKoneksi')) {
        $conn = $db->getKoneksi();
        if ($conn instanceof PDO) {
            $pdo = $conn;
        }
    }
}

$roleAktif   = strtolower((string) ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? 'user')));
$namaLengkap = (string) ($_SESSION['nama_lengkap'] ?? ($_SESSION['username'] ?? 'Pengguna'));
$daftarRole  = is_array($_SESSION['daftar_role'] ?? null) ? $_SESSION['daftar_role'] : [$roleAktif];

$halamanInput = isset($_GET['halaman']) && is_string($_GET['halaman']) ? trim($_GET['halaman']) : '';
$halaman      = $halamanInput !== '' ? $halamanInput : 'beranda';

$escape = static function (string $teks): string {
    return function_exists('escapeHtml') ? escapeHtml($teks) : htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
};

$teksSambutanNavbar = $roleAktif === 'admin'
    ? '👋 Selamat datang Admin !'
    : '👋 Selamat datang !';

$jumlahMenungguAcc = 0;
if ($pdo instanceof PDO && $roleAktif === 'admin') {
    try {
        $cekReset = $pdo->query("SHOW TABLES LIKE 'permintaan_reset_password'");
        if ($cekReset && $cekReset->fetchColumn()) {
            $stmtHitung = $pdo->query("SELECT COUNT(*) FROM permintaan_reset_password WHERE status_verifikasi = 'menunggu'");
            if ($stmtHitung) {
                $jumlahMenungguAcc = (int) $stmtHitung->fetchColumn();
            }
        } else {
            $cekUsers = $pdo->query("SHOW COLUMNS FROM `users` LIKE 'status_akun'");
            if ($cekUsers && $cekUsers->fetchColumn()) {
                $stmtHitung = $pdo->query("SELECT COUNT(*) FROM users WHERE status_akun = 'menunggu'");
                if ($stmtHitung) {
                    $jumlahMenungguAcc = (int) $stmtHitung->fetchColumn();
                }
            }
        }
    } catch (Throwable $e) {
        $jumlahMenungguAcc = 0;
    }
}

$menuAdmin = [
    ['halaman' => 'beranda',          'label' => 'Beranda',                     'ikon' => 'bi-house-door'],
    ['halaman' => 'persetujuan_akun', 'label' => 'Persetujuan Password (ACC)',  'ikon' => 'bi-person-check', 'badge' => $jumlahMenungguAcc],
    ['halaman' => 'akun_pengguna',    'label' => 'Buat Akun NIP / NIS',         'ikon' => 'bi-person-plus'],
    ['halaman' => 'siswa',            'label' => 'Data Siswa',                  'ikon' => 'bi-people'],
    ['halaman' => 'guru',             'label' => 'Data Guru',                   'ikon' => 'bi-person-badge'],
    ['halaman' => 'wali_murid',       'label' => 'Data Wali Murid',             'ikon' => 'bi-person-hearts'],
    ['halaman' => 'kelas',            'label' => 'Data Wali Kelas',             'ikon' => 'bi-building'],
    ['halaman' => 'mata_pelajaran',   'label' => 'Mata Pelajaran',              'ikon' => 'bi-journal-bookmark'],
    ['halaman' => 'bobot_kkm',        'label' => 'Bobot, KKM & Predikat',       'ikon' => 'bi-sliders'],
];

$ruteAdmin = [
    'beranda'          => __DIR__ . '/frontend/halaman/beranda.php',
    'persetujuan_akun' => __DIR__ . '/frontend/halaman/admin/persetujuan/persetujuan_akun.php',
    'akun_pengguna'    => __DIR__ . '/frontend/halaman/admin/akun_pengguna/index.php',
    'akun_guru'        => __DIR__ . '/frontend/halaman/admin/akun_pengguna/akun_guru.php',
    'akun_wali_murid'  => __DIR__ . '/frontend/halaman/admin/akun_pengguna/akun_wali_murid.php',
    'siswa'            => __DIR__ . '/frontend/halaman/admin/siswa/index.php',
    'siswa_kelas'      => __DIR__ . '/frontend/halaman/admin/siswa/per_kelas.php',
    'guru'             => __DIR__ . '/frontend/halaman/admin/guru/index.php',
    'guru_kelas'       => __DIR__ . '/frontend/halaman/admin/guru/per_kelas.php',
    'wali_murid'       => __DIR__ . '/frontend/halaman/admin/wali_murid/index.php',
    'wali_murid_kelas' => __DIR__ . '/frontend/halaman/admin/wali_murid/per_kelas.php',
    'kelas'            => __DIR__ . '/frontend/halaman/admin/kelas/index.php',
    'mata_pelajaran'   => __DIR__ . '/frontend/halaman/admin/mata_pelajaran/index.php',
    'bobot_kkm'        => __DIR__ . '/frontend/halaman/admin/bobot_kkm/index.php',
    'ganti_password'   => __DIR__ . '/frontend/halaman/ganti_password.php',
];

$ruteUmum = [
    'beranda'        => __DIR__ . '/frontend/halaman/beranda.php',
    'ganti_password' => __DIR__ . '/frontend/halaman/ganti_password.php',
];

$flash = function_exists('ambilFlashPesan') ? ambilFlashPesan() : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard - AKADEMIKA</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="frontend/aset/css/akademika.css" rel="stylesheet">
</head>
<body class="akademika-body min-vh-100 d-flex">

  <?php if ($roleAktif === 'admin'): ?>
    <aside class="akademika-sidebar d-none d-lg-flex flex-column p-3" style="width: 260px; min-height: 100vh;">
      <a href="index.php?halaman=beranda" class="d-flex align-items-center gap-2 text-white text-decoration-none fw-bold fs-5 px-2 py-2 mb-3">
        <i class="bi bi-mortarboard-fill"></i>
        <span>AKADEMIKA</span>
      </a>

      <ul class="nav nav-pills flex-column gap-1">
        <?php foreach ($menuAdmin as $item): ?>
          <?php $aktif = $halaman === $item['halaman']; ?>
          <li class="nav-item">
            <a class="nav-link d-flex align-items-center justify-content-between <?= $aktif ? 'active fw-semibold' : ''; ?>" href="index.php?halaman=<?= $escape($item['halaman']); ?>">
              <span>
                <i class="bi <?= $escape($item['ikon']); ?> me-2"></i>
                <?= $escape($item['label']); ?>
              </span>
              <?php if (!empty($item['badge']) && (int) $item['badge'] > 0): ?>
                <span class="badge rounded-pill text-bg-warning text-dark"><?= (int) $item['badge']; ?></span>
              <?php endif; ?>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </aside>

    <div class="offcanvas offcanvas-start akademika-sidebar d-lg-none" tabindex="-1" id="sidebarOffcanvas" aria-labelledby="sidebarOffcanvasLabel">
      <div class="offcanvas-header">
        <h5 class="offcanvas-title fw-bold" id="sidebarOffcanvasLabel">
          <i class="bi bi-mortarboard-fill me-2"></i>AKADEMIKA
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
      </div>
      <div class="offcanvas-body p-3">
        <ul class="nav nav-pills flex-column gap-1">
          <?php foreach ($menuAdmin as $item): ?>
            <?php $aktif = $halaman === $item['halaman']; ?>
            <li class="nav-item">
              <a class="nav-link d-flex align-items-center justify-content-between <?= $aktif ? 'active fw-semibold' : ''; ?>" href="index.php?halaman=<?= $escape($item['halaman']); ?>">
                <span>
                  <i class="bi <?= $escape($item['ikon']); ?> me-2"></i>
                  <?= $escape($item['label']); ?>
                </span>
                <?php if (!empty($item['badge']) && (int) $item['badge'] > 0): ?>
                  <span class="badge rounded-pill text-bg-warning text-dark"><?= (int) $item['badge']; ?></span>
                <?php endif; ?>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  <?php endif; ?>

  <div class="flex-grow-1 d-flex flex-column min-w-0">
    <nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top px-3 px-lg-4 py-2 shadow-sm">
      <div class="container-fluid px-0 d-flex align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2 gap-lg-3">
          <?php if ($roleAktif === 'admin'): ?>
            <button class="btn btn-outline-tosca d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas" aria-controls="sidebarOffcanvas" aria-label="Buka Menu">
              <i class="bi bi-list fs-5"></i>
            </button>
          <?php endif; ?>
          <a href="index.php?halaman=beranda" class="fw-bold text-tosca-dark text-decoration-none <?= $roleAktif === 'admin' ? 'd-lg-none' : ''; ?>">
            AKADEMIKA
          </a>
          <div class="bg-light border rounded-3 px-3 py-1.5 fw-semibold text-tosca-dark fs-6 mb-0" style="white-space: nowrap;">
            <?= $escape($teksSambutanNavbar); ?>
          </div>
        </div>

        <div class="d-flex align-items-center gap-2 gap-md-3 ms-auto">
          <span class="badge rounded-pill bg-tosca-gradient px-3 py-2">
            <i class="bi bi-shield-check me-1"></i> Role: <?= $escape($roleAktif); ?>
          </span>

          <?php if (count($daftarRole) > 1 && function_exists('inputTokenKeamanan')): ?>
            <form action="backend/pengolahan/autentikasi/ganti_peran.php" method="POST" class="d-flex align-items-center m-0">
              <?= inputTokenKeamanan(); ?>
              <select name="role_tujuan" class="form-select form-select-sm" aria-label="Ganti Peran Aktif" onchange="this.form.submit()">
                <?php foreach ($daftarRole as $peran): ?>
                  <?php $peranStr = (string) $peran; ?>
                  <option value="<?= $escape($peranStr); ?>" <?= $peranStr === $roleAktif ? 'selected' : ''; ?>>
                    Ganti: <?= $escape($peranStr); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </form>
          <?php endif; ?>

          <div class="dropdown">
            <button class="btn btn-light border dropdown-toggle d-flex align-items-center gap-2 rounded-pill px-3" type="button" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="bi bi-person-circle text-tosca-primary fs-5"></i>
              <span class="d-none d-sm-inline fw-medium text-truncate" style="max-width: 150px;">
                <?= $escape($namaLengkap); ?>
              </span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 mt-2">
              <li class="px-3 py-2 border-bottom">
                <div class="fw-semibold small text-tosca-dark"><?= $escape($namaLengkap); ?></div>
                <div class="text-muted" style="font-size: 0.75rem;">Aktif: <?= $escape($roleAktif); ?></div>
              </li>
              <li>
                <a class="dropdown-item py-2" href="index.php?halaman=ganti_password">
                  <i class="bi bi-shield-lock me-2 text-tosca-primary"></i> Ganti Password
                </a>
              </li>
              <li>
                <a class="dropdown-item py-2 text-danger" href="backend/pengolahan/autentikasi/logout.php">
                  <i class="bi bi-box-arrow-right me-2"></i> Keluar
                </a>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </nav>

    <main class="container-fluid py-4 px-3 px-lg-4 flex-grow-1">
      <?php if ($flash !== null): ?>
        <div class="alert alert-<?= $escape((string) $flash['tipe']); ?> alert-dismissible fade show rounded-3 shadow-sm ak-reveal" role="alert">
          <i class="bi bi-info-circle-fill me-2"></i>
          <?= $escape((string) $flash['pesan']); ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      <?php endif; ?>

      <?php if ($roleAktif === 'admin'): ?>
        <?php $targetAdmin = $ruteAdmin[$halaman] ?? null; ?>
        <?php if (is_string($targetAdmin) && is_file($targetAdmin)): ?>
          <?php
          try {
              require_once $targetAdmin;
          } catch (Throwable $e) {
              ?>
              <div class="card akademika-card ak-reveal">
                <div class="card-body p-4">
                  <div class="alert alert-danger mb-0 rounded-3" role="alert">
                    <i class="bi bi-exclamation-octagon-fill me-2"></i>
                    Kendala memuat modul <strong><?= $escape($halaman); ?></strong>: <?= $escape($e->getMessage()); ?>
                  </div>
                </div>
              </div>
              <?php
          }
          ?>
        <?php else: ?>
          <div class="card akademika-card ak-reveal">
            <div class="card-body p-4">
              <div class="alert alert-warning mb-3 rounded-3" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                Halaman <strong><?= $escape($halaman); ?></strong> belum tersedia atau filenya belum dibuat.
              </div>
              <a href="index.php?halaman=beranda" class="btn btn-tosca btn-sm fw-semibold">
                <i class="bi bi-house-door me-1"></i>Kembali ke Beranda
              </a>
            </div>
          </div>
        <?php endif; ?>
      <?php else: ?>
        <?php $targetUmum = $ruteUmum[$halaman] ?? null; ?>
        <?php if (is_string($targetUmum) && is_file($targetUmum)): ?>
          <?php
          try {
              require_once $targetUmum;
          } catch (Throwable $e) {
              ?>
              <div class="card akademika-card ak-reveal">
                <div class="card-body p-4">
                  <div class="alert alert-danger mb-0 rounded-3" role="alert">
                    <i class="bi bi-exclamation-octagon-fill me-2"></i>
                    Kendala memuat halaman <strong><?= $escape($halaman); ?></strong>: <?= $escape($e->getMessage()); ?>
                  </div>
                </div>
              </div>
              <?php
          }
          ?>
        <?php else: ?>
          <div class="card akademika-card akademika-card-hover ak-reveal">
            <div class="card-body p-4">
              <h1 class="h4 fw-bold text-tosca-dark mb-1">Selamat Datang, <?= $escape($namaLengkap); ?></h1>
              <p class="text-muted small mb-0">Sistem Informasi Pengelolaan Nilai Akademik Siswa</p>
            </div>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </main>

    <footer class="py-3 text-center text-muted small border-top bg-white">
      <div class="container-fluid">
        AKADEMIKA &copy; <?= date('Y'); ?>
      </div>
    </footer>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="frontend/aset/js/animasi.js" defer></script>
</body>
</html>