<?php

declare(strict_types=1);

$rootPath = dirname(__DIR__, 4);

$kandidatPerantaraPeran = [
    $rootPath . '/backend/pengolahan/perantara/PerantaraPeran.php',
    $rootPath . '/backend/pengolahan/perantara/PerantaraAutentikasi.php',
];
foreach ($kandidatPerantaraPeran as $filePerantara) {
    if (is_file($filePerantara)) {
        require_once $filePerantara;
    }
}

$kandidatModelGuru = [
    $rootPath . '/backend/pengolahan/model/Guru.php',
    $rootPath . '/backend/pengolahan/model/GuruModel.php',
];
foreach ($kandidatModelGuru as $fileGuru) {
    if (is_file($fileGuru)) {
        require_once $fileGuru;
        break;
    }
}

$kandidatModelKelas = [
    $rootPath . '/backend/pengolahan/model/Kelas.php',
    $rootPath . '/backend/pengolahan/model/KelasModel.php',
];
foreach ($kandidatModelKelas as $fileKelas) {
    if (is_file($fileKelas)) {
        require_once $fileKelas;
        break;
    }
}

$escape = static function (string $teks): string {
    return function_exists('escapeHtml') ? escapeHtml($teks) : htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
};

if (class_exists('PerantaraPeran') && method_exists('PerantaraPeran', 'wajibRole')) {
    PerantaraPeran::wajibRole(['admin'], 'index.php');
} else {
    $roleCek = strtolower((string) ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? '')));
    if ($roleCek !== 'admin') {
        echo '<div class="alert alert-danger rounded-3">Akses ditolak. Halaman ini khusus Admin.</div>';
        return;
    }
}

$kataKunci  = isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '';
$daftarGuru = [];

if (isset($pdo) && $pdo instanceof PDO) {
    try {
        if (class_exists('Guru')) {
            $guruModel  = new Guru($pdo);
            $daftarGuru = method_exists($guruModel, 'ambilSemua')
                ? $guruModel->ambilSemua($kataKunci !== '' ? $kataKunci : null)
                : [];
        } elseif (class_exists('GuruModel')) {
            $guruModel  = new GuruModel($pdo);
            $daftarGuru = method_exists($guruModel, 'ambilSemua')
                ? $guruModel->ambilSemua($kataKunci !== '' ? $kataKunci : null)
                : [];
        }
    } catch (Throwable $e) {
        echo '<div class="alert alert-warning rounded-3">Kendala memuat data guru: ' . $escape($e->getMessage()) . '</div>';
    }
}
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Data Guru</h1>
    <p class="text-muted small mb-0">Kelola data tenaga pendidik dan akun guru.</p>
  </div>
  <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm">
    <i class="bi bi-arrow-left me-1"></i> Kembali ke Beranda
  </a>
</div>

<div class="card akademika-card mb-4">
  <div class="card-body p-3 p-md-4">
    <form action="index.php" method="GET" class="row g-2 align-items-end">
      <input type="hidden" name="halaman" value="guru">
      <div class="col-12 col-md-9">
        <label for="cariGuru" class="form-label small fw-medium mb-1">Cari Nama / NIP / Username</label>
        <input type="text" id="cariGuru" name="cari" class="form-control" value="<?= $escape($kataKunci); ?>" placeholder="Ketik nama atau NIP guru...">
      </div>
      <div class="col-12 col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-tosca w-100"><i class="bi bi-search me-1"></i> Cari</button>
        <a href="index.php?halaman=guru" class="btn btn-light border" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
      </div>
    </form>
  </div>
</div>

<div class="card akademika-card">
  <div class="card-body p-4">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th style="width: 55px;">No</th>
            <th>NIP</th>
            <th>Nama Guru</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($daftarGuru)): ?>
            <tr>
              <td colspan="4" class="text-center text-muted py-4">Tidak ada data guru yang cocok atau model data guru belum tersedia.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($daftarGuru as $idx => $gr): ?>
              <tr>
                <td><?= $idx + 1; ?></td>
                <td><span class="badge text-bg-light border text-tosca-primary"><?= $escape((string) ($gr['nip'] ?? '-')); ?></span></td>
                <td class="fw-semibold"><?= $escape((string) ($gr['nama_guru'] ?? ($gr['nama_lengkap'] ?? '-'))); ?></td>
                <td>
                  <?php if ((int) ($gr['status_aktif'] ?? 1) === 1): ?>
                    <span class="badge rounded-pill text-bg-success bg-opacity-75">Aktif</span>
                  <?php else: ?>
                    <span class="badge rounded-pill text-bg-secondary">Nonaktif</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>