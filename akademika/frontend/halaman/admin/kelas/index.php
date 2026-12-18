<?php

declare(strict_types=1);

$rootPath = dirname(__DIR__, 4);

$fileAuth = $rootPath . '/backend/pengolahan/perantara/PerantaraAutentikasi.php';
if (is_file($fileAuth)) {
    require_once $fileAuth;
}

foreach ([$rootPath . '/backend/pengolahan/model/Kelas.php', $rootPath . '/backend/pengolahan/model/KelasModel.php'] as $fileKelas) {
    if (is_file($fileKelas)) {
        require_once $fileKelas;
        break;
    }
}

$escape = static function (string $teks): string {
    return function_exists('escapeHtml') ? escapeHtml($teks) : htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
};

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if ($roleCek !== 'admin') {
    echo '<div class="alert alert-danger rounded-3">Akses ditolak. Halaman ini khusus Admin.</div>';
    return;
}

$kataKunci   = isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '';
$daftarKelas = [];
$pesanError  = null;
$pdoKoneksi  = (isset($pdo) && $pdo instanceof PDO) ? $pdo : null;

if ($pdoKoneksi instanceof PDO) {
    try {
        if (class_exists('Kelas')) {
            $kelasModel  = new Kelas($pdoKoneksi);
            $daftarKelas = method_exists($kelasModel, 'ambilSemua') ? $kelasModel->ambilSemua() : [];
        } elseif (class_exists('KelasModel')) {
            $kelasModel  = new KelasModel($pdoKoneksi);
            $daftarKelas = method_exists($kelasModel, 'ambilSemua') ? $kelasModel->ambilSemua() : [];
        } else {
            foreach (['kelas', 'data_kelas', 'rombel'] as $tabelKelas) {
                $cek = $pdoKoneksi->query("SHOW TABLES LIKE " . $pdoKoneksi->quote($tabelKelas));
                if ($cek && $cek->fetchColumn()) {
                    $stmt = $pdoKoneksi->query("SELECT * FROM `{$tabelKelas}` ORDER BY id DESC");
                    if ($stmt) {
                        $daftarKelas = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                    }
                    break;
                }
            }
        }

        if ($kataKunci !== '' && $daftarKelas !== []) {
            $needle = mb_strtolower($kataKunci);
            $daftarKelas = array_values(array_filter($daftarKelas, static function ($row) use ($needle): bool {
                $nama = mb_strtolower((string) ($row['nama_kelas'] ?? ($row['nama'] ?? '')));
                return str_contains($nama, $needle);
            }));
        }
    } catch (Throwable $e) {
        $pesanError = $e->getMessage();
    }
}
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2 ak-reveal">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Data Kelas</h1>
    <p class="text-muted small mb-0">Kelola daftar kelas atau rombongan belajar.</p>
  </div>
  <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm">
    <i class="bi bi-arrow-left me-1"></i> Kembali ke Beranda
  </a>
</div>

<?php if ($pesanError !== null): ?>
  <div class="alert alert-warning rounded-3 ak-reveal" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    Kendala memuat data kelas: <?= $escape($pesanError); ?>
  </div>
<?php endif; ?>

<div class="card akademika-card mb-4 ak-reveal">
  <div class="card-body p-3 p-md-4">
    <form action="index.php" method="GET" class="row g-2 align-items-end">
      <input type="hidden" name="halaman" value="kelas">
      <div class="col-12 col-md-9">
        <label for="cariKelas" class="form-label small fw-medium mb-1">Cari Nama Kelas</label>
        <input type="text" id="cariKelas" name="cari" class="form-control" value="<?= $escape($kataKunci); ?>" placeholder="Contoh: X IPA 1...">
      </div>
      <div class="col-12 col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-tosca w-100"><i class="bi bi-search me-1"></i> Cari</button>
        <a href="index.php?halaman=kelas" class="btn btn-light border" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
      </div>
    </form>
  </div>
</div>

<div class="card akademika-card ak-reveal">
  <div class="card-body p-4">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th style="width: 55px;">No</th>
            <th>Nama Kelas</th>
            <th>Tingkat / Keterangan</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($daftarKelas)): ?>
            <tr>
              <td colspan="3" class="text-center text-muted py-4">Tidak ada data kelas yang ditampilkan.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($daftarKelas as $idx => $kls): ?>
              <tr>
                <td><?= $idx + 1; ?></td>
                <td class="fw-semibold"><?= $escape((string) ($kls['nama_kelas'] ?? ($kls['nama'] ?? '-'))); ?></td>
                <td><?= $escape((string) ($kls['tingkat'] ?? ($kls['keterangan'] ?? '-'))); ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>