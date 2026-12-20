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
    } catch (Throwable $e) {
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
    } catch (Throwable $e) {
        return [];
    }
    return $kolom;
};

$pdoKoneksi    = (isset($pdo) && $pdo instanceof PDO) ? $pdo : null;
$filterKelas   = isset($_GET['kelas_id']) && is_string($_GET['kelas_id']) ? trim($_GET['kelas_id']) : '';
$filterAbjad   = isset($_GET['abjad']) && is_string($_GET['abjad']) ? strtoupper(trim($_GET['abjad'])) : '';
$modeKelompok  = isset($_GET['kelompok']) && in_array($_GET['kelompok'], ['kelas', 'abjad', 'semua'], true)
    ? (string) $_GET['kelompok']
    : 'kelas';
$kataKunci     = isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '';

if ($filterAbjad !== '' && !preg_match('/^[A-Z]$/', $filterAbjad)) {
    $filterAbjad = '';
}

$daftarKelas = [];
$daftarSiswa = [];
$pesanError  = null;

if ($pdoKoneksi instanceof PDO) {
    try {
        if ($adaTabel($pdoKoneksi, 'kelas')) {
            $kolomKelas = $ambilKolom($pdoKoneksi, 'kelas');
            $kolNamaKls = 'nama_kelas';
            foreach (['nama_kelas', 'nama', 'kelas'] as $kKls) {
                if (in_array($kKls, $kolomKelas, true)) {
                    $kolNamaKls = $kKls;
                    break;
                }
            }
            $stmtKls = $pdoKoneksi->query("SELECT `id`, `{$kolNamaKls}` AS nama_kelas FROM `kelas` ORDER BY `{$kolNamaKls}` ASC");
            if ($stmtKls) {
                $daftarKelas = $stmtKls->fetchAll(PDO::FETCH_ASSOC) ?: [];
            }
        }

        $petaKelas = [];
        foreach ($daftarKelas as $kls) {
            $petaKelas[(string) ($kls['id'] ?? '')] = (string) ($kls['nama_kelas'] ?? '-');
        }

        if ($adaTabel($pdoKoneksi, 'siswa')) {
            $kolomSiswa = $ambilKolom($pdoKoneksi, 'siswa');
            $orderBy    = in_array('id', $kolomSiswa, true) ? 'ORDER BY `id` DESC' : '';
            $stmtSiswa  = $pdoKoneksi->query("SELECT * FROM `siswa` {$orderBy}");
            $rawSiswa   = $stmtSiswa ? ($stmtSiswa->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];

            foreach ($rawSiswa as $row) {
                $nama = (string) ($row['nama_siswa'] ?? ($row['nama'] ?? ($row['nama_lengkap'] ?? '-')));
                $nis  = (string) ($row['nis'] ?? '-');
                $nisn = (string) ($row['nisn'] ?? '-');
                $jk   = strtoupper((string) ($row['jenis_kelamin'] ?? ($row['jk'] ?? '-')));
                $tgl  = (string) ($row['tanggal_lahir'] ?? ($row['tgl_lahir'] ?? '-'));
                $kId  = (string) ($row['kelas_id'] ?? '');
                $klsLabel = (string) ($row['nama_kelas'] ?? ($petaKelas[$kId] ?? ($kId !== '' && $kId !== '0' ? 'Kelas #' . $kId : 'Belum Ada Kelas')));

                $hurufPertama = '#';
                $namaTrim = trim($nama);
                if ($namaTrim !== '') {
                    $charPertama = function_exists('mb_substr') ? mb_substr($namaTrim, 0, 1) : substr($namaTrim, 0, 1);
                    $charUpper   = function_exists('mb_strtoupper') ? mb_strtoupper($charPertama) : strtoupper($charPertama);
                    if (preg_match('/^[A-Z]$/', $charUpper)) {
                        $hurufPertama = $charUpper;
                    }
                }

                $daftarSiswa[] = [
                    'id'            => (string) ($row['id'] ?? ''),
                    'nis'           => $nis,
                    'nisn'          => $nisn,
                    'nama_siswa'    => $nama,
                    'jenis_kelamin' => $jk,
                    'tanggal_lahir' => $tgl,
                    'kelas_id'      => $kId,
                    'nama_kelas'    => $klsLabel,
                    'abjad'         => $hurufPertama,
                ];
            }
        } else {
            $pesanError = 'Tabel siswa belum ditemukan di database.';
        }
    } catch (Throwable $e) {
        $pesanError = $e->getMessage();
    }
}

$siswaTersaring = array_values(array_filter(
    $daftarSiswa,
    static function (array $s) use ($filterKelas, $filterAbjad, $kataKunci): bool {
        if ($filterKelas !== '') {
            if ($filterKelas === 'tanpa_kelas') {
                if ($s['kelas_id'] !== '' && $s['kelas_id'] !== '0') {
                    return false;
                }
            } elseif ($s['kelas_id'] !== $filterKelas) {
                return false;
            }
        }

        if ($filterAbjad !== '' && $s['abjad'] !== $filterAbjad) {
            return false;
        }

        if ($kataKunci !== '') {
            $haystack = strtolower($s['nis'] . ' ' . $s['nisn'] . ' ' . $s['nama_siswa'] . ' ' . $s['nama_kelas']);
            if (!str_contains($haystack, strtolower($kataKunci))) {
                return false;
            }
        }

        return true;
    }
));

$kelompokData = [];
if ($modeKelompok === 'abjad') {
    foreach ($siswaTersaring as $s) {
        $grp = $s['abjad'] !== '' ? $s['abjad'] : '#';
        $kelompokData['Abjad ' . $grp][] = $s;
    }
    ksort($kelompokData);
} elseif ($modeKelompok === 'kelas') {
    foreach ($siswaTersaring as $s) {
        $grp = $s['nama_kelas'] !== '' ? $s['nama_kelas'] : 'Belum Ada Kelas';
        $kelompokData[$grp][] = $s;
    }
    ksort($kelompokData);
} else {
    $kelompokData['Semua Siswa'] = $siswaTersaring;
}

$tokenCsrf = function_exists('inputTokenKeamanan') ? inputTokenKeamanan() : '';
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2 ak-reveal">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Data Siswa</h1>
    <p class="text-muted small mb-0">Kelola data siswa, pembagian per kelas atau abjad (A-Z), serta pembuatan otomatis akun wali murid (NIS + DDMMYYYY).</p>
  </div>
  <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm">
    <i class="bi bi-arrow-left me-1"></i> Kembali ke Beranda
  </a>
</div>

<?php if ($pesanError !== null): ?>
  <div class="alert alert-warning rounded-3 ak-reveal" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    Kendala memuat data siswa: <?= $escape($pesanError); ?>
  </div>
<?php endif; ?>

<!-- Form Tambah Siswa -->
<div class="card akademika-card mb-4 ak-reveal">
  <div class="card-body p-4">
    <div class="mb-3 pb-2 border-bottom">
      <h2 class="h5 fw-bold text-tosca-dark mb-0">Tambah Data Siswa</h2>
      <small class="text-muted">Akun wali murid otomatis dibuat dengan username = NIS dan password awal = tanggal lahir (DDMMYYYY)</small>
    </div>

    <form action="backend/pengolahan/pengendali/admin/SiswaController.php" method="POST" class="row g-3">
      <?= $tokenCsrf; ?>
      <input type="hidden" name="aksi" value="tambah">
      <input type="hidden" name="status_aktif" value="1">

      <div class="col-12 col-md-4 col-lg-2">
        <label for="nisSiswa" class="form-label small fw-semibold">NIS <span class="text-danger">*</span></label>
        <input type="text" id="nisSiswa" name="nis" class="form-control" placeholder="Contoh: 005" required>
      </div>

      <div class="col-12 col-md-4 col-lg-2">
        <label for="nisnSiswa" class="form-label small fw-semibold">NISN</label>
        <input type="text" id="nisnSiswa" name="nisn" class="form-control" placeholder="Opsional">
      </div>

      <div class="col-12 col-md-4 col-lg-4">
        <label for="namaSiswa" class="form-label small fw-semibold">Nama Lengkap Siswa <span class="text-danger">*</span></label>
        <input type="text" id="namaSiswa" name="nama_siswa" class="form-control" placeholder="Nama lengkap siswa" required>
      </div>

      <div class="col-12 col-md-4 col-lg-2">
        <label for="jkSiswa" class="form-label small fw-semibold">Jenis Kelamin <span class="text-danger">*</span></label>
        <select id="jkSiswa" name="jenis_kelamin" class="form-select" required>
          <option value="L">Laki-laki (L)</option>
          <option value="P">Perempuan (P)</option>
        </select>
      </div>

      <div class="col-12 col-md-4 col-lg-2">
        <label for="tglLahirSiswa" class="form-label small fw-semibold">Tanggal Lahir</label>
        <input type="date" id="tglLahirSiswa" name="tanggal_lahir" class="form-control">
      </div>

      <div class="col-12 col-md-4 col-lg-4">
        <label for="kelasSiswa" class="form-label small fw-semibold">Kelas</label>
        <select id="kelasSiswa" name="kelas_id" class="form-select">
          <option value="">-- Belum Ditentukan --</option>
          <?php foreach ($daftarKelas as $kls): ?>
            <option value="<?= $escape((string) ($kls['id'] ?? '')); ?>">
              <?= $escape((string) ($kls['nama_kelas'] ?? '')); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-12 col-md-8 col-lg-6">
        <label for="alamatSiswa" class="form-label small fw-semibold">Alamat</label>
        <input type="text" id="alamatSiswa" name="alamat" class="form-control" placeholder="Alamat siswa (opsional)">
      </div>

      <div class="col-12 col-lg-2 d-flex align-items-end">
        <button type="submit" class="btn btn-tosca w-100 fw-semibold">
          <i class="bi bi-plus-circle me-1"></i> Simpan
        </button>
      </div>
    </form>
  </div>
</div>

<!-- Filter Kelas, Abjad A-Z & Mode Pembagian -->
<div class="card akademika-card mb-4 ak-reveal">
  <div class="card-body p-3 p-md-4">
    <form action="index.php" method="GET" class="row g-2 align-items-end mb-3">
      <input type="hidden" name="halaman" value="siswa">
      <?php if ($filterAbjad !== ''): ?>
        <input type="hidden" name="abjad" value="<?= $escape($filterAbjad); ?>">
      <?php endif; ?>

      <div class="col-12 col-md-4">
        <label for="filterKelas" class="form-label small fw-semibold mb-1">Filter Kelas</label>
        <select id="filterKelas" name="kelas_id" class="form-select">
          <option value="">Semua Kelas</option>
          <option value="tanpa_kelas" <?= $filterKelas === 'tanpa_kelas' ? 'selected' : ''; ?>>Belum Ada Kelas</option>
          <?php foreach ($daftarKelas as $kls): ?>
            <?php $kid = (string) ($kls['id'] ?? ''); ?>
            <option value="<?= $escape($kid); ?>" <?= $filterKelas === $kid ? 'selected' : ''; ?>>
              <?= $escape((string) ($kls['nama_kelas'] ?? '')); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-12 col-md-3">
        <label for="modeKelompok" class="form-label small fw-semibold mb-1">Bagi Tampilan Per</label>
        <select id="modeKelompok" name="kelompok" class="form-select">
          <option value="kelas" <?= $modeKelompok === 'kelas' ? 'selected' : ''; ?>>Per Kelas</option>
          <option value="abjad" <?= $modeKelompok === 'abjad' ? 'selected' : ''; ?>>Per Abjad (A - Z)</option>
          <option value="semua" <?= $modeKelompok === 'semua' ? 'selected' : ''; ?>>Satu Tabel Semua</option>
        </select>
      </div>

      <div class="col-12 col-md-3">
        <label for="cariSiswa" class="form-label small fw-semibold mb-1">Cari NIS / Nama</label>
        <input type="text" id="cariSiswa" name="cari" class="form-control" value="<?= $escape($kataKunci); ?>" placeholder="Ketik NIS atau nama...">
      </div>

      <div class="col-12 col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-tosca w-100"><i class="bi bi-funnel me-1"></i> Terapkan</button>
        <a href="index.php?halaman=siswa" class="btn btn-light border" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
      </div>
    </form>

    <!-- Pilihan Cepat Abjad A - Z -->
    <div class="d-flex flex-wrap align-items-center gap-1 pt-2 border-top">
      <span class="small text-muted me-1">Abjad:</span>
      <a href="index.php?halaman=siswa&amp;kelompok=<?= $escape($modeKelompok); ?>&amp;kelas_id=<?= $escape($filterKelas); ?>"
         class="btn btn-sm <?= $filterAbjad === '' ? 'btn-tosca' : 'btn-outline-secondary'; ?>">Semua</a>
      <?php foreach (range('A', 'Z') as $huruf): ?>
        <a href="index.php?halaman=siswa&amp;kelompok=<?= $escape($modeKelompok); ?>&amp;kelas_id=<?= $escape($filterKelas); ?>&amp;abjad=<?= $huruf; ?>"
           class="btn btn-sm <?= $filterAbjad === $huruf ? 'btn-tosca' : 'btn-light border'; ?>" style="min-width: 32px;">
          <?= $huruf; ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- Daftar Siswa Terbagi -->
<?php if ($siswaTersaring === []): ?>
  <div class="card akademika-card ak-reveal">
    <div class="card-body p-4 text-center text-muted">
      <i class="bi bi-people fs-2 d-block mb-2"></i>
      Belum ada data siswa yang cocok dengan filter saat ini (Total tersimpan di database: <?= count($daftarSiswa); ?>).
    </div>
  </div>
<?php else: ?>
  <?php foreach ($kelompokData as $judulKelompok => $anggotaKelompok): ?>
    <div class="card akademika-card mb-4 ak-reveal">
      <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
          <h2 class="h6 fw-bold text-tosca-dark mb-0">
            <i class="bi bi-collection me-2 text-tosca-primary"></i><?= $escape((string) $judulKelompok); ?>
          </h2>
          <span class="badge rounded-pill bg-tosca-gradient"><?= count($anggotaKelompok); ?> siswa</span>
        </div>

        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th style="width: 55px;">No</th>
                <th>NIS</th>
                <th>Nama Siswa</th>
                <th>Kelas</th>
                <th>JK</th>
                <th>Tgl Lahir</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($anggotaKelompok as $idx => $s): ?>
                <tr>
                  <td><?= $idx + 1; ?></td>
                  <td><span class="badge text-bg-light border text-tosca-primary"><?= $escape($s['nis']); ?></span></td>
                  <td class="fw-semibold"><?= $escape($s['nama_siswa']); ?></td>
                  <td><?= $escape($s['nama_kelas']); ?></td>
                  <td><?= $escape($s['jenis_kelamin']); ?></td>
                  <td><?= $escape($s['tanggal_lahir'] !== '' ? $s['tanggal_lahir'] : '-'); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>