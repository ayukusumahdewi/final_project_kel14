<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if ($roleCek !== 'admin') {
    echo '<div class="alert alert-danger rounded-3 ak-reveal ak-visible">Akses ditolak. Halaman ini khusus Admin.</div>';
    return;
}

$escape = static function (string $teks): string {
    return function_exists('escapeHtml') ? escapeHtml($teks) : htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
};

$adaTabel = static function (?PDO $dbConn, string $tabel): bool {
    if (!($dbConn instanceof PDO) || !preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
        return false;
    }
    try {
        $stmt = $dbConn->query('SHOW TABLES LIKE ' . $dbConn->quote($tabel));
        return (bool) ($stmt && $stmt->fetchColumn());
    } catch (Throwable) {
        return false;
    }
};

$ambilKolom = static function (?PDO $dbConn, string $tabel): array {
    if (!($dbConn instanceof PDO) || !preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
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

$ambilFlashSession = static function (array $keys): ?string {
    foreach ($keys as $k) {
        if (!empty($_SESSION[$k]) && is_string($_SESSION[$k])) {
            $val = trim($_SESSION[$k]);
            unset($_SESSION[$k]);
            if ($val !== '') {
                return $val;
            }
        }
    }
    return null;
};

$pesanSuksesFlash = $ambilFlashSession([
    'pesan_sukses_siswa',
    'flash_sukses_siswa',
    'pesan_sukses',
    'flash_sukses',
    'sukses',
]);

$pesanErrorFlash = $ambilFlashSession([
    'pesan_error_siswa',
    'flash_error_siswa',
    'pesan_error',
    'flash_error',
    'error',
]);

$awalanNis  = 'NIS-';
$awalanNisn = '00';

$pdoKoneksi  = (isset($pdo) && $pdo instanceof PDO) ? $pdo : null;
$daftarKelas = [];
$pesanError  = $pesanErrorFlash;

if ($pdoKoneksi instanceof PDO) {
    try {
        if ($adaTabel($pdoKoneksi, 'kelas')) {
            $kolomKelas = $ambilKolom($pdoKoneksi, 'kelas');
            $kolNamaKls = 'nama_kelas';
            foreach (['nama_kelas', 'nama', 'kelas'] as $kKls) {
                if (in_array($kKls, $kolomKelas, true)) {
                    $kolNamaKls = $kKls;
                    break;
                }
            }
            $stmtKls = $pdoKoneksi->query("SELECT `id`, `{$kolNamaKls}` AS nama_kelas FROM `kelas` ORDER BY `{$kolNamaKls}` ASC");
            if ($stmtKls) {
                $daftarKelas = $stmtKls->fetchAll(PDO::FETCH_ASSOC) ?: [];
            }
        }

        usort($daftarKelas, static fn(array $a, array $b): int => strnatcasecmp(
            (string) ($a['nama_kelas'] ?? ''),
            (string) ($b['nama_kelas'] ?? '')
        ));
    } catch (Throwable $e) {
        $pesanError = $pesanError !== null
            ? $pesanError . ' | ' . $e->getMessage()
            : 'Kendala memuat data kelas: ' . $e->getMessage();
    }
}

if (function_exists('buatTokenKeamanan')) {
    $nilaiTokenSiswa = (string) buatTokenKeamanan();
} else {
    if (empty($_SESSION['token_keamanan_form']) || !is_string($_SESSION['token_keamanan_form'])) {
        $_SESSION['token_keamanan_form'] = bin2hex(random_bytes(32));
    }
    $nilaiTokenSiswa = $_SESSION['token_keamanan_form'];
}

$tokenCsrf = '<input type="hidden" name="token_keamanan_form" value="' . $escape($nilaiTokenSiswa) . '">';
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2 ak-reveal ak-visible">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Data Siswa</h1>
    <p class="text-muted small mb-0">Tambah data siswa baru dan buka halaman data siswa per kelas (1–6).</p>
  </div>
  <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm">
    <i class="bi bi-arrow-left me-1"></i> Kembali ke Beranda
  </a>
</div>

<?php if ($pesanSuksesFlash !== null): ?>
  <div class="alert alert-success alert-dismissible fade show rounded-3 ak-reveal ak-visible" role="alert">
    <i class="bi bi-check-circle-fill me-2"></i>
    <?= $escape($pesanSuksesFlash); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
  </div>
<?php endif; ?>

<?php if ($pesanError !== null): ?>
  <div class="alert alert-warning alert-dismissible fade show rounded-3 ak-reveal ak-visible" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    <?= $escape($pesanError); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
  </div>
<?php endif; ?>

<!-- Form Tambah Data Siswa -->
<div class="card akademika-card mb-4 ak-reveal ak-visible">
  <div class="card-body p-4">
    <div class="mb-3 pb-2 border-bottom">
      <h2 class="h5 fw-bold text-tosca-dark mb-0">Tambah Data Siswa</h2>
      <small class="text-muted">Akun wali murid otomatis dibuat dengan username = NIS dan password awal = tanggal lahir (DDMMYYYY)</small>
    </div>

    <form action="backend/pengolahan/pengendali/admin/SiswaController.php" method="POST" class="row g-3">
      <?= $tokenCsrf; ?>
      <input type="hidden" name="aksi" value="tambah">
      <input type="hidden" name="status_aktif" value="1">

      <div class="col-12 col-md-4 col-lg-2">
        <label for="nisSiswa" class="form-label small fw-semibold">NIS <span class="text-danger">*</span></label>
        <div class="input-group">
          <span class="input-group-text bg-light fw-semibold"><?= $escape($awalanNis); ?></span>
          <input type="text" id="nisSiswa" name="nis" class="form-control" placeholder="005" required>
        </div>
        <div class="form-text" style="font-size: 0.72rem;">Kode lokal sekolah</div>
      </div>

      <div class="col-12 col-md-4 col-lg-2">
        <label for="nisnSiswa" class="form-label small fw-semibold">NISN <span class="text-danger">*</span></label>
        <div class="input-group">
          <span class="input-group-text bg-light fw-semibold"><?= $escape($awalanNisn); ?></span>
          <input type="text" id="nisnSiswa" name="nisn" class="form-control" placeholder="12345678" required>
        </div>
        <div class="form-text" style="font-size: 0.72rem;">Awalan nasional</div>
      </div>

      <div class="col-12 col-md-4 col-lg-4">
        <label for="namaSiswa" class="form-label small fw-semibold">Nama Lengkap Siswa <span class="text-danger">*</span></label>
        <input type="text" id="namaSiswa" name="nama_siswa" class="form-control" placeholder="Nama lengkap siswa" required>
      </div>

      <div class="col-12 col-md-4 col-lg-2">
        <label for="jkSiswa" class="form-label small fw-semibold">Jenis Kelamin <span class="text-danger">*</span></label>
        <select id="jkSiswa" name="jenis_kelamin" class="form-select" required>
          <option value="L">Laki-laki (L)</option>
          <option value="P">Perempuan (P)</option>
        </select>
      </div>

      <div class="col-12 col-md-4 col-lg-2">
        <label for="tglLahirSiswa" class="form-label small fw-semibold">Tanggal Lahir</label>
        <input type="date" id="tglLahirSiswa" name="tanggal_lahir" class="form-control">
      </div>

      <div class="col-12 col-md-4 col-lg-4">
        <label for="kelasSiswa" class="form-label small fw-semibold">Kelas</label>
        <select id="kelasSiswa" name="kelas_id" class="form-select">
          <option value="">-- Belum Ditentukan --</option>
          <?php foreach ($daftarKelas as $kls): ?>
            <option value="<?= $escape((string) ($kls['id'] ?? '')); ?>">
              <?= $escape((string) ($kls['nama_kelas'] ?? '')); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-12 col-md-8 col-lg-6">
        <label for="alamatSiswa" class="form-label small fw-semibold">Alamat</label>
        <input type="text" id="alamatSiswa" name="alamat" class="form-control" placeholder="Alamat siswa (opsional)">
      </div>

      <div class="col-12 col-lg-2 d-flex align-items-end">
        <button type="submit" class="btn btn-tosca w-100 fw-semibold">
          <i class="bi bi-plus-circle me-1"></i> Simpan
        </button>
      </div>
    </form>
  </div>
</div>

<!-- Kotak Pilihan Data Siswa Per Kelas (1, 2, 3, 4, 5, 6) -->
<div class="card akademika-card ak-reveal ak-visible">
  <div class="card-body p-4">
    <div class="mb-3 pb-2 border-bottom">
      <h2 class="h5 fw-bold text-tosca-dark mb-0">Data Siswa Per Kelas</h2>
      <small class="text-muted">Klik salah satu kotak kelas untuk membuka halaman siswa kelas tersebut beserta rombel A, B, C</small>
    </div>

    <div class="row g-3">
      <?php foreach (['1', '2', '3', '4', '5', '6'] as $tgkAngka): ?>
        <div class="col-6 col-md-4 col-lg-2">
          <a href="index.php?halaman=siswa_kelas&amp;tingkat=<?= $tgkAngka; ?>"
             class="card akademika-card akademika-card-hover text-decoration-none h-100 border">
            <div class="card-body p-3 text-center">
              <div class="fw-bold text-tosca-dark fs-5 mb-1">Kelas <?= $tgkAngka; ?></div>
              <div class="small text-muted">Rombel A – C</div>
            </div>
          </a>
        </div>
      <?php endforeach; ?>

      <div class="col-12 col-md-6">
        <a href="index.php?halaman=siswa_kelas&amp;tingkat=tanpa_kelas"
           class="btn btn-outline-secondary w-100 py-2">
          <i class="bi bi-folder-x me-1"></i> Lihat Siswa Belum Ada Kelas
        </a>
      </div>

      <div class="col-12 col-md-6">
        <a href="index.php?halaman=siswa_kelas&amp;tingkat=semua"
           class="btn btn-outline-tosca w-100 py-2">
          <i class="bi bi-people me-1"></i> Lihat Semua Data Siswa
        </a>
      </div>
    </div>
  </div>
</div>