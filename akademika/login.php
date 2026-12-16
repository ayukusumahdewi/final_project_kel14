<?php

declare(strict_types=1);

require_once __DIR__ . '/backend/pengolahan/bantuan/token_keamanan.php';
require_once __DIR__ . '/backend/pengolahan/bantuan/functions.php';
require_once __DIR__ . '/backend/pengolahan/perantara/PerantaraAutentikasi.php';

PerantaraAutentikasi::sudahLoginArahkan('index.php');

$flash = ambilFlashPesan();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - AKADEMIKA</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="frontend/aset/css/akademika.css" rel="stylesheet">
  <a href="frontend/halaman/daftar_akun/index.php" class="fw-semibold text-tosca-primary text-decoration-none">
    <i class="bi bi-person-plus me-1"></i>Daftar Akun
  </a>
</head>
<body class="akademika-body min-vh-100 d-flex flex-column justify-content-center py-4">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-12 col-md-9 col-lg-6 col-xl-5">

        <div class="text-center mb-4">
          <div class="d-inline-flex align-items-center justify-content-center rounded-3 bg-tosca-gradient text-white p-3 shadow-sm mb-2">
            <i class="bi bi-mortarboard-fill fs-2"></i>
          </div>
          <h1 class="h3 fw-bold text-tosca-dark mb-1">AKADEMIKA</h1>
          <p class="text-muted small mb-0">Sistem Informasi Pengelolaan Nilai Akademik Siswa</p>
        </div>

        <?php if ($flash !== null): ?>
          <div class="alert alert-<?= escapeHtml((string) $flash['tipe']); ?> alert-dismissible fade show rounded-3 shadow-sm" role="alert">
            <i class="bi bi-info-circle-fill me-2"></i>
            <?= escapeHtml((string) $flash['pesan']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
          </div>
        <?php endif; ?>

        <!-- Bagian 1: Login Admin dan Guru -->
        <div class="card akademika-card akademika-card-hover mb-4">
          <div class="card-body p-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
              <div>
                <h2 class="h5 fw-bold text-tosca-dark mb-0">Login Admin dan Guru</h2>
                <small class="text-muted">Termasuk jalur Kepala Sekolah pada kelompok Guru</small>
              </div>
              <span class="badge rounded-pill text-bg-light border text-tosca-primary">Staf &amp; Guru</span>
            </div>

            <form action="backend/pengolahan/autentikasi/proses_login.php" method="POST" novalidate>
              <?= inputTokenKeamanan(); ?>
              <input type="hidden" name="jalur_login" value="admin_guru">

              <div class="mb-3">
                <label for="username_staf" class="form-label fw-medium">Username</label>
                <div class="input-group">
                  <span class="input-group-text bg-light"><i class="bi bi-person text-tosca-primary"></i></span>
                  <input type="text" class="form-control" id="username_staf" name="username" placeholder="Masukkan username" required autocomplete="username">
                </div>
              </div>

              <div class="mb-3">
                <label for="password_staf" class="form-label fw-medium">Password</label>
                <div class="input-group">
                  <span class="input-group-text bg-light"><i class="bi bi-lock text-tosca-primary"></i></span>
                  <input type="password" class="form-control" id="password_staf" name="password" placeholder="Masukkan password" required autocomplete="current-password">
                </div>
              </div>

              <div class="mb-4">
                <label for="login_sebagai" class="form-label fw-medium">Login Sebagai</label>
                <select class="form-select" id="login_sebagai" name="login_sebagai" required>
                  <option value="" selected disabled>Pilih jalur login</option>
                  <option value="admin">Admin</option>
                  <option value="guru">Guru</option>
                </select>
              </div>

              <button type="submit" class="btn btn-tosca w-100 py-2 fw-semibold">
                <i class="bi bi-box-arrow-in-right me-1"></i> Login
              </button>
            </form>
          </div>
        </div>

        <!-- Bagian 2: Login Khusus Wali Murid -->
        <div class="card akademika-card akademika-card-hover">
          <div class="card-body p-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
              <div>
                <h2 class="h5 fw-bold text-tosca-dark mb-0">Login Khusus Wali Murid</h2>
                <small class="text-muted">Pantau nilai dan perkembangan akademik anak</small>
              </div>
              <span class="badge rounded-pill text-bg-light border text-tosca-primary">Wali Murid</span>
            </div>

            <form action="backend/pengolahan/autentikasi/proses_login.php" method="POST" novalidate>
              <?= inputTokenKeamanan(); ?>
              <input type="hidden" name="jalur_login" value="wali_murid">

              <div class="mb-3">
                <label for="username_wali" class="form-label fw-medium">Username</label>
                <div class="input-group">
                  <span class="input-group-text bg-light"><i class="bi bi-person-badge text-tosca-primary"></i></span>
                  <input type="text" class="form-control" id="username_wali" name="username" placeholder="Masukkan username wali murid" required autocomplete="username">
                </div>
              </div>

              <div class="mb-3">
                <label for="password_wali" class="form-label fw-medium">Password</label>
                <div class="input-group">
                  <span class="input-group-text bg-light"><i class="bi bi-key text-tosca-primary"></i></span>
                  <input type="password" class="form-control" id="password_wali" name="password" placeholder="Masukkan password" required autocomplete="current-password">
                </div>
              </div>

              <button type="submit" class="btn btn-outline-tosca w-100 py-2 fw-semibold">
                <i class="bi bi-box-arrow-in-right me-1"></i> Login Wali Murid
              </button>
            </form>

            <hr class="my-3">
            <div class="text-center small text-muted">
              Belum punya akun?
              <a href="daftar.php" class="fw-semibold text-tosca-primary text-decoration-none">
                <i class="bi bi-person-plus me-1"></i>Daftar Akun
              </a>
              <span class="d-block mt-1" style="font-size: 0.78rem;">Pengajuan akun akan aktif setelah di-ACC admin</span>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="frontend/aset/js/animasi.js" defer></script>
</body>
</html>