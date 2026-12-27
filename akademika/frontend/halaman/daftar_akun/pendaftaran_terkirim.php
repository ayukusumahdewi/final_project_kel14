<?php

declare(strict_types=1);

$rootPath  = dirname(__DIR__, 3);
$tokenFile = $rootPath . '/backend/pengolahan/bantuan/token_keamanan.php';
$funcFile  = $rootPath . '/backend/pengolahan/bantuan/functions.php';

if (is_file($tokenFile)) {
    require_once $tokenFile;
}
if (is_file($funcFile)) {
    require_once $funcFile;
}

if (function_exists('mulaiSessionAman')) {
    mulaiSessionAman();
} elseif (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$infoDaftar = is_array($_SESSION['info_pendaftaran_terkirim'] ?? null)
    ? $_SESSION['info_pendaftaran_terkirim']
    : null;

$escape = static function (string $teks): string {
    return function_exists('escapeHtml') ? escapeHtml($teks) : htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
};

$namaLengkap = (string) ($infoDaftar['nama_lengkap'] ?? '');
$username    = (string) ($infoDaftar['username'] ?? '');
$role        = (string) ($infoDaftar['role'] ?? '');
$labelRole   = $role === 'guru' ? 'Guru' : ($role === 'wali_murid' ? 'Wali Murid' : $role);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pendaftaran Terkirim - AKADEMIKA</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="../../aset/css/akademika.css" rel="stylesheet">
</head>
<body class="akademika-body min-vh-100 d-flex flex-column justify-content-center py-4">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-12 col-md-9 col-lg-7 col-xl-6">

        <div class="card akademika-card akademika-card-hover ak-reveal overflow-hidden">
          <div class="bg-tosca-gradient text-white p-4 text-center">
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-white text-tosca-primary shadow-sm mb-3" style="width: 64px; height: 64px;">
              <i class="bi bi-check-lg fs-1 fw-bold"></i>
            </div>
            <h1 class="h4 fw-bold mb-1">Pendaftaran Berhasil Dikirim ke Admin</h1>
            <p class="small text-white-50 mb-0">
              Data akun Anda sudah masuk ke antrean persetujuan (ACC) admin AKADEMIKA
            </p>
          </div>

          <div class="card-body p-4 p-md-5">
            <div class="alert alert-light border rounded-3 d-flex align-items-start gap-3 mb-4" role="alert">
              <i class="bi bi-hourglass-split text-tosca-primary fs-4 mt-1"></i>
              <div class="small">
                <div class="fw-semibold text-tosca-dark mb-1">Status Akun: Menunggu ACC Admin</div>
                <div class="text-muted">
                  Pengajuan akun Anda telah dikirimkan kepada admin. Akun belum bisa digunakan untuk login sampai statusnya diubah menjadi <strong>aktif</strong> oleh admin.
                </div>
              </div>
            </div>

            <?php if ($infoDaftar !== null): ?>
              <div class="border rounded-3 p-3 mb-4 bg-light bg-opacity-50">
                <div class="small fw-semibold text-tosca-dark mb-2">Ringkasan Data yang Dikirim:</div>
                <dl class="row mb-0 small">
                  <dt class="col-sm-4 text-muted">Nama Lengkap</dt>
                  <dd class="col-sm-8 fw-semibold mb-1"><?= $escape($namaLengkap); ?></dd>

                  <dt class="col-sm-4 text-muted">Username</dt>
                  <dd class="col-sm-8 mb-1"><code><?= $escape($username); ?></code></dd>

                  <dt class="col-sm-4 text-muted">Peran Diajukan</dt>
                  <dd class="col-sm-8 mb-1"><?= $escape($labelRole); ?></dd>

                  <dt class="col-sm-4 text-muted">Status</dt>
                  <dd class="col-sm-8 mb-0">
                    <span class="badge rounded-pill text-bg-warning text-dark">menunggu</span>
                  </dd>
                </dl>
              </div>
            <?php endif; ?>

            <div class="d-grid gap-2 d-sm-flex justify-content-sm-between">
              <a href="../../../login.php" class="btn btn-tosca px-4 py-2 fw-semibold">
                <i class="bi bi-box-arrow-in-right me-1"></i> Ke Halaman Login
              </a>
              <a href="daftar.php" class="btn btn-outline-tosca px-4 py-2 fw-semibold">
                <i class="bi bi-person-plus me-1"></i> Daftar Akun Lain
              </a>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../../aset/js/animasi.js" defer></script>
</body>
</html>