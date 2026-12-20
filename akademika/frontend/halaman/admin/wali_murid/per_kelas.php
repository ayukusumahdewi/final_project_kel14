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

$ekstrakTingkat = static function (string $teks): string {
    $teks = trim($teks);
    if ($teks === '') {
        return '';
    }
    if (preg_match('/^(?:kelas\s*)?([1-6])(?:\b|[^0-9]|$)/i', $teks, $m)) {
        return $m[1];
    }
    return '';
};

$pdoKoneksi   = (isset($pdo) && $pdo instanceof PDO) ? $pdo : null;
$tingkatInput = isset($_GET['tingkat']) && is_string($_GET['tingkat']) ? trim($_GET['tingkat']) : '1';
$kataKunci    = isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '';
$filterJk     = isset($_GET['jk']) && is_string($_GET['jk']) ? strtoupper(trim($_GET['jk'])) : '';

if (!in_array($tingkatInput, ['1', '2', '3', '4', '5', '6', 'semua', 'tanpa_kelas'], true)) {
    $tingkatInput = '1';
}
if (!in_array($filterJk, ['L', 'P'], true)) {
    $filterJk = '';
}

$daftarWali = [];
$pesanError = null;

if ($pdoKoneksi instanceof PDO) {
    try {
        $petaKelasTingkat = [];
        $petaKelasNama    = [];
        if ($adaTabel($pdoKoneksi, 'kelas')) {
            $kolKelasTbl = $ambilKolom($pdoKoneksi, 'kelas');
            $namaKlsCol  = 'nama_kelas';
            foreach (['nama_kelas', 'nama', 'kelas'] as $cand) {
                if (in_array($cand, $kolKelasTbl, true)) {
                    $namaKlsCol = $cand;
                    break;
                }
            }
            $hasTgk = in_array('tingkat', $kolKelasTbl, true);
            $sqlK   = $hasTgk
                ? "SELECT `id`, `{$namaKlsCol}` AS nama_kelas, `tingkat` FROM `kelas` ORDER BY `{$namaKlsCol}` ASC"
                : "SELECT `id`, `{$namaKlsCol}` AS nama_kelas FROM `kelas` ORDER BY `{$namaKlsCol}` ASC";
            $stmtK = $pdoKoneksi->query($sqlK);
            if ($stmtK) {
                foreach ($stmtK->fetchAll(PDO::FETCH_ASSOC) ?: [] as $kls) {
                    $kid = (string) ($kls['id'] ?? '');
                    $knm = trim((string) ($kls['nama_kelas'] ?? ''));
                    $tgk = trim((string) ($kls['tingkat'] ?? ''));
                    if ($tgk === '') {
                        $tgk = $ekstrakTingkat($knm);
                    }
                    $petaKelasTingkat[$kid] = $tgk;
                    $petaKelasNama[$kid]    = $knm;
                }
            }
        }

        if ($adaTabel($pdoKoneksi, 'wali_murid')) {
            $kolomWali = $ambilKolom($pdoKoneksi, 'wali_murid');
            $orderBy   = in_array('id', $kolomWali, true) ? 'ORDER BY `id` DESC' : '';
            $stmtWali  = $pdoKoneksi->query("SELECT * FROM `wali_murid` {$orderBy}");
            $rawWali   = $stmtWali ? ($stmtWali->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];

            foreach ($rawWali as $row) {
                $idWali    = (string) ($row['id'] ?? '');
                $nama      = (string) ($row['nama_wali'] ?? ($row['nama_wali_murid'] ?? ($row['nama_lengkap'] ?? ($row['nama'] ?? '-'))));
                $jk        = strtoupper((string) ($row['jenis_kelamin'] ?? ($row['jk'] ?? 'L')));
                $pekerjaan = (string) ($row['pekerjaan'] ?? ($row['profesi'] ?? ''));
                $noHp      = (string) ($row['no_hp'] ?? ($row['telepon'] ?? ($row['no_telepon'] ?? '')));
                $email     = (string) ($row['email'] ?? '');
                $alamat    = (string) ($row['alamat'] ?? '');

                $kelasIdRaw   = trim((string) ($row['kelas_id'] ?? ($row['id_kelas'] ?? '')));
                $tingkatRaw   = trim((string) ($row['tingkat'] ?? ($row['kelas'] ?? '')));
                $tingkatAngka = $ekstrakTingkat($tingkatRaw);

                if ($tingkatAngka === '' && $kelasIdRaw !== '' && isset($petaKelasTingkat[$kelasIdRaw]) && $petaKelasTingkat[$kelasIdRaw] !== '') {
                    $tingkatAngka = $petaKelasTingkat[$kelasIdRaw];
                } elseif ($tingkatAngka === '' && $kelasIdRaw !== '' && preg_match('/^[1-6]$/', $kelasIdRaw)) {
                    $tingkatAngka = $kelasIdRaw;
                }

                $namaKelasTampil = ($kelasIdRaw !== '' && isset($petaKelasNama[$kelasIdRaw]) && $petaKelasNama[$kelasIdRaw] !== '')
                    ? $petaKelasNama[$kelasIdRaw]
                    : '';

                if ($tingkatAngka !== '') {
                    $kelasLabel = 'Kelas ' . $tingkatAngka . ($namaKelasTampil !== '' ? ' (' . $namaKelasTampil . ')' : '');
                } elseif ($namaKelasTampil !== '') {
                    $kelasLabel = $namaKelasTampil;
                } else {
                    $kelasLabel = 'Belum Diatur';
                }

                $daftarWali[] = [
                    'id'            => $idWali,
                    'nama_wali'     => $nama,
                    'jenis_kelamin' => in_array($jk, ['L', 'P'], true) ? $jk : '-',
                    'pekerjaan'     => $pekerjaan,
                    'tingkat_angka' => $tingkatAngka,
                    'kelas_label'   => $kelasLabel,
                    'no_hp'         => $noHp,
                    'email'         => $email,
                    'alamat'        => $alamat,
                ];
            }
        } else {
            $pesanError = 'Tabel wali_murid belum ditemukan di database.';
        }
    } catch (Throwable $e) {
        $pesanError = $e->getMessage();
    }
}

$adaWaliPunyaTingkat = false;
foreach ($daftarWali as $cekW) {
    if ($cekW['tingkat_angka'] !== '') {
        $adaWaliPunyaTingkat = true;
        break;
    }
}

$waliTersaring = array_values(array_filter(
    $daftarWali,
    static function (array $w) use ($tingkatInput, $kataKunci, $filterJk, $adaWaliPunyaTingkat): bool {
        if ($adaWaliPunyaTingkat) {
            if ($tingkatInput === 'tanpa_kelas') {
                if ($w['tingkat_angka'] !== '') {
                    return false;
                }
            } elseif (preg_match('/^[1-6]$/', $tingkatInput)) {
                if ($w['tingkat_angka'] !== $tingkatInput) {
                    return false;
                }
            }
        }

        if ($filterJk !== '' && $w['jenis_kelamin'] !== $filterJk) {
            return false;
        }

        if ($kataKunci !== '') {
            $haystack = strtolower($w['nama_wali'] . ' ' . $w['pekerjaan'] . ' ' . $w['kelas_label'] . ' ' . $w['no_hp'] . ' ' . $w['email']);
            if (!str_contains($haystack, strtolower($kataKunci))) {
                return false;
            }
        }

        return true;
    }
));

$judulHalaman = match ($tingkatInput) {
    'tanpa_kelas' => 'Data Wali Murid - Belum Diatur Kelas',
    'semua'       => 'Data Wali Murid - Semua Kelas',
    default       => 'Data Wali Murid Kelas ' . $tingkatInput,
};

$tokenCsrf = function_exists('inputTokenKeamanan') ? inputTokenKeamanan() : '';
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2 ak-reveal">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1"><?= $escape($judulHalaman); ?></h1>
    <p class="text-muted small mb-0">Lihat, cari, edit, dan hapus data wali murid pada pilihan ini.</p>
  </div>
  <a href="index.php?halaman=wali_murid" class="btn btn-outline-tosca btn-sm">
    <i class="bi bi-arrow-left me-1"></i> Kembali ke Pilih Kelas
  </a>
</div>

<?php if ($pesanError !== null): ?>
  <div class="alert alert-warning rounded-3 ak-reveal" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    Kendala memuat data: <?= $escape($pesanError); ?>
  </div>
<?php endif; ?>

<?php if (!$adaWaliPunyaTingkat && $daftarWali !== []): ?>
  <div class="alert alert-info rounded-3 small ak-reveal" role="alert">
    <i class="bi bi-info-circle-fill me-1"></i>
    Data wali murid belum memiliki kelas 1–6 di database, sehingga seluruh data wali murid ditampilkan. Klik <strong>Edit</strong> untuk mengatur kelas.
  </div>
<?php endif; ?>

<!-- Navigasi Cepat Kelas 1-6 & Pencarian -->
<div class="card akademika-card mb-4 ak-reveal">
  <div class="card-body p-3 p-md-4">
    <div class="d-flex flex-wrap gap-1 mb-3">
      <?php foreach (['1', '2', '3', '4', '5', '6'] as $tgk): ?>
        <a href="index.php?halaman=wali_murid_kelas&amp;tingkat=<?= $tgk; ?>"
           class="btn btn-sm <?= $tingkatInput === $tgk ? 'btn-tosca fw-semibold' : 'btn-light border'; ?>">
          Kelas <?= $tgk; ?>
        </a>
      <?php endforeach; ?>
      <a href="index.php?halaman=wali_murid_kelas&amp;tingkat=tanpa_kelas"
         class="btn btn-sm <?= $tingkatInput === 'tanpa_kelas' ? 'btn-tosca fw-semibold' : 'btn-light border'; ?>">
        Belum Diatur
      </a>
      <a href="index.php?halaman=wali_murid_kelas&amp;tingkat=semua"
         class="btn btn-sm <?= $tingkatInput === 'semua' ? 'btn-tosca fw-semibold' : 'btn-light border'; ?>">
        Semua Wali Murid (<?= count($daftarWali); ?>)
      </a>
    </div>

    <form action="index.php" method="GET" class="row g-2 pt-2 border-top align-items-end">
      <input type="hidden" name="halaman" value="wali_murid_kelas">
      <input type="hidden" name="tingkat" value="<?= $escape($tingkatInput); ?>">

      <div class="col-12 col-md-6">
        <label for="cariWaliKelas" class="form-label small fw-semibold mb-1">Cari Nama / Pekerjaan / No. HP</label>
        <input type="text" id="cariWaliKelas" name="cari" class="form-control form-control-sm" value="<?= $escape($kataKunci); ?>" placeholder="Ketik kata kunci...">
      </div>

      <div class="col-12 col-md-3">
        <label for="filterJkWaliKelas" class="form-label small fw-semibold mb-1">Jenis Kelamin</label>
        <select id="filterJkWaliKelas" name="jk" class="form-select form-select-sm">
          <option value="">Semua</option>
          <option value="L" <?= $filterJk === 'L' ? 'selected' : ''; ?>>Laki-laki (L)</option>
          <option value="P" <?= $filterJk === 'P' ? 'selected' : ''; ?>>Perempuan (P)</option>
        </select>
      </div>

      <div class="col-12 col-md-3 d-flex gap-1">
        <button type="submit" class="btn btn-sm btn-tosca w-100"><i class="bi bi-search me-1"></i> Cari</button>
        <a href="index.php?halaman=wali_murid_kelas&amp;tingkat=<?= $escape($tingkatInput); ?>" class="btn btn-sm btn-light border">Reset</a>
      </div>
    </form>
  </div>
</div>

<!-- Tabel Data Wali Murid -->
<div class="card akademika-card ak-reveal">
  <div class="card-body p-4">
    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
      <h2 class="h6 fw-bold text-tosca-dark mb-0">Daftar Data Wali Murid</h2>
      <span class="badge rounded-pill bg-tosca-gradient"><?= count($waliTersaring); ?> wali murid</span>
    </div>

    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th style="width: 55px;">No</th>
            <th>Nama Wali Murid</th>
            <th>Kelas</th>
            <th>JK</th>
            <th>Pekerjaan</th>
            <th>No. HP</th>
            <th style="width: 170px;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($waliTersaring === []): ?>
            <tr>
              <td colspan="7" class="text-center text-muted py-4">Belum ada data wali murid pada pilihan ini.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($waliTersaring as $idx => $w): ?>
              <tr>
                <td><?= $idx + 1; ?></td>
                <td class="fw-semibold"><?= $escape($w['nama_wali']); ?></td>
                <td><?= $escape($w['kelas_label']); ?></td>
                <td><?= $escape($w['jenis_kelamin']); ?></td>
                <td><?= $escape($w['pekerjaan'] !== '' ? $w['pekerjaan'] : '-'); ?></td>
                <td><?= $escape($w['no_hp'] !== '' ? $w['no_hp'] : '-'); ?></td>
                <td>
                  <div class="d-flex gap-1">
                    <button
                      type="button"
                      class="btn btn-sm btn-outline-tosca"
                      data-bs-toggle="modal"
                      data-bs-target="#modalEditWali"
                      data-id="<?= $escape($w['id']); ?>"
                      data-nama="<?= $escape($w['nama_wali']); ?>"
                      data-jk="<?= $escape($w['jenis_kelamin']); ?>"
                      data-kelas="<?= $escape($w['tingkat_angka']); ?>"
                      data-pekerjaan="<?= $escape($w['pekerjaan']); ?>"
                      data-hp="<?= $escape($w['no_hp']); ?>"
                      data-email="<?= $escape($w['email']); ?>"
                      data-alamat="<?= $escape($w['alamat']); ?>"
                    >
                      <i class="bi bi-pencil-square me-1"></i>Edit
                    </button>

                    <form action="backend/pengolahan/pengendali/admin/WaliMuridController.php" method="POST" onsubmit="return confirm('Hapus data wali murid ini?');">
                      <?= $tokenCsrf; ?>
                      <input type="hidden" name="aksi" value="hapus">
                      <input type="hidden" name="id" value="<?= $escape($w['id']); ?>">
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

<!-- Modal Edit Data Wali Murid -->
<div class="modal fade" id="modalEditWali" tabindex="-1" aria-labelledby="modalEditWaliLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-tosca-gradient text-white">
        <h5 class="modal-title fw-bold" id="modalEditWaliLabel">
          <i class="bi bi-pencil-square me-2"></i>Edit Data Wali Murid
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>

      <form action="backend/pengolahan/pengendali/admin/WaliMuridController.php" method="POST">
        <div class="modal-body row g-3 p-4">
          <?= $tokenCsrf; ?>
          <input type="hidden" name="aksi" value="edit">
          <input type="hidden" name="id" id="editIdWali">

          <div class="col-12 col-md-6">
            <label for="editNamaWali" class="form-label small fw-semibold">Nama Lengkap Wali Murid <span class="text-danger">*</span></label>
            <input type="text" id="editNamaWali" name="nama_wali" class="form-control" required>
          </div>

          <div class="col-12 col-md-3">
            <label for="editJkWali" class="form-label small fw-semibold">Jenis Kelamin <span class="text-danger">*</span></label>
            <select id="editJkWali" name="jenis_kelamin" class="form-select" required>
              <option value="L">Laki-laki (L)</option>
              <option value="P">Perempuan (P)</option>
            </select>
          </div>

          <div class="col-12 col-md-3">
            <label for="editKelasWali" class="form-label small fw-semibold">Kelas Anak (1–6)</label>
            <select id="editKelasWali" name="kelas_id" class="form-select">
              <option value="">-- Pilih Kelas --</option>
              <?php foreach (['1', '2', '3', '4', '5', '6'] as $tgkEdit): ?>
                <option value="<?= $tgkEdit; ?>">Kelas <?= $tgkEdit; ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-12 col-md-6">
            <label for="editPekerjaanWali" class="form-label small fw-semibold">Pekerjaan</label>
            <input type="text" id="editPekerjaanWali" name="pekerjaan" class="form-control">
          </div>

          <div class="col-12 col-md-6">
            <label for="editNoHpWali" class="form-label small fw-semibold">No. HP / Telepon</label>
            <input type="text" id="editNoHpWali" name="no_hp" class="form-control">
          </div>

          <div class="col-12 col-md-6">
            <label for="editEmailWali" class="form-label small fw-semibold">Email</label>
            <input type="email" id="editEmailWali" name="email" class="form-control">
          </div>

          <div class="col-12 col-md-6">
            <label for="editAlamatWali" class="form-label small fw-semibold">Alamat</label>
            <input type="text" id="editAlamatWali" name="alamat" class="form-control">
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
  const modalEditWali = document.getElementById('modalEditWali');
  if (!modalEditWali) return;

  modalEditWali.addEventListener('show.bs.modal', function (event) {
    const tombol = event.relatedTarget;
    if (!tombol) return;

    document.getElementById('editIdWali').value = tombol.getAttribute('data-id') || '';
    document.getElementById('editNamaWali').value = tombol.getAttribute('data-nama') || '';
    document.getElementById('editJkWali').value = tombol.getAttribute('data-jk') || 'L';
    document.getElementById('editKelasWali').value = tombol.getAttribute('data-kelas') || '';
    document.getElementById('editPekerjaanWali').value = tombol.getAttribute('data-pekerjaan') || '';
    document.getElementById('editNoHpWali').value = tombol.getAttribute('data-hp') || '';
    document.getElementById('editEmailWali').value = tombol.getAttribute('data-email') || '';
    document.getElementById('editAlamatWali').value = tombol.getAttribute('data-alamat') || '';
  });
});
</script>