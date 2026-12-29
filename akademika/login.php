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
    __DIR__ . '/backend/pengolahan/bantuan/token_keamanan.php',
    __DIR__ . '/backend/bantuan/token_keamanan.php',
    __DIR__ . '/backend/bantuan/token.php',
    __DIR__ . '/backend/bantuan/keamanan.php',
    __DIR__ . '/backend/bantuan/csrf.php',
]);

$muatFile([
    __DIR__ . '/backend/pengolahan/bantuan/functions.php',
    __DIR__ . '/backend/bantuan/functions.php',
    __DIR__ . '/backend/bantuan/fungsi.php',
]);

if (function_exists('mulaiSessionAman')) {
    mulaiSessionAman();
} elseif (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$sedangTimeout = isset($_GET['timeout']) && $_GET['timeout'] === '1';
$pesanTimeout  = '';

if (!empty($_SESSION['flash_logout'])) {
    $pesanTimeout = (string) $_SESSION['flash_logout'];
    unset($_SESSION['flash_logout']);
}

if ($sedangTimeout) {
    $_SESSION = [];

    if ($pesanTimeout === '') {
        $pesanTimeout = 'Sesi login Anda telah berakhir setelah 5 menit. Silakan login kembali.';
    }

    if (function_exists('buatTokenKeamanan')) {
        buatTokenKeamanan(true);
    } else {
        $_SESSION['token_keamanan_form'] = bin2hex(random_bytes(32));
    }
} elseif (!empty($_SESSION['user_id'])) {
    header('Location: index.php?halaman=beranda');
    exit;
}

$escape = static function (string $teks): string {
    return function_exists('escapeHtml') ? escapeHtml($teks) : htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
};

$flash = function_exists('ambilFlashPesan') ? ambilFlashPesan() : null;
$errorLogin = isset($_SESSION['error_login']) && is_string($_SESSION['error_login']) ? $_SESSION['error_login'] : '';
unset($_SESSION['error_login']);

$lupaPwState     = is_array($_SESSION['lupa_pw_state'] ?? null) ? $_SESSION['lupa_pw_state'] : null;
$lupaUsernameAwal = (string) ($lupaPwState['username'] ?? '');
$lupaStatusAwal   = (string) ($lupaPwState['status'] ?? '');
$lupaExpiresAwal  = (string) ($lupaPwState['expires'] ?? '');
$lupaCatatanAwal  = (string) ($lupaPwState['catatan'] ?? '');
$bukaModalReset   = ($lupaPwState !== null);

$opsiPeran = [
    'admin' => [
        'label'          => 'Admin',
        'ikon'           => 'bi-shield-lock',
        'jalur_login'    => 'admin_guru',
        'login_sebagai'  => 'admin',
        'label_id'       => 'Username / ID',
        'placeholder_id' => 'Masukkan Username / ID',
    ],
    'guru' => [
        'label'          => 'Guru',
        'ikon'           => 'bi-person-workspace',
        'jalur_login'    => 'admin_guru',
        'login_sebagai'  => 'guru',
        'label_id'       => 'Username / ID',
        'placeholder_id' => 'Masukkan Username / ID',
    ],
    'wali_murid' => [
        'label'          => 'Wali Murid',
        'ikon'           => 'bi-person-hearts',
        'jalur_login'    => 'wali_murid',
        'login_sebagai'  => 'wali_murid',
        'label_id'       => 'Username / ID',
        'placeholder_id' => 'Masukkan Username / ID',
    ],
    'kepala_sekolah' => [
        'label'          => 'Kepala Sekolah',
        'ikon'           => 'bi-award',
        'jalur_login'    => 'admin_guru',
        'login_sebagai'  => 'guru',
        'label_id'       => 'Username / ID',
        'placeholder_id' => 'Masukkan Username / ID',
    ],
];

$peranDipilih = isset($_POST['role_pilihan'], $opsiPeran[$_POST['role_pilihan']])
    ? (string) $_POST['role_pilihan']
    : 'admin';

$jalurAwal    = $opsiPeran[$peranDipilih]['jalur_login'];
$kelompokAwal = $opsiPeran[$peranDipilih]['login_sebagai'];
$tokenHtml    = function_exists('inputTokenKeamanan') ? inputTokenKeamanan() : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Masuk - AKADEMIKA</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="frontend/aset/css/akademika.css" rel="stylesheet">
  <style>
    #btnTogglePassword,
    #btnTogglePassword:hover,
    #btnTogglePassword:focus,
    #btnTogglePassword:active {
      background-color: #ffffff !important;
      color: #2c2742 !important;
      border-color: #dee2e6 !important;
      box-shadow: none !important;
    }
  </style>
  <script>
    window.togglePwdLogin = function (ev) {
      if (ev) {
        ev.preventDefault();
        ev.stopPropagation();
        if (typeof ev.stopImmediatePropagation === 'function') {
          ev.stopImmediatePropagation();
        }
      }
      var pwdInput = document.getElementById('password');
      var ikonMata = document.getElementById('ikonMataLogin');
      if (!pwdInput) return false;

      var sedangPassword = (pwdInput.type === 'password' || pwdInput.getAttribute('type') === 'password');
      var tipeBaru = sedangPassword ? 'text' : 'password';

      try {
        var desc = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'type');
        if (desc && typeof desc.set === 'function') {
          desc.set.call(pwdInput, tipeBaru);
        } else {
          pwdInput.type = tipeBaru;
        }
      } catch (e) {
        pwdInput.type = tipeBaru;
      }
      pwdInput.setAttribute('type', tipeBaru);

      if (ikonMata) {
        ikonMata.classList.toggle('bi-eye', !sedangPassword);
        ikonMata.classList.toggle('bi-eye-slash', sedangPassword);
      }
      return false;
    };
  </script>
</head>
<body class="akademika-body login-shell d-flex align-items-center py-4 px-3">
  <div class="container" style="max-width: 1020px;">
    <div class="card login-card bg-white">
      <div class="row g-0">
        <!-- Panel Kiri: Informasi Website Akademika -->
        <div class="col-12 col-lg-6 login-info-panel p-4 p-md-5 d-flex flex-column justify-content-between">
          <div>
            <div class="d-inline-flex align-items-center gap-2 px-3 py-1.5 rounded-pill mb-4" style="background: rgba(255,255,255,0.55);">
              <i class="bi bi-mortarboard-fill fs-5 text-tosca-primary"></i>
              <span class="fw-bold tracking-wide text-tosca-dark">AKADEMIKA</span>
            </div>

            <h1 class="h3 fw-bold mb-3 text-tosca-dark">Aplikasi Pengelolaan Nilai Akademik Siswa Berbasis Web</h1>
            <p class="mb-4 text-tosca-dark" style="opacity: 0.9;">
              <strong>AKADEMIKA</strong> digunakan untuk mengelola data akademik sekolah secara terpusat—mulai dari pendataan siswa, guru, wali murid, mata pelajaran, hingga pengaturan bobot, KKM, dan penilaian siswa.
            </p>

            <div class="d-flex flex-column gap-2.5 small">
              <div class="login-feature-item p-3 d-flex align-items-start gap-2.5">
                <i class="bi bi-people-fill fs-5 mt-0.5 text-tosca-primary"></i>
                <div>
                  <div class="fw-semibold text-tosca-dark">Pendataan Akademik Terstruktur</div>
                  <div class="text-muted">Mengelola data siswa, guru, wali murid, dan mata pelajaran per tingkat kelas.</div>
                </div>
              </div>
              <div class="login-feature-item p-3 d-flex align-items-start gap-2.5">
                <i class="bi bi-sliders fs-5 mt-0.5 text-tosca-primary"></i>
                <div>
                  <div class="fw-semibold text-tosca-dark">Pengaturan Bobot &amp; KKM</div>
                  <div class="text-muted">Menentukan persentase komponen nilai serta batas KKM sebagai acuan evaluasi hasil belajar.</div>
                </div>
              </div>
              <div class="login-feature-item p-3 d-flex align-items-start gap-2.5">
                <i class="bi bi-shield-lock-fill fs-5 mt-0.5 text-tosca-primary"></i>
                <div>
                  <div class="fw-semibold text-tosca-dark">Akses Sesuai Peran Pengguna</div>
                  <div class="text-muted">Mendukung login sebagai Admin, Guru, Wali Murid, dan Kepala Sekolah.</div>
                </div>
              </div>
            </div>
          </div>

          <div class="pt-4 mt-4 border-top small text-muted" style="border-color: var(--ak-border) !important;">
            AKADEMIKA &copy; <?= date('Y'); ?> &middot; Portal Akademik Sekolah
          </div>
        </div>

        <!-- Panel Kanan: Pilihan Peran & Form Login -->
        <div class="col-12 col-lg-6 p-4 p-md-5 d-flex flex-column justify-content-center bg-white">
          <div class="mb-4">
            <h2 class="h4 fw-bold text-tosca-dark mb-1">Masuk ke Akun</h2>
            <p class="text-muted small mb-0">Pilih peran login lalu masukkan Username / ID dan password Anda.</p>
          </div>

          <?php if ($pesanTimeout !== ''): ?>
            <div class="alert alert-warning rounded-3 small" role="alert">
              <i class="bi bi-clock-history me-1"></i>
              <?= $escape($pesanTimeout); ?>
            </div>
          <?php endif; ?>

          <?php if ($flash !== null): ?>
            <div class="alert alert-<?= $escape((string) ($flash['tipe'] ?? 'info')); ?> rounded-3 small" role="alert">
              <?= $escape((string) ($flash['pesan'] ?? '')); ?>
            </div>
          <?php endif; ?>

          <?php if ($errorLogin !== ''): ?>
            <div class="alert alert-danger rounded-3 small" role="alert">
              <i class="bi bi-exclamation-circle-fill me-1"></i>
              <?= $escape($errorLogin); ?>
            </div>
          <?php endif; ?>

          <form action="backend/pengolahan/autentikasi/proses_login.php" method="POST" class="d-flex flex-column gap-3">
            <?= $tokenHtml; ?>

            <input type="hidden" id="jalurLogin" name="jalur_login" value="<?= $escape($jalurAwal); ?>">
            <input type="hidden" id="loginSebagai" name="login_sebagai" value="<?= $escape($kelompokAwal); ?>">

            <div>
              <label class="form-label small fw-semibold text-tosca-dark mb-2">Login Sebagai</label>
              <div class="row g-2">
                <?php foreach ($opsiPeran as $keyRole => $infoRole): ?>
                  <?php $inputId = 'role_' . $keyRole; ?>
                  <div class="col-6">
                    <input
                      type="radio"
                      class="btn-check role-pill-input"
                      name="role_pilihan"
                      id="<?= $escape($inputId); ?>"
                      value="<?= $escape($keyRole); ?>"
                      data-jalur="<?= $escape($infoRole['jalur_login']); ?>"
                      data-kelompok="<?= $escape($infoRole['login_sebagai']); ?>"
                      data-label-id="<?= $escape($infoRole['label_id']); ?>"
                      data-placeholder-id="<?= $escape($infoRole['placeholder_id']); ?>"
                      <?= $peranDipilih === $keyRole ? 'checked' : ''; ?>
                    >
                    <label class="role-pill-label w-100 px-3 py-2 d-flex align-items-center gap-2 small fw-semibold" for="<?= $escape($inputId); ?>">
                      <i class="bi <?= $escape($infoRole['ikon']); ?>"></i>
                      <span><?= $escape($infoRole['label']); ?></span>
                    </label>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>

            <div>
              <label id="labelIdentifier" for="username" class="form-label small fw-semibold text-tosca-dark">
                Username / ID
              </label>
              <div class="input-group">
                <span class="input-group-text bg-white text-tosca-primary">
                  <i class="bi bi-person"></i>
                </span>
                <input
                  type="text"
                  id="username"
                  name="username"
                  class="form-control"
                  placeholder="Masukkan Username / ID"
                  required
                  autocomplete="username"
                >
              </div>
            </div>

            <div>
              <label for="password" class="form-label small fw-semibold text-tosca-dark">Password</label>
              <div class="input-group">
                <span class="input-group-text bg-white text-tosca-primary">
                  <i class="bi bi-lock"></i>
                </span>
                <input
                  type="password"
                  id="password"
                  name="password"
                  class="form-control"
                  placeholder="Masukkan password"
                  required
                  autocomplete="current-password"
                >
                <button
                  type="button"
                  id="btnTogglePassword"
                  class="btn btn-light border"
                  aria-label="Tampilkan atau sembunyikan password"
                  onclick="return window.togglePwdLogin(event);"
                  style="background-color:#ffffff !important;color:#2c2742 !important;border-color:#dee2e6 !important;"
                >
                  <i id="ikonMataLogin" class="bi bi-eye" style="pointer-events: none;"></i>
                </button>
              </div>
            </div>

            <button type="submit" class="btn btn-tosca fw-semibold py-2.5 mt-1 rounded-3">
              <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
            </button>

            <div class="text-center small text-muted mt-1">
              Lupa password akun Anda?
              <a
                href="#modalLupaPassword"
                data-bs-toggle="modal"
                data-bs-target="#modalLupaPassword"
                class="fw-bold text-decoration-none text-tosca-dark"
              >
                Ajukan reset password
              </a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Lupa Password & Persetujuan Admin -->
  <div class="modal fade" id="modalLupaPassword" tabindex="-1" aria-labelledby="modalLupaPasswordLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 rounded-4">
        <div class="modal-header bg-tosca-gradient text-white rounded-top-4">
          <h5 class="modal-title fw-bold" id="modalLupaPasswordLabel">
            <i class="bi bi-key me-2"></i>Lupa Password &amp; Persetujuan Admin
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>

        <form action="backend/pengolahan/autentikasi/proses_lupa_password.php" method="POST" class="d-flex flex-column gap-3 p-4">
          <?= $tokenHtml; ?>

          <?php if ($lupaUsernameAwal !== '' && $lupaStatusAwal !== ''): ?>
            <div class="p-3 rounded-3 border bg-light small">
              <div class="mb-1">
                <strong>Username / ID:</strong> <?= $escape($lupaUsernameAwal); ?>
              </div>
              <div class="mb-2 d-flex align-items-center gap-2 flex-wrap">
                <strong>Persetujuan Admin:</strong>
                <?php if ($lupaStatusAwal === 'disetujui'): ?>
                  <span class="badge rounded-pill text-bg-success">Disetujui Admin</span>
                <?php elseif ($lupaStatusAwal === 'menunggu'): ?>
                  <span class="badge rounded-pill text-bg-warning text-dark">Menunggu Persetujuan Admin</span>
                <?php else: ?>
                  <span class="badge rounded-pill text-bg-secondary">Belum Disetujui / Kedaluwarsa</span>
                <?php endif; ?>
              </div>
              <div class="text-muted">
                Setelah disetujui Admin, Anda memiliki waktu maksimal 8 jam untuk mengganti password.
                <?php if ($lupaStatusAwal === 'disetujui' && $lupaExpiresAwal !== ''): ?>
                  <div class="mt-1">Batas waktu: <strong><?= $escape($lupaExpiresAwal); ?></strong></div>
                <?php endif; ?>
                <?php if ($lupaCatatanAwal !== ''): ?>
                  <div class="mt-1">Catatan Admin: <?= $escape($lupaCatatanAwal); ?></div>
                <?php endif; ?>
              </div>
            </div>
          <?php endif; ?>

          <input
            type="hidden"
            name="aksi"
            value="<?= $lupaStatusAwal === 'disetujui' ? 'reset_password' : 'ajukan'; ?>"
          >

          <div>
            <label for="lupaUsername" class="form-label small fw-semibold text-tosca-dark">Username / ID</label>
            <input
              type="text"
              id="lupaUsername"
              name="username"
              class="form-control rounded-3"
              value="<?= $escape($lupaUsernameAwal); ?>"
              placeholder="Masukkan Username / ID"
              required
            >
          </div>

          <?php if ($lupaStatusAwal === 'disetujui'): ?>
            <div>
              <label for="passwordBaru" class="form-label small fw-semibold text-tosca-dark">Password Baru</label>
              <input
                type="password"
                id="passwordBaru"
                name="password_baru"
                class="form-control rounded-3"
                minlength="6"
                placeholder="Minimal 6 karakter"
                required
              >
            </div>

            <div>
              <label for="konfirmasiPassword" class="form-label small fw-semibold text-tosca-dark">Konfirmasi Password Baru</label>
              <input
                type="password"
                id="konfirmasiPassword"
                name="konfirmasi_password"
                class="form-control rounded-3"
                minlength="6"
                placeholder="Ulangi password baru"
                required
              >
            </div>

            <button type="submit" class="btn btn-tosca fw-semibold py-2.5 rounded-3">
              <i class="bi bi-check-circle me-1"></i> Simpan Password Baru
            </button>
          <?php else: ?>
            <button type="submit" class="btn btn-tosca fw-semibold py-2.5 rounded-3">
              <i class="bi bi-send me-1"></i> Cek Status / Ajukan ke Admin
            </button>
          <?php endif; ?>
        </form>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="frontend/aset/js/animasi.js" defer></script>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const jalurInput = document.getElementById('jalurLogin');
      const sebagaiInput = document.getElementById('loginSebagai');
      const labelId = document.getElementById('labelIdentifier');
      const usernameInput = document.getElementById('username');

      document.querySelectorAll('.role-pill-input').forEach(function (radio) {
        radio.addEventListener('change', function () {
          if (!radio.checked) return;
          if (jalurInput) jalurInput.value = radio.getAttribute('data-jalur') || '';
          if (sebagaiInput) sebagaiInput.value = radio.getAttribute('data-kelompok') || '';
          if (labelId) labelId.textContent = 'Username / ID';
          if (usernameInput) usernameInput.placeholder = 'Masukkan Username / ID';
        });
      });
    });
  </script>
  <?php if ($bukaModalReset): ?>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const elModal = document.getElementById('modalLupaPassword');
      if (elModal && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(elModal).show();
      }
    });
  </script>
  <?php unset($_SESSION['lupa_pw_state']); ?>
  <?php endif; ?>
</body>
</html>