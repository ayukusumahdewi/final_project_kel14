<?php

declare(strict_types=1);

PerantaraPeran::wajibRole(['admin'], 'index.php');

$guruModel = new Guru($pdo);
$daftarGuru = $guruModel->ambilSemua();
?>
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Data Guru</h1>
    <p class="text-muted small mb-0">Kelola profil guru dan akun login peran Guru.</p>
  </div>
  <button type="button" class="btn btn-tosca" data-bs-toggle="modal" data-bs-target="#modalTambahGuru">
    <i class="bi bi-plus-lg me-1"></i> Tambah Guru
  </button>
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
            <th>Username</th>
            <th>L/P</th>
            <th>No. HP</th>
            <th>Status</th>
            <th class="text-end" style="width: 130px;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($daftarGuru)): ?>
            <tr>
              <td colspan="8" class="text-center text-muted py-4">Belum ada data guru.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($daftarGuru as $idx => $gr): ?>
              <tr>
                <td><?= $idx + 1; ?></td>
                <td><span class="badge text-bg-light border text-tosca-primary"><?= escapeHtml((string) $gr['nip']); ?></span></td>
                <td class="fw-semibold"><?= escapeHtml((string) $gr['nama_guru']); ?></td>
                <td><code><?= escapeHtml((string) $gr['username']); ?></code></td>
                <td><?= escapeHtml((string) $gr['jenis_kelamin']); ?></td>
                <td class="small"><?= escapeHtml((string) ($gr['no_hp'] ?? '-')); ?></td>
                <td>
                  <?php if ((int) $gr['status_aktif'] === 1): ?>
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
                    data-bs-target="#modalEditGuru<?= (int) $gr['id']; ?>"
                    title="Edit Guru"
                  >
                    <i class="bi bi-pencil"></i>
                  </button>
                  <form action="backend/pengolahan/pengendali/admin/GuruController.php" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus data guru ini?');">
                    <?= inputTokenKeamanan(); ?>
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id" value="<?= (int) $gr['id']; ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Guru">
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

<!-- Modal Tambah Guru -->
<div class="modal fade" id="modalTambahGuru" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content rounded-4 border-0 shadow">
      <form action="backend/pengolahan/pengendali/admin/GuruController.php" method="POST">
        <?= inputTokenKeamanan(); ?>
        <input type="hidden" name="aksi" value="tambah">
        <div class="modal-header border-0 pb-0">
          <h5 class="modal-title fw-bold text-tosca-dark">Tambah Guru</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label fw-medium">NIP</label>
              <input type="text" name="nip" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-medium">Nama Lengkap Guru</label>
              <input type="text" name="nama_guru" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-medium">Username Login</label>
              <input type="text" name="username" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-medium">Password Login (min. 6 karakter)</label>
              <input type="password" name="password" class="form-control" minlength="6" required>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-medium">Jenis Kelamin</label>
              <select name="jenis_kelamin" class="form-select" required>
                <option value="L">Laki-laki (L)</option>
                <option value="P">Perempuan (P)</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-medium">No. HP</label>
              <input type="text" name="no_hp" class="form-control">
            </div>
            <div class="col-md-4">
              <label class="form-label fw-medium">Email</label>
              <input type="email" name="email" class="form-control">
            </div>
            <div class="col-12">
              <label class="form-label fw-medium">Alamat</label>
              <textarea name="alamat" class="form-control" rows="2"></textarea>
            </div>
            <div class="col-12">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="status_aktif" id="tambahStatusGuru" value="1" checked>
                <label class="form-check-label" for="tambahStatusGuru">Guru Aktif</label>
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

<!-- Modal Edit Guru per Baris -->
<?php foreach ($daftarGuru as $gr): ?>
  <div class="modal fade" id="modalEditGuru<?= (int) $gr['id']; ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content rounded-4 border-0 shadow">
        <form action="backend/pengolahan/pengendali/admin/GuruController.php" method="POST">
          <?= inputTokenKeamanan(); ?>
          <input type="hidden" name="aksi" value="edit">
          <input type="hidden" name="id" value="<?= (int) $gr['id']; ?>">
          <div class="modal-header border-0 pb-0">
            <h5 class="modal-title fw-bold text-tosca-dark">Edit Guru</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label fw-medium">NIP</label>
                <input type="text" name="nip" class="form-control" value="<?= escapeHtml((string) $gr['nip']); ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-medium">Nama Lengkap Guru</label>
                <input type="text" name="nama_guru" class="form-control" value="<?= escapeHtml((string) $gr['nama_guru']); ?>" required>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-medium">Jenis Kelamin</label>
                <select name="jenis_kelamin" class="form-select" required>
                  <option value="L" <?= (string) $gr['jenis_kelamin'] === 'L' ? 'selected' : ''; ?>>Laki-laki (L)</option>
                  <option value="P" <?= (string) $gr['jenis_kelamin'] === 'P' ? 'selected' : ''; ?>>Perempuan (P)</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-medium">No. HP</label>
                <input type="text" name="no_hp" class="form-control" value="<?= escapeHtml((string) ($gr['no_hp'] ?? '')); ?>">
              </div>
              <div class="col-md-4">
                <label class="form-label fw-medium">Email</label>
                <input type="email" name="email" class="form-control" value="<?= escapeHtml((string) ($gr['email'] ?? '')); ?>">
              </div>
              <div class="col-12">
                <label class="form-label fw-medium">Alamat</label>
                <textarea name="alamat" class="form-control" rows="2"><?= escapeHtml((string) ($gr['alamat'] ?? '')); ?></textarea>
              </div>
              <div class="col-12">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" name="status_aktif" id="editStatusGuru<?= (int) $gr['id']; ?>" value="1" <?= (int) $gr['status_aktif'] === 1 ? 'checked' : ''; ?>>
                  <label class="form-check-label" for="editStatusGuru<?= (int) $gr['id']; ?>">Guru Aktif</label>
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