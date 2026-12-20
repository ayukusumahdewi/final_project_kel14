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

$daftarMapel = [];
$daftarKelas = [];
$daftarGuru  = [];
$pesanError  = null;

if ($pdoKoneksi instanceof PDO) {
    try {
        $petaMapel = [];
        if ($adaTabel($pdoKoneksi, 'mata_pelajaran')) {
            $kolMapelTbl  = $ambilKolom($pdoKoneksi, 'mata_pelajaran');
            $namaMapelCol = 'nama_mapel';
            foreach (['nama_mapel', 'nama_mata_pelajaran', 'nama', 'mapel'] as $cand) {
                if (in_array($cand, $kolMapelTbl, true)) {
                    $namaMapelCol = $cand;
                    break;
                }
            }
            $stmtM = $pdoKoneksi->query("SELECT `id`, `{$namaMapelCol}` AS nama_mapel FROM `mata_pelajaran` ORDER BY `{$namaMapelCol}` ASC");
            if ($stmtM) {
                $daftarMapel = $stmtM->fetchAll(PDO::FETCH_ASSOC) ?: [];
                foreach ($daftarMapel as $mp) {
                    $petaMapel[(string) ($mp['id'] ?? '')] = (string) ($mp['nama_mapel'] ?? '');
                }
            }
        }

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
                $daftarKelas = $stmtK->fetchAll(PDO::FETCH_ASSOC) ?: [];
                foreach ($daftarKelas as $kls) {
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

        if ($adaTabel($pdoKoneksi, 'guru')) {
            $kolomGuru = $ambilKolom($pdoKoneksi, 'guru');
            $orderBy   = in_array('id', $kolomGuru, true) ? 'ORDER BY `id` DESC' : '';
            $stmtGuru  = $pdoKoneksi->query("SELECT * FROM `guru` {$orderBy}");
            $rawGuru   = $stmtGuru ? ($stmtGuru->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];

            foreach ($rawGuru as $row) {
                $idGuru = (string) ($row['id'] ?? '');
                $nip    = (string) ($row['nip'] ?? ($row['nuptk'] ?? ($row['kode_guru'] ?? '')));
                $nama   = (string) ($row['nama_guru'] ?? ($row['nama_lengkap'] ?? ($row['nama'] ?? '-')));
                $jk     = strtoupper((string) ($row['jenis_kelamin'] ?? ($row['jk'] ?? 'L')));
                $noHp   = (string) ($row['no_hp'] ?? ($row['telepon'] ?? ($row['no_telepon'] ?? '')));
                $email  = (string) ($row['email'] ?? '');
                $alamat = (string) ($row['alamat'] ?? '');

                $mapelRaw    = trim((string) ($row['mata_pelajaran'] ?? ($row['bidang_studi'] ?? ($row['mapel'] ?? ''))));
                $mapelId     = trim((string) ($row['mapel_id'] ?? ($row['mata_pelajaran_id'] ?? ($row['id_mapel'] ?? ''))));
                $mapelTampil = $mapelRaw !== '' ? $mapelRaw : ($petaMapel[$mapelId] ?? '');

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

                $daftarGuru[] = [
                    'id'             => $idGuru,
                    'nip'            => $nip,
                    'nama_guru'      => $nama,
                    'jenis_kelamin'  => in_array($jk, ['L', 'P'], true) ? $jk : '-',
                    'mata_pelajaran' => $mapelTampil,
                    'tingkat_angka'  => $tingkatAngka,
                    'kelas_label'    => $kelasLabel,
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

$adaGuruPunyaTingkat = false;
foreach ($daftarGuru as $cekG) {
    if ($cekG['tingkat_angka'] !== '') {
        $adaGuruPunyaTingkat = true;
        break;
    }
}

$guruTersaring = array_values(array_filter(
    $daftarGuru,
    static function (array $g) use ($tingkatInput, $kataKunci, $filterJk, $adaGuruPunyaTingkat): bool {
        if ($adaGuruPunyaTingkat) {
            if ($tingkatInput === 'tanpa_kelas') {
                if ($g['tingkat_angka'] !== '') {
                    return false;
                }
            } elseif (preg_match('/^[1-6]$/', $tingkatInput)) {
                if ($g['tingkat_angka'] !== $tingkatInput) {
                    return false;
                }
            }
        }

        if ($filterJk !== '' && $g['jenis_kelamin'] !== $filterJk) {
            return false;
        }

        if ($kataKunci !== '') {
            $haystack = strtolower($g['nip'] . ' ' . $g['nama_guru'] . ' ' . $g['mata_pelajaran'] . ' ' . $g['kelas_label'] . ' ' . $g['no_hp'] . ' ' . $g['email']);
            if (!str_contains($haystack, strtolower($kataKunci))) {
                return false;
            }
        }

        return true;
    }
));

$judulHalaman = match ($tingkatInput) {
    'tanpa_kelas' => 'Data Guru - Belum Diatur Kelas',
    'semua'       => 'Data Guru - Semua Kelas',
    default       => 'Data Guru Kelas ' . $tingkatInput,
};

$tokenCsrf = function_exists('inputTokenKeamanan') ? inputTokenKeamanan() : '';
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2 ak-reveal">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1"><?= $escape($judulHalaman); ?></h1>
    <p class="text-muted small mb-0">Lihat, cari, edit, dan hapus data guru pada pilihan ini.</p>
  </div>
  <a href="index.php?halaman=guru" class="btn btn-outline-tosca btn-sm">
    <i class="bi bi-arrow-left me-1"></i> Kembali ke Pilih Kelas
  </a>
</div>

<?php if ($pesanError !== null): ?>
  <div class="alert alert-warning rounded-3 ak-reveal" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    Kendala memuat data: <?= $escape($pesanError); ?>
  </div>
<?php endif; ?>

<?php if (!$adaGuruPunyaTingkat && $daftarGuru !== []): ?>
  <div class="alert alert-info rounded-3 small ak-reveal" role="alert">
    <i class="bi bi-info-circle-fill me-1"></i>
    Data guru belum memiliki kelas 1–6 di database, sehingga seluruh data guru ditampilkan. Klik <strong>Edit</strong> untuk mengatur kelas dan mata pelajaran.
  </div>
<?php endif; ?>

<div class="card akademika-card mb-4 ak-reveal">
  <div class="card-body p-3 p-md-4">
    <div class="d-flex flex-wrap gap-1 mb-3">
      <?php foreach (['1', '2', '3', '4', '5', '6'] as $tgk): ?>
        <a href="index.php?halaman=guru_kelas&amp;tingkat=<?= $tgk; ?>"
           class="btn btn-sm <?= $tingkatInput === $tgk ? 'btn-tosca fw-semibold' : 'btn-light border'; ?>">
          Kelas <?= $tgk; ?>
        </a>
      <?php endforeach; ?>
      <a href="index.php?halaman=guru_kelas&amp;tingkat=tanpa_kelas"
         class="btn btn-sm <?= $tingkatInput === 'tanpa_kelas' ? 'btn-tosca fw-semibold' : 'btn-light border'; ?>">
        Belum Diatur
      </a>
      <a href="index.php?halaman=guru_kelas&amp;tingkat=semua"
         class="btn btn-sm <?= $tingkatInput === 'semua' ? 'btn-tosca fw-semibold' : 'btn-light border'; ?>">
        Semua Guru (<?= count($daftarGuru); ?>)
      </a>
    </div>

    <form action="index.php" method="GET" class="row g-2 pt-2 border-top align-items-end">
      <input type="hidden" name="halaman" value="guru_kelas">
      <input type="hidden" name="tingkat" value="<?= $escape($tingkatInput); ?>">

      <div class="col-12 col-md-6">
        <label for="cariGuruKelas" class="form-label small fw-semibold mb-1">Cari NIP / Nama / Mapel</label>
        <input type="text" id="cariGuruKelas" name="cari" class="form-control form-control-sm" value="<?= $escape($kataKunci); ?>" placeholder="Ketik kata kunci...">
      </div>

      <div class="col-12 col-md-3">
        <label for="filterJkGuruKelas" class="form-label small fw-semibold mb-1">Jenis Kelamin</label>
        <select id="filterJkGuruKelas" name="jk" class="form-select form-select-sm">
          <option value="">Semua</option>
          <option value="L" <?= $filterJk === 'L' ? 'selected' : ''; ?>>Laki-laki (L)</option>
          <option value="P" <?= $filterJk === 'P' ? 'selected' : ''; ?>>Perempuan (P)</option>
        </select>
      </div>

      <div class="col-12 col-md-3 d-flex gap-1">
        <button type="submit" class="btn btn-sm btn-tosca w-100"><i class="bi bi-search me-1"></i> Cari</button>
        <a href="index.php?halaman=guru_kelas&amp;tingkat=<?= $escape($tingkatInput); ?>" class="btn btn-sm btn-light border">Reset</a>
      </div>
    </form>
  </div>
</div>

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
            <th>Kelas</th>
            <th>JK</th>
            <th>Mata Pelajaran</th>
            <th>No. HP</th>
            <th style="width: 170px;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($guruTersaring === []): ?>
            <tr>
              <td colspan="8" class="text-center text-muted py-4">Belum ada data guru pada pilihan ini.</td>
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
                <td><?= $escape($g['kelas_label']); ?></td>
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
                      data-kelas="<?= $escape($g['tingkat_angka']); ?>"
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

          <div class="col-12 col-md-4">
            <label for="editKelasGuru" class="form-label small fw-semibold">Kelas (1–6)</label>
            <select id="editKelasGuru" name="kelas_id" class="form-select">
              <option value="">-- Pilih Kelas --</option>
              <?php foreach (['1', '2', '3', '4', '5', '6'] as $tgkEdit): ?>
                <option value="<?= $tgkEdit; ?>">Kelas <?= $tgkEdit; ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-12 col-md-4">
            <label for="editMapelGuru" class="form-label small fw-semibold">Mata Pelajaran</label>
            <input type="text" id="editMapelGuru" name="mata_pelajaran" list="listMapelEditGuru" class="form-control">
            <?php if ($daftarMapel !== []): ?>
              <datalist id="listMapelEditGuru">
                <?php foreach ($daftarMapel as $mp): ?>
                  <option value="<?= $escape((string) ($mp['nama_mapel'] ?? '')); ?>"></option>
                <?php endforeach; ?>
              </datalist>
            <?php endif; ?>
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
    document.getElementById('editKelasGuru').value = tombol.getAttribute('data-kelas') || '';
    document.getElementById('editMapelGuru').value = tombol.getAttribute('data-mapel') || '';
    document.getElementById('editNoHpGuru').value = tombol.getAttribute('data-hp') || '';
    document.getElementById('editEmailGuru').value = tombol.getAttribute('data-email') || '';
    document.getElementById('editAlamatGuru').value = tombol.getAttribute('data-alamat') || '';
  });
});
</script>