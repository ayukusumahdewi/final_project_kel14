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

$pdoKoneksi = (isset($pdo) && $pdo instanceof PDO) ? $pdo : null;
$daftarAkun = [];
$pesanError = null;

if ($pdoKoneksi instanceof PDO) {
    try {
        $cekTabel = $pdoKoneksi->query("SHOW TABLES LIKE 'users'");
        if ($cekTabel && $cekTabel->fetchColumn()) {
            $stmt = $pdoKoneksi->query("
                SELECT id, username, nama_lengkap, role, status_akun, dibuat_pada
                FROM users
                WHERE role IN ('guru', 'wali_murid')
                ORDER BY id DESC
                LIMIT 50
            ");
            if ($stmt) {
                $daftarAkun = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            }
        }
    } catch (Throwable $e) {
        $pesanError = $e->getMessage();
    }
}
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2 ak-reveal">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Buat Akun NIP / NIS</h1>
    <p class="text-muted small mb-0">Admin membuat akun dengan username NIP (Guru) atau NIS (Wali Murid) dan password awal. Pengguna dapat mengganti password sendiri.</p>
  </div>
  <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm">
    <i class="bi bi-arrow-left me-1"></i> Kembali ke Beranda
  </a>
</div>

<?php if ($pesanError !== null): ?>
  <div class="alert alert-warning rounded-3 ak-reveal" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    Kendala memuat daftar akun: <?= $escape($pesanError); ?>
  </div>
<?php endif; ?>

<div class="card akademika-card mb-4 ak-reveal">
  <div class="card-body p-4">
    <div class="mb-3 pb-2 border-bottom">
      <h2 class="h5 fw-bold text-tosca-dark mb-0">Form Pembuatan Akun Baru</h2>
      <small class="text-muted">Isi NIP atau NIS sebagai username, lalu tentukan password awal (atau isi tanggal lahir untuk format DDMMYYYY)</small>
    </div>

    <form action="backend/pengolahan/pengendali/admin/BuatAkunPengguna.php" method="POST" class="row g-3">
      <?php if (function_exists('inputTokenKeamanan')): ?>
        <?= inputTokenKeamanan(); ?>
      <?php endif; ?>
      <input type="hidden" name="redirect_ke" value="akun_pengguna">

      <div class="col-12 col-md-6 col-lg-3">
        <label for="roleTujuan" class="form-label small fw-semibold">Peran Akun</label>
        <select id="roleTujuan" name="role_tujuan" class="form-select" required onchange="perbaruiLabelId()">
          <option value="guru">Guru (Username = NIP)</option>
          <option value="wali_murid">Wali Murid (Username = NIS Anak)</option>
        </select>
      </div>

      <div class="col-12 col-md-6 col-lg-3">
        <label for="usernameId" id="labelUsernameId" class="form-label small fw-semibold">NIP Guru</label>
        <input type="text" id="usernameId" name="username" class="form-control" placeholder="Masukkan NIP" required>
      </div>

      <div class="col-12 col-md-6 col-lg-3">
        <label for="namaLengkap" class="form-label small fw-semibold">Nama Lengkap</label>
        <input type="text" id="namaLengkap" name="nama_lengkap" class="form-control" placeholder="Nama guru / wali murid" required>
      </div>

      <div class="col-12 col-md-6 col-lg-3">
        <label for="passwordAwal" class="form-label small fw-semibold">Password Awal</label>
        <input type="text" id="passwordAwal" name="password_awal" class="form-control" placeholder="Minimal 6 karakter (opsional jika isi tgl lahir)">
      </div>

      <div class="col-12 col-md-6 col-lg-4">
        <label for="tanggalLahir" class="form-label small fw-semibold">Tanggal Lahir (Otomatis DDMMYYYY)</label>
        <input type="date" id="tanggalLahir" name="tanggal_lahir" class="form-control">
        <div class="form-text">Jika password awal dikosongkan, sistem otomatis memakai tanggal lahir (contoh: 15081990).</div>
      </div>

      <div class="col-12 col-md-6 col-lg-8 d-flex align-items-end justify-content-end">
        <button type="submit" class="btn btn-tosca px-4 fw-semibold">
          <i class="bi bi-person-plus-fill me-1"></i> Simpan Akun
        </button>
      </div>
    </form>
  </div>
</div>

<div class="card akademika-card ak-reveal">
  <div class="card-body p-4">
    <h2 class="h6 fw-bold text-tosca-dark mb-3">Daftar Akun Guru &amp; Wali Murid</h2>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th style="width: 55px;">No</th>
            <th>NIP / NIS (Username)</th>
            <th>Nama Lengkap</th>
            <th>Peran</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($daftarAkun === []): ?>
            <tr>
              <td colspan="5" class="text-center text-muted py-4">Belum ada akun Guru atau Wali Murid yang tercatat.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($daftarAkun as $idx => $ak): ?>
              <tr>
                <td><?= $idx + 1; ?></td>
                <td><span class="badge text-bg-light border text-tosca-primary"><?= $escape((string) ($ak['username'] ?? '-')); ?></span></td>
                <td class="fw-semibold"><?= $escape((string) ($ak['nama_lengkap'] ?? '-')); ?></td>
                <td>
                  <?php $r = strtolower((string) ($ak['role'] ?? '')); ?>
                  <span class="badge rounded-pill <?= $r === 'guru' ? 'text-bg-info text-dark' : 'text-bg-secondary'; ?>">
                    <?= $escape($r === 'guru' ? 'Guru (NIP)' : 'Wali Murid (NIS)'); ?>
                  </span>
                </td>
                <td>
                  <?php $st = strtolower((string) ($ak['status_akun'] ?? 'aktif')); ?>
                  <span class="badge rounded-pill <?= $st === 'aktif' ? 'text-bg-success' : 'text-bg-danger'; ?>">
                    <?= $escape(ucfirst($st)); ?>
                  </span>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
function perbaruiLabelId() {
  const pilih = document.getElementById('roleTujuan');
  const label = document.getElementById('labelUsernameId');
  const input = document.getElementById('usernameId');
  if (!pilih || !label || !input) return;

  if (pilih.value === 'wali_murid') {
    label.textContent = 'NIS Anak';
    input.placeholder = 'Masukkan NIS anak';
  } else {
    label.textContent = 'NIP Guru';
    input.placeholder = 'Masukkan NIP';
  }
}
</script>