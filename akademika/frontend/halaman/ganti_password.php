<?php

declare(strict_types=1);

$escape = static function (string $teks): string {
    return function_exists('escapeHtml') ? escapeHtml($teks) : htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
};

$usernameLogin = (string) ($_SESSION['username'] ?? '');
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2 ak-reveal">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Ganti Password</h1>
    <p class="text-muted small mb-0">Perbarui password akun Anda secara mandiri.</p>
  </div>
  <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm">
    <i class="bi bi-arrow-left me-1"></i> Kembali ke Beranda
  </a>
</div>

<div class="row justify-content-center ak-reveal">
  <div class="col-12 col-md-8 col-lg-6">
    <div class="card akademika-card">
      <div class="card-body p-4">
        <div class="mb-3">
          <span class="badge text-bg-light border text-tosca-primary">
            ID / Username: <?= $escape($usernameLogin !== '' ? $usernameLogin : '-'); ?>
          </span>
        </div>

        <form action="backend/pengolahan/autentikasi/proses_ganti_password.php" method="POST">
          <?php if (function_exists('inputTokenKeamanan')): ?>
            <?= inputTokenKeamanan(); ?>
          <?php endif; ?>

          <div class="mb-3">
            <label for="passwordLama" class="form-label fw-medium">Password Saat Ini / Password Awal</label>
            <input type="password" id="passwordLama" name="password_lama" class="form-control" required autocomplete="current-password">
          </div>

          <div class="mb-3">
            <label for="passwordBaru" class="form-label fw-medium">Password Baru</label>
            <input type="password" id="passwordBaru" name="password_baru" class="form-control" minlength="6" required autocomplete="new-password">
          </div>

          <div class="mb-4">
            <label for="konfirmasiPassword" class="form-label fw-medium">Konfirmasi Password Baru</label>
            <input type="password" id="konfirmasiPassword" name="konfirmasi_password" class="form-control" minlength="6" required autocomplete="new-password">
          </div>

          <button type="submit" class="btn btn-tosca w-100 py-2 fw-semibold">
            <i class="bi bi-check2-circle me-1"></i> Simpan Password Baru
          </button>
        </form>
      </div>
    </div>
  </div>
</div>