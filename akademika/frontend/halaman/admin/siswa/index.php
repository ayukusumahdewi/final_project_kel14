<?php

declare(strict_types=1);

PerantaraPeran::wajibRole(['admin'], 'index.php');

$siswaModel = new Siswa($pdo);
$kelasModel = new Kelas($pdo);

$kataKunci = isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '';
$filterKelas = isset($_GET['kelas_id']) ? (int) $_GET['kelas_id'] : 0;

$daftarSiswa = $siswaModel->ambilSemua(
    $kataKunci !== '' ? $kataKunci : null,
    $filterKelas > 0 ? $filterKelas : null
);
$daftarKelas = $kelasModel->ambilSemua();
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
        <input type="text" id="cariSiswa" name="cari" class="form-control" value="<?= escapeHtml($kataKunci); ?>" placeholder="Ketik nama atau NIS...">
      </div>
      <div class="col-12 col-md-4">
        <label for="filterKelas" class="form-label small fw-medium mb-1">Filter Kelas</label>
        <select id="filterKelas" name="kelas_id" class="form-select">
          <option value="0">Semua Kelas</option>
          <?php foreach ($daftarKelas as $kls): ?>
            <option value="<?= (int) $kls['id']; ?>" <?= $filterKelas === (int) $kls['id'] ? 'selected' : ''; ?>>
              <?= escapeHtml((string) $kls['nama_kelas']); ?>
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
              <td colspan="7" class="text-center text-muted py-4">Tidak ada data siswa yang cocok.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($daftarSiswa as $idx => $sw): ?>
              <tr>
                <td><?= $idx + 1; ?></td>
                <td><span class="badge text-bg-light border text-tosca-primary"><?= escapeHtml((string) $sw['nis']); ?></span></td>
                <td class="fw-semibold"><?= escapeHtml((string) $sw['nama_siswa']); ?></td>
                <td><?= escapeHtml((string) $sw['jenis_kelamin']); ?></td>
                <td><?= escapeHtml((string) ($sw['nama_kelas'] ?? 'Belum ada kelas')); ?></td>
                <td>
                  <?php if ((int) $sw['status_aktif'] === 1): ?>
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
                    data-bs-target="#modalEditSiswa<?= (int) $sw['id']; ?>"
                    title="Edit Siswa"
                  >
                    <i class="bi bi-pencil"></i>
                  </button>
                  <form action="backend/pengolahan/pengendali/admin/SiswaController.php" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus data siswa ini?');">
                    <?= inputTokenKeamanan(); ?>
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id" value="<?= (int) $sw['id']; ?>">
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
        <?= inputTokenKeamanan(); ?>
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
                  <option value="<?= (int) $kls['id']; ?>"><?= escapeHtml((string) $kls['nama_kelas']); ?></option>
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
  <div class="modal fade" id="modalEditSiswa<?= (int) $sw['id']; ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content rounded-4 border-0 shadow">
        <form action="backend/pengolahan/pengendali/admin/SiswaController.php" method="POST">
          <?= inputTokenKeamanan(); ?>
          <input type="hidden" name="aksi" value="edit">
          <input type="hidden" name="id" value="<?= (int) $sw['id']; ?>">
          <div class="modal-header border-0 pb-0">
            <h5 class="modal-title fw-bold text-tosca-dark">Edit Siswa</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label fw-medium">NIS</label>
                <input type="text" name="nis" class="form-control" value="<?= escapeHtml((string) $sw['nis']); ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-medium">NISN</label>
                <input type="text" name="nisn" class="form-control" value="<?= escapeHtml((string) ($sw['nisn'] ?? '')); ?>">
              </div>
              <div class="col-md-8">
                <label class="form-label fw-medium">Nama Lengkap Siswa</label>
                <input type="text" name="nama_siswa" class="form-control" value="<?= escapeHtml((string) $sw['nama_siswa']); ?>" required>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-medium">Jenis Kelamin</label>
                <select name="jenis_kelamin" class="form-select" required>
                  <option value="L" <?= (string) $sw['jenis_kelamin'] === 'L' ? 'selected' : ''; ?>>Laki-laki (L)</option>
                  <option value="P" <?= (string) $sw['jenis_kelamin'] === 'P' ? 'selected' : ''; ?>>Perempuan (P)</option>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-medium">Tanggal Lahir</label>
                <input type="date" name="tanggal_lahir" class="form-control" value="<?= escapeHtml((string) ($sw['tanggal_lahir'] ?? '')); ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label fw-medium">Kelas</label>
                <select name="kelas_id" class="form-select">
                  <option value="0">-- Belum ditempatkan --</option>
                  <?php foreach ($daftarKelas as $kls): ?>
                    <option value="<?= (int) $kls['id']; ?>" <?= (int) ($sw['kelas_id'] ?? 0) === (int) $kls['id'] ? 'selected' : ''; ?>>
                      <?= escapeHtml((string) $kls['nama_kelas']); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-12">
                <label class="form-label fw-medium">Alamat</label>
                <textarea name="alamat" class="form-control" rows="2"><?= escapeHtml((string) ($sw['alamat'] ?? '')); ?></textarea>
              </div>
              <div class="col-12">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" name="status_aktif" id="editStatusSiswa<?= (int) $sw['id']; ?>" value="1" <?= (int) $sw['status_aktif'] === 1 ? 'checked' : ''; ?>>
                  <label class="form-check-label" for="editStatusSiswa<?= (int) $sw['id']; ?>">Siswa Aktif</label>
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