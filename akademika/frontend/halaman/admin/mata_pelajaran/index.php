<?php

declare(strict_types=1);

PerantaraPeran::wajibRole(['admin'], 'index.php');

$mapelModel  = new MataPelajaran($pdo);
$daftarMapel = $mapelModel->ambilSemua();
$tokenForm   = buatTokenKeamanan();
?>
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Data Mata Pelajaran</h1>
    <p class="text-muted small mb-0">Kelola daftar mata pelajaran yang diajarkan di sekolah.</p>
  </div>
  <button type="button" class="btn btn-tosca" data-bs-toggle="modal" data-bs-target="#modalTambahMapel">
    <i class="bi bi-plus-lg me-1"></i> Tambah Mata Pelajaran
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
            <th>Nama Mata Pelajaran</th>
            <th>Deskripsi</th>
            <th class="text-end" style="width: 150px;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($daftarMapel)): ?>
            <tr>
              <td colspan="5" class="text-center text-muted py-4">Belum ada data mata pelajaran.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($daftarMapel as $idx => $mp): ?>
              <tr>
                <td><?= $idx + 1; ?></td>
                <td><span class="badge text-bg-light border text-tosca-primary"><?= escapeHtml((string) $mp['kode_mapel']); ?></span></td>
                <td class="fw-semibold"><?= escapeHtml((string) $mp['nama_mapel']); ?></td>
                <td class="small text-muted"><?= escapeHtml((string) ($mp['deskripsi'] ?? '-')); ?></td>
                <td class="text-end text-nowrap">
                  <button
                    type="button"
                    class="btn btn-sm btn-outline-tosca"
                    data-bs-toggle="modal"
                    data-bs-target="#modalEditMapel<?= (int) $mp['id']; ?>"
                  >
                    <i class="bi bi-pencil"></i>
                  </button>
                  <form
                    action="backend/pengolahan/pengendali/admin/MataPelajaranController.php"
                    method="POST"
                    class="d-inline"
                    onsubmit="return confirm('Yakin ingin menghapus mata pelajaran ini?');"
                  >
                    <input type="hidden" name="token_keamanan_form" value="<?= escapeHtml($tokenForm); ?>">
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id" value="<?= (int) $mp['id']; ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger">
                      <i class="bi bi-trash"></i>
                    </button>
                  </form>
                </td>
              </tr>

              <div class="modal fade" id="modalEditMapel<?= (int) $mp['id']; ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog">
                  <div class="modal-content">
                    <form action="backend/pengolahan/pengendali/admin/MataPelajaranController.php" method="POST">
                      <div class="modal-header">
                        <h5 class="modal-title fw-bold text-tosca-dark">Edit Mata Pelajaran</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                      </div>
                      <div class="modal-body">
                        <input type="hidden" name="token_keamanan_form" value="<?= escapeHtml($tokenForm); ?>">
                        <input type="hidden" name="aksi" value="edit">
                        <input type="hidden" name="id" value="<?= (int) $mp['id']; ?>">

                        <div class="mb-3">
                          <label class="form-label small fw-medium">Kode Mata Pelajaran</label>
                          <input type="text" name="kode_mapel" class="form-control" value="<?= escapeHtml((string) $mp['kode_mapel']); ?>" required>
                        </div>
                        <div class="mb-3">
                          <label class="form-label small fw-medium">Nama Mata Pelajaran</label>
                          <input type="text" name="nama_mapel" class="form-control" value="<?= escapeHtml((string) $mp['nama_mapel']); ?>" required>
                        </div>
                        <div class="mb-0">
                          <label class="form-label small fw-medium">Deskripsi</label>
                          <textarea name="deskripsi" class="form-control" rows="2"><?= escapeHtml((string) ($mp['deskripsi'] ?? '')); ?></textarea>
                        </div>
                      </div>
                      <div class="modal-footer">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-tosca">Simpan Perubahan</button>
                      </div>
                    </form>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="modal fade" id="modalTambahMapel" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="backend/pengolahan/pengendali/admin/MataPelajaranController.php" method="POST">
        <div class="modal-header">
          <h5 class="modal-title fw-bold text-tosca-dark">Tambah Mata Pelajaran</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="token_keamanan_form" value="<?= escapeHtml($tokenForm); ?>">
          <input type="hidden" name="aksi" value="tambah">

          <div class="mb-3">
            <label class="form-label small fw-medium">Kode Mata Pelajaran</label>
            <input type="text" name="kode_mapel" class="form-control" placeholder="Contoh: MTK" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-medium">Nama Mata Pelajaran</label>
            <input type="text" name="nama_mapel" class="form-control" placeholder="Contoh: Matematika" required>
          </div>
          <div class="mb-0">
            <label class="form-label small fw-medium">Deskripsi</label>
            <textarea name="deskripsi" class="form-control" rows="2" placeholder="Opsional"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-tosca">Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>