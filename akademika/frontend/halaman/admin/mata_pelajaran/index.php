<?php

declare(strict_types=1);

$rootPath = dirname(__DIR__, 4);

$fileAuth = $rootPath . '/backend/pengolahan/perantara/PerantaraAutentikasi.php';
if (is_file($fileAuth)) {
    require_once $fileAuth;
}

foreach ([
    $rootPath . '/backend/pengolahan/model/MataPelajaran.php',
    $rootPath . '/backend/pengolahan/model/MataPelajaranModel.php',
    $rootPath . '/backend/pengolahan/model/Mapel.php',
] as $fileMapel) {
    if (is_file($fileMapel)) {
        require_once $fileMapel;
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

$kataKunci    = isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '';
$daftarMapel  = [];
$pesanError   = null;
$pdoKoneksi   = (isset($pdo) && $pdo instanceof PDO) ? $pdo : null;

if ($pdoKoneksi instanceof PDO) {
    try {
        if (class_exists('MataPelajaran')) {
            $mapelModel  = new MataPelajaran($pdoKoneksi);
            $daftarMapel = method_exists($mapelModel, 'ambilSemua') ? $mapelModel->ambilSemua() : [];
        } elseif (class_exists('MataPelajaranModel')) {
            $mapelModel  = new MataPelajaranModel($pdoKoneksi);
            $daftarMapel = method_exists($mapelModel, 'ambilSemua') ? $mapelModel->ambilSemua() : [];
        } elseif (class_exists('Mapel')) {
            $mapelModel  = new Mapel($pdoKoneksi);
            $daftarMapel = method_exists($mapelModel, 'ambilSemua') ? $mapelModel->ambilSemua() : [];
        } else {
            foreach (['mata_pelajaran', 'mapel', 'subjects'] as $tabelMapel) {
                $cek = $pdoKoneksi->query("SHOW TABLES LIKE " . $pdoKoneksi->quote($tabelMapel));
                if ($cek && $cek->fetchColumn()) {
                    $stmt = $pdoKoneksi->query("SELECT * FROM `{$tabelMapel}` ORDER BY id DESC");
                    if ($stmt) {
                        $daftarMapel = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                    }
                    break;
                }
            }
        }

        if ($kataKunci !== '' && $daftarMapel !== []) {
            $needle      = mb_strtolower($kataKunci);
            $daftarMapel = array_values(array_filter($daftarMapel, static function ($row) use ($needle): bool {
                $nama = mb_strtolower((string) ($row['nama_mapel'] ?? ($row['nama_mata_pelajaran'] ?? ($row['nama'] ?? ''))));
                $kode = mb_strtolower((string) ($row['kode_mapel'] ?? ($row['kode'] ?? '')));
                return str_contains($nama, $needle) || str_contains($kode, $needle);
            }));
        }
    } catch (Throwable $e) {
        $pesanError = $e->getMessage();
    }
}
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2 ak-reveal">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Mata Pelajaran</h1>
    <p class="text-muted small mb-0">Kelola daftar mata pelajaran pada kurikulum sekolah.</p>
  </div>
  <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm">
    <i class="bi bi-arrow-left me-1"></i> Kembali ke Beranda
  </a>
</div>

<?php if ($pesanError !== null): ?>
  <div class="alert alert-warning rounded-3 ak-reveal" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    Kendala memuat data mata pelajaran: <?= $escape($pesanError); ?>
  </div>
<?php endif; ?>

<div class="card akademika-card mb-4 ak-reveal">
  <div class="card-body p-3 p-md-4">
    <form action="index.php" method="GET" class="row g-2 align-items-end">
      <input type="hidden" name="halaman" value="mata_pelajaran">
      <div class="col-12 col-md-9">
        <label for="cariMapel" class="form-label small fw-medium mb-1">Cari Kode / Nama Mata Pelajaran</label>
        <input type="text" id="cariMapel" name="cari" class="form-control" value="<?= $escape($kataKunci); ?>" placeholder="Ketik kode atau nama mata pelajaran...">
      </div>
      <div class="col-12 col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-tosca w-100"><i class="bi bi-search me-1"></i> Cari</button>
        <a href="index.php?halaman=mata_pelajaran" class="btn btn-light border" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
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
            <th>Kode</th>
            <th>Nama Mata Pelajaran</th>
            <th>Kelompok / Keterangan</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($daftarMapel)): ?>
            <tr>
              <td colspan="4" class="text-center text-muted py-4">Tidak ada data mata pelajaran yang ditampilkan.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($daftarMapel as $idx => $mp): ?>
              <tr>
                <td><?= $idx + 1; ?></td>
                <td><span class="badge text-bg-light border text-tosca-primary"><?= $escape((string) ($mp['kode_mapel'] ?? ($mp['kode'] ?? '-'))); ?></span></td>
                <td class="fw-semibold"><?= $escape((string) ($mp['nama_mapel'] ?? ($mp['nama_mata_pelajaran'] ?? ($mp['nama'] ?? '-')))); ?></td>
                <td><?= $escape((string) ($mp['kelompok'] ?? ($mp['keterangan'] ?? '-'))); ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>