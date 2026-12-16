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

$halamanInput = isset($_GET['halaman']) && is_string($_GET['halaman']) ? trim($_GET['halaman']) : '';
$halaman      = $halamanInput !== '' ? $halamanInput : 'beranda';

$fileBeranda = __DIR__ . '/frontend/halaman/beranda.php';
$fileAcc     = __DIR__ . '/frontend/halaman/admin/persetujuan/persetujuan_akun.php';

$flash = function_exists('ambilFlashPesan') ? ambilFlashPesan() : null;

$escape = static function (string $teks): string {
    return function_exists('escapeHtml') ? escapeHtml($teks) : htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
};

$jumlahMenungguAcc = 0;
if ($pdo instanceof PDO && $roleAktif === 'admin') {
    $stmtHitung = $pdo->query("SELECT COUNT(*) FROM users WHERE status_akun = 'menunggu'");
    if ($stmtHitung) {
        $jumlahMenungguAcc = (int) $stmtHitung->fetchColumn();
    }
}

$labelBeranda = $roleAktif === 'admin' ? 'Pengelolaan Admin' : 'Beranda';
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
<body class="akademika-body min-vh-100 d-flex flex-column">

  <nav class="navbar navbar-expand-md bg-tosca-gradient navbar-dark shadow-sm">
    <div class="container">
      <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php?halaman=beranda">
        <i class="bi bi-mortarboard-fill"></i>
        <span>AKADEMIKA</span>
      </a>

      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navAkademika" aria-controls="navAkademika" aria-expanded="false" aria-label="Toggle navigasi">
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse" id="navAkademika">
        <ul class="navbar-nav me-auto mb-2 mb-md-0">
          <li class="nav-item">
            <a class="nav-link <?= $halaman === 'beranda' ? 'active fw-semibold' : ''; ?>" href="index.php?halaman=beranda">
              <i class="bi bi-grid-1x2 me-1"></i><?= $escape($labelBeranda); ?>
            </a>
          </li>

          <?php if ($roleAktif === 'admin'): ?>
            <li class="nav-item">
              <a class="nav-link <?= $halaman === 'persetujuan_akun' ? 'active fw-semibold' : ''; ?>" href="index.php?halaman=persetujuan_akun">
                <i class="bi bi-person-check me-1"></i>Persetujuan Akun (ACC)
                <?php if ($jumlahMenungguAcc > 0): ?>
                  <span class="badge rounded-pill text-bg-warning text-dark ms-1"><?= $jumlahMenungguAcc; ?></span>
                <?php endif; ?>
              </a>
            </li>
          <?php endif; ?>
        </ul>

        <div class="d-flex align-items-center gap-3 text-white small">
          <div class="text-end lh-sm">
            <div class="fw-semibold"><?= $escape($namaLengkap); ?></div>
            <div class="opacity-75">Peran: <?= $escape($roleAktif); ?></div>
          </div>
          <a href="backend/pengolahan/autentikasi/logout.php" class="btn btn-sm btn-light fw-semibold">
            <i class="bi bi-box-arrow-right me-1"></i>Keluar
          </a>
        </div>
      </div>
    </div>
  </nav>

  <main class="container py-4 flex-grow-1">
    <?php if ($flash !== null): ?>
      <div class="alert alert-<?= $escape((string) $flash['tipe']); ?> alert-dismissible fade show rounded-3 shadow-sm ak-reveal" role="alert">
        <i class="bi bi-info-circle-fill me-2"></i>
        <?= $escape((string) $flash['pesan']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
      </div>
    <?php endif; ?>

    <?php if ($halaman === 'persetujuan_akun'): ?>
      <?php if ($roleAktif === 'admin' && is_file($fileAcc)): ?>
        <?php require_once $fileAcc; ?>
      <?php else: ?>
        <div class="card akademika-card ak-reveal">
          <div class="card-body p-4">
            <div class="alert alert-danger mb-0 rounded-3" role="alert">
              <i class="bi bi-shield-lock-fill me-2"></i>
              Halaman persetujuan akun hanya dapat diakses oleh Admin.
            </div>
          </div>
        </div>
      <?php endif; ?>
    <?php else: ?>
      <?php if (is_file($fileBeranda)): ?>
        <?php require_once $fileBeranda; ?>
      <?php else: ?>
        <div class="card akademika-card akademika-card-hover ak-reveal">
          <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
              <div>
                <h1 class="h4 fw-bold text-tosca-dark mb-1">Selamat Datang, <?= $escape($namaLengkap); ?></h1>
                <p class="text-muted small mb-0">Menu Pengelolaan Admin &amp; Sistem Informasi Akademik</p>
              </div>
              <span class="badge rounded-pill text-bg-light border text-tosca-primary px-3 py-2">
                Peran Aktif: <?= $escape($roleAktif); ?>
              </span>
            </div>

            <?php if ($roleAktif === 'admin'): ?>
              <div class="p-3 rounded-3 bg-light border d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                  <div class="fw-semibold text-tosca-dark">Antrean Persetujuan Akun (ACC)</div>
                  <div class="small text-muted">
                    Terdapat <strong><?= $jumlahMenungguAcc; ?></strong> akun pendaftar baru berstatus menunggu.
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
      <?php endif; ?>
    <?php endif; ?>
  </main>

  <footer class="py-3 text-center text-muted small border-top bg-white">
    <div class="container">
      AKADEMIKA &copy; <?= date('Y'); ?>
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="frontend/aset/js/animasi.js" defer></script>
</body>
</html>