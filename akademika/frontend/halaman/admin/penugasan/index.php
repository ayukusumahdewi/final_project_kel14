<?php

declare(strict_types=1);

$rootPath = dirname(__DIR__, 4);

$fileAuth = $rootPath . '/backend/pengolahan/perantara/PerantaraAutentikasi.php';
if (is_file($fileAuth)) {
    require_once $fileAuth;
}

foreach ([
    $rootPath . '/backend/pengolahan/model/Penugasan.php',
    $rootPath . '/backend/pengolahan/model/PenugasanGuru.php',
    $rootPath . '/backend/pengolahan/model/PenugasanModel.php',
] as $filePenugasan) {
    if (is_file($filePenugasan)) {
        require_once $filePenugasan;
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

$kataKunci       = isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '';
$daftarPenugasan = [];
$pesanError      = null;
$pdoKoneksi      = (isset($pdo) && $pdo instanceof PDO) ? $pdo : null;

if ($pdoKoneksi instanceof PDO) {
    try {
        if (class_exists('Penugasan')) {
            $model           = new Penugasan($pdoKoneksi);
            $daftarPenugasan = method_exists($model, 'ambilSemua') ? $model->ambilSemua() : [];
        } elseif (class_exists('PenugasanGuru')) {
            $model           = new PenugasanGuru($pdoKoneksi);
            $daftarPenugasan = method_exists($model, 'ambilSemua') ? $model->ambilSemua() : [];
        } elseif (class_exists('PenugasanModel')) {
            $model           = new PenugasanModel($pdoKoneksi);
            $daftarPenugasan = method_exists($model, 'ambilSemua') ? $model->ambilSemua() : [];
        } else {
            foreach (['penugasan_guru', 'penugasan', 'pengajaran', 'guru_kelas'] as $tabelPenugasan) {
                $cek = $pdoKoneksi->query("SHOW TABLES LIKE " . $pdoKoneksi->quote($tabelPenugasan));
                if ($cek && $cek->fetchColumn()) {
                    $stmt = $pdoKoneksi->query("SELECT * FROM `{$tabelPenugasan}` ORDER BY id DESC");
                    if ($stmt) {
                        $daftarPenugasan = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                    }
                    break;
                }
            }
        }

        if ($kataKunci !== '' && $daftarPenugasan !== []) {
            $needle          = mb_strtolower($kataKunci);
            $daftarPenugasan = array_values(array_filter($daftarPenugasan, static function ($row) use ($needle): bool {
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
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Penugasan Guru &amp; Wali Kelas</h1>
    <p class="text-muted small mb-0">Kelola pembagian guru mata pelajaran dan wali kelas per rombongan belajar.</p>
  </div>
  <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm">
    <i class="bi bi-arrow-left me-1"></i> Kembali ke Beranda
  </a>
</div>

<?php if ($pesanError !== null): ?>
  <div class="alert alert-warning rounded-3 ak-reveal" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    Kendala memuat data penugasan: <?= $escape($pesanError); ?>
  </div>
<?php endif; ?>

<div class="card akademika-card mb-4 ak-reveal">
  <div class="card-body p-3 p-md-4">
    <form action="index.php" method="GET" class="row g-2 align-items-end">
      <input type="hidden" name="halaman" value="penugasan">
      <div class="col-12 col-md-9">
        <label for="cariPenugasan" class="form-label small fw-medium mb-1">Cari Penugasan</label>
        <input type="text" id="cariPenugasan" name="cari" class="form-control" value="<?= $escape($kataKunci); ?>" placeholder="Ketik nama guru, kelas, atau mata pelajaran...">
      </div>
      <div class="col-12 col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-tosca w-100"><i class="bi bi-search me-1"></i> Cari</button>
        <a href="index.php?halaman=penugasan" class="btn btn-light border" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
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
            <th>Guru / Wali Kelas</th>
            <th>Kelas</th>
            <th>Mata Pelajaran / Peran</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($daftarPenugasan)): ?>
            <tr>
              <td colspan="4" class="text-center text-muted py-4">Tidak ada data penugasan yang ditampilkan.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($daftarPenugasan as $idx => $pg): ?>
              <tr>
                <td><?= $idx + 1; ?></td>
                <td class="fw-semibold"><?= $escape((string) ($pg['nama_guru'] ?? ($pg['guru_id'] ?? '-'))); ?></td>
                <td><?= $escape((string) ($pg['nama_kelas'] ?? ($pg['kelas_id'] ?? '-'))); ?></td>
                <td><?= $escape((string) ($pg['nama_mapel'] ?? ($pg['jenis_penugasan'] ?? ($pg['peran'] ?? '-')))); ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>