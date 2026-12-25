<?php

declare(strict_types=1);

$muatFile = static function (array $kandidat): void {
    foreach ($kandidat as $path) {
        if (is_file($path)) {
            require_once $path;
            return;
        }
    }
};

$muatFile([
    __DIR__ . '/backend/bantuan/token_keamanan.php',
    __DIR__ . '/backend/bantuan/token.php',
    __DIR__ . '/backend/bantuan/keamanan.php',
    __DIR__ . '/backend/bantuan/csrf.php',
]);

$muatFile([
    __DIR__ . '/backend/bantuan/functions.php',
    __DIR__ . '/backend/bantuan/fungsi.php',
]);

$muatFile([
    __DIR__ . '/backend/pengolahan/konfigurasi/Database.php',
    __DIR__ . '/backend/konfigurasi/database.php',
]);

$muatFile([
    __DIR__ . '/backend/perantara/PerantaraAutentikasi.php',
    __DIR__ . '/backend/perantara/perantara_autentikasi.php',
]);

if (function_exists('mulaiSessionAman')) {
    mulaiSessionAman();
} elseif (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (class_exists('PerantaraAutentikasi') && method_exists('PerantaraAutentikasi', 'wajibLogin')) {
    PerantaraAutentikasi::wajibLogin('login.php');
} elseif (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Cek durasi sesi login setelah user terverifikasi login
$fileTimeout = __DIR__ . '/backend/pengendali/sesi_timeout.php';
if (is_file($fileTimeout)) {
    require_once $fileTimeout;
}

$pdo          = null;
$errorKoneksi = null;

if (class_exists('Database')) {
    try {
        $db = new Database();
        if (method_exists($db, 'getKoneksi')) {
            $koneksi = $db->getKoneksi();
            if ($koneksi instanceof PDO) {
                $pdo = $koneksi;
            }
        } elseif (property_exists($db, 'koneksi') && $db->koneksi instanceof PDO) {
            $pdo = $db->koneksi;
        }
        if (!($pdo instanceof PDO)) {
            $errorKoneksi = 'Objek koneksi PDO tidak tersedia.';
        }
    } catch (Throwable $e) {
        $errorKoneksi = $e->getMessage();
    }
} else {
    $errorKoneksi = 'Kelas Database tidak ditemukan.';
}

$roleAktif   = strtolower((string) ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? 'user')));
$namaLengkap = (string) ($_SESSION['nama_lengkap'] ?? ($_SESSION['username'] ?? 'Pengguna'));
$daftarRole  = is_array($_SESSION['daftar_role'] ?? null) && $_SESSION['daftar_role'] !== []
    ? $_SESSION['daftar_role']
    : [$roleAktif];

$halaman = isset($_GET['halaman']) && is_string($_GET['halaman']) && trim($_GET['halaman']) !== ''
    ? strtolower(trim($_GET['halaman']))
    : 'beranda';

$escape = static function (string $teks): string {
    return function_exists('escapeHtml') ? escapeHtml($teks) : htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
};

$teksSambutanNavbar = match ($roleAktif) {
    'admin'          => '👋 Selamat datang Admin !',
    'guru'           => '👋 Selamat datang Guru !',
    'kepala_sekolah' => '👋 Selamat datang Kepala Sekolah !',
    default          => '👋 Selamat datang !',
};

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
    } catch (Throwable) {
        $jumlahMenungguAcc = 0;
    }
}

$aliasHalamanSidebar = [
    'siswa'       => ['siswa', 'siswa_kelas'],
    'guru'        => ['guru', 'guru_kelas', 'daftar_guru'],
    'wali_murid'  => ['wali_murid', 'wali_murid_kelas'],
    'kelas'       => ['kelas', 'wali_kelas'],
    'data_guru'   => ['data_guru'],
    'data_kelas'  => ['data_kelas'],
    'rekap_nilai' => ['rekap_nilai'],
];

$menuAdmin = [
    ['halaman' => 'beranda',          'label' => 'Beranda',               'ikon' => 'bi-house-door'],
    ['halaman' => 'persetujuan_akun', 'label' => 'Persetujuan Password',  'ikon' => 'bi-person-check', 'badge' => $jumlahMenungguAcc],
    ['halaman' => 'akun_pengguna',    'label' => 'Buat Akun NIP / NIS',   'ikon' => 'bi-person-plus'],
    ['halaman' => 'siswa',            'label' => 'Data Siswa',            'ikon' => 'bi-people'],
    ['halaman' => 'guru',             'label' => 'Data Guru',             'ikon' => 'bi-person-badge'],
    ['halaman' => 'wali_murid',       'label' => 'Data Wali Murid',       'ikon' => 'bi-person-hearts'],
    ['halaman' => 'kelas',            'label' => 'Data Wali Kelas',       'ikon' => 'bi-building'],
    ['halaman' => 'mata_pelajaran',   'label' => 'Mata Pelajaran',        'ikon' => 'bi-journal-bookmark'],
    ['halaman' => 'bobot_kkm',        'label' => 'Bobot, KKM & Predikat', 'ikon' => 'bi-sliders'],
];

$menuGuru = [
    ['halaman' => 'beranda',        'label' => 'Beranda',               'ikon' => 'bi-house-door'],
    ['halaman' => 'biodata',        'label' => 'Biodata Guru',          'ikon' => 'bi-person-vcard'],
    ['halaman' => 'kelas',          'label' => 'Data Wali Kelas',       'ikon' => 'bi-building'],
    ['halaman' => 'mata_pelajaran', 'label' => 'Mata Pelajaran',        'ikon' => 'bi-book-half'],
    ['halaman' => 'input_nilai',    'label' => 'Siswa & Input Nilai',   'ikon' => 'bi-pencil-square'],
    ['halaman' => 'bobot_kkm',      'label' => 'Bobot, KKM & Predikat', 'ikon' => 'bi-sliders'],
];

$menuWaliMurid = [
    ['halaman' => 'beranda',     'label' => 'Beranda Wali Murid', 'ikon' => 'bi-house-door'],
    ['halaman' => 'profil_anak', 'label' => 'Profil & Data Anak', 'ikon' => 'bi-person-lines-fill'],
    ['halaman' => 'nilai_anak',  'label' => 'Nilai & Predikat',   'ikon' => 'bi-journal-check'],
];

$menuKepalaSekolah = [
    ['halaman' => 'beranda',     'label' => 'Beranda',                'ikon' => 'bi-house-door'],
    ['halaman' => 'data_guru',   'label' => 'Data Guru & Wali Kelas', 'ikon' => 'bi-person-badge'],
    ['halaman' => 'data_kelas',  'label' => 'Data Kelas & Siswa',     'ikon' => 'bi-building'],
    ['halaman' => 'rekap_nilai', 'label' => 'Rekap Nilai & KKM',      'ikon' => 'bi-journal-check'],
];

$daftarMenuSidebar = match ($roleAktif) {
    'admin'          => $menuAdmin,
    'guru'           => $menuGuru,
    'wali_murid'     => $menuWaliMurid,
    'kepala_sekolah' => $menuKepalaSekolah,
    default          => [],
};

$ruteAdmin = [
    'beranda'          => __DIR__ . '/frontend/halaman/beranda.php',
    'persetujuan_akun' => __DIR__ . '/frontend/halaman/admin/persetujuan/persetujuan_akun.php',
    'akun_pengguna'    => __DIR__ . '/frontend/halaman/admin/akun_pengguna/index.php',
    'akun_guru'        => __DIR__ . '/frontend/halaman/admin/akun_pengguna/akun_guru.php',
    'akun_wali_murid'  => __DIR__ . '/frontend/halaman/admin/akun_pengguna/akun_wali_murid.php',
    'siswa'            => __DIR__ . '/frontend/halaman/admin/siswa/index.php',
    'siswa_kelas'      => __DIR__ . '/frontend/halaman/admin/siswa/per_kelas.php',
    'guru'             => __DIR__ . '/frontend/halaman/admin/guru/index.php',
    'daftar_guru'      => __DIR__ . '/frontend/halaman/admin/guru/daftar.php',
    'guru_kelas'       => __DIR__ . '/frontend/halaman/admin/guru/per_kelas.php',
    'wali_murid'       => __DIR__ . '/frontend/halaman/admin/wali_murid/index.php',
    'wali_murid_kelas' => __DIR__ . '/frontend/halaman/admin/wali_murid/per_kelas.php',
    'kelas'            => __DIR__ . '/frontend/halaman/admin/wali_kelas/index.php',
    'wali_kelas'       => __DIR__ . '/frontend/halaman/admin/wali_kelas/index.php',
    'mata_pelajaran'   => __DIR__ . '/frontend/halaman/admin/mata_pelajaran/index.php',
    'bobot_kkm'        => __DIR__ . '/frontend/halaman/admin/bobot_kkm/index.php',
    'ganti_password'   => __DIR__ . '/frontend/halaman/ganti_password.php',
];

$ruteGuru = [
    'beranda'        => __DIR__ . '/frontend/halaman/beranda.php',
    'biodata'        => __DIR__ . '/frontend/halaman/guru/biodata.php',
    'kelas'          => __DIR__ . '/frontend/halaman/guru/kelas/index.php',
    'mata_pelajaran' => __DIR__ . '/frontend/halaman/guru/mata_pelajaran/index.php',
    'input_nilai'    => __DIR__ . '/frontend/halaman/guru/input_nilai.php',
    'bobot_kkm'      => __DIR__ . '/frontend/halaman/guru/bobot_kkm/index.php',
    'ganti_password' => __DIR__ . '/frontend/halaman/ganti_password.php',
];

$ruteWaliMurid = [
    'beranda'        => __DIR__ . '/frontend/halaman/beranda.php',
    'profil_anak'    => __DIR__ . '/frontend/halaman/wali_murid/profil_anak.php',
    'nilai_anak'     => __DIR__ . '/frontend/halaman/wali_murid/nilai_anak.php',
    'ganti_password' => __DIR__ . '/frontend/halaman/ganti_password.php',
];

$ruteKepalaSekolah = [
    'beranda'        => __DIR__ . '/frontend/halaman/beranda.php',
    'data_guru'      => __DIR__ . '/frontend/halaman/kepala_sekolah/index.php',
    'data_kelas'     => __DIR__ . '/frontend/halaman/kepala_sekolah/index.php',
    'rekap_nilai'    => __DIR__ . '/frontend/halaman/kepala_sekolah/index.php',
    'ganti_password' => __DIR__ . '/frontend/halaman/ganti_password.php',
];

$ruteUmum = [
    'beranda'        => __DIR__ . '/frontend/halaman/beranda.php',
    'ganti_password' => __DIR__ . '/frontend/halaman/ganti_password.php',
];

$flash = function_exists('ambilFlashPesan') ? ambilFlashPesan() : null;

$durasiDetik = defined('DURASI_LOGIN_DETIK') ? (int) DURASI_LOGIN_DETIK : 300;
$patokanSesi = (defined('BATASI_TOTAL_DURASI_LOGIN') && BATASI_TOTAL_DURASI_LOGIN)
    ? (int) ($_SESSION['waktu_login_awal'] ?? time())
    : (int) ($_SESSION['aktivitas_terakhir'] ?? time());
$sisaDetik   = max(1, $durasiDetik - (time() - $patokanSesi));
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
  <style>
    @media (min-width: 992px) {
      #sidebarUtama {
        width: 260px;
        min-width: 260px;
        min-height: 100vh;
        flex-shrink: 0;
        transition: width 0.25s ease, min-width 0.25s ease, padding 0.25s ease, opacity 0.2s ease;
      }
      body.sidebar-tertutup #sidebarUtama {
        width: 0;
        min-width: 0;
        padding-left: 0 !important;
        padding-right: 0 !important;
        overflow: hidden;
        opacity: 0;
        pointer-events: none;
      }
    }
    @media (max-width: 991.98px) {
      #sidebarUtama {
        position: fixed;
        top: 0;
        bottom: 0;
        left: 0;
        width: 260px;
        min-width: 260px;
        z-index: 1045;
        transform: translateX(0);
        overflow-y: auto;
        transition: transform 0.25s ease;
      }
      body.sidebar-tertutup #sidebarUtama {
        transform: translateX(-100%);
      }
    }
  </style>
</head>
<body class="akademika-body min-vh-100 d-flex">

  <?php if ($daftarMenuSidebar !== []): ?>
    <aside id="sidebarUtama" class="akademika-sidebar d-flex flex-column p-3">
      <a href="index.php?halaman=beranda" class="d-flex align-items-center gap-2 text-white text-decoration-none fw-bold fs-5 px-2 py-2 mb-3 text-nowrap">
        <i class="bi bi-mortarboard-fill"></i>
        <span>AKADEMIKA</span>
      </a>

      <ul class="nav nav-pills flex-column gap-1">
        <?php foreach ($daftarMenuSidebar as $item): ?>
          <?php
          $kodeMenu = strtolower((string) $item['halaman']);
          $halamanTerkait = $aliasHalamanSidebar[$kodeMenu] ?? [$kodeMenu];
          $aktif = in_array($halaman, $halamanTerkait, true);
          ?>
          <li class="nav-item">
            <a class="nav-link d-flex align-items-center justify-content-between text-nowrap <?= $aktif ? 'active fw-semibold' : ''; ?>" href="index.php?halaman=<?= $escape($item['halaman']); ?>">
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
  <?php endif; ?>

  <div class="flex-grow-1 d-flex flex-column min-w-0">
    <nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top px-3 px-lg-4 py-2 shadow-sm">
      <div class="container-fluid px-0 d-flex align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2 gap-lg-3">
          <?php if ($daftarMenuSidebar !== []): ?>
            <button id="btnToggleSidebar" class="btn btn-outline-tosca rounded-3 px-2.5 py-1.5" type="button" aria-label="Buka atau Tutup Menu" title="Buka / Tutup Menu">
              <i class="bi bi-list fs-5"></i>
            </button>
          <?php endif; ?>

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
      <?php if ($errorKoneksi !== null): ?>
        <div class="alert alert-danger rounded-3 shadow-sm mb-4" role="alert">
          <i class="bi bi-database-exclamation me-2"></i>
          <strong>Koneksi database gagal:</strong> <?= $escape($errorKoneksi); ?>
        </div>
      <?php endif; ?>

      <?php if ($flash !== null): ?>
        <div class="alert alert-<?= $escape((string) $flash['tipe']); ?> alert-dismissible fade show rounded-3 shadow-sm ak-reveal ak-visible" role="alert">
          <i class="bi bi-info-circle-fill me-2"></i>
          <?= $escape((string) $flash['pesan']); ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      <?php endif; ?>

      <?php
      $petaRuteAktif = match ($roleAktif) {
          'admin'          => $ruteAdmin,
          'guru'           => $ruteGuru,
          'wali_murid'     => $ruteWaliMurid,
          'kepala_sekolah' => $ruteKepalaSekolah,
          default          => $ruteUmum,
      };
      $targetHalaman = $petaRuteAktif[$halaman] ?? null;
      ?>

      <?php if (is_string($targetHalaman) && is_file($targetHalaman)): ?>
        <?php
        try {
            require_once $targetHalaman;
        } catch (Throwable $e) {
            ?>
            <div class="card akademika-card ak-reveal ak-visible">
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
        <div class="card akademika-card ak-reveal ak-visible">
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
    </main>

    <footer class="py-3 text-center text-muted small border-top bg-white">
      <div class="container-fluid">
        AKADEMIKA &copy; <?= date('Y'); ?>
      </div>
    </footer>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="frontend/aset/js/animasi.js" defer></script>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      if (window.innerWidth < 992) {
        document.body.classList.add('sidebar-tertutup');
      }

      const sisaMs = <?= (int) ($sisaDetik * 1000); ?>;
      setTimeout(function () {
        window.location.href = 'login.php?timeout=1';
      }, sisaMs);
    });
  </script>
</body>
</html>