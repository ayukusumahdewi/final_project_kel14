<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../backend/pengolahan/bantuan/token_keamanan.php';
require_once __DIR__ . '/../../../backend/pengolahan/bantuan/functions.php';

if (function_exists('mulaiSessionAman')) {
    mulaiSessionAman();
} elseif (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$flash = function_exists('ambilFlashPesan') ? ambilFlashPesan() : null;
$formLama = is_array($_SESSION['form_daftar_lama'] ?? null) ? $_SESSION['form_daftar_lama'] : [];
$errorUsername = is_string($_SESSION['error_username_daftar'] ?? null) ? $_SESSION['error_username_daftar'] : null;

unset($_SESSION['form_daftar_lama'], $_SESSION['error_username_daftar']);

$namaLama = (string) ($formLama['nama_lengkap'] ?? '');
$usernameLama = (string) ($formLama['username'] ?? '');
$roleLama = (string) ($formLama['role'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar Akun - AKADEMIKA</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="../../aset/css/akademika.css" rel="stylesheet">
</head>
<body class="akademika-body min-vh-100 d-flex flex-column justify-content-center py-4">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-12 col-md-9 col-lg-6 col-xl-5">

        <div class="text-center mb-4 ak-reveal">
          <div class="d-inline-flex align-items-center justify-content-center rounded-3 bg-tosca-gradient text-white p-3 shadow-sm mb-2">
            <i class="bi bi-person-plus-fill fs-2"></i>
          </div>
          <h1 class="h3 fw-bold text-tosca-dark mb-1">Daftar Akun AKADEMIKA</h1>
          <p class="text-muted small mb-0">Akun baru akan aktif setelah disetujui (ACC) oleh admin</p>
        </div>

        <?php if ($flash !== null): ?>
          <div class="alert alert-<?= escapeHtml((string) $flash['tipe']); ?> alert-dismissible fade show rounded-3 shadow-sm ak-reveal" role="alert">
            <i class="bi bi-info-circle-fill me-2"></i>
            <?= escapeHtml((string) $flash['pesan']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
          </div>
        <?php endif; ?>

        <div class="card akademika-card akademika-card-hover ak-reveal">
          <div class="card-body p-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
              <div>
                <h2 class="h5 fw-bold text-tosca-dark mb-0">Formulir Pendaftaran</h2>
                <small class="text-muted">Pilih peran sesuai kebutuhan akun Anda</small>
              </div>
              <span class="badge rounded-pill text-bg-light border text-tosca-primary">Menunggu ACC</span>
            </div>

            <form method="POST" action="../../../backend/pengolahan/autentikasi/proses_daftar.php" novalidate>
              <?php if (function_exists('inputTokenKeamanan')): ?>
                <?= inputTokenKeamanan(); ?>
              <?php endif; ?>

              <div class="mb-3">
                <label for="nama_lengkap" class="form-label fw-medium">Nama Lengkap</label>
                <div class="input-group">
                  <span class="input-group-text bg-light"><i class="bi bi-person-vcard text-tosca-primary"></i></span>
                  <input
                    type="text"
                    id="nama_lengkap"
                    name="nama_lengkap"
                    class="form-control"
                    placeholder="Masukkan nama lengkap"
                    required
                    value="<?= htmlspecialchars($namaLama, ENT_QUOTES, 'UTF-8'); ?>"
                  >
                </div>
              </div>

              <div class="mb-3">
                <label for="username" class="form-label fw-medium">Username</label>
                <div class="input-group">
                  <span class="input-group-text bg-light"><i class="bi bi-person text-tosca-primary"></i></span>
                  <input
                    type="text"
                    id="username"
                    name="username"
                    class="form-control <?= $errorUsername !== null ? 'is-invalid' : ''; ?>"
                    placeholder="Masukkan username (4–30 karakter)"
                    required
                    value="<?= htmlspecialchars($usernameLama, ENT_QUOTES, 'UTF-8'); ?>"
                  >
                </div>
                <div id="status-username" class="form-text <?= $errorUsername !== null ? 'text-danger fw-medium' : ''; ?>">
                  <?= $errorUsername !== null ? htmlspecialchars($errorUsername, ENT_QUOTES, 'UTF-8') : ''; ?>
                </div>
              </div>

              <div class="mb-3">
                <label for="role" class="form-label fw-medium">Peran yang Diajukan</label>
                <div class="input-group">
                  <span class="input-group-text bg-light"><i class="bi bi-shield-plus text-tosca-primary"></i></span>
                  <select id="role" name="role" class="form-select" required>
                    <option value="" <?= $roleLama === '' ? 'selected disabled' : ''; ?>>Pilih peran</option>
                    <option value="guru" <?= $roleLama === 'guru' ? 'selected' : ''; ?>>Guru</option>
                    <option value="wali_murid" <?= $roleLama === 'wali_murid' ? 'selected' : ''; ?>>Wali Murid</option>
                  </select>
                </div>
              </div>

              <div class="mb-3">
                <label for="password" class="form-label fw-medium">Password</label>
                <div class="input-group">
                  <span class="input-group-text bg-light"><i class="bi bi-lock text-tosca-primary"></i></span>
                  <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control"
                    placeholder="Minimal 6 karakter"
                    minlength="6"
                    required
                  >
                </div>
              </div>

              <div class="mb-4">
                <label for="konfirmasi_password" class="form-label fw-medium">Konfirmasi Password</label>
                <div class="input-group">
                  <span class="input-group-text bg-light"><i class="bi bi-lock-fill text-tosca-primary"></i></span>
                  <input
                    type="password"
                    id="konfirmasi_password"
                    name="konfirmasi_password"
                    class="form-control"
                    placeholder="Ulangi password"
                    minlength="6"
                    required
                  >
                </div>
              </div>

              <button type="submit" class="btn btn-tosca w-100 py-2 fw-semibold">
                <i class="bi bi-send-check me-1"></i> Kirim Pendaftaran
              </button>
            </form>

            <hr class="my-3">
            <div class="text-center small text-muted">
              Sudah punya akun?
              <a href="../../../login.php" class="fw-semibold text-tosca-primary text-decoration-none">
                <i class="bi bi-box-arrow-in-left me-1"></i>Kembali ke Login
              </a>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../../aset/js/akademika-animasi.js" defer></script>
  <script>
    (() => {
      const inputUser = document.getElementById('username');
      const statusEl = document.getElementById('status-username');
      if (!inputUser || !statusEl) return;

      let timer;
      const cekUsername = async () => {
        const nilai = inputUser.value.trim();
        inputUser.classList.remove('is-invalid', 'is-valid');
        statusEl.classList.remove('text-danger', 'text-success', 'fw-medium');

        if (!nilai) {
          statusEl.textContent = '';
          return;
        }

        try {
          const resp = await fetch('../../../backend/pengolahan/autentikasi/cek_username.php?username=' + encodeURIComponent(nilai));
          const data = await resp.json();
          statusEl.textContent = data.pesan || '';
          statusEl.classList.add('fw-medium');

          if (data.tersedia) {
            inputUser.classList.add('is-valid');
            statusEl.classList.add('text-success');
          } else {
            inputUser.classList.add('is-invalid');
            statusEl.classList.add('text-danger');
          }
        } catch (_) {
          // Validasi akhir tetap berjalan saat form dikirim
        }
      };

      const jadwalCek = () => {
        clearTimeout(timer);
        timer = setTimeout(cekUsername, 300);
      };

      inputUser.addEventListener('input', jadwalCek);
      inputUser.addEventListener('blur', cekUsername);
    })();
  </script>
</body>
</html>