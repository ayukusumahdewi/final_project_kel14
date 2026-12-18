<?php

declare(strict_types=1);

$rootPath = dirname(__DIR__, 4);

$fileAuth = $rootPath . '/backend/pengolahan/perantara/PerantaraAutentikasi.php';
if (is_file($fileAuth)) {
    require_once $fileAuth;
}

foreach ([
    $rootPath . '/backend/pengolahan/model/Laporan.php',
    $rootPath . '/backend/pengolahan/model/LaporanAkademik.php',
    $rootPath . '/backend/pengolahan/model/Nilai.php',
] as $fileLaporan) {
    if (is_file($fileLaporan)) {
        require_once $fileLaporan;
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

$kataKunci     = isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '';
$daftarLaporan = [];
$pesanError    = null;
$pdoKoneksi    = (isset($pdo) && $pdo instanceof PDO) ? $pdo : null;

if ($pdoKoneksi instanceof PDO) {
    try {
        if (class_exists('Laporan')) {
            $model         = new Laporan($pdoKoneksi);
            $daftarLaporan = method_exists($model, 'ambilSemua') ? $model->ambilSemua() : [];
        } elseif (class_exists('LaporanAkademik')) {
            $model         = new LaporanAkademik($pdoKoneksi);
            $daftarLaporan = method_exists($model, 'ambilSemua') ? $model->ambilSemua() : [];
        } elseif (class_exists('Nilai')) {
            $model         = new Nilai($pdoKoneksi);
            $daftarLaporan = method_exists($model, 'ambilSemua') ? $model->ambilSemua() : [];
        } else {
            foreach (['laporan_akademik', 'nilai', 'nilai_siswa', 'rapor'] as $tabelLaporan) {
                $cek = $pdoKoneksi->query("SHOW TABLES LIKE " . $pdoKoneksi->quote($tabelLaporan));
                if ($cek && $cek->fetchColumn()) {
                    $stmt = $pdoKoneksi->query("SELECT * FROM `{$tabelLaporan}` ORDER BY id DESC");
                    if ($stmt) {
                        $daftarLaporan = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                    }
                    break;
                }
            }
        }

        if ($kataKunci !== '' && $daftarLaporan !== []) {
            $needle        = mb_strtolower($kataKunci);
            $daftarLaporan = array_values(array_filter($daftarLaporan, static function ($row) use ($needle): bool {
                $teks = mb_strtolower(json_encode($row, JSON_UNESCAPED_UNICODE) ?: '');
                return str_contains($teks, $needle);
            }));
        }
    } catch (Throwable $e) {
        $pesanError = $e->getMessage();
    }
}
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2 ak-reveal">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Laporan Akademik</h1>
    <p class="text-muted small mb-0">Rekap data nilai, ketuntasan KKM, dan laporan akademik siswa.</p>
  </div>
  <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm">
    <i class="bi bi-arrow-left me-1"></i> Kembali ke Beranda
  </a>
</div>

<?php if ($pesanError !== null): ?>
  <div class="alert alert-warning rounded-3 ak-reveal" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    Kendala memuat laporan akademik: <?= $escape($pesanError); ?>
  </div>
<?php endif; ?>

<div class="card akademika-card mb-4 ak-reveal">
  <div class="card-body p-3 p-md-4">
    <form action="index.php" method="GET" class="row g-2 align-items-end">
      <input type="hidden" name="halaman" value="laporan">
      <div class="col-12 col-md-9">
        <label for="cariLaporan" class="form-label small fw-medium mb-1">Cari Data Laporan</label>
        <input type="text" id="cariLaporan" name="cari" class="form-control" value="<?= $escape($kataKunci); ?>" placeholder="Ketik nama siswa, kelas, atau mata pelajaran...">
      </div>
      <div class="col-12 col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-tosca w-100"><i class="bi bi-search me-1"></i> Cari</button>
        <a href="index.php?halaman=laporan" class="btn btn-light border" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
      </div>
    </form>
  </div>
</div>

<div class="card akademika-card ak-reveal">
  <div class="card-body p-4">
    <?php if (empty($daftarLaporan)): ?>
      <div class="text-center py-4 text-muted">
        <i class="bi bi-file-earmark-bar-graph fs-2 d-block mb-2"></i>
        Belum ada data laporan akademik yang ditampilkan.
      </div>
    <?php else: ?>
      <?php $kolomKeys = array_keys($daftarLaporan[0]); ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th style="width: 55px;">No</th>
              <?php foreach ($kolomKeys as $col): ?>
                <th><?= $escape(ucwords(str_replace('_', ' ', (string) $col))); ?></th>
              <?php endforeach; ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($daftarLaporan as $idx => $lap): ?>
              <tr>
                <td><?= $idx + 1; ?></td>
                <?php foreach ($kolomKeys as $col): ?>
                  <td><?= $escape((string) ($lap[$col] ?? '-')); ?></td>
                <?php endforeach; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>