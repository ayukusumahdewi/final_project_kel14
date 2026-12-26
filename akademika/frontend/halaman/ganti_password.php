<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$escape = static function (string $teks): string {
    return function_exists('escapeHtml') ? escapeHtml($teks) : htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
};

$usernameTampil = (string) ($_SESSION['username'] ?? ($namaLengkap ?? 'Pengguna'));

if (function_exists('buatTokenKeamanan')) {
    $tokenKeamananForm = (string) buatTokenKeamanan();
} else {
    if (empty($_SESSION['token_keamanan_form']) || !is_string($_SESSION['token_keamanan_form'])) {
        $_SESSION['token_keamanan_form'] = bin2hex(random_bytes(32));
    }
    $tokenKeamananForm = $_SESSION['token_keamanan_form'];
}

$flashMentah = function_exists('ambilFlashPesan') ? ambilFlashPesan() : null;
if ($flashMentah === null && !empty($_SESSION['flash']) && is_array($_SESSION['flash'])) {
    $flashMentah = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

$flashHalaman = null;
if (is_array($flashMentah)) {
    $teksFlash = trim((string) ($flashMentah['pesan'] ?? $flashMentah['message'] ?? ''));
    if ($teksFlash !== '' && stripos($teksFlash, 'Selamat datang kembali') !== 0) {
        $tipeFlash = strtolower((string) ($flashMentah['tipe'] ?? $flashMentah['type'] ?? 'info'));
        $alertClass = match ($tipeFlash) {
            'error', 'danger', 'gagal' => 'alert-danger',
            'warning', 'peringatan'    => 'alert-warning',
            'info'                     => 'alert-info',
            default                    => 'alert-success',
        };
        $flashHalaman = [
            'class' => $alertClass,
            'pesan' => $teksFlash,
        ];
    }
}
?>

<?php if ($flashHalaman !== null): ?>
  <div class="alert <?= $escape($flashHalaman['class']); ?> alert-dismissible fade show rounded-3 mb-3" role="alert">
    <?= $escape($flashHalaman['pesan']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
  </div>
<?php endif; ?>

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
            <input type="hidden" name="token_keamanan_form" value="<?= $escape($tokenKeamananForm); ?>">

            <div>
              <label for="password_lama" class="form-label small fw-semibold text-tosca-dark">Password Saat Ini / Password Awal</label>
              <div class="input-group">
                <input type="password" id="password_lama" name="password_lama" class="form-control" required autocomplete="current-password">
                <button class="btn btn-light border toggle-pw-form" type="button" data-target="password_lama" aria-label="Lihat atau sembunyikan password saat ini" style="background-color:#ffffff !important;color:#2c2742 !important;border-color:#dee2e6 !important;">
                  <svg class="ikon-mata-buka" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                  <svg class="ikon-mata-tutup d-none" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                </button>
              </div>
            </div>

            <div>
              <label for="password_baru" class="form-label small fw-semibold text-tosca-dark">Password Baru</label>
              <div class="input-group">
                <input type="password" id="password_baru" name="password_baru" class="form-control" minlength="6" required autocomplete="new-password">
                <button class="btn btn-light border toggle-pw-form" type="button" data-target="password_baru" aria-label="Lihat atau sembunyikan password baru" style="background-color:#ffffff !important;color:#2c2742 !important;border-color:#dee2e6 !important;">
                  <svg class="ikon-mata-buka" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                  <svg class="ikon-mata-tutup d-none" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                </button>
              </div>
            </div>

            <div>
              <label for="konfirmasi_password" class="form-label small fw-semibold text-tosca-dark">Konfirmasi Password Baru</label>
              <div class="input-group">
                <input type="password" id="konfirmasi_password" name="konfirmasi_password" class="form-control" minlength="6" required autocomplete="new-password">
                <button class="btn btn-light border toggle-pw-form" type="button" data-target="konfirmasi_password" aria-label="Lihat atau sembunyikan konfirmasi password" style="background-color:#ffffff !important;color:#2c2742 !important;border-color:#dee2e6 !important;">
                  <svg class="ikon-mata-buka" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                  <svg class="ikon-mata-tutup d-none" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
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
  document.addEventListener('click', function (e) {
    var target = e.target && e.target.closest ? e.target.closest('.toggle-pw-form') : null;
    if (!target) return;

    e.preventDefault();
    e.stopPropagation();

    var inputId = target.getAttribute('data-target');
    var inputEl = inputId ? document.getElementById(inputId) : null;
    if (!inputEl) return;

    var jadiTeks = inputEl.type === 'password';
    inputEl.type = jadiTeks ? 'text' : 'password';

    var svgBuka = target.querySelector('.ikon-mata-buka');
    var svgTutup = target.querySelector('.ikon-mata-tutup');
    if (svgBuka && svgTutup) {
      svgBuka.classList.toggle('d-none', jadiTeks);
      svgTutup.classList.toggle('d-none', !jadiTeks);
    }
  }, true);
</script>