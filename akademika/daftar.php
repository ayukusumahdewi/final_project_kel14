<?php

declare(strict_types=1);

$tokenFile = __DIR__ . '/backend/pengolahan/bantuan/token_keamanan.php';
$funcFile  = __DIR__ . '/backend/pengolahan/bantuan/functions.php';
$dbFile    = __DIR__ . '/backend/pengolahan/konfigurasi/Database.php';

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

$pesanError    = null;
$errorUsername = null;

$ambilPdo = static function (): ?PDO {
    if (!class_exists('Database')) {
        return null;
    }
    $db = new Database();
    if (method_exists($db, 'getKoneksi')) {
        $conn = $db->getKoneksi();
        return $conn instanceof PDO ? $conn : null;
    }
    if (method_exists($db, 'koneksi')) {
        $conn = $db->koneksi();
        return $conn instanceof PDO ? $conn : null;
    }
    if (property_exists($db, 'pdo') && $db->pdo instanceof PDO) {
        return $db->pdo;
    }
    return null;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tokenValid = true;
    if (function_exists('validasiTokenKeamanan')) {
        $tokenPost  = isset($_POST['token_keamanan_form']) && is_string($_POST['token_keamanan_form'])
            ? $_POST['token_keamanan_form']
            : null;
        $tokenValid = validasiTokenKeamanan($tokenPost);
    }

    if (!$tokenValid) {
        $pesanError = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        $namaLengkap   = trim((string) ($_POST['nama_lengkap'] ?? ''));
        $username      = trim((string) ($_POST['username'] ?? ''));
        $password      = (string) ($_POST['password'] ?? '');
        $konfirmasi    = (string) ($_POST['konfirmasi_password'] ?? '');
        $roleDiajukan  = (string) ($_POST['role'] ?? '');
        $roleDiizinkan = ['guru', 'wali_murid'];

        if ($namaLengkap === '' || $username === '' || $password === '') {
            $pesanError = 'Nama lengkap, username, dan password wajib diisi.';
        } elseif (!preg_match('/^[a-zA-Z0-9._-]{4,30}$/', $username)) {
            $errorUsername = 'Username harus 4–30 karakter (huruf, angka, titik, underscore, atau strip).';
            $pesanError    = $errorUsername;
        } elseif (strlen($password) < 6) {
            $pesanError = 'Password minimal 6 karakter.';
        } elseif ($password !== $konfirmasi) {
            $pesanError = 'Konfirmasi password tidak cocok.';
        } elseif (!in_array($roleDiajukan, $roleDiizinkan, true)) {
            $pesanError = 'Silakan pilih peran yang diajukan.';
        } else {
            $pdo = $ambilPdo();
            if ($pdo === null) {
                $pesanError = 'Koneksi database tidak tersedia.';
            } else {
                $cekUser = $pdo->prepare('SELECT id FROM users WHERE LOWER(username) = LOWER(:username) LIMIT 1');
                $cekUser->execute(['username' => $username]);

                if ($cekUser->fetch(PDO::FETCH_ASSOC)) {
                    $errorUsername = 'Username "' . $username . '" sudah digunakan. Silakan pilih username lain.';
                    $pesanError    = $errorUsername;
                } else {
                    $pdo->beginTransaction();
                    try {
                        $kolomUsers = [];
                        $stmtCols = $pdo->query('SHOW COLUMNS FROM users');
                        if ($stmtCols) {
                            foreach ($stmtCols->fetchAll(PDO::FETCH_ASSOC) as $col) {
                                if (isset($col['Field'])) {
                                    $kolomUsers[(string) $col['Field']] = $col;
                                }
                            }
                        }

                        $kolomNama = isset($kolomUsers['nama_lengkap'])
                            ? 'nama_lengkap'
                            : (isset($kolomUsers['nama']) ? 'nama' : null);

                        $kolomStatus = isset($kolomUsers['status_akun'])
                            ? 'status_akun'
                            : (isset($kolomUsers['status']) ? 'status' : null);

                        $dataInsert = [
                            'username' => $username,
                            'password' => password_hash($password, PASSWORD_DEFAULT),
                        ];

                        if ($kolomNama !== null) {
                            $dataInsert[$kolomNama] = $namaLengkap;
                        }
                        if ($kolomStatus !== null) {
                            $dataInsert[$kolomStatus] = 'menunggu';
                        }

                        $fieldsSql = implode(', ', array_keys($dataInsert));
                        $paramsSql = implode(', ', array_map(static fn(string $k): string => ':' . $k, array_keys($dataInsert)));

                        $stmtInsert = $pdo->prepare("INSERT INTO users ({$fieldsSql}) VALUES ({$paramsSql})");
                        $stmtInsert->execute($dataInsert);

                        $userIdBaru = (int) $pdo->lastInsertId();

                        $cekTabelRole = $pdo->query("SHOW TABLES LIKE 'user_roles'");
                        if ($cekTabelRole && $cekTabelRole->fetchColumn()) {
                            $kolomRole = [];
                            $stmtRoleCols = $pdo->query('SHOW COLUMNS FROM user_roles');
                            if ($stmtRoleCols) {
                                foreach ($stmtRoleCols->fetchAll(PDO::FETCH_ASSOC) as $rCol) {
                                    if (isset($rCol['Field'])) {
                                        $kolomRole[(string) $rCol['Field']] = true;
                                    }
                                }
                            }

                            if (isset($kolomRole['user_id'], $kolomRole['role'])) {
                                $stmtRole = $pdo->prepare('INSERT INTO user_roles (user_id, role) VALUES (:user_id, :role)');
                                $stmtRole->execute(['user_id' => $userIdBaru, 'role' => $roleDiajukan]);
                            } elseif (isset($kolomRole['user_id'], $kolomRole['nama_role'])) {
                                $stmtRole = $pdo->prepare('INSERT INTO user_roles (user_id, nama_role) VALUES (:user_id, :nama_role)');
                                $stmtRole->execute(['user_id' => $userIdBaru, 'nama_role' => $roleDiajukan]);
                            }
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
                    } catch (PDOException $e) {
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }
                        if ($e->getCode() === '23000') {
                            $errorUsername = 'Username "' . $username . '" sudah terdaftar. Gunakan username lain.';
                            $pesanError    = $errorUsername;
                        } else {
                            $pesanError = 'Gagal menyimpan pendaftaran: ' . $e->getMessage();
                        }
                    } catch (Throwable $e) {
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }
                        $pesanError = 'Gagal menyimpan pendaftaran: ' . $e->getMessage();
                    }
                }
            }
        }
    }
}

$escape = static function (string $teks): string {
    return function_exists('escapeHtml') ? escapeHtml($teks) : htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Registrasi Akun Baru - AKADEMIKA</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="frontend/aset/css/akademika.css" rel="stylesheet">
</head>
<body class="akademika-body min-vh-100 d-flex flex-column justify-content-center py-4">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-12 col-lg-10 col-xl-9">

        <?php if ($pesanError !== null): ?>
          <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm mb-3 ak-reveal" role="alert">
            <i class="bi bi-exclamation-circle-fill me-2"></i>
            <?= $escape($pesanError); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
          </div>
        <?php endif; ?>

        <div class="card akademika-card overflow-hidden ak-reveal">
          <div class="row g-0">

            <!-- Panel Kiri: Informasi & Alur Persetujuan Akun -->
            <div class="col-lg-5 bg-tosca-gradient text-white p-4 p-md-5 d-flex flex-column justify-content-between">
              <div>
                <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill bg-white bg-opacity-10 small fw-semibold mb-3">
                  <i class="bi bi-stars"></i> Portal Registrasi AKADEMIKA
                </div>
                <h1 class="h3 fw-bold mb-2">Bergabung ke Sistem Akademik Sekolah</h1>
                <p class="small text-white-50 mb-4">
                  Daftarkan akun Guru atau Wali Murid untuk memantau perkembangan nilai dan informasi akademik siswa secara terpadu.
                </p>

                <div class="d-flex flex-column gap-3 small">
                  <div class="d-flex align-items-start gap-3">
                    <span class="badge rounded-circle bg-white text-tosca-dark fw-bold d-inline-flex align-items-center justify-content-center" style="width: 26px; height: 26px;">1</span>
                    <div>
                      <div class="fw-semibold">Lengkapi Identitas Akun</div>
                      <div class="text-white-50">Isi nama lengkap, pilih username unik, dan tentukan peran Anda.</div>
                    </div>
                  </div>

                  <div class="d-flex align-items-start gap-3">
                    <span class="badge rounded-circle bg-white text-tosca-dark fw-bold d-inline-flex align-items-center justify-content-center" style="width: 26px; height: 26px;">2</span>
                    <div>
                      <div class="fw-semibold">Menunggu Verifikasi (ACC)</div>
                      <div class="text-white-50">Admin sekolah akan memeriksa dan menyetujui pengajuan akun Anda.</div>
                    </div>
                  </div>

                  <div class="d-flex align-items-start gap-3">
                    <span class="badge rounded-circle bg-white text-tosca-dark fw-bold d-inline-flex align-items-center justify-content-center" style="width: 26px; height: 26px;">3</span>
                    <div>
                      <div class="fw-semibold">Siap Digunakan</div>
                      <div class="text-white-50">Setelah di-ACC, Anda dapat langsung masuk melalui halaman login.</div>
                    </div>
                  </div>
                </div>
              </div>

              <div class="mt-4 pt-3 border-top border-white border-opacity-25 small text-white-50">
                <i class="bi bi-shield-check me-1 text-white"></i>
                Gunakan username yang mudah diingat dan tidak sama dengan pengguna lain.
              </div>
            </div>

            <!-- Panel Kanan: Formulir Pendaftaran -->
            <div class="col-lg-7 p-4 p-md-5 bg-white">
              <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                <div>
                  <h2 class="h4 fw-bold text-tosca-dark mb-0">Buat Akun Baru</h2>
                  <small class="text-muted">Pastikan seluruh data diisi dengan benar</small>
                </div>
                <span class="badge rounded-pill text-bg-light border text-tosca-primary">Status Awal: Menunggu</span>
              </div>

              <form method="POST" action="daftar.php" novalidate>
                <?php if (function_exists('inputTokenKeamanan')): ?>
                  <?= inputTokenKeamanan(); ?>
                <?php endif; ?>

                <!-- 1. Nama Lengkap -->
                <div class="mb-3">
                  <label for="nama_lengkap" class="form-label fw-medium mb-1">Nama Lengkap</label>
                  <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-person-vcard text-tosca-primary"></i></span>
                    <input
                      type="text"
                      id="nama_lengkap"
                      name="nama_lengkap"
                      class="form-control"
                      placeholder="Contoh: Budi Santoso, S.Pd."
                      required
                      value="<?= $escape((string) ($_POST['nama_lengkap'] ?? '')); ?>"
                    >
                  </div>
                </div>

                <!-- 2. Username -->
                <div class="mb-3">
                  <label for="username" class="form-label fw-medium mb-1">Username</label>
                  <div class="input-group has-validation">
                    <span class="input-group-text bg-light"><i class="bi bi-at text-tosca-primary"></i></span>
                    <input
                      type="text"
                      id="username"
                      name="username"
                      class="form-control <?= $errorUsername !== null ? 'is-invalid' : ''; ?>"
                      placeholder="Minimal 4 karakter tanpa spasi"
                      required
                      value="<?= $escape((string) ($_POST['username'] ?? '')); ?>"
                    >
                    <div id="status-username" class="invalid-feedback d-block small <?= $errorUsername !== null ? 'text-danger fw-medium' : 'd-none'; ?>">
                      <?= $errorUsername !== null ? $escape($errorUsername) : ''; ?>
                    </div>
                  </div>
                </div>

                <!-- 3. Peran -->
                <div class="mb-3">
                  <label for="role" class="form-label fw-medium mb-1">Daftar Sebagai</label>
                  <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-person-badge text-tosca-primary"></i></span>
                    <select id="role" name="role" class="form-select" required>
                      <option value="" <?= (($_POST['role'] ?? '') === '') ? 'selected disabled' : ''; ?>>Pilih peran akun</option>
                      <option value="guru" <?= (($_POST['role'] ?? '') === 'guru') ? 'selected' : ''; ?>>Guru</option>
                      <option value="wali_murid" <?= (($_POST['role'] ?? '') === 'wali_murid') ? 'selected' : ''; ?>>Wali Murid</option>
                    </select>
                  </div>
                </div>

                <!-- 4. Password & Konfirmasi Password -->
                <div class="row g-3 mb-4">
                  <div class="col-md-6">
                    <label for="password" class="form-label fw-medium mb-1">Password</label>
                    <div class="input-group">
                      <span class="input-group-text bg-light"><i class="bi bi-lock text-tosca-primary"></i></span>
                      <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control"
                        placeholder="Min. 6 karakter"
                        minlength="6"
                        required
                      >
                    </div>
                  </div>

                  <div class="col-md-6">
                    <label for="konfirmasi_password" class="form-label fw-medium mb-1">Konfirmasi Password</label>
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
                </div>

                <button type="submit" class="btn btn-tosca w-100 py-2 fw-semibold">
                  <i class="bi bi-person-check me-1"></i> Daftarkan Akun Sekarang
                </button>
              </form>

              <hr class="my-4">
              <div class="text-center small text-muted">
                Sudah memiliki akun aktif?
                <a href="login.php" class="fw-semibold text-tosca-primary text-decoration-none">
                  <i class="bi bi-box-arrow-in-left me-1"></i>Masuk ke Halaman Login
                </a>
              </div>
            </div>

          </div>
        </div>

      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="frontend/aset/js/animasi.js" defer></script>
  <script>
    (() => {
      const inputUser = document.getElementById('username');
      const statusEl  = document.getElementById('status-username');
      if (!inputUser || !statusEl) return;

      let timer;
      const cekUsername = async () => {
        const nilai = inputUser.value.trim();
        inputUser.classList.remove('is-invalid', 'is-valid');
        statusEl.classList.remove('text-danger', 'text-success', 'fw-medium');

        if (!nilai) {
          statusEl.textContent = '';
          statusEl.classList.add('d-none');
          return;
        }

        try {
          const resp = await fetch('backend/pengolahan/autentikasi/cek_username.php?username=' + encodeURIComponent(nilai));
          const data = await resp.json();
          statusEl.textContent = data.pesan || '';
          statusEl.classList.remove('d-none');
          statusEl.classList.add('fw-medium');

          if (data.tersedia) {
            inputUser.classList.add('is-valid');
            statusEl.classList.add('text-success');
          } else {
            inputUser.classList.add('is-invalid');
            statusEl.classList.add('text-danger');
          }
        } catch (_) {
          // Validasi utama tetap berjalan saat form dikirim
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