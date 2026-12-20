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

$adaTabel = static function (?PDO $dbConn, string $tabel): bool {
    if (!($dbConn instanceof PDO) || !preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
        return false;
    }
    try {
        $stmt = $dbConn->query('SHOW TABLES LIKE ' . $dbConn->quote($tabel));
        return (bool) ($stmt && $stmt->fetchColumn());
    } catch (Throwable) {
        return false;
    }
};

$ambilKolom = static function (?PDO $dbConn, string $tabel): array {
    if (!($dbConn instanceof PDO) || !preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
        return [];
    }
    $kolom = [];
    try {
        $stmt = $dbConn->query("SHOW COLUMNS FROM `{$tabel}`");
        if ($stmt) {
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                if (!empty($row['Field'])) {
                    $kolom[] = (string) $row['Field'];
                }
            }
        }
    } catch (Throwable) {
        return [];
    }
    return $kolom;
};

$pdoKoneksi = (isset($pdo) && $pdo instanceof PDO) ? $pdo : null;
$kataKunci  = isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '';
$filterJk   = isset($_GET['jk']) && is_string($_GET['jk']) ? strtoupper(trim($_GET['jk'])) : '';
if (!in_array($filterJk, ['L', 'P'], true)) {
    $filterJk = '';
}

$daftarGuru = [];
$pesanError = null;

if ($pdoKoneksi instanceof PDO) {
    try {
        if ($adaTabel($pdoKoneksi, 'guru')) {
            $kolomGuru = $ambilKolom($pdoKoneksi, 'guru');
            $orderBy   = in_array('id', $kolomGuru, true) ? 'ORDER BY `id` DESC' : '';
            $stmtGuru  = $pdoKoneksi->query("SELECT * FROM `guru` {$orderBy}");
            $rawGuru   = $stmtGuru ? ($stmtGuru->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];

            foreach ($rawGuru as $row) {
                $nip    = (string) ($row['nip'] ?? ($row['nuptk'] ?? ($row['kode_guru'] ?? '')));
                $nama   = (string) ($row['nama_guru'] ?? ($row['nama_lengkap'] ?? ($row['nama'] ?? '-')));
                $jk     = strtoupper((string) ($row['jenis_kelamin'] ?? ($row['jk'] ?? 'L')));
                $mapel  = (string) ($row['mata_pelajaran'] ?? ($row['bidang_studi'] ?? ($row['mapel'] ?? '')));
                $noHp   = (string) ($row['no_hp'] ?? ($row['telepon'] ?? ($row['no_telepon'] ?? '')));
                $email  = (string) ($row['email'] ?? '');
                $alamat = (string) ($row['alamat'] ?? '');

                $daftarGuru[] = [
                    'id'             => (string) ($row['id'] ?? ''),
                    'nip'            => $nip,
                    'nama_guru'      => $nama,
                    'jenis_kelamin'  => in_array($jk, ['L', 'P'], true) ? $jk : '-',
                    'mata_pelajaran' => $mapel,
                    'no_hp'          => $noHp,
                    'email'          => $email,
                    'alamat'         => $alamat,
                ];
            }
        } else {
            $pesanError = 'Tabel guru belum ditemukan di database.';
        }
    } catch (Throwable $e) {
        $pesanError = $e->getMessage();
    }
}

$guruTersaring = array_values(array_filter(
    $daftarGuru,
    static function (array $g) use ($kataKunci, $filterJk): bool {
        if ($filterJk !== '' && $g['jenis_kelamin'] !== $filterJk) {
            return false;
        }
        if ($kataKunci !== '') {
            $haystack = strtolower($g['nip'] . ' ' . $g['nama_guru'] . ' ' . $g['mata_pelajaran'] . ' ' . $g['no_hp'] . ' ' . $g['email']);
            if (!str_contains($haystack, strtolower($kataKunci))) {
                return false;
            }
        }
        return true;
    }
));

$tokenCsrf = function_exists('inputTokenKeamanan') ? inputTokenKeamanan() : '';
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2 ak-reveal">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Data Guru</h1>
    <p class="text-muted small mb-0">Kelola data guru: tambah guru baru, cari/saring data, edit data guru, dan hapus data guru.</p>
  </div>
  <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm">
    <i class="bi bi-arrow-left me-1"></i> Kembali ke Beranda
  </a>
</div>

<?php if ($pesanError !== null): ?>
  <div class="alert alert-warning rounded-3 ak-reveal" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    Kendala memuat data guru: <?= $escape($pesanError); ?>
  </div>
<?php endif; ?>

<!-- Form Tambah Guru -->
<div class="card akademika-card mb-4 ak-reveal">
  <div class="card-body p-4">
    <div class="mb-3 pb-2 border-bottom">
      <h2 class="h5 fw-bold text-tosca-dark mb-0">Tambah Data Guru</h2>
      <small class="text-muted">Isi data guru baru lalu klik Simpan</small>
    </div>

    <form action="backend/pengolahan/pengendali/admin/GuruController.php" method="POST" class="row g-3">
      <?= $tokenCsrf; ?>
      <input type="hidden" name="aksi" value="tambah">
      <input type="hidden" name="status_aktif" value="1">

      <div class="col-12 col-md-4 col-lg-2">
        <label for="nipGuru" class="form-label small fw-semibold">NIP</label>
        <input type="text" id="nipGuru" name="nip" class="form-control" placeholder="Opsional">
      </div>

      <div class="col-12 col-md-8 col-lg-4">
        <label for="namaGuru" class="form-label small fw-semibold">Nama Lengkap Guru <span class="text-danger">*</span></label>
        <input type="text" id="namaGuru" name="nama_guru" class="form-control" placeholder="Nama lengkap guru" required>
      </div>

      <div class="col-12 col-md-4 col-lg-2">
        <label for="jkGuru" class="form-label small fw-semibold">Jenis Kelamin <span class="text-danger">*</span></label>
        <select id="jkGuru" name="jenis_kelamin" class="form-select" required>
          <option value="L">Laki-laki (L)</option>
          <option value="P">Perempuan (P)</option>
        </select>
      </div>

      <div class="col-12 col-md-8 col-lg-4">
        <label for="mapelGuru" class="form-label small fw-semibold">Mata Pelajaran / Bidang</label>
        <input type="text" id="mapelGuru" name="mata_pelajaran" class="form-control" placeholder="Contoh: Matematika / Guru Kelas">
      </div>

      <div class="col-12 col-md-4 col-lg-3">
        <label for="noHpGuru" class="form-label small fw-semibold">No. HP / Telepon</label>
        <input type="text" id="noHpGuru" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx">
      </div>

      <div class="col-12 col-md-4 col-lg-3">
        <label for="emailGuru" class="form-label small fw-semibold">Email</label>
        <input type="email" id="emailGuru" name="email" class="form-control" placeholder="opsional@email.com">
      </div>

      <div class="col-12 col-md-4 col-lg-4">
        <label for="alamatGuru" class="form-label small fw-semibold">Alamat</label>
        <input type="text" id="alamatGuru" name="alamat" class="form-control" placeholder="Alamat guru (opsional)">
      </div>

      <div class="col-12 col-lg-2 d-flex align-items-end">
        <button type="submit" class="btn btn-tosca w-100 fw-semibold">
          <i class="bi bi-plus-circle me-1"></i> Simpan
        </button>
      </div>
    </form>
  </div>
</div>

<!-- Filter & Pencarian Data Guru -->
<div class="card akademika-card mb-4 ak-reveal">
  <div class="card-body p-3 p-md-4">
    <form action="index.php" method="GET" class="row g-2 align-items-end">
      <input type="hidden" name="halaman" value="guru">

      <div class="col-12 col-md-6">
        <label for="cariGuru" class="form-label small fw-semibold mb-1">Cari NIP / Nama / Mapel</label>
        <input type="text" id="cariGuru" name="cari" class="form-control" value="<?= $escape($kataKunci); ?>" placeholder="Ketik kata kunci...">
      </div>

      <div class="col-12 col-md-3">
        <label for="filterJkGuru" class="form-label small fw-semibold mb-1">Jenis Kelamin</label>
        <select id="filterJkGuru" name="jk" class="form-select">
          <option value="">Semua</option>
          <option value="L" <?= $filterJk === 'L' ? 'selected' : ''; ?>>Laki-laki (L)</option>
          <option value="P" <?= $filterJk === 'P' ? 'selected' : ''; ?>>Perempuan (P)</option>
        </select>
      </div>

      <div class="col-12 col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-tosca w-100"><i class="bi bi-search me-1"></i> Cari</button>
        <a href="index.php?halaman=guru" class="btn btn-light border" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
      </div>
    </form>
  </div>
</div>

<!-- Tabel Data Guru -->
<div class="card akademika-card ak-reveal">
  <div class="card-body p-4">
    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
      <h2 class="h6 fw-bold text-tosca-dark mb-0">Daftar Data Guru</h2>
      <span class="badge rounded-pill bg-tosca-gradient"><?= count($guruTersaring); ?> guru</span>
    </div>

    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th style="width: 55px;">No</th>
            <th>NIP</th>
            <th>Nama Guru</th>
            <th>JK</th>
            <th>Mata Pelajaran</th>
            <th>No. HP</th>
            <th style="width: 170px;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($guruTersaring === []): ?>
            <tr>
              <td colspan="7" class="text-center text-muted py-4">Belum ada data guru yang tersimpan atau sesuai pencarian.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($guruTersaring as $idx => $g): ?>
              <tr>
                <td><?= $idx + 1; ?></td>
                <td>
                  <?php if ($g['nip'] !== ''): ?>
                    <span class="badge text-bg-light border text-tosca-primary"><?= $escape($g['nip']); ?></span>
                  <?php else: ?>
                    <span class="text-muted">-</span>
                  <?php endif; ?>
                </td>
                <td class="fw-semibold"><?= $escape($g['nama_guru']); ?></td>
                <td><?= $escape($g['jenis_kelamin']); ?></td>
                <td><?= $escape($g['mata_pelajaran'] !== '' ? $g['mata_pelajaran'] : '-'); ?></td>
                <td><?= $escape($g['no_hp'] !== '' ? $g['no_hp'] : '-'); ?></td>
                <td>
                  <div class="d-flex gap-1">
                    <button
                      type="button"
                      class="btn btn-sm btn-outline-tosca"
                      data-bs-toggle="modal"
                      data-bs-target="#modalEditGuru"
                      data-id="<?= $escape($g['id']); ?>"
                      data-nip="<?= $escape($g['nip']); ?>"
                      data-nama="<?= $escape($g['nama_guru']); ?>"
                      data-jk="<?= $escape($g['jenis_kelamin']); ?>"
                      data-mapel="<?= $escape($g['mata_pelajaran']); ?>"
                      data-hp="<?= $escape($g['no_hp']); ?>"
                      data-email="<?= $escape($g['email']); ?>"
                      data-alamat="<?= $escape($g['alamat']); ?>"
                    >
                      <i class="bi bi-pencil-square me-1"></i>Edit
                    </button>

                    <form action="backend/pengolahan/pengendali/admin/GuruController.php" method="POST" onsubmit="return confirm('Hapus data guru ini?');">
                      <?= $tokenCsrf; ?>
                      <input type="hidden" name="aksi" value="hapus">
                      <input type="hidden" name="id" value="<?= $escape($g['id']); ?>">
                      <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                        <i class="bi bi-trash"></i>
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal Edit Data Guru -->
<div class="modal fade" id="modalEditGuru" tabindex="-1" aria-labelledby="modalEditGuruLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-tosca-gradient text-white">
        <h5 class="modal-title fw-bold" id="modalEditGuruLabel">
          <i class="bi bi-pencil-square me-2"></i>Edit Data Guru
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>

      <form action="backend/pengolahan/pengendali/admin/GuruController.php" method="POST">
        <div class="modal-body row g-3 p-4">
          <?= $tokenCsrf; ?>
          <input type="hidden" name="aksi" value="edit">
          <input type="hidden" name="id" id="editIdGuru">
          <input type="hidden" name="status_aktif" value="1">

          <div class="col-12 col-md-4">
            <label for="editNipGuru" class="form-label small fw-semibold">NIP</label>
            <input type="text" id="editNipGuru" name="nip" class="form-control">
          </div>

          <div class="col-12 col-md-8">
            <label for="editNamaGuru" class="form-label small fw-semibold">Nama Lengkap Guru <span class="text-danger">*</span></label>
            <input type="text" id="editNamaGuru" name="nama_guru" class="form-control" required>
          </div>

          <div class="col-12 col-md-4">
            <label for="editJkGuru" class="form-label small fw-semibold">Jenis Kelamin <span class="text-danger">*</span></label>
            <select id="editJkGuru" name="jenis_kelamin" class="form-select" required>
              <option value="L">Laki-laki (L)</option>
              <option value="P">Perempuan (P)</option>
            </select>
          </div>

          <div class="col-12 col-md-8">
            <label for="editMapelGuru" class="form-label small fw-semibold">Mata Pelajaran / Bidang</label>
            <input type="text" id="editMapelGuru" name="mata_pelajaran" class="form-control">
          </div>

          <div class="col-12 col-md-6">
            <label for="editNoHpGuru" class="form-label small fw-semibold">No. HP / Telepon</label>
            <input type="text" id="editNoHpGuru" name="no_hp" class="form-control">
          </div>

          <div class="col-12 col-md-6">
            <label for="editEmailGuru" class="form-label small fw-semibold">Email</label>
            <input type="email" id="editEmailGuru" name="email" class="form-control">
          </div>

          <div class="col-12">
            <label for="editAlamatGuru" class="form-label small fw-semibold">Alamat</label>
            <input type="text" id="editAlamatGuru" name="alamat" class="form-control">
          </div>
        </div>

        <div class="modal-footer bg-light">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-tosca fw-semibold">
            <i class="bi bi-check2-circle me-1"></i>Simpan Perubahan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const modalEditGuru = document.getElementById('modalEditGuru');
  if (!modalEditGuru) return;

  modalEditGuru.addEventListener('show.bs.modal', function (event) {
    const tombol = event.relatedTarget;
    if (!tombol) return;

    document.getElementById('editIdGuru').value = tombol.getAttribute('data-id') || '';
    document.getElementById('editNipGuru').value = tombol.getAttribute('data-nip') || '';
    document.getElementById('editNamaGuru').value = tombol.getAttribute('data-nama') || '';
    document.getElementById('editJkGuru').value = tombol.getAttribute('data-jk') || 'L';
    document.getElementById('editMapelGuru').value = tombol.getAttribute('data-mapel') || '';
    document.getElementById('editNoHpGuru').value = tombol.getAttribute('data-hp') || '';
    document.getElementById('editEmailGuru').value = tombol.getAttribute('data-email') || '';
    document.getElementById('editAlamatGuru').value = tombol.getAttribute('data-alamat') || '';
  });
});
</script>