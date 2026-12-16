<?php

declare(strict_types=1);

PerantaraPeran::wajibRole(['admin'], 'index.php');

$waliModel = new WaliMurid($pdo);
$siswaModel = new Siswa($pdo);

$daftarSiswa = $siswaModel->ambilSemua();

$sqlWali = 'SELECT wm.id, wm.user_id, wm.nama_wali, wm.hubungan, wm.no_hp, wm.alamat,
                   u.username, u.email
            FROM wali_murid wm
            JOIN users u ON wm.user_id = u.id
            ORDER BY wm.nama_wali ASC';
$daftarWali = $pdo->query($sqlWali)->fetchAll();
?>
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Data Wali Murid</h1>
    <p class="text-muted small mb-0">Kelola akun wali murid dan hubungkan dengan data siswa.</p>
  </div>
  <button type="button" class="btn btn-tosca" data-bs-toggle="modal" data-bs-target="#modalTambahWali">
    <i class="bi bi-plus-lg me-1"></i> Tambah Wali Murid
  </button>
</div>

<div class="card akademika-card mb-4">
  <div class="card-body p-4">
    <h2 class="h6 fw-bold text-tosca-dark mb-3">Hubungkan Wali Murid dengan Siswa</h2>
    <form action="backend/pengolahan/pengendali/admin/WaliMuridController.php" method="POST" class="row g-3 align-items-end">
      <?= inputTokenKeamanan(); ?>
      <input type="hidden" name="aksi" value="hubungkan_siswa">
      <div class="col-12 col-md-5">
        <label class="form-label small fw-medium">Wali Murid</label>
        <select name="wali_murid_id" class="form-select" required>
          <option value="" selected disabled>Pilih wali murid</option>
          <?php foreach ($daftarWali as $wl): ?>
            <option value="<?= (int) $wl['id']; ?>">
              <?= escapeHtml((string) $wl['nama_wali']); ?> (<?= escapeHtml((string) $wl['hubungan']); ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-12 col-md-5">
        <label class="form-label small fw-medium">Siswa</label>
        <select name="siswa_id" class="form-select" required>
          <option value="" selected disabled>Pilih siswa</option>
          <?php foreach ($daftarSiswa as $sw): ?>
            <option value="<?= (int) $sw['id']; ?>">
              <?= escapeHtml((string) $sw['nama_siswa']); ?> - NIS: <?= escapeHtml((string) $sw['nis']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-12 col-md-2">
        <button type="submit" class="btn btn-outline-tosca w-100">
          <i class="bi bi-link-45deg me-1"></i> Hubungkan
        </button>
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
            <th>Nama Wali</th>
            <th>Username</th>
            <th>Hubungan</th>
            <th>Anak Terhubung</th>
            <th class="text-end" style="width: 90px;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($daftarWali)): ?>
            <tr>
              <td colspan="6" class="text-center text-muted py-4">Belum ada data wali murid.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($daftarWali as $idx => $wl): ?>
              <?php $anakList = $waliModel->ambilDaftarAnak((int) $wl['id']); ?>
              <tr>
                <td><?= $idx + 1; ?></td>
                <td class="fw-semibold"><?= escapeHtml((string) $wl['nama_wali']); ?></td>
                <td><code><?= escapeHtml((string) $wl['username']); ?></code></td>
                <td><?= escapeHtml((string) $wl['hubungan']); ?></td>
                <td>
                  <?php if (empty($anakList)): ?>
                    <span class="text-muted small">Belum terhubung</span>
                  <?php else: ?>
                    <?php foreach ($anakList as $anak): ?>
                      <span class="badge rounded-pill text-bg-light border text-tosca-primary me-1 mb-1">
                        <?= escapeHtml((string) $anak['nama_siswa']); ?>
                      </span>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </td>
                <td class="text-end">
                  <form action="backend/pengolahan/pengendali/admin/WaliMuridController.php" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus data wali murid ini?');">
                    <?= inputTokenKeamanan(); ?>
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id" value="<?= (int) $wl['id']; ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Wali Murid">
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

<!-- Modal Tambah Wali Murid -->
<div class="modal fade" id="modalTambahWali" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content rounded-4 border-0 shadow">
      <form action="backend/pengolahan/pengendali/admin/WaliMuridController.php" method="POST">
        <?= inputTokenKeamanan(); ?>
        <input type="hidden" name="aksi" value="tambah">
        <div class="modal-header border-0 pb-0">
          <h5 class="modal-title fw-bold text-tosca-dark">Tambah Wali Murid</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label fw-medium">Nama Lengkap Wali Murid</label>
              <input type="text" name="nama_wali" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-medium">Hubungan</label>
              <select name="hubungan" class="form-select">
                <option value="Ayah">Ayah</option>
                <option value="Ibu">Ibu</option>
                <option value="Wali" selected>Wali</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-medium">Username Login</label>
              <input type="text" name="username" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-medium">Password Login (min. 6 karakter)</label>
              <input type="password" name="password" class="form-control" minlength="6" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-medium">Hubungkan dengan Siswa Awal (Opsional)</label>
              <select name="siswa_id" class="form-select">
                <option value="0">-- Pilih siswa --</option>
                <?php foreach ($daftarSiswa as $sw): ?>
                  <option value="<?= (int) $sw['id']; ?>">
                    <?= escapeHtml((string) $sw['nama_siswa']); ?> (NIS: <?= escapeHtml((string) $sw['nis']); ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-medium">No. HP</label>
              <input type="text" name="no_hp" class="form-control">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-medium">Email</label>
              <input type="email" name="email" class="form-control">
            </div>
            <div class="col-12">
              <label class="form-label fw-medium">Alamat</label>
              <textarea name="alamat" class="form-control" rows="2"></textarea>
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