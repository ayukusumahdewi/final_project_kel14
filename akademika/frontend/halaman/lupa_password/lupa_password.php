<?php

declare(strict_types=1);

$rootPath  = dirname(__DIR__, 3);
$tokenFile = $rootPath . '/backend/pengolahan/bantuan/token_keamanan.php';
$funcFile  = $rootPath . '/backend/pengolahan/bantuan/functions.php';
$dbFile    = $rootPath . '/backend/pengolahan/konfigurasi/Database.php';

if (is_file($tokenFile)) {
    require_once $tokenFile;
}
if (is_file($funcFile)) {
    require_once $funcFile;
}
if (is_file($dbFile)) {
    require_once $dbFile;
}

if (function_exists('mulaiSessionAman')) {
    mulaiSessionAman();
} elseif (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (function_exists('buatTokenKeamanan')) {
    buatTokenKeamanan();
}

$escape = static function (string $teks): string {
    return function_exists('escapeHtml') ? escapeHtml($teks) : htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
};

$ambilPdo = static function (): ?PDO {
    if (!class_exists('Database')) {
        return null;
    }
    $db = new Database();
    if (method_exists($db, 'getKoneksi')) {
        $conn = $db->getKoneksi();
        return $conn instanceof PDO ? $conn : null;
    }
    return null;
};

$pdo = $ambilPdo();
$pesanSukses = null;
$pesanError  = null;

$usernameInput = trim((string) ($_POST['username'] ?? ($_GET['username'] ?? '')));
$userData      = null;
$pengajuanAktif = null;

$memuatStatusUser = static function (?PDO $dbConn, string $uname): array {
    if (!($dbConn instanceof PDO) || $uname === '') {
        return ['user' => null, 'pengajuan' => null];
    }

    $hasUserRoles = false;
    $cekRoleTbl   = $dbConn->query("SHOW TABLES LIKE 'user_roles'");
    if ($cekRoleTbl && $cekRoleTbl->fetchColumn()) {
        $hasUserRoles = true;
    }

    if ($hasUserRoles) {
        $stmt = $dbConn->prepare("
            SELECT u.id, u.username, u.nama_lengkap, u.status_akun, ur.role
            FROM users u
            LEFT JOIN user_roles ur ON ur.user_id = u.id
            WHERE LOWER(u.username) = LOWER(:username)
            LIMIT 1
        ");
    } else {
        $stmt = $dbConn->prepare("
            SELECT id, username, nama_lengkap, status_akun, NULL AS role
            FROM users
            WHERE LOWER(username) = LOWER(:username)
            LIMIT 1
        ");
    }
    $stmt->execute(['username' => $uname]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

    if (!$user) {
        return ['user' => null, 'pengajuan' => null];
    }

    $stmtReq = $dbConn->prepare("
        SELECT id, user_id, username, status_verifikasi, catatan_admin, dibuat_pada
        FROM permintaan_reset_password
        WHERE user_id = :user_id
        ORDER BY id DESC
        LIMIT 1
    ");
    $stmtReq->execute(['user_id' => (int) $user['id']]);
    $req = $stmtReq->fetch(PDO::FETCH_ASSOC) ?: null;

    return ['user' => $user, 'pengajuan' => $req];
};

if ($pdo instanceof PDO && $usernameInput !== '') {
    $hasil          = $memuatStatusUser($pdo, $usernameInput);
    $userData       = $hasil['user'];
    $pengajuanAktif = $hasil['pengajuan'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tokenValid = true;
    if (function_exists('validasiTokenKeamanan')) {
        $tokenPost  = isset($_POST['token_keamanan_form']) && is_string($_POST['token_keamanan_form'])
            ? $_POST['token_keamanan_form']
            : null;
        $tokenValid = validasiTokenKeamanan($tokenPost);
    }

    $aksi = (string) ($_POST['aksi'] ?? '');

    if (!$tokenValid) {
        $pesanError = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } elseif (!($pdo instanceof PDO)) {
        $pesanError = 'Koneksi database tidak tersedia.';
    } elseif ($aksi === 'ajukan_verifikasi') {
        if ($usernameInput === '') {
            $pesanError = 'Masukkan username terlebih dahulu.';
        } elseif (!$userData) {
            $pesanError = 'Username tidak ditemukan dalam sistem.';
        } else {
            $roleUser = strtolower((string) ($userData['role'] ?? ''));
            if ($roleUser !== '' && !in_array($roleUser, ['guru', 'wali_murid'], true)) {
                $pesanError = 'Fitur lupa password dengan verifikasi admin ini diperuntukkan bagi akun Guru atau Wali Murid.';
            } else {
                $statusReqSekarang = (string) ($pengajuanAktif['status_verifikasi'] ?? '');
                if ($statusReqSekarang === 'menunggu') {
                    $pesanSukses = 'Permintaan verifikasi untuk username "' . $userData['username'] . '" sudah tercatat dan sedang menunggu persetujuan Admin.';
                } elseif ($statusReqSekarang === 'disetujui') {
                    $pesanSukses = 'Akun sudah disetujui Admin! Silakan isi Password Baru dan Konfirmasi Password di bawah.';
                } else {
                    $stmtIns = $pdo->prepare("
                        INSERT INTO permintaan_reset_password (user_id, username, status_verifikasi)
                        VALUES (:user_id, :username, 'menunggu')
                    ");
                    $stmtIns->execute([
                        'user_id'  => (int) $userData['id'],
                        'username' => (string) $userData['username'],
                    ]);

                    $hasil          = $memuatStatusUser($pdo, (string) $userData['username']);
                    $userData       = $hasil['user'];
                    $pengajuanAktif = $hasil['pengajuan'];
                    $pesanSukses    = 'Permintaan verifikasi telah dikirim ke Admin. Setelah Admin menyetujui, form password baru akan terbuka.';
                }
            }
        }
    } elseif ($aksi === 'simpan_password_baru') {
        $passwordBaru = (string) ($_POST['password_baru'] ?? '');
        $konfirmasiPw = (string) ($_POST['konfirmasi_password'] ?? '');

        if (!$userData || !$pengajuanAktif || ($pengajuanAktif['status_verifikasi'] ?? '') !== 'disetujui') {
            $pesanError = 'Password baru hanya dapat diatur setelah pengajuan verifikasi disetujui oleh Admin.';
        } elseif (strlen($passwordBaru) < 6) {
            $pesanError = 'Password baru minimal 6 karakter.';
        } elseif ($passwordBaru !== $konfirmasiPw) {
            $pesanError = 'Konfirmasi password tidak cocok dengan password baru.';
        } else {
            $pdo->beginTransaction();
            try {
                $hashBaru = password_hash($passwordBaru, PASSWORD_DEFAULT);
                $stmtUpdUser = $pdo->prepare('UPDATE users SET password = :password WHERE id = :id');
                $stmtUpdUser->execute([
                    'password' => $hashBaru,
                    'id'       => (int) $userData['id'],
                ]);

                $stmtUpdReq = $pdo->prepare("
                    UPDATE permintaan_reset_password
                    SET status_verifikasi = 'selesai'
                    WHERE id = :id
                ");
                $stmtUpdReq->execute([
                    'id' => (int) $pengajuanAktif['id'],
                ]);

                $pdo->commit();

                $hasil          = $memuatStatusUser($pdo, (string) $userData['username']);
                $userData       = $hasil['user'];
                $pengajuanAktif = $hasil['pengajuan'];
                $pesanSukses    = 'Password baru berhasil disimpan! Silakan masuk kembali menggunakan password baru Anda.';
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $pesanError = 'Gagal memperbarui password: ' . $e->getMessage();
            }
        }
    }
}

$statusVerifikasi = (string) ($pengajuanAktif['status_verifikasi'] ?? '');
$bolehAturPassword = ($userData !== null && $statusVerifikasi === 'disetujui');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Lupa Password - AKADEMIKA</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="../../aset/css/akademika.css" rel="stylesheet">
</head>
<body class="akademika-body min-vh-100 d-flex flex-column justify-content-center py-4">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-12 col-md-9 col-lg-7 col-xl-6">

        <?php if ($pesanSukses !== null): ?>
          <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm mb-3 ak-reveal" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>
            <?= $escape($pesanSukses); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
          </div>
        <?php endif; ?>

        <?php if ($pesanError !== null): ?>
          <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm mb-3 ak-reveal" role="alert">
            <i class="bi bi-exclamation-circle-fill me-2"></i>
            <?= $escape($pesanError); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
          </div>
        <?php endif; ?>

        <div class="card akademika-card ak-reveal overflow-hidden">
          <div class="bg-tosca-gradient text-white p-4">
            <div class="small fw-semibold opacity-75 mb-1">
              <i class="bi bi-key-fill me-1"></i> AKADEMIKA • Pemulihan Akun Guru &amp; Wali Murid
            </div>
            <h1 class="h4 fw-bold mb-1">Lupa Password</h1>
            <p class="small text-white-50 mb-0">
              Ajukan verifikasi ke Admin terlebih dahulu. Setelah disetujui Admin, Anda dapat membuat password baru.
            </p>
          </div>

          <div class="card-body p-4 p-md-5 bg-white">
            <form method="POST" action="lupa_password.php" class="mb-4">
              <?php if (function_exists('inputTokenKeamanan')): ?>
                <?= inputTokenKeamanan(); ?>
              <?php endif; ?>
              <input type="hidden" name="aksi" value="ajukan_verifikasi">

              <label for="username" class="form-label fw-semibold">Username</label>
              <div class="input-group mb-3">
                <span class="input-group-text bg-light"><i class="bi bi-person text-tosca-primary"></i></span>
                <input
                  type="text"
                  id="username"
                  name="username"
                  class="form-control"
                  placeholder="Masukkan username akun Anda"
                  required
                  value="<?= $escape($usernameInput); ?>"
                >
              </div>

              <button type="submit" class="btn btn-tosca w-100 py-2 fw-semibold">
                <i class="bi bi-send-check me-1"></i> Verifikasi ke Admin
              </button>
            </form>

            <?php if ($userData !== null && $pengajuanAktif !== null): ?>
              <div class="p-3 rounded-3 bg-light border mb-4 small">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <span class="fw-semibold text-tosca-dark">Status Verifikasi Admin</span>
                  <?php if ($statusVerifikasi === 'menunggu'): ?>
                    <span class="badge rounded-pill text-bg-warning text-dark">Menunggu Persetujuan Admin</span>
                  <?php elseif ($statusVerifikasi === 'disetujui'): ?>
                    <span class="badge rounded-pill text-bg-success">Disetujui Admin</span>
                  <?php elseif ($statusVerifikasi === 'ditolak'): ?>
                    <span class="badge rounded-pill text-bg-danger">Ditolak Admin</span>
                  <?php else: ?>
                    <span class="badge rounded-pill text-bg-secondary">Selesai</span>
                  <?php endif; ?>
                </div>
                <div class="text-muted">
                  Username: <strong><?= $escape((string) $userData['username']); ?></strong>
                </div>
                <?php if (!empty($pengajuanAktif['catatan_admin'])): ?>
                  <div class="text-muted mt-1">Catatan Admin: <?= $escape((string) $pengajuanAktif['catatan_admin']); ?></div>
                <?php endif; ?>
              </div>
            <?php endif; ?>

            <?php if ($bolehAturPassword): ?>
              <hr class="my-4">
              <div class="mb-3">
                <h2 class="h5 fw-bold text-tosca-dark mb-1">Atur Password Baru</h2>
                <p class="small text-muted mb-0">Admin telah menyetujui verifikasi akun Anda.</p>
              </div>

              <form method="POST" action="lupa_password.php">
                <?php if (function_exists('inputTokenKeamanan')): ?>
                  <?= inputTokenKeamanan(); ?>
                <?php endif; ?>
                <input type="hidden" name="aksi" value="simpan_password_baru">
                <input type="hidden" name="username" value="<?= $escape((string) $userData['username']); ?>">

                <div class="mb-3">
                  <label for="password_baru" class="form-label fw-semibold">Password Baru</label>
                  <input
                    type="password"
                    id="password_baru"
                    name="password_baru"
                    class="form-control"
                    placeholder="Minimal 6 karakter"
                    minlength="6"
                    required
                  >
                </div>

                <div class="mb-4">
                  <label for="konfirmasi_password" class="form-label fw-semibold">Konfirmasi Password Baru</label>
                  <input
                    type="password"
                    id="konfirmasi_password"
                    name="konfirmasi_password"
                    class="form-control"
                    placeholder="Ulangi password baru"
                    minlength="6"
                    required
                  >
                </div>

                <button type="submit" class="btn btn-tosca w-100 py-2 fw-semibold">
                  <i class="bi bi-check2-circle me-1"></i> Simpan Password Baru
                </button>
              </form>
            <?php endif; ?>

            <hr class="my-4">
            <div class="text-center small">
              <a href="../../../login.php" class="text-tosca-primary fw-semibold text-decoration-none">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Halaman Login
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