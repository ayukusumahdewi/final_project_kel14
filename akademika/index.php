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
$ruteAdmin   = [
    'persetujuan_akun' => __DIR__ . '/frontend/halaman/admin/persetujuan/persetujuan_akun.php',
    'kelola_guru'      => __DIR__ . '/frontend/halaman/admin/guru/kelola_guru.php',
    'kelola_siswa'     => __DIR__ . '/frontend/halaman/admin/siswa/kelola_siswa.php',
];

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

$daftarMenuDashboard = [
    [
        'halaman'   => 'beranda',
        'label'     => $labelBeranda,
        'deskripsi' => $roleAktif === 'admin'
            ? 'Ringkasan pengelolaan sistem akademik dan antrean persetujuan akun.'
            : 'Ringkasan akun dan informasi utama sistem akademik.',
        'ikon'      => 'bi-grid-1x2',
        'url'       => 'index.php?halaman=beranda',
        'badge'     => null,
    ],
];

if ($roleAktif === 'admin') {
    $daftarMenuDashboard[] = [
        'halaman'   => 'persetujuan_akun',
        'label'     => 'Persetujuan Akun (ACC)',
        'deskripsi' => 'Tinjau, setujui (ACC), atau tolak akun pendaftar baru.',
        'ikon'      => 'bi-person-check',
        'url'       => 'index.php?halaman=persetujuan_akun',
        'badge'     => $jumlahMenungguAcc > 0 ? (string) $jumlahMenungguAcc : null,
    ];
    $daftarMenuDashboard[] = [
        'halaman'   => 'kelola_guru',
        'label'     => 'Pengelolaan Guru',
        'deskripsi' => 'Lihat dan kelola data guru serta hak akses pengajaran.',
        'ikon'      => 'bi-person-badge',
        'url'       => 'index.php?halaman=kelola_guru',
        'badge'     => null,
    ];
    $daftarMenuDashboard[] = [
        'halaman'   => 'kelola_siswa',
        'label'     => 'Pengelolaan Siswa',
        'deskripsi' => 'Lihat dan kelola data siswa serta informasi akademik.',
        'ikon'      => 'bi-mortarboard',
        'url'       => 'index.php?halaman=kelola_siswa',
        'badge'     => null,
    ];
}

$ruteKhususAdmin = array_keys($ruteAdmin);
$isRuteAdmin     = in_array($halaman, $ruteKhususAdmin, true);
$fileRuteAdmin   = $ruteAdmin[$halaman] ?? null;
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
          <?php foreach ($daftarMenuDashboard as $menu): ?>
            <li class="nav-item">
              <a class="nav-link <?= $halaman === $menu['halaman'] ? 'active fw-semibold' : ''; ?>" href="<?= $escape($menu['url']); ?>">
                <i class="bi <?= $escape($menu['ikon']); ?> me-1"></i><?= $escape($menu['label']); ?>
                <?php if ($menu['badge'] !== null): ?>
                  <span class="badge rounded-pill text-bg-warning text-dark ms-1"><?= $escape($menu['badge']); ?></span>
                <?php endif; ?>
              </a>
            </li>
          <?php endforeach; ?>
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

    <?php if ($isRuteAdmin): ?>
      <?php if ($roleAktif !== 'admin'): ?>
        <div class="card akademika-card ak-reveal">
          <div class="card-body p-4">
            <div class="alert alert-danger mb-0 rounded-3" role="alert">
              <i class="bi bi-shield-lock-fill me-2"></i>
              Halaman ini hanya dapat diakses oleh Admin.
            </div>
          </div>
        </div>
      <?php elseif (is_string($fileRuteAdmin) && is_file($fileRuteAdmin)): ?>
        <?php require_once $fileRuteAdmin; ?>
      <?php else: ?>
        <?php
        $judulFallback = $halaman === 'kelola_guru'
            ? 'Pengelolaan Guru'
            : ($halaman === 'kelola_siswa' ? 'Pengelolaan Siswa' : 'Persetujuan Akun (ACC)');
        ?>
        <div class="card akademika-card ak-reveal">
          <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
              <div>
                <h1 class="h4 fw-bold text-tosca-dark mb-1"><?= $escape($judulFallback); ?></h1>
                <p class="text-muted small mb-0">Modul pengelolaan admin AKADEMIKA</p>
              </div>
              <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Pengelolaan Admin
              </a>
            </div>
            <div class="alert alert-info mb-0 rounded-3" role="alert">
              <i class="bi bi-info-circle me-2"></i>
              File halaman <code><?= $escape((string) $fileRuteAdmin); ?></code> belum tersedia. Buat file tersebut untuk menampilkan fitur lengkap <strong><?= $escape($judulFallback); ?></strong>.
            </div>
          </div>
        </div>
      <?php endif; ?>
    <?php elseif ($halaman === 'beranda' && is_file($fileBeranda)): ?>
      <?php require_once $fileBeranda; ?>
    <?php else: ?>
      <div class="card akademika-card ak-reveal">
        <div class="card-body p-4">
          <div class="alert alert-warning mb-0 rounded-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            Halaman tidak ditemukan.
          </div>
        </div>
      </div>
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