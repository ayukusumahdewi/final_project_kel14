<?php

declare(strict_types=1);

require_once __DIR__ . '/backend/pengolahan/bantuan/token_keamanan.php';
require_once __DIR__ . '/backend/pengolahan/bantuan/functions.php';
require_once __DIR__ . '/backend/pengolahan/konfigurasi/Database.php';

if (function_exists('mulaiSessionAman')) {
    mulaiSessionAman();
} elseif (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$pesanError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? $_POST['token_keamanan'] ?? null;
    if (function_exists('validasiTokenKeamanan') && !validasiTokenKeamanan(is_string($token) ? $token : null)) {
        $pesanError = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
<<<<<<< HEAD
        $namaLengkap = trim((string) ($_POST['nama_lengkap'] ?? ''));
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $konfirmasi = (string) ($_POST['konfirmasi_password'] ?? '');
        $roleDiajukan = (string) ($_POST['role'] ?? '');
=======
        $namaLengkap   = trim((string) ($_POST['nama_lengkap'] ?? ''));
        $username      = trim((string) ($_POST['username'] ?? ''));
        $password      = (string) ($_POST['password'] ?? '');
        $konfirmasi    = (string) ($_POST['konfirmasi_password'] ?? '');
        $roleDiajukan  = (string) ($_POST['role'] ?? '');
>>>>>>> 60ce21ac318c7653d845e7cba025549e70b499eb
        $roleDiizinkan = ['guru', 'wali_murid'];

        if ($namaLengkap === '' || $username === '' || $password === '') {
            $pesanError = 'Nama lengkap, username, dan password wajib diisi.';
        } elseif (!preg_match('/^[a-zA-Z0-9._-]{4,30}$/', $username)) {
            $pesanError = 'Username 4–30 karakter (huruf, angka, titik, underscore, atau strip).';
        } elseif (strlen($password) < 6) {
            $pesanError = 'Password minimal 6 karakter.';
        } elseif ($password !== $konfirmasi) {
            $pesanError = 'Konfirmasi password tidak cocok.';
        } elseif (!in_array($roleDiajukan, $roleDiizinkan, true)) {
            $pesanError = 'Silakan pilih peran yang valid.';
        } else {
<<<<<<< HEAD
            $db = new Database();
=======
            $db  = new Database();
>>>>>>> 60ce21ac318c7653d845e7cba025549e70b499eb
            $pdo = $db->getKoneksi();

            $cekUser = $pdo->prepare('SELECT id FROM users WHERE username = :username LIMIT 1');
            $cekUser->execute(['username' => $username]);

            if ($cekUser->fetch(PDO::FETCH_ASSOC)) {
                $pesanError = 'Username sudah digunakan. Silakan pilih username lain.';
            } else {
                $pdo->beginTransaction();
                try {
                    $stmtInsert = $pdo->prepare(
                        'INSERT INTO users (nama_lengkap, username, password, status_akun)
                         VALUES (:nama_lengkap, :username, :password, :status_akun)'
                    );
                    $stmtInsert->execute([
                        'nama_lengkap' => $namaLengkap,
                        'username'     => $username,
                        'password'     => password_hash($password, PASSWORD_DEFAULT),
                        'status_akun'  => 'menunggu',
                    ]);

                    $userIdBaru = (int) $pdo->lastInsertId();

                    $cekTabelRole = $pdo->query("SHOW TABLES LIKE 'user_roles'");
                    if ($cekTabelRole && $cekTabelRole->fetchColumn()) {
                        $stmtRole = $pdo->prepare(
                            'INSERT INTO user_roles (user_id, role) VALUES (:user_id, :role)'
                        );
                        $stmtRole->execute([
                            'user_id' => $userIdBaru,
                            'role'    => $roleDiajukan,
                        ]);
                    }

                    $pdo->commit();

                    if (function_exists('setFlashPesan')) {
                        setFlashPesan(
                            'success',
                            'Pendaftaran berhasil. Akun Anda berstatus menunggu persetujuan (ACC) admin.'
                        );
                    }

                    header('Location: login.php');
                    exit;
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $pesanError = 'Gagal menyimpan pendaftaran. Silakan coba lagi.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar Akun - AKADEMIKA</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<<<<<<< HEAD
</head>
<body class="bg-light d-flex align-items-center min-vh-100 py-4">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-5 col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 p-4">
          <div class="text-center mb-3">
            <h4 class="fw-bold mb-1">Daftar Akun</h4>
            <p class="text-muted small mb-0">AKADEMIKA — Menunggu ACC Admin</p>
          </div>

          <?php if ($pesanError !== null): ?>
            <div class="alert alert-danger small rounded-3" role="alert">
              <i class="bi bi-exclamation-circle-fill me-1"></i>
              <?= htmlspecialchars($pesanError, ENT_QUOTES, 'UTF-8'); ?>
            </div>
          <?php endif; ?>

          <form method="POST" action="daftar.php" novalidate>
            <?php if (function_exists('inputTokenKeamanan')): ?>
              <?= inputTokenKeamanan(); ?>
            <?php endif; ?>

            <div class="mb-3">
              <label for="nama_lengkap" class="form-label small fw-semibold">Nama Lengkap</label>
              <input
                type="text"
                id="nama_lengkap"
                name="nama_lengkap"
                class="form-control rounded-3"
                required
                value="<?= htmlspecialchars((string) ($_POST['nama_lengkap'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
              >
            </div>

            <div class="mb-3">
              <label for="username" class="form-label small fw-semibold">Username</label>
              <input
                type="text"
                id="username"
                name="username"
                class="form-control rounded-3"
                required
                value="<?= htmlspecialchars((string) ($_POST['username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
              >
            </div>

            <div class="mb-3">
              <label for="role" class="form-label small fw-semibold">Peran yang Diajukan</label>
              <select id="role" name="role" class="form-select rounded-3" required>
                <option value="">-- Pilih Peran --</option>
                <option value="guru" <?= (($_POST['role'] ?? '') === 'guru') ? 'selected' : ''; ?>>Guru</option>
                <option value="wali_murid" <?= (($_POST['role'] ?? '') === 'wali_murid') ? 'selected' : ''; ?>>Wali Murid</option>
              </select>
            </div>

            <div class="mb-3">
              <label for="password" class="form-label small fw-semibold">Password</label>
              <input
                type="password"
                id="password"
                name="password"
                class="form-control rounded-3"
                minlength="6"
                required
              >
            </div>

            <div class="mb-4">
              <label for="konfirmasi_password" class="form-label small fw-semibold">Konfirmasi Password</label>
              <input
                type="password"
                id="konfirmasi_password"
                name="konfirmasi_password"
                class="form-control rounded-3"
                minlength="6"
                required
              >
            </div>

            <button type="submit" class="btn btn-primary w-100 rounded-3 py-2 fw-semibold">
              Daftar Sekarang
            </button>
          </form>

          <div class="text-center mt-3 small">
            Sudah punya akun?
            <a href="login.php" class="text-decoration-none fw-semibold">Kembali ke Login</a>
          </div>
        </div>
      </div>
    </div>
  </div>
=======
  <link href="frontend/aset/css/akademika.css" rel="stylesheet">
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
          <p class="text-muted small mb-0">Pengajuan akun akan aktif setelah disetujui (ACC) admin</p>
        </div>

        <?php if ($pesanError !== null): ?>
          <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm ak-reveal" role="alert">
            <i class="bi bi-exclamation-circle-fill me-2"></i>
            <?= htmlspecialchars($pesanError, ENT_QUOTES, 'UTF-8'); ?>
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

            <form method="POST" action="daftar.php" novalidate>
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
                    value="<?= htmlspecialchars((string) ($_POST['nama_lengkap'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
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
                    class="form-control"
                    placeholder="Masukkan username (4–30 karakter)"
                    required
                    value="<?= htmlspecialchars((string) ($_POST['username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                  >
                </div>
              </div>

              <div class="mb-3">
                <label for="role" class="form-label fw-medium">Peran yang Diajukan</label>
                <div class="input-group">
                  <span class="input-group-text bg-light"><i class="bi bi-shield-plus text-tosca-primary"></i></span>
                  <select id="role" name="role" class="form-select" required>
                    <option value="" <?= (($_POST['role'] ?? '') === '') ? 'selected disabled' : ''; ?>>Pilih peran</option>
                    <option value="guru" <?= (($_POST['role'] ?? '') === 'guru') ? 'selected' : ''; ?>>Guru</option>
                    <option value="wali_murid" <?= (($_POST['role'] ?? '') === 'wali_murid') ? 'selected' : ''; ?>>Wali Murid</option>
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
              <a href="login.php" class="fw-semibold text-tosca-primary text-decoration-none">
                <i class="bi bi-box-arrow-in-left me-1"></i>Kembali ke Login
              </a>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="frontend/aset/js/animasi.js" defer></script>
>>>>>>> 60ce21ac318c7653d845e7cba025549e70b499eb
</body>
</html>