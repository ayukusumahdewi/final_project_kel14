<?php

declare(strict_types=1);

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if ($roleCek !== 'admin') {
    echo '<div class="alert alert-danger rounded-3">Akses ditolak. Halaman ini khusus Admin.</div>';
    return;
}

if (isset($_GET['mode']) && (string) $_GET['mode'] === 'daftar') {
    $fileDaftar = __DIR__ . '/daftar.php';
    if (is_file($fileDaftar)) {
        require_once $fileDaftar;
        return;
    }
}

if (!isset($pdo) || !($pdo instanceof PDO)) {
    echo '<div class="alert alert-danger rounded-3">Koneksi database tidak tersedia.</div>';
    return;
}

$escape = static function (?string $teks): string {
    return function_exists('escapeHtml')
        ? escapeHtml($teks)
        : htmlspecialchars((string) $teks, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$adaTabel = static function (PDO $dbConn, string $tabel): bool {
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
        return false;
    }
    try {
        $stmt = $dbConn->query('SHOW TABLES LIKE ' . $dbConn->quote($tabel));
        return (bool) ($stmt && $stmt->fetchColumn());
    } catch (Throwable) {
        return false;
    }
};

$ambilKolom = static function (PDO $dbConn, string $tabel): array {
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
        return [];
    }
    $kolom = [];
    try {
        $stmt = $dbConn->query("SHOW COLUMNS FROM `{$tabel}`");
        if ($stmt) {
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                if (!empty($row['Field'])) {
                    $kolom[] = (string) $row['Field'];
                }
            }
        }
    } catch (Throwable) {
        return [];
    }
    return $kolom;
};

$ambilDetailKolom = static function (PDO $dbConn, string $tabel): array {
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
        return [];
    }
    $detail = [];
    try {
        $stmt = $dbConn->query("SHOW COLUMNS FROM `{$tabel}`");
        if ($stmt) {
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                if (!empty($row['Field'])) {
                    $detail[(string) $row['Field']] = $row;
                }
            }
        }
    } catch (Throwable) {
        return [];
    }
    return $detail;
};

$tokenCsrf = function_exists('inputTokenKeamanan') ? inputTokenKeamanan() : '';
$pesanAksi = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['aksi'] ?? '') === 'tambah_guru') {
    $tokenValid = true;
    if (function_exists('validasiTokenKeamanan')) {
        $tokenPost  = isset($_POST['token_keamanan_form']) && is_string($_POST['token_keamanan_form'])
            ? $_POST['token_keamanan_form']
            : null;
        $tokenValid = (bool) validasiTokenKeamanan($tokenPost);
    }

    $nipBaru    = trim((string) ($_POST['nip'] ?? ''));
    $namaBaru   = trim((string) ($_POST['nama_guru'] ?? ''));
    $jkBaru     = strtoupper(trim((string) ($_POST['jenis_kelamin'] ?? 'L')));
    $noHpBaru   = trim((string) ($_POST['no_hp'] ?? ''));
    $alamatBaru = trim((string) ($_POST['alamat'] ?? ''));

    if (!$tokenValid) {
        $pesanAksi = ['tipe' => 'danger', 'teks' => 'Token keamanan form tidak valid. Silakan muat ulang halaman.'];
    } elseif ($namaBaru === '') {
        $pesanAksi = ['tipe' => 'warning', 'teks' => 'Nama Guru wajib diisi.'];
    } elseif (!$adaTabel($pdo, 'guru')) {
        $pesanAksi = ['tipe' => 'danger', 'teks' => 'Tabel guru belum tersedia di database.'];
    } else {
        try {
            $pdo->beginTransaction();

            $detailGuru = $ambilDetailKolom($pdo, 'guru');
            $kolGuru    = array_keys($detailGuru);

            $userIdUntukGuru = null;
            if (in_array('user_id', $kolGuru, true)) {
                $infoUserId = $detailGuru['user_id'];
                $wajibUser  = (strtoupper((string) ($infoUserId['Null'] ?? 'YES')) === 'NO')
                    && ($infoUserId['Default'] ?? null) === null;

                if ($wajibUser && $adaTabel($pdo, 'users')) {
                    $detailUsers = $ambilDetailKolom($pdo, 'users');
                    $kolUsers    = array_keys($detailUsers);

                    $usernameCalon = $nipBaru !== ''
                        ? $nipBaru
                        : ('guru_' . strtolower(preg_replace('/[^a-zA-Z0-9]+/', '', $namaBaru)) . '_' . random_int(10, 99));

                    $colsUser   = [];
                    $paramsUser = [];

                    if (in_array('username', $kolUsers, true)) {
                        $colsUser[]              = 'username';
                        $paramsUser[':username'] = $usernameCalon;
                    }
                    if (in_array('password', $kolUsers, true)) {
                        $colsUser[]              = 'password';
                        $paramsUser[':password'] = password_hash('123456', PASSWORD_DEFAULT);
                    } elseif (in_array('password_hash', $kolUsers, true)) {
                        $colsUser[]                   = 'password_hash';
                        $paramsUser[':password_hash'] = password_hash('123456', PASSWORD_DEFAULT);
                    }

                    $kolNamaU = in_array('nama_lengkap', $kolUsers, true)
                        ? 'nama_lengkap'
                        : (in_array('nama', $kolUsers, true) ? 'nama' : null);
                    if ($kolNamaU !== null) {
                        $colsUser[]                = $kolNamaU;
                        $paramsUser[':nama_user'] = $namaBaru;
                    }

                    if (in_array('role', $kolUsers, true)) {
                        $colsUser[]          = 'role';
                        $paramsUser[':role'] = 'guru';
                    }
                    if (in_array('status_akun', $kolUsers, true)) {
                        $colsUser[]                = 'status_akun';
                        $paramsUser[':status_akun'] = 'aktif';
                    } elseif (in_array('status', $kolUsers, true)) {
                        $colsUser[]            = 'status';
                        $paramsUser[':status'] = 'aktif';
                    }

                    if ($colsUser !== []) {
                        $sqlUser = sprintf(
                            'INSERT INTO `users` (%s) VALUES (%s)',
                            implode(', ', array_map(static fn(string $c): string => "`{$c}`", $colsUser)),
                            implode(', ', array_keys($paramsUser))
                        );
                        $pdo->prepare($sqlUser)->execute($paramsUser);
                        $userIdUntukGuru = (int) $pdo->lastInsertId();
                    }
                }
            }

            $kolNamaG = in_array('nama_guru', $kolGuru, true)
                ? 'nama_guru'
                : (in_array('nama_lengkap', $kolGuru, true) ? 'nama_lengkap' : (in_array('nama', $kolGuru, true) ? 'nama' : null));
            $kolHpG   = in_array('no_hp', $kolGuru, true)
                ? 'no_hp'
                : (in_array('telepon', $kolGuru, true) ? 'telepon' : (in_array('hp', $kolGuru, true) ? 'hp' : null));

            $colsIns   = [];
            $paramsIns = [];

            if (in_array('user_id', $kolGuru, true) && $userIdUntukGuru !== null && $userIdUntukGuru > 0) {
                $colsIns[]           = 'user_id';
                $paramsIns[':user_id'] = $userIdUntukGuru;
            }
            if (in_array('nip', $kolGuru, true)) {
                $colsIns[]        = 'nip';
                $paramsIns[':nip'] = $nipBaru !== '' ? $nipBaru : null;
            }
            if ($kolNamaG !== null) {
                $colsIns[]               = $kolNamaG;
                $paramsIns[':nama_guru'] = $namaBaru;
            }
            if (in_array('jenis_kelamin', $kolGuru, true)) {
                $colsIns[]        = 'jenis_kelamin';
                $paramsIns[':jk'] = in_array($jkBaru, ['L', 'P'], true) ? $jkBaru : 'L';
            }
            if ($kolHpG !== null) {
                $colsIns[]           = $kolHpG;
                $paramsIns[':no_hp'] = $noHpBaru !== '' ? $noHpBaru : null;
            }
            if (in_array('alamat', $kolGuru, true)) {
                $colsIns[]             = 'alamat';
                $paramsIns[':alamat'] = $alamatBaru !== '' ? $alamatBaru : null;
            }

            if ($colsIns === []) {
                throw new RuntimeException('Struktur kolom pada tabel guru tidak dikenali.');
            }

            $placeholders = array_keys($paramsIns);
            $sqlIns       = sprintf(
                'INSERT INTO `guru` (%s) VALUES (%s)',
                implode(', ', array_map(static fn(string $c): string => "`{$c}`", $colsIns)),
                implode(', ', $placeholders)
            );
            $pdo->prepare($sqlIns)->execute($paramsIns);

            $pdo->commit();
            $pesanAksi = ['tipe' => 'success', 'teks' => 'Data guru berhasil disimpan.'];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $pesanAksi = ['tipe' => 'danger', 'teks' => 'Gagal menyimpan data guru: ' . $e->getMessage()];
        }
    }
}
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <!-- Header Halaman -->
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div>
      <h1 class="h3 fw-bold text-tosca-dark mb-1">Data Guru</h1>
      <p class="text-muted small mb-0">Tambah data guru baru atau buka halaman daftar guru terdaftar.</p>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
      <a href="index.php?halaman=guru&amp;mode=daftar" class="btn btn-tosca btn-sm fw-semibold rounded-3 px-3 py-2">
        <i class="bi bi-people me-1"></i> Lihat Daftar Guru
      </a>
      <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm fw-semibold rounded-3 px-3 py-2">
        &larr; Kembali ke Beranda
      </a>
    </div>
  </div>

  <?php if ($pesanAksi !== null): ?>
    <div class="alert alert-<?= $escape($pesanAksi['tipe']); ?> alert-dismissible fade show rounded-3 shadow-sm mb-0" role="alert">
      <i class="bi bi-info-circle-fill me-2"></i>
      <?= $escape($pesanAksi['teks']); ?>
      <a href="index.php?halaman=guru&amp;mode=daftar" class="alert-link ms-1">Lihat di Daftar Guru</a>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
  <?php endif; ?>

  <!-- Kartu Form Tambah Data Guru -->
  <section class="card border rounded-4 bg-white shadow-sm">
    <div class="card-body p-4">
      <h2 class="h5 fw-bold text-tosca-dark mb-1">Tambah Data Guru</h2>
      <p class="text-muted small mb-3">Lengkapi identitas guru untuk menambah data baru ke sistem</p>
      <hr class="my-3 text-muted opacity-25">

      <form method="POST">
        <?= $tokenCsrf; ?>
        <input type="hidden" name="aksi" value="tambah_guru">

        <div class="row g-3 mb-3">
          <div class="col-12 col-md-2">
            <label for="nipGuru" class="form-label small fw-bold text-dark">NIP</label>
            <input type="text" class="form-control rounded-3" id="nipGuru" name="nip" placeholder="Contoh: 19850101">
          </div>

          <div class="col-12 col-md-5">
            <label for="namaGuru" class="form-label small fw-bold text-dark">
              Nama Lengkap Guru <span class="text-danger">*</span>
            </label>
            <input type="text" class="form-control rounded-3" id="namaGuru" name="nama_guru" placeholder="Nama lengkap guru" required>
          </div>

          <div class="col-12 col-md-3">
            <label for="jkGuru" class="form-label small fw-bold text-dark">
              Jenis Kelamin <span class="text-danger">*</span>
            </label>
            <select class="form-select rounded-3" id="jkGuru" name="jenis_kelamin" required>
              <option value="L" selected>Laki-laki (L)</option>
              <option value="P">Perempuan (P)</option>
            </select>
          </div>

          <div class="col-12 col-md-2">
            <label for="noHpGuru" class="form-label small fw-bold text-dark">No. HP</label>
            <input type="text" class="form-control rounded-3" id="noHpGuru" name="no_hp" placeholder="Opsional">
          </div>
        </div>

        <div class="row g-3 align-items-end">
          <div class="col-12 col-lg-9">
            <label for="alamatGuru" class="form-label small fw-bold text-dark">Alamat</label>
            <input type="text" class="form-control rounded-3" id="alamatGuru" name="alamat" placeholder="Alamat guru (opsional)">
          </div>

          <div class="col-12 col-lg-3 text-lg-end">
            <button type="submit" class="btn btn-tosca fw-semibold rounded-3 px-4 py-2 w-100 w-lg-auto">
              <i class="bi bi-plus-circle me-1"></i> Simpan
            </button>
          </div>
        </div>
      </form>
    </div>
  </section>
</div>