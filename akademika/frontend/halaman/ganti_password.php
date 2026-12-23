<?php

declare(strict_types=1);

$escape = static function (string $teks): string {
    return function_exists('escapeHtml') ? escapeHtml($teks) : htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
};

$usernameTampil = (string) ($_SESSION['username'] ?? ($namaLengkap ?? 'Pengguna'));
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div>
      <h1 class="h3 fw-bold text-tosca-dark mb-1">Ganti Password</h1>
      <p class="text-muted small mb-0">Perbarui password akun Anda secara mandiri.</p>
    </div>
    <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm fw-semibold rounded-3 px-3 py-2">
      &larr; Kembali ke Beranda
    </a>
  </div>

  <div class="row justify-content-center">
    <div class="col-12 col-lg-7">
      <div class="card akademika-card border-0 shadow-sm rounded-4">
        <div class="card-body p-4 p-md-5">
          <div class="mb-3">
            <span class="badge rounded-pill bg-light text-tosca-dark border px-3 py-2">
              ID / Username: <?= $escape($usernameTampil); ?>
            </span>
          </div>

          <form action="backend/pengolahan/autentikasi/proses_ganti_password.php" method="POST" class="d-flex flex-column gap-3">
            <?php if (function_exists('inputTokenKeamanan')): ?>
              <?= inputTokenKeamanan(); ?>
            <?php endif; ?>

            <div>
              <label for="password_lama" class="form-label small fw-semibold text-tosca-dark">Password Saat Ini / Password Awal</label>
              <div class="input-group">
                <input type="password" id="password_lama" name="password_lama" class="form-control" required autocomplete="current-password">
                <button class="btn btn-outline-secondary toggle-pw-form" type="button" data-target="password_lama" aria-label="Lihat atau sembunyikan password saat ini" style="border-color: #dee2e6;">
                  <i class="bi bi-eye"></i>
                </button>
              </div>
            </div>

            <div>
              <label for="password_baru" class="form-label small fw-semibold text-tosca-dark">Password Baru</label>
              <div class="input-group">
                <input type="password" id="password_baru" name="password_baru" class="form-control" minlength="6" required autocomplete="new-password">
                <button class="btn btn-outline-secondary toggle-pw-form" type="button" data-target="password_baru" aria-label="Lihat atau sembunyikan password baru" style="border-color: #dee2e6;">
                  <i class="bi bi-eye"></i>
                </button>
              </div>
            </div>

            <div>
              <label for="konfirmasi_password" class="form-label small fw-semibold text-tosca-dark">Konfirmasi Password Baru</label>
              <div class="input-group">
                <input type="password" id="konfirmasi_password" name="konfirmasi_password" class="form-control" minlength="6" required autocomplete="new-password">
                <button class="btn btn-outline-secondary toggle-pw-form" type="button" data-target="konfirmasi_password" aria-label="Lihat atau sembunyikan konfirmasi password" style="border-color: #dee2e6;">
                  <i class="bi bi-eye"></i>
                </button>
              </div>
            </div>

            <button type="submit" class="btn btn-tosca fw-semibold py-2.5 mt-2 rounded-3">
              <i class="bi bi-check-circle me-1"></i> Simpan Password Baru
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.toggle-pw-form').forEach((btn) => {
      btn.addEventListener('click', function () {
        const targetId = this.getAttribute('data-target');
        const inputEl = document.getElementById(targetId);
        const iconEl = this.querySelector('i');
        if (!inputEl || !iconEl) return;

        const isPw = inputEl.type === 'password';
        inputEl.type = isPw ? 'text' : 'password';
        iconEl.classList.toggle('bi-eye', !isPw);
        iconEl.classList.toggle('bi-eye-slash', isPw);
      });
    });
  });
</script>