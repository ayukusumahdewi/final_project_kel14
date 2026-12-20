<?php

declare(strict_types=1);

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if ($roleCek !== 'admin') {
    echo '<div class="alert alert-danger rounded-3">Akses ditolak. Halaman ini khusus Admin.</div>';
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

$pdoKoneksi  = (isset($pdo) && $pdo instanceof PDO) ? $pdo : null;
$daftarMapel = [];
$pesanError  = null;

if ($pdoKoneksi instanceof PDO) {
    try {
        if ($adaTabel($pdoKoneksi, 'mata_pelajaran')) {
            $kolMapelTbl  = $ambilKolom($pdoKoneksi, 'mata_pelajaran');
            $namaMapelCol = 'nama_mapel';
            foreach (['nama_mapel', 'nama_mata_pelajaran', 'nama', 'mapel'] as $cand) {
                if (in_array($cand, $kolMapelTbl, true)) {
                    $namaMapelCol = $cand;
                    break;
                }
            }
            $stmtM = $pdoKoneksi->query("SELECT `id`, `{$namaMapelCol}` AS nama_mapel FROM `mata_pelajaran` ORDER BY `{$namaMapelCol}` ASC");
            if ($stmtM) {
                $daftarMapel = $stmtM->fetchAll(PDO::FETCH_ASSOC) ?: [];
            }
        }
    } catch (Throwable $e) {
        $pesanError = $e->getMessage();
    }
}

$tokenCsrf = function_exists('inputTokenKeamanan') ? inputTokenKeamanan() : '';
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2 ak-reveal">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Data Guru</h1>
    <p class="text-muted small mb-0">Tambah data guru baru dan buka halaman data guru per kelas (1–6).</p>
  </div>
  <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm">
    <i class="bi bi-arrow-left me-1"></i> Kembali ke Beranda
  </a>
</div>

<?php if ($pesanError !== null): ?>
  <div class="alert alert-warning rounded-3 ak-reveal" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    Kendala memuat data pendukung: <?= $escape($pesanError); ?>
  </div>
<?php endif; ?>

<div class="card akademika-card mb-4 ak-reveal">
  <div class="card-body p-4">
    <div class="mb-3 pb-2 border-bottom">
      <h2 class="h5 fw-bold text-tosca-dark mb-0">Tambah Data Guru</h2>
      <small class="text-muted">Pilih kelas (1–6) dan isi/pilih mata pelajaran guru lalu klik Simpan</small>
    </div>

    <form action="backend/pengolahan/pengendali/admin/GuruController.php" method="POST" class="row g-3">
      <?= $tokenCsrf; ?>
      <input type="hidden" name="aksi" value="tambah">
      <input type="hidden" name="status_aktif" value="1">

      <div class="col-12 col-md-4 col-lg-2">
        <label for="nipGuru" class="form-label small fw-semibold">NIP</label>
        <input type="text" id="nipGuru" name="nip" class="form-control" placeholder="Opsional">
      </div>

      <div class="col-12 col-md-8 col-lg-4">
        <label for="namaGuru" class="form-label small fw-semibold">Nama Lengkap Guru <span class="text-danger">*</span></label>
        <input type="text" id="namaGuru" name="nama_guru" class="form-control" placeholder="Nama lengkap guru" required>
      </div>

      <div class="col-12 col-md-4 col-lg-2">
        <label for="jkGuru" class="form-label small fw-semibold">Jenis Kelamin <span class="text-danger">*</span></label>
        <select id="jkGuru" name="jenis_kelamin" class="form-select" required>
          <option value="L">Laki-laki (L)</option>
          <option value="P">Perempuan (P)</option>
        </select>
      </div>

      <div class="col-12 col-md-4 col-lg-2">
        <label for="kelasGuru" class="form-label small fw-semibold">Kelas (1–6)</label>
        <select id="kelasGuru" name="kelas_id" class="form-select">
          <option value="">-- Pilih Kelas --</option>
          <?php foreach (['1', '2', '3', '4', '5', '6'] as $tgkOpt): ?>
            <option value="<?= $tgkOpt; ?>">Kelas <?= $tgkOpt; ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-12 col-md-4 col-lg-2">
        <label for="mapelGuru" class="form-label small fw-semibold">Mata Pelajaran</label>
        <input type="text" id="mapelGuru" name="mata_pelajaran" list="listMapelGuru" class="form-control" placeholder="Contoh: Matematika">
        <?php if ($daftarMapel !== []): ?>
          <datalist id="listMapelGuru">
            <?php foreach ($daftarMapel as $mp): ?>
              <option value="<?= $escape((string) ($mp['nama_mapel'] ?? '')); ?>"></option>
            <?php endforeach; ?>
          </datalist>
        <?php endif; ?>
      </div>

      <div class="col-12 col-md-4 col-lg-3">
        <label for="noHpGuru" class="form-label small fw-semibold">No. HP / Telepon</label>
        <input type="text" id="noHpGuru" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx">
      </div>

      <div class="col-12 col-md-4 col-lg-3">
        <label for="emailGuru" class="form-label small fw-semibold">Email</label>
        <input type="email" id="emailGuru" name="email" class="form-control" placeholder="opsional@email.com">
      </div>

      <div class="col-12 col-md-4 col-lg-4">
        <label for="alamatGuru" class="form-label small fw-semibold">Alamat</label>
        <input type="text" id="alamatGuru" name="alamat" class="form-control" placeholder="Alamat guru (opsional)">
      </div>

      <div class="col-12 col-lg-2 d-flex align-items-end">
        <button type="submit" class="btn btn-tosca w-100 fw-semibold">
          <i class="bi bi-plus-circle me-1"></i> Simpan
        </button>
      </div>
    </form>
  </div>
</div>

<div class="card akademika-card ak-reveal">
  <div class="card-body p-4">
    <div class="mb-3 pb-2 border-bottom">
      <h2 class="h5 fw-bold text-tosca-dark mb-0">Data Guru Per Kelas</h2>
      <small class="text-muted">Klik salah satu kotak kelas untuk membuka halaman data guru kelas tersebut</small>
    </div>

    <div class="row g-3">
      <?php foreach (['1', '2', '3', '4', '5', '6'] as $tgkAngka): ?>
        <div class="col-6 col-md-4 col-lg-2">
          <a href="index.php?halaman=guru_kelas&amp;tingkat=<?= $tgkAngka; ?>"
             class="card akademika-card akademika-card-hover text-decoration-none h-100 border">
            <div class="card-body p-3 text-center">
              <div class="fw-bold text-tosca-dark fs-5 mb-1">Kelas <?= $tgkAngka; ?></div>
              <div class="small text-muted">Data Guru</div>
            </div>
          </a>
        </div>
      <?php endforeach; ?>

      <div class="col-12 col-md-6">
        <a href="index.php?halaman=guru_kelas&amp;tingkat=tanpa_kelas"
           class="btn btn-outline-secondary w-100 py-2">
          <i class="bi bi-folder-x me-1"></i> Lihat Guru Belum Diatur Kelas
        </a>
      </div>

      <div class="col-12 col-md-6">
        <a href="index.php?halaman=guru_kelas&amp;tingkat=semua"
           class="btn btn-outline-tosca w-100 py-2">
          <i class="bi bi-people me-1"></i> Lihat Semua Data Guru
        </a>
      </div>
    </div>
  </div>
</div>