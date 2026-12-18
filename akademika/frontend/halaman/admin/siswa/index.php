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

$kandidatModelSiswa = [
    $rootPath . '/backend/pengolahan/model/Siswa.php',
    $rootPath . '/backend/pengolahan/model/SiswaModel.php',
];
foreach ($kandidatModelSiswa as $fileSiswa) {
    if (is_file($fileSiswa)) {
        require_once $fileSiswa;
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

$kataKunci   = isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '';
$filterKelas = isset($_GET['kelas_id']) ? (int) $_GET['kelas_id'] : 0;

$daftarSiswa = [];
$daftarKelas = [];

if ($pdo instanceof PDO) {
    try {
        if (class_exists('Siswa')) {
            $siswaModel  = new Siswa($pdo);
            $daftarSiswa = $siswaModel->ambilSemua(
                $kataKunci !== '' ? $kataKunci : null,
                $filterKelas > 0 ? $filterKelas : null
            );
        } elseif (class_exists('SiswaModel')) {
            $siswaModel  = new SiswaModel($pdo);
            $daftarSiswa = $siswaModel->ambilSemua(
                $kataKunci !== '' ? $kataKunci : null,
                $filterKelas > 0 ? $filterKelas : null
            );
        }
    } catch (Throwable $e) {
        echo '<div class="alert alert-warning rounded-3">Kendala memuat data siswa: ' . $escape($e->getMessage()) . '</div>';
    }

    try {
        if (class_exists('Kelas')) {
            $kelasModel  = new Kelas($pdo);
            $daftarKelas = $kelasModel->ambilSemua();
        } elseif (class_exists('KelasModel')) {
            $kelasModel  = new KelasModel($pdo);
            $daftarKelas = $kelasModel->ambilSemua();
        }
    } catch (Throwable $e) {
        // Biarkan daftarKelas kosong jika model/tabel belum tersedia
    }
}
?>
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Data Siswa</h1>
    <p class="text-muted small mb-0">Kelola profil dan penempatan kelas siswa.</p>
  </div>
  <button type="button" class="btn btn-tosca" data-bs-toggle="modal" data-bs-target="#modalTambahSiswa">
    <i class="bi bi-plus-lg me-1"></i> Tambah Siswa
  </button>
</div>

<div class="card akademika-card mb-4">
  <div class="card-body p-3 p-md-4">
    <form action="index.php" method="GET" class="row g-2 align-items-end">
      <input type="hidden" name="halaman" value="siswa">
      <div class="col-12 col-md-6">
        <label for="cariSiswa" class="form-label small fw-medium mb-1">Cari Nama / NIS / NISN</label>
        <input type="text" id="cariSiswa" name="cari" class="form-control" value="<?= $escape($kataKunci); ?>" placeholder="Ketik nama atau NIS...">
      </div>
      <div class="col-12 col-md-4">
        <label for="filterKelas" class="form-label small fw-medium mb-1">Filter Kelas</label>
        <select id="filterKelas" name="kelas_id" class="form-select">
          <option value="0">Semua Kelas</option>
          <?php foreach ($daftarKelas as $kls): ?>
            <option value="<?= (int) ($kls['id'] ?? 0); ?>" <?= $filterKelas === (int) ($kls['id'] ?? 0) ? 'selected' : ''; ?>>
              <?= $escape((string) ($kls['nama_kelas'] ?? '')); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-12 col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-tosca w-100"><i class="bi bi-search me-1"></i> Cari</button>
        <a href="index.php?halaman=siswa" class="btn btn-light border" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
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
            <th>NIS</th>
            <th>Nama Siswa</th>
            <th>L/P</th>
            <th>Kelas</th>
            <th>Status</th>
            <th class="text-end" style="width: 130px;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($daftarSiswa)): ?>
            <tr>
              <td colspan="7" class="text-center text-muted py-4">Tidak ada data siswa yang cocok atau model data siswa belum tersedia.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($daftarSiswa as $idx => $sw): ?>
              <tr>
                <td><?= $idx + 1; ?></td>
                <td><span class="badge text-bg-light border text-tosca-primary"><?= $escape((string) ($sw['nis'] ?? '-')); ?></span></td>
                <td class="fw-semibold"><?= $escape((string) ($sw['nama_siswa'] ?? '-')); ?></td>
                <td><?= $escape((string) ($sw['jenis_kelamin'] ?? '-')); ?></td>
                <td><?= $escape((string) ($sw['nama_kelas'] ?? 'Belum ada kelas')); ?></td>
                <td>
                  <?php if ((int) ($sw['status_aktif'] ?? 0) === 1): ?>
                    <span class="badge rounded-pill text-bg-success bg-opacity-75">Aktif</span>
                  <?php else: ?>
                    <span class="badge rounded-pill text-bg-secondary">Nonaktif</span>
                  <?php endif; ?>
                </td>
                <td class="text-end text-nowrap">
                  <button
                    type="button"
                    class="btn btn-sm btn-outline-tosca me-1"
                    data-bs-toggle="modal"
                    data-bs-target="#modalEditSiswa<?= (int) ($sw['id'] ?? 0); ?>"
                    title="Edit Siswa"
                  >
                    <i class="bi bi-pencil"></i>
                  </button>
                  <form action="backend/pengolahan/pengendali/admin/SiswaController.php" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus data siswa ini?');">
                    <?php if (function_exists('inputTokenKeamanan')): ?>
                      <?= inputTokenKeamanan(); ?>
                    <?php endif; ?>
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id" value="<?= (int) ($sw['id'] ?? 0); ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Siswa">
                      <i class="bi bi-trash"></i>
                    </button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal Tambah Siswa -->
<div class="modal fade" id="modalTambahSiswa" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content rounded-4 border-0 shadow">
      <form action="backend/pengolahan/pengendali/admin/SiswaController.php" method="POST">
        <?php if (function_exists('inputTokenKeamanan')): ?>
          <?= inputTokenKeamanan(); ?>
        <?php endif; ?>
        <input type="hidden" name="aksi" value="tambah">
        <div class="modal-header border-0 pb-0">
          <h5 class="modal-title fw-bold text-tosca-dark">Tambah Siswa</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label fw-medium">NIS</label>
              <input type="text" name="nis" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-medium">NISN</label>
              <input type="text" name="nisn" class="form-control">
            </div>
            <div class="col-md-8">
              <label class="form-label fw-medium">Nama Lengkap Siswa</label>
              <input type="text" name="nama_siswa" class="form-control" required>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-medium">Jenis Kelamin</label>
              <select name="jenis_kelamin" class="form-select" required>
                <option value="L">Laki-laki (L)</option>
                <option value="P">Perempuan (P)</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-medium">Tanggal Lahir</label>
              <input type="date" name="tanggal_lahir" class="form-control">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-medium">Kelas</label>
              <select name="kelas_id" class="form-select">
                <option value="0">-- Belum ditempatkan --</option>
                <?php foreach ($daftarKelas as $kls): ?>
                  <option value="<?= (int) ($kls['id'] ?? 0); ?>"><?= $escape((string) ($kls['nama_kelas'] ?? '')); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label fw-medium">Alamat</label>
              <textarea name="alamat" class="form-control" rows="2"></textarea>
            </div>
            <div class="col-12">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="status_aktif" id="tambahStatusSiswa" value="1" checked>
                <label class="form-check-label" for="tambahStatusSiswa">Siswa Aktif</label>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-tosca">Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Edit Siswa per Baris -->
<?php foreach ($daftarSiswa as $sw): ?>
  <div class="modal fade" id="modalEditSiswa<?= (int) ($sw['id'] ?? 0); ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content rounded-4 border-0 shadow">
        <form action="backend/pengolahan/pengendali/admin/SiswaController.php" method="POST">
          <?php if (function_exists('inputTokenKeamanan')): ?>
            <?= inputTokenKeamanan(); ?>
          <?php endif; ?>
          <input type="hidden" name="aksi" value="edit">
          <input type="hidden" name="id" value="<?= (int) ($sw['id'] ?? 0); ?>">
          <div class="modal-header border-0 pb-0">
            <h5 class="modal-title fw-bold text-tosca-dark">Edit Siswa</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label fw-medium">NIS</label>
                <input type="text" name="nis" class="form-control" value="<?= $escape((string) ($sw['nis'] ?? '')); ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-medium">NISN</label>
                <input type="text" name="nisn" class="form-control" value="<?= $escape((string) ($sw['nisn'] ?? '')); ?>">
              </div>
              <div class="col-md-8">
                <label class="form-label fw-medium">Nama Lengkap Siswa</label>
                <input type="text" name="nama_siswa" class="form-control" value="<?= $escape((string) ($sw['nama_siswa'] ?? '')); ?>" required>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-medium">Jenis Kelamin</label>
                <select name="jenis_kelamin" class="form-select" required>
                  <option value="L" <?= (string) ($sw['jenis_kelamin'] ?? '') === 'L' ? 'selected' : ''; ?>>Laki-laki (L)</option>
                  <option value="P" <?= (string) ($sw['jenis_kelamin'] ?? '') === 'P' ? 'selected' : ''; ?>>Perempuan (P)</option>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-medium">Tanggal Lahir</label>
                <input type="date" name="tanggal_lahir" class="form-control" value="<?= $escape((string) ($sw['tanggal_lahir'] ?? '')); ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label fw-medium">Kelas</label>
                <select name="kelas_id" class="form-select">
                  <option value="0">-- Belum ditempatkan --</option>
                  <?php foreach ($daftarKelas as $kls): ?>
                    <option value="<?= (int) ($kls['id'] ?? 0); ?>" <?= (int) ($sw['kelas_id'] ?? 0) === (int) ($kls['id'] ?? 0) ? 'selected' : ''; ?>>
                      <?= $escape((string) ($kls['nama_kelas'] ?? '')); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-12">
                <label class="form-label fw-medium">Alamat</label>
                <textarea name="alamat" class="form-control" rows="2"><?= $escape((string) ($sw['alamat'] ?? '')); ?></textarea>
              </div>
              <div class="col-12">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" name="status_aktif" id="editStatusSiswa<?= (int) ($sw['id'] ?? 0); ?>" value="1" <?= (int) ($sw['status_aktif'] ?? 0) === 1 ? 'checked' : ''; ?>>
                  <label class="form-check-label" for="editStatusSiswa<?= (int) ($sw['id'] ?? 0); ?>">Siswa Aktif</label>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer border-0 pt-0">
            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-tosca">Perbarui</button>
          </div>
        </form>
      </div>
    </div>
  </div>
<?php endforeach; ?>