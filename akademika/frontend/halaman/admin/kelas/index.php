<?php

declare(strict_types=1);

PerantaraPeran::wajibRole(['admin'], 'index.php');

$kelasModel = new Kelas($pdo);
$daftarKelas = $kelasModel->ambilSemua();
?>
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Data Kelas</h1>
    <p class="text-muted small mb-0">Kelola daftar kelas aktif di sekolah.</p>
  </div>
  <button type="button" class="btn btn-tosca" data-bs-toggle="modal" data-bs-target="#modalTambahKelas">
    <i class="bi bi-plus-lg me-1"></i> Tambah Kelas
  </button>
</div>

<div class="card akademika-card">
  <div class="card-body p-4">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th style="width: 60px;">No</th>
            <th>Kode</th>
            <th>Nama Kelas</th>
            <th>Tingkat</th>
            <th>Keterangan</th>
            <th class="text-end" style="width: 140px;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($daftarKelas)): ?>
            <tr>
              <td colspan="6" class="text-center text-muted py-4">Belum ada data kelas.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($daftarKelas as $idx => $kls): ?>
              <tr>
                <td><?= $idx + 1; ?></td>
                <td><span class="badge text-bg-light border text-tosca-primary"><?= escapeHtml((string) $kls['kode_kelas']); ?></span></td>
                <td class="fw-semibold"><?= escapeHtml((string) $kls['nama_kelas']); ?></td>
                <td><?= escapeHtml((string) $kls['tingkat']); ?></td>
                <td class="small text-muted"><?= escapeHtml((string) ($kls['keterangan'] ?? '-')); ?></td>
                <td class="text-end text-nowrap">
                  <button
                    type="button"
                    class="btn btn-sm btn-outline-tosca me-1"
                    data-bs-toggle="modal"
                    data-bs-target="#modalEditKelas<?= (int) $kls['id']; ?>"
                    title="Edit Kelas"
                  >
                    <i class="bi bi-pencil"></i>
                  </button>
                  <form action="backend/pengolahan/pengendali/admin/KelasController.php" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus kelas ini?');">
                    <?= inputTokenKeamanan(); ?>
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id" value="<?= (int) $kls['id']; ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Kelas">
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

<!-- Modal Tambah Kelas -->
<div class="modal fade" id="modalTambahKelas" tabindex="-1" aria-labelledby="labelModalTambahKelas" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content rounded-4 border-0 shadow">
      <form action="backend/pengolahan/pengendali/admin/KelasController.php" method="POST">
        <?= inputTokenKeamanan(); ?>
        <input type="hidden" name="aksi" value="tambah">
        <div class="modal-header border-0 pb-0">
          <h5 class="modal-title fw-bold text-tosca-dark" id="labelModalTambahKelas">Tambah Kelas</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-medium">Kode Kelas</label>
            <input type="text" name="kode_kelas" class="form-control" placeholder="Contoh: VI-A" required>
          </div>
          <div class="mb-3">
            <label class="form-label fw-medium">Nama Kelas</label>
            <input type="text" name="nama_kelas" class="form-control" placeholder="Contoh: Kelas VI A" required>
          </div>
          <div class="mb-3">
            <label class="form-label fw-medium">Tingkat</label>
            <input type="text" name="tingkat" class="form-control" placeholder="Contoh: VI" required>
          </div>
          <div class="mb-0">
            <label class="form-label fw-medium">Keterangan</label>
            <input type="text" name="keterangan" class="form-control" placeholder="Opsional">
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

<!-- Modal Edit Kelas per Baris -->
<?php foreach ($daftarKelas as $kls): ?>
  <div class="modal fade" id="modalEditKelas<?= (int) $kls['id']; ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content rounded-4 border-0 shadow">
        <form action="backend/pengolahan/pengendali/admin/KelasController.php" method="POST">
          <?= inputTokenKeamanan(); ?>
          <input type="hidden" name="aksi" value="edit">
          <input type="hidden" name="id" value="<?= (int) $kls['id']; ?>">
          <div class="modal-header border-0 pb-0">
            <h5 class="modal-title fw-bold text-tosca-dark">Edit Kelas</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label fw-medium">Kode Kelas</label>
              <input type="text" name="kode_kelas" class="form-control" value="<?= escapeHtml((string) $kls['kode_kelas']); ?>" required>
            </div>
            <div class="mb-3">
              <label class="form-label fw-medium">Nama Kelas</label>
              <input type="text" name="nama_kelas" class="form-control" value="<?= escapeHtml((string) $kls['nama_kelas']); ?>" required>
            </div>
            <div class="mb-3">
              <label class="form-label fw-medium">Tingkat</label>
              <input type="text" name="tingkat" class="form-control" value="<?= escapeHtml((string) $kls['tingkat']); ?>" required>
            </div>
            <div class="mb-0">
              <label class="form-label fw-medium">Keterangan</label>
              <input type="text" name="keterangan" class="form-control" value="<?= escapeHtml((string) ($kls['keterangan'] ?? '')); ?>">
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