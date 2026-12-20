<?php

declare(strict_types=1);

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if ($roleCek !== 'admin') {
    echo '<div class="alert alert-danger rounded-3">Akses ditolak. Halaman ini khusus Admin.</div>';
    return;
}

$escape = static function (string $teks): string {
    return function_exists('escapeHtml') ? escapeHtml($teks) : htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
};

$tokenCsrf = function_exists('inputTokenKeamanan') ? inputTokenKeamanan() : '';
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2 ak-reveal">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Data Wali Murid</h1>
    <p class="text-muted small mb-0">Tambah data wali murid baru dan buka halaman data wali murid per kelas (1–6).</p>
  </div>
  <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm">
    <i class="bi bi-arrow-left me-1"></i> Kembali ke Beranda
  </a>
</div>

<!-- Form Tambah Data Wali Murid -->
<div class="card akademika-card mb-4 ak-reveal">
  <div class="card-body p-4">
    <div class="mb-3 pb-2 border-bottom">
      <h2 class="h5 fw-bold text-tosca-dark mb-0">Tambah Data Wali Murid</h2>
      <small class="text-muted">Isi data wali murid baru lalu klik Simpan</small>
    </div>

    <form action="backend/pengolahan/pengendali/admin/WaliMuridController.php" method="POST" class="row g-3">
      <?= $tokenCsrf; ?>
      <input type="hidden" name="aksi" value="tambah">

      <div class="col-12 col-md-6 col-lg-4">
        <label for="namaWali" class="form-label small fw-semibold">Nama Lengkap Wali Murid <span class="text-danger">*</span></label>
        <input type="text" id="namaWali" name="nama_wali" class="form-control" placeholder="Nama lengkap wali murid" required>
      </div>

      <div class="col-12 col-md-6 col-lg-2">
        <label for="jkWali" class="form-label small fw-semibold">Jenis Kelamin <span class="text-danger">*</span></label>
        <select id="jkWali" name="jenis_kelamin" class="form-select" required>
          <option value="L">Laki-laki (L)</option>
          <option value="P">Perempuan (P)</option>
        </select>
      </div>

      <div class="col-12 col-md-6 col-lg-2">
        <label for="kelasWali" class="form-label small fw-semibold">Kelas Anak (1–6)</label>
        <select id="kelasWali" name="kelas_id" class="form-select">
          <option value="">-- Pilih Kelas --</option>
          <?php foreach (['1', '2', '3', '4', '5', '6'] as $tgkOpt): ?>
            <option value="<?= $tgkOpt; ?>">Kelas <?= $tgkOpt; ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-12 col-md-6 col-lg-4">
        <label for="pekerjaanWali" class="form-label small fw-semibold">Pekerjaan</label>
        <input type="text" id="pekerjaanWali" name="pekerjaan" class="form-control" placeholder="Contoh: Wiraswasta / Karyawan">
      </div>

      <div class="col-12 col-md-6 col-lg-3">
        <label for="noHpWali" class="form-label small fw-semibold">No. HP / Telepon</label>
        <input type="text" id="noHpWali" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx">
      </div>

      <div class="col-12 col-md-6 col-lg-3">
        <label for="emailWali" class="form-label small fw-semibold">Email</label>
        <input type="email" id="emailWali" name="email" class="form-control" placeholder="opsional@email.com">
      </div>

      <div class="col-12 col-lg-4">
        <label for="alamatWali" class="form-label small fw-semibold">Alamat</label>
        <input type="text" id="alamatWali" name="alamat" class="form-control" placeholder="Alamat wali murid (opsional)">
      </div>

      <div class="col-12 col-lg-2 d-flex align-items-end">
        <button type="submit" class="btn btn-tosca w-100 fw-semibold">
          <i class="bi bi-plus-circle me-1"></i> Simpan
        </button>
      </div>
    </form>
  </div>
</div>

<!-- Kotak Pilihan Data Wali Murid Per Kelas (1, 2, 3, 4, 5, 6) -->
<div class="card akademika-card ak-reveal">
  <div class="card-body p-4">
    <div class="mb-3 pb-2 border-bottom">
      <h2 class="h5 fw-bold text-tosca-dark mb-0">Data Wali Murid Per Kelas</h2>
      <small class="text-muted">Klik salah satu kotak kelas untuk membuka halaman data wali murid kelas tersebut</small>
    </div>

    <div class="row g-3">
      <?php foreach (['1', '2', '3', '4', '5', '6'] as $tgkAngka): ?>
        <div class="col-6 col-md-4 col-lg-2">
          <a href="index.php?halaman=wali_murid_kelas&amp;tingkat=<?= $tgkAngka; ?>"
             class="card akademika-card akademika-card-hover text-decoration-none h-100 border">
            <div class="card-body p-3 text-center">
              <div class="fw-bold text-tosca-dark fs-5 mb-1">Kelas <?= $tgkAngka; ?></div>
              <div class="small text-muted">Data Wali Murid</div>
            </div>
          </a>
        </div>
      <?php endforeach; ?>

      <div class="col-12 col-md-6">
        <a href="index.php?halaman=wali_murid_kelas&amp;tingkat=tanpa_kelas"
           class="btn btn-outline-secondary w-100 py-2">
          <i class="bi bi-folder-x me-1"></i> Lihat Wali Murid Belum Diatur Kelas
        </a>
      </div>

      <div class="col-12 col-md-6">
        <a href="index.php?halaman=wali_murid_kelas&amp;tingkat=semua"
           class="btn btn-outline-tosca w-100 py-2">
          <i class="bi bi-people me-1"></i> Lihat Semua Data Wali Murid
        </a>
      </div>
    </div>
  </div>
</div>