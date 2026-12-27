<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if ($roleCek !== 'admin') {
    echo '<div class="alert alert-danger rounded-3 ak-reveal ak-visible">Akses ditolak. Halaman ini khusus Admin.</div>';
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

$flashKelas = function_exists('ambilFlashPesan') ? ambilFlashPesan() : null;
if ($flashKelas === null && !empty($_SESSION['flash']) && is_array($_SESSION['flash'])) {
    $flashKelas = $_SESSION['flash'];
    unset($_SESSION['flash']);
} elseif ($flashKelas === null && !empty($_SESSION['pesan_sukses']) && is_string($_SESSION['pesan_sukses'])) {
    $flashKelas = ['tipe' => 'success', 'pesan' => $_SESSION['pesan_sukses']];
    unset($_SESSION['pesan_sukses']);
} elseif ($flashKelas === null && !empty($_SESSION['pesan_error']) && is_string($_SESSION['pesan_error'])) {
    $flashKelas = ['tipe' => 'danger', 'pesan' => $_SESSION['pesan_error']];
    unset($_SESSION['pesan_error']);
}

// Ganti teks notifikasi di bawah ini atau ubah menjadi null bila tidak ingin menampilkan banner sambutan
$teksNotifSiswa = null;
if (is_array($flashKelas) && stripos((string) ($flashKelas['pesan'] ?? ''), 'selamat datang') !== false) {
    $flashKelas = $teksNotifSiswa !== null
        ? ['tipe' => 'info', 'pesan' => $teksNotifSiswa]
        : null;
}

$pdoKoneksi   = (isset($pdo) && $pdo instanceof PDO) ? $pdo : null;
$tingkatInput = isset($_GET['tingkat']) && is_string($_GET['tingkat']) ? trim($_GET['tingkat']) : '1';
$kelasIdPilih = isset($_GET['kelas_id']) && is_string($_GET['kelas_id']) ? trim($_GET['kelas_id']) : '';
$kataKunci    = isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '';

if (!in_array($tingkatInput, ['1', '2', '3', '4', '5', '6', 'semua', 'tanpa_kelas'], true)) {
    $tingkatInput = '1';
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
            $hasTingkat = in_array('tingkat', $kolomKelas, true);
            $sqlKls = $hasTingkat
                ? "SELECT `id`, `{$kolNamaKls}` AS nama_kelas, `tingkat` FROM `kelas` ORDER BY `{$kolNamaKls}` ASC"
                : "SELECT `id`, `{$kolNamaKls}` AS nama_kelas FROM `kelas` ORDER BY `{$kolNamaKls}` ASC";
            $stmtKls = $pdoKoneksi->query($sqlKls);
            if ($stmtKls) {
                $daftarKelas = $stmtKls->fetchAll(PDO::FETCH_ASSOC) ?: [];
            }
        }

        usort($daftarKelas, static fn(array $a, array $b): int => strnatcasecmp(
            (string) ($a['nama_kelas'] ?? ''),
            (string) ($b['nama_kelas'] ?? '')
        ));

        $petaKelas = [];
        foreach ($daftarKelas as &$klsItem) {
            $kid = (string) ($klsItem['id'] ?? '');
            $knm = trim((string) ($klsItem['nama_kelas'] ?? ''));
            $tgk = trim((string) ($klsItem['tingkat'] ?? ''));

            if ($tgk === '' && preg_match('/^([1-6])\s*([A-Za-z0-9]+)?$/', $knm, $m)) {
                $tgk = $m[1];
            }
            $rombel = '';
            if (preg_match('/^[1-6]\s*([A-Za-z0-9]+)$/', $knm, $mR)) {
                $rombel = strtoupper($mR[1]);
            } elseif ($tgk !== '' && preg_match('/^' . preg_quote($tgk, '/') . '\s*([A-Za-z0-9]+)$/i', $knm, $mR2)) {
                $rombel = strtoupper($mR2[1]);
            }

            $klsItem['tingkat_parsed'] = $tgk;
            $klsItem['rombel_parsed']  = $rombel;
            $petaKelas[$kid] = $knm !== '' ? $knm : '-';
        }
        unset($klsItem);

        if ($adaTabel($pdoKoneksi, 'siswa')) {
            $kolomSiswa = $ambilKolom($pdoKoneksi, 'siswa');
            $orderBy    = in_array('id', $kolomSiswa, true) ? 'ORDER BY `id` DESC' : '';
            $stmtSiswa  = $pdoKoneksi->query("SELECT * FROM `siswa` {$orderBy}");
            $rawSiswa   = $stmtSiswa ? ($stmtSiswa->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];

            foreach ($rawSiswa as $row) {
                $nama     = (string) ($row['nama_siswa'] ?? ($row['nama'] ?? ($row['nama_lengkap'] ?? '-')));
                $nis      = (string) ($row['nis'] ?? '-');
                $nisn     = (string) ($row['nisn'] ?? '-');
                $jk       = strtoupper((string) ($row['jenis_kelamin'] ?? ($row['jk'] ?? '-')));
                $tgl      = (string) ($row['tanggal_lahir'] ?? ($row['tgl_lahir'] ?? '-'));
                $alamat   = (string) ($row['alamat'] ?? '');
                $kId      = (string) ($row['kelas_id'] ?? '');
                $klsLabel = (string) ($row['nama_kelas'] ?? ($petaKelas[$kId] ?? ($kId !== '' && $kId !== '0' ? 'Kelas #' . $kId : 'Belum Ada Kelas')));

                $daftarSiswa[] = [
                    'id'            => (string) ($row['id'] ?? ''),
                    'nis'           => $nis,
                    'nisn'          => $nisn,
                    'nama_siswa'    => $nama,
                    'jenis_kelamin' => $jk,
                    'tanggal_lahir' => $tgl,
                    'alamat'        => $alamat,
                    'kelas_id'      => $kId,
                    'nama_kelas'    => $klsLabel,
                ];
            }
        } else {
            $pesanError = 'Tabel siswa belum ditemukan di database.';
        }
    } catch (Throwable $e) {
        $pesanError = $e->getMessage();
    }
}

$rombelKelasIni = [];
$idKelasTingkat = [];
if (preg_match('/^[1-6]$/', $tingkatInput)) {
    foreach ($daftarKelas as $kls) {
        if ((string) ($kls['tingkat_parsed'] ?? '') === $tingkatInput) {
            $rombelKelasIni[] = $kls;
            $idKelasTingkat[] = (string) ($kls['id'] ?? '');
        }
    }
}

$siswaTersaring = array_values(array_filter(
    $daftarSiswa,
    static function (array $s) use ($tingkatInput, $kelasIdPilih, $idKelasTingkat, $kataKunci): bool {
        if ($kelasIdPilih !== '') {
            if ($s['kelas_id'] !== $kelasIdPilih) {
                return false;
            }
        } elseif ($tingkatInput === 'tanpa_kelas') {
            if ($s['kelas_id'] !== '' && $s['kelas_id'] !== '0') {
                return false;
            }
        } elseif (preg_match('/^[1-6]$/', $tingkatInput)) {
            if (!in_array($s['kelas_id'], $idKelasTingkat, true)) {
                return false;
            }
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

$judulHalaman = match ($tingkatInput) {
    'tanpa_kelas' => 'Data Siswa - Belum Ada Kelas',
    'semua'       => 'Data Siswa - Semua Kelas',
    default       => 'Data Siswa Kelas ' . $tingkatInput,
};

$queryBalik = ['halaman' => 'siswa_kelas', 'tingkat' => $tingkatInput];
if ($kelasIdPilih !== '') {
    $queryBalik['kelas_id'] = $kelasIdPilih;
}
if ($kataKunci !== '') {
    $queryBalik['cari'] = $kataKunci;
}
$urlKembaliKelas = 'index.php?' . http_build_query($queryBalik);

if (function_exists('buatTokenKeamanan')) {
    $nilaiTokenSiswa = (string) buatTokenKeamanan();
} else {
    if (empty($_SESSION['token_keamanan_form']) || !is_string($_SESSION['token_keamanan_form'])) {
        $_SESSION['token_keamanan_form'] = bin2hex(random_bytes(32));
    }
    $nilaiTokenSiswa = $_SESSION['token_keamanan_form'];
}

$tokenCsrf  = '<input type="hidden" name="token_keamanan_form" value="' . $escape($nilaiTokenSiswa) . '">';
$inputBalik = '<input type="hidden" name="redirect_ke" value="' . $escape($urlKembaliKelas) . '">';
?>

<?php if ($flashKelas !== null): ?>
  <div class="alert alert-<?= $escape((string) ($flashKelas['tipe'] ?? 'info')); ?> rounded-3 mb-3 ak-reveal ak-visible" role="alert">
    <?= $escape((string) ($flashKelas['pesan'] ?? '')); ?>
  </div>
<?php endif; ?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2 ak-reveal ak-visible">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1"><?= $escape($judulHalaman); ?></h1>
    <p class="text-muted small mb-0">Kelola siswa per rombel (A, B, C) dan edit atau hapus data siswa.</p>
  </div>
  <a href="index.php?halaman=siswa" class="btn btn-outline-tosca btn-sm">
    <i class="bi bi-arrow-left me-1"></i> Kembali ke Pilih Kelas
  </a>
</div>

<?php if ($pesanError !== null): ?>
  <div class="alert alert-warning rounded-3 ak-reveal ak-visible" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    Kendala memuat data: <?= $escape($pesanError); ?>
  </div>
<?php endif; ?>

<!-- Navigasi Cepat Kelas 1-6 dan Rombel A-C -->
<div class="card akademika-card mb-4 ak-reveal ak-visible">
  <div class="card-body p-3 p-md-4">
    <div class="d-flex flex-wrap gap-1 mb-3">
      <?php foreach (['1', '2', '3', '4', '5', '6'] as $tgk): ?>
        <a href="index.php?halaman=siswa_kelas&amp;tingkat=<?= $tgk; ?>"
           class="btn btn-sm <?= $tingkatInput === $tgk ? 'btn-tosca fw-semibold' : 'btn-light border'; ?>">
          Kelas <?= $tgk; ?>
        </a>
      <?php endforeach; ?>
    </div>

    <?php if ($rombelKelasIni !== []): ?>
      <div class="pt-2 border-top d-flex flex-wrap align-items-center gap-1">
        <span class="small fw-semibold text-tosca-dark me-1">Rombel Kelas <?= $escape($tingkatInput); ?>:</span>
        <a href="index.php?halaman=siswa_kelas&amp;tingkat=<?= $escape($tingkatInput); ?>"
           class="btn btn-sm <?= $kelasIdPilih === '' ? 'btn-tosca fw-semibold' : 'btn-outline-secondary'; ?>">
          Semua Rombel
        </a>
        <?php foreach ($rombelKelasIni as $rk): ?>
          <?php
          $rkid   = (string) ($rk['id'] ?? '');
          $rnama  = (string) ($rk['nama_kelas'] ?? '');
          $rlabel = (string) ($rk['rombel_parsed'] ?? '');
          $teks   = $rlabel !== '' ? 'Kelas ' . $rlabel . ' (' . $rnama . ')' : $rnama;
          ?>
          <a href="index.php?halaman=siswa_kelas&amp;tingkat=<?= $escape($tingkatInput); ?>&amp;kelas_id=<?= $escape($rkid); ?>"
             class="btn btn-sm <?= $kelasIdPilih === $rkid ? 'btn-tosca fw-semibold' : 'btn-light border'; ?>">
            <?= $escape($teks); ?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form action="index.php" method="GET" class="row g-2 mt-3 pt-2 border-top align-items-end">
      <input type="hidden" name="halaman" value="siswa_kelas">
      <input type="hidden" name="tingkat" value="<?= $escape($tingkatInput); ?>">
      <?php if ($kelasIdPilih !== ''): ?>
        <input type="hidden" name="kelas_id" value="<?= $escape($kelasIdPilih); ?>">
      <?php endif; ?>
      <div class="col-12 col-md-9">
        <input type="text" name="cari" class="form-control form-control-sm" value="<?= $escape($kataKunci); ?>" placeholder="Cari NIS, NISN, atau nama siswa...">
      </div>
      <div class="col-12 col-md-3 d-flex gap-1">
        <button type="submit" class="btn btn-sm btn-tosca w-100"><i class="bi bi-search me-1"></i> Cari</button>
        <a href="index.php?halaman=siswa_kelas&amp;tingkat=<?= $escape($tingkatInput); ?>" class="btn btn-sm btn-light border">Reset</a>
      </div>
    </form>
  </div>
</div>

<!-- Tabel Siswa -->
<div class="card akademika-card ak-reveal ak-visible">
  <div class="card-body p-4">
    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
      <h2 class="h6 fw-bold text-tosca-dark mb-0">Daftar Siswa</h2>
      <span class="badge rounded-pill bg-tosca-gradient"><?= count($siswaTersaring); ?> siswa</span>
    </div>

    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th style="width: 55px;">No</th>
            <th>NIS</th>
            <th>NISN</th>
            <th>Nama Siswa</th>
            <th>Kelas</th>
            <th>JK</th>
            <th>Tgl Lahir</th>
            <th style="width: 170px;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($siswaTersaring === []): ?>
            <tr>
              <td colspan="8" class="text-center text-muted py-4">Belum ada data siswa pada pilihan ini.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($siswaTersaring as $idx => $s): ?>
              <tr>
                <td><?= $idx + 1; ?></td>
                <td><span class="badge text-bg-light border text-tosca-primary"><?= $escape($s['nis']); ?></span></td>
                <td><?= $escape($s['nisn'] !== '' ? $s['nisn'] : '-'); ?></td>
                <td class="fw-semibold"><?= $escape($s['nama_siswa']); ?></td>
                <td><?= $escape($s['nama_kelas']); ?></td>
                <td><?= $escape($s['jenis_kelamin']); ?></td>
                <td><?= $escape($s['tanggal_lahir'] !== '' ? $s['tanggal_lahir'] : '-'); ?></td>
                <td>
                  <div class="d-flex gap-1">
                    <button
                      type="button"
                      class="btn btn-sm btn-outline-tosca"
                      data-bs-toggle="modal"
                      data-bs-target="#modalEditSiswa"
                      data-id="<?= $escape($s['id']); ?>"
                      data-nis="<?= $escape($s['nis']); ?>"
                      data-nisn="<?= $escape($s['nisn'] !== '-' ? $s['nisn'] : ''); ?>"
                      data-nama="<?= $escape($s['nama_siswa']); ?>"
                      data-jk="<?= $escape($s['jenis_kelamin']); ?>"
                      data-tgl="<?= $escape($s['tanggal_lahir'] !== '-' ? $s['tanggal_lahir'] : ''); ?>"
                      data-kelas="<?= $escape($s['kelas_id']); ?>"
                      data-alamat="<?= $escape($s['alamat']); ?>"
                    >
                      <i class="bi bi-pencil-square me-1"></i>Edit
                    </button>

                    <form action="backend/pengolahan/pengendali/admin/SiswaController.php" method="POST" onsubmit="return confirm('Hapus data siswa ini?');">
                      <?= $tokenCsrf; ?>
                      <?= $inputBalik; ?>
                      <input type="hidden" name="aksi" value="hapus">
                      <input type="hidden" name="id" value="<?= $escape($s['id']); ?>">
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

<!-- Modal Edit Data Siswa -->
<div class="modal fade" id="modalEditSiswa" tabindex="-1" aria-labelledby="modalEditSiswaLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-tosca-gradient text-tosca-dark">
        <h5 class="modal-title fw-bold" id="modalEditSiswaLabel">
          <i class="bi bi-pencil-square me-2"></i>Edit Data Siswa
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>

      <form action="backend/pengolahan/pengendali/admin/SiswaController.php" method="POST">
        <div class="modal-body row g-3 p-4">
          <?= $tokenCsrf; ?>
          <?= $inputBalik; ?>
          <input type="hidden" name="aksi" value="edit">
          <input type="hidden" name="id" id="editIdSiswa">
          <input type="hidden" name="status_aktif" value="1">

          <div class="col-12 col-md-4">
            <label for="editNisSiswa" class="form-label small fw-semibold">NIS <span class="text-danger">*</span></label>
            <input type="text" id="editNisSiswa" name="nis" class="form-control" required>
          </div>

          <div class="col-12 col-md-4">
            <label for="editNisnSiswa" class="form-label small fw-semibold">NISN <span class="text-danger">*</span></label>
            <input type="text" id="editNisnSiswa" name="nisn" class="form-control" required>
          </div>

          <div class="col-12 col-md-4">
            <label for="editJkSiswa" class="form-label small fw-semibold">Jenis Kelamin <span class="text-danger">*</span></label>
            <select id="editJkSiswa" name="jenis_kelamin" class="form-select" required>
              <option value="L">Laki-laki (L)</option>
              <option value="P">Perempuan (P)</option>
            </select>
          </div>

          <div class="col-12 col-md-6">
            <label for="editNamaSiswa" class="form-label small fw-semibold">Nama Lengkap Siswa <span class="text-danger">*</span></label>
            <input type="text" id="editNamaSiswa" name="nama_siswa" class="form-control" required>
          </div>

          <div class="col-12 col-md-6">
            <label for="editTglLahirSiswa" class="form-label small fw-semibold">Tanggal Lahir</label>
            <input type="date" id="editTglLahirSiswa" name="tanggal_lahir" class="form-control">
          </div>

          <div class="col-12 col-md-6">
            <label for="editKelasSiswa" class="form-label small fw-semibold">Kelas</label>
            <select id="editKelasSiswa" name="kelas_id" class="form-select">
              <option value="">-- Belum Ditentukan --</option>
              <?php foreach ($daftarKelas as $kls): ?>
                <option value="<?= $escape((string) ($kls['id'] ?? '')); ?>">
                  <?= $escape((string) ($kls['nama_kelas'] ?? '')); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-12 col-md-6">
            <label for="editAlamatSiswa" class="form-label small fw-semibold">Alamat</label>
            <input type="text" id="editAlamatSiswa" name="alamat" class="form-control">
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
  const modalEdit = document.getElementById('modalEditSiswa');
  if (!modalEdit) return;

  modalEdit.addEventListener('show.bs.modal', function (event) {
    const tombol = event.relatedTarget;
    if (!tombol) return;

    document.getElementById('editIdSiswa').value = tombol.getAttribute('data-id') || '';
    document.getElementById('editNisSiswa').value = tombol.getAttribute('data-nis') || '';
    document.getElementById('editNisnSiswa').value = tombol.getAttribute('data-nisn') || '';
    document.getElementById('editNamaSiswa').value = tombol.getAttribute('data-nama') || '';
    document.getElementById('editJkSiswa').value = tombol.getAttribute('data-jk') || 'L';
    document.getElementById('editTglLahirSiswa').value = tombol.getAttribute('data-tgl') || '';
    document.getElementById('editKelasSiswa').value = tombol.getAttribute('data-kelas') || '';
    document.getElementById('editAlamatSiswa').value = tombol.getAttribute('data-alamat') || '';
  });
});
</script>