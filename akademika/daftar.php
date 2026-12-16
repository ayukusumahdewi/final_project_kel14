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
        $namaLengkap = trim((string) ($_POST['nama_lengkap'] ?? ''));
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $konfirmasi = (string) ($_POST['konfirmasi_password'] ?? '');
        $roleDiajukan = (string) ($_POST['role'] ?? '');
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
            $db = new Database();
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
</body>
</html>