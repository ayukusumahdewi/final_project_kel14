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

$pilihKolom = static function (array $kolom, array $kandidat): ?string {
    foreach ($kandidat as $k) {
        if (in_array($k, $kolom, true)) {
            return $k;
        }
    }
    return null;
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
$tingkatInput = isset($_GET['tingkat']) && is_string($_GET['tingkat']) ? trim($_GET['tingkat']) : '';
$kataKunci    = isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '';
$pesanError   = null;
$pesanSukses  = null;

if ($tingkatInput !== '' && !in_array($tingkatInput, ['1', '2', '3', '4', '5', '6', 'semua', 'tanpa_kelas'], true)) {
    $tingkatInput = '';
}

$daftarGuru  = [];
$daftarKelas = [];

if ($pdoKoneksi instanceof PDO) {
    $kolomKelas = $ambilKolom($pdoKoneksi, 'kelas');
    $kolomGuru  = $ambilKolom($pdoKoneksi, 'guru');

    $kolNamaKelas = $pilihKolom($kolomKelas, ['nama_kelas', 'nama', 'kelas']) ?? 'nama_kelas';
    $kolTingkat   = $pilihKolom($kolomKelas, ['tingkat']);
    $kolWaliId    = $pilihKolom($kolomKelas, ['wali_kelas_id', 'guru_id', 'id_wali_kelas', 'id_guru']);
    $kolWaliNama  = $pilihKolom($kolomKelas, ['wali_kelas', 'nama_wali_kelas', 'wali']);

    $kolNamaGuru = $pilihKolom($kolomGuru, ['nama_guru', 'nama_lengkap', 'nama']) ?? 'nama_guru';
    $kolNipGuru  = $pilihKolom($kolomGuru, ['nip', 'nuptk', 'kode_guru']);

    if ($kolomGuru !== []) {
        try {
            $selectGuru = '`id`, `' . $kolNamaGuru . '` AS nama_guru' . ($kolNipGuru !== null ? ', `' . $kolNipGuru . '` AS nip' : '');
            $stmtG      = $pdoKoneksi->query("SELECT {$selectGuru} FROM `guru` ORDER BY `{$kolNamaGuru}` ASC");
            if ($stmtG) {
                foreach ($stmtG->fetchAll(PDO::FETCH_ASSOC) ?: [] as $rg) {
                    $daftarGuru[] = [
                        'id'        => (string) ($rg['id'] ?? ''),
                        'nama_guru' => (string) ($rg['nama_guru'] ?? ''),
                        'nip'       => (string) ($rg['nip'] ?? ''),
                    ];
                }
            }
        } catch (Throwable $e) {
            $pesanError = $e->getMessage();
        }
    }

    $petaNamaGuru = [];
    foreach ($daftarGuru as $dg) {
        $petaNamaGuru[$dg['id']] = $dg['nama_guru'];
    }

    if (
        $_SERVER['REQUEST_METHOD'] === 'POST'
        && isset($_POST['aksi_wali_kelas'])
        && $_POST['aksi_wali_kelas'] === 'set_wali_kelas'
    ) {
        $tokenValid = function_exists('validasiTokenKeamanan')
            ? validasiTokenKeamanan(isset($_POST['token_keamanan_form']) && is_string($_POST['token_keamanan_form']) ? $_POST['token_keamanan_form'] : null)
            : true;

        if (!$tokenValid) {
            $pesanError = 'Token keamanan form tidak valid. Silakan coba lagi.';
        } elseif ($kolomKelas === []) {
            $pesanError = 'Tabel kelas belum ditemukan di database.';
        } elseif ($kolWaliId === null && $kolWaliNama === null) {
            $pesanError = 'Tabel kelas belum memiliki kolom wali kelas (misalnya wali_kelas_id atau wali_kelas).';
        } else {
            $idKelas    = (int) ($_POST['kelas_id'] ?? 0);
            $waliGuruId = isset($_POST['wali_kelas_id']) && is_string($_POST['wali_kelas_id']) ? trim($_POST['wali_kelas_id']) : '';
            $waliManual = isset($_POST['wali_kelas_manual']) && is_string($_POST['wali_kelas_manual']) ? trim($_POST['wali_kelas_manual']) : '';

            if ($idKelas <= 0) {
                $pesanError = 'Data kelas tidak valid.';
            } else {
                try {
                    $setBagian = [];
                    $paramsUpd = ['id' => $idKelas];

                    $namaWaliTerpilih = '';
                    if ($waliGuruId !== '' && isset($petaNamaGuru[$waliGuruId])) {
                        $namaWaliTerpilih = $petaNamaGuru[$waliGuruId];
                    } elseif ($waliManual !== '') {
                        $namaWaliTerpilih = $waliManual;
                    }

                    if ($kolWaliId !== null) {
                        $setBagian[]          = "`{$kolWaliId}` = :wali_id";
                        $paramsUpd['wali_id'] = ($waliGuruId !== '' && ctype_digit($waliGuruId)) ? (int) $waliGuruId : null;
                    }

                    if ($kolWaliNama !== null) {
                        $setBagian[]            = "`{$kolWaliNama}` = :wali_nama";
                        $paramsUpd['wali_nama'] = $namaWaliTerpilih !== '' ? $namaWaliTerpilih : null;
                    }

                    if ($setBagian !== []) {
                        $sqlUpd  = 'UPDATE `kelas` SET ' . implode(', ', $setBagian) . ' WHERE `id` = :id';
                        $stmtUpd = $pdoKoneksi->prepare($sqlUpd);
                        $stmtUpd->execute($paramsUpd);

                        if (class_exists('LogAktivitas')) {
                            try {
                                $log = new LogAktivitas($pdoKoneksi);
                                $log->catat(
                                    isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null,
                                    (string) ($_SESSION['nama_lengkap'] ?? 'Admin'),
                                    $roleCek,
                                    'ATUR_WALI_KELAS',
                                    'Mengatur wali kelas untuk kelas ID #' . $idKelas . ($namaWaliTerpilih !== '' ? ' menjadi ' . $namaWaliTerpilih : ' (dikosongkan)'),
                                    'kelas_id:' . $idKelas
                                );
                            } catch (Throwable) {
                                // Abaikan jika gagal catat log
                            }
                        }

                        $pesanSukses = 'Data wali kelas berhasil diperbarui.';
                    }
                } catch (Throwable $e) {
                    $pesanError = 'Gagal menyimpan wali kelas: ' . $e->getMessage();
                }
            }
        }
    }

    if ($adaTabel($pdoKoneksi, 'kelas')) {
        try {
            $orderKls = in_array($kolNamaKelas, $kolomKelas, true) ? "ORDER BY `{$kolNamaKelas}` ASC" : 'ORDER BY `id` ASC';
            $stmtKls  = $pdoKoneksi->query("SELECT * FROM `kelas` {$orderKls}");
            $rawKelas = $stmtKls ? ($stmtKls->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];

            foreach ($rawKelas as $rk) {
                $idKls     = (string) ($rk['id'] ?? '');
                $namaKls   = (string) ($rk[$kolNamaKelas] ?? ($rk['nama_kelas'] ?? ($rk['nama'] ?? 'Kelas')));
                $tgkDb     = ($kolTingkat !== null && isset($rk[$kolTingkat])) ? trim((string) $rk[$kolTingkat]) : '';
                $tingkat   = $ekstrakTingkat($tgkDb) ?: $ekstrakTingkat($namaKls);
                $waliIdVal = ($kolWaliId !== null && isset($rk[$kolWaliId]) && $rk[$kolWaliId] !== null) ? (string) $rk[$kolWaliId] : '';
                $waliNmVal = ($kolWaliNama !== null && isset($rk[$kolWaliNama]) && $rk[$kolWaliNama] !== null) ? (string) $rk[$kolWaliNama] : '';

                $waliTampil = '';
                if ($waliIdVal !== '' && isset($petaNamaGuru[$waliIdVal]) && $petaNamaGuru[$waliIdVal] !== '') {
                    $waliTampil = $petaNamaGuru[$waliIdVal];
                } elseif ($waliNmVal !== '') {
                    $waliTampil = $waliNmVal;
                }

                $daftarKelas[] = [
                    'id'          => $idKls,
                    'nama_kelas'  => $namaKls,
                    'tingkat'     => $tingkat,
                    'wali_id'     => $waliIdVal,
                    'wali_manual' => $waliNmVal,
                    'wali_tampil' => $waliTampil,
                ];
            }
        } catch (Throwable $e) {
            $pesanError = $e->getMessage();
        }
    } else {
        $pesanError = 'Tabel kelas belum ditemukan di database.';
    }
}

$modePilihKelas = ($tingkatInput === '');

$kelasTersaring = [];
if (!$modePilihKelas) {
    $kelasTersaring = array_values(array_filter(
        $daftarKelas,
        static function (array $k) use ($tingkatInput, $kataKunci): bool {
            if ($tingkatInput === 'tanpa_kelas') {
                if ($k['tingkat'] !== '') {
                    return false;
                }
            } elseif (preg_match('/^[1-6]$/', $tingkatInput)) {
                if ($k['tingkat'] !== $tingkatInput) {
                    return false;
                }
            }

            if ($kataKunci !== '') {
                $haystack = strtolower($k['nama_kelas'] . ' ' . $k['tingkat'] . ' ' . $k['wali_tampil']);
                if (!str_contains($haystack, strtolower($kataKunci))) {
                    return false;
                }
            }

            return true;
        }
    ));
}

$judulHalaman = match ($tingkatInput) {
    ''            => 'Data Wali Kelas',
    'tanpa_kelas' => 'Data Wali Kelas - Belum Diatur Tingkat',
    'semua'       => 'Data Wali Kelas - Semua Kelas',
    default       => 'Data Wali Kelas - Kelas ' . $tingkatInput,
};

$tokenCsrf = function_exists('inputTokenKeamanan') ? inputTokenKeamanan() : '';
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2 ak-reveal">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1"><?= $escape($judulHalaman); ?></h1>
    <p class="text-muted small mb-0">
      <?= $modePilihKelas
          ? 'Pilih kotak kelas 1 s.d. 6 untuk melihat dan mengatur wali kelas.'
          : 'Kelola wali kelas untuk pilihan kelas ini.'; ?>
    </p>
  </div>
  <?php if ($modePilihKelas): ?>
    <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm">
      <i class="bi bi-arrow-left me-1"></i> Kembali ke Beranda
    </a>
  <?php else: ?>
    <a href="index.php?halaman=kelas" class="btn btn-outline-tosca btn-sm">
      <i class="bi bi-arrow-left me-1"></i> Kembali ke Pilih Kelas
    </a>
  <?php endif; ?>
</div>

<?php if ($pesanSukses !== null): ?>
  <div class="alert alert-success rounded-3 ak-reveal" role="alert">
    <i class="bi bi-check-circle-fill me-2"></i>
    <?= $escape($pesanSukses); ?>
  </div>
<?php endif; ?>

<?php if ($pesanError !== null): ?>
  <div class="alert alert-warning rounded-3 ak-reveal" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    <?= $escape($pesanError); ?>
  </div>
<?php endif; ?>

<?php if ($modePilihKelas): ?>
  <!-- Kotak Pilihan Kelas 1-6 -->
  <div class="card akademika-card ak-reveal">
    <div class="card-body p-4">
      <div class="mb-3 pb-2 border-bottom">
        <h2 class="h5 fw-bold text-tosca-dark mb-0">Pilih Kelas (1–6)</h2>
        <small class="text-muted">Klik salah satu kotak kelas untuk membuka daftar wali kelas</small>
      </div>

      <div class="row g-3">
        <?php foreach (['1', '2', '3', '4', '5', '6'] as $tgkAngka): ?>
          <div class="col-6 col-md-4 col-lg-2">
            <a href="index.php?halaman=kelas&amp;tingkat=<?= $tgkAngka; ?>"
               class="card akademika-card akademika-card-hover text-decoration-none h-100 border">
              <div class="card-body p-3 text-center">
                <div class="fw-bold text-tosca-dark fs-5 mb-1">Kelas <?= $tgkAngka; ?></div>
                <div class="small text-muted">Wali Kelas</div>
              </div>
            </a>
          </div>
        <?php endforeach; ?>

        <div class="col-12 col-md-6">
          <a href="index.php?halaman=kelas&amp;tingkat=tanpa_kelas"
             class="btn btn-outline-secondary w-100 py-2">
            <i class="bi bi-folder-x me-1"></i> Kelas Belum Diatur Tingkat
          </a>
        </div>

        <div class="col-12 col-md-6">
          <a href="index.php?halaman=kelas&amp;tingkat=semua"
             class="btn btn-outline-tosca w-100 py-2">
            <i class="bi bi-grid me-1"></i> Lihat Semua Kelas (<?= count($daftarKelas); ?>)
          </a>
        </div>
      </div>
    </div>
  </div>
<?php else: ?>
  <!-- Navigasi Cepat Kelas 1-6 & Pencarian -->
  <div class="card akademika-card mb-4 ak-reveal">
    <div class="card-body p-3 p-md-4">
      <div class="d-flex flex-wrap gap-1 mb-3">
        <?php foreach (['1', '2', '3', '4', '5', '6'] as $tgk): ?>
          <a href="index.php?halaman=kelas&amp;tingkat=<?= $tgk; ?>"
             class="btn btn-sm <?= $tingkatInput === $tgk ? 'btn-tosca fw-semibold' : 'btn-light border'; ?>">
            Kelas <?= $tgk; ?>
          </a>
        <?php endforeach; ?>
        <a href="index.php?halaman=kelas&amp;tingkat=tanpa_kelas"
           class="btn btn-sm <?= $tingkatInput === 'tanpa_kelas' ? 'btn-tosca fw-semibold' : 'btn-light border'; ?>">
          Belum Diatur
        </a>
        <a href="index.php?halaman=kelas&amp;tingkat=semua"
           class="btn btn-sm <?= $tingkatInput === 'semua' ? 'btn-tosca fw-semibold' : 'btn-light border'; ?>">
          Semua Kelas (<?= count($daftarKelas); ?>)
        </a>
      </div>

      <form action="index.php" method="GET" class="row g-2 pt-2 border-top align-items-end">
        <input type="hidden" name="halaman" value="kelas">
        <input type="hidden" name="tingkat" value="<?= $escape($tingkatInput); ?>">

        <div class="col-12 col-md-8">
          <label for="cariWaliKelas" class="form-label small fw-semibold mb-1">Cari Nama Kelas / Nama Wali Kelas</label>
          <input type="text" id="cariWaliKelas" name="cari" class="form-control form-control-sm" value="<?= $escape($kataKunci); ?>" placeholder="Ketik nama kelas atau wali kelas...">
        </div>

        <div class="col-12 col-md-4 d-flex gap-1">
          <button type="submit" class="btn btn-sm btn-tosca w-100"><i class="bi bi-search me-1"></i> Cari</button>
          <a href="index.php?halaman=kelas&amp;tingkat=<?= $escape($tingkatInput); ?>" class="btn btn-sm btn-light border">Reset</a>
        </div>
      </form>
    </div>
  </div>

  <!-- Tabel Data Wali Kelas -->
  <div class="card akademika-card ak-reveal">
    <div class="card-body p-4">
      <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
        <h2 class="h6 fw-bold text-tosca-dark mb-0">Daftar Wali Kelas</h2>
        <span class="badge rounded-pill bg-tosca-gradient"><?= count($kelasTersaring); ?> kelas</span>
      </div>

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th style="width: 55px;">No</th>
              <th>Kelas</th>
              <th>Wali Kelas</th>
              <th style="width: 160px;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($kelasTersaring === []): ?>
              <tr>
                <td colspan="4" class="text-center text-muted py-4">Belum ada data kelas pada pilihan ini.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($kelasTersaring as $idx => $k): ?>
                <tr>
                  <td><?= $idx + 1; ?></td>
                  <td class="fw-semibold"><?= $escape($k['nama_kelas']); ?></td>
                  <td>
                    <?php if ($k['wali_tampil'] !== ''): ?>
                      <span class="fw-semibold text-tosca-dark"><?= $escape($k['wali_tampil']); ?></span>
                    <?php else: ?>
                      <span class="text-muted">Belum diatur</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <button
                      type="button"
                      class="btn btn-sm btn-outline-tosca"
                      data-bs-toggle="modal"
                      data-bs-target="#modalAturWaliKelas"
                      data-id="<?= $escape($k['id']); ?>"
                      data-kelas="<?= $escape($k['nama_kelas']); ?>"
                      data-tingkat="<?= $escape($tingkatInput); ?>"
                      data-wali-id="<?= $escape($k['wali_id']); ?>"
                      data-wali-manual="<?= $escape($k['wali_manual']); ?>"
                    >
                      <i class="bi bi-person-check me-1"></i>Atur Wali Kelas
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
<?php endif; ?>

<!-- Modal Atur Wali Kelas -->
<div class="modal fade" id="modalAturWaliKelas" tabindex="-1" aria-labelledby="modalAturWaliKelasLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-tosca-gradient text-white">
        <h5 class="modal-title fw-bold" id="modalAturWaliKelasLabel">
          <i class="bi bi-person-check me-2"></i>Atur Wali Kelas
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>

      <form id="formAturWaliKelas" action="index.php?halaman=kelas<?= $tingkatInput !== '' ? '&amp;tingkat=' . $escape($tingkatInput) : ''; ?>" method="POST">
        <div class="modal-body p-4">
          <?= $tokenCsrf; ?>
          <input type="hidden" name="aksi_wali_kelas" value="set_wali_kelas">
          <input type="hidden" name="kelas_id" id="modalKelasId">

          <div class="mb-3">
            <label class="form-label small fw-semibold">Kelas</label>
            <input type="text" id="modalNamaKelas" class="form-control bg-light" readonly>
          </div>

          <?php if ($daftarGuru !== []): ?>
            <div class="mb-3">
              <label for="modalWaliGuruId" class="form-label small fw-semibold">Pilih Guru (Wali Kelas)</label>
              <select id="modalWaliGuruId" name="wali_kelas_id" class="form-select">
                <option value="">-- Belum Diatur / Kosongkan --</option>
                <?php foreach ($daftarGuru as $g): ?>
                  <option value="<?= $escape($g['id']); ?>">
                    <?= $escape($g['nama_guru']); ?><?= $g['nip'] !== '' ? ' (' . $escape($g['nip']) . ')' : ''; ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php endif; ?>

          <div class="mb-0">
            <label for="modalWaliManual" class="form-label small fw-semibold">Nama Wali Kelas (Opsional / Manual)</label>
            <input type="text" id="modalWaliManual" name="wali_kelas_manual" class="form-control" placeholder="Isi jika nama wali kelas tidak ada di daftar guru">
          </div>
        </div>

        <div class="modal-footer bg-light">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-tosca fw-semibold">
            <i class="bi bi-check2-circle me-1"></i>Simpan Wali Kelas
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const modalEl = document.getElementById('modalAturWaliKelas');
  if (!modalEl) return;

  modalEl.addEventListener('show.bs.modal', function (event) {
    const btn = event.relatedTarget;
    if (!btn) return;

    document.getElementById('modalKelasId').value = btn.getAttribute('data-id') || '';
    document.getElementById('modalNamaKelas').value = btn.getAttribute('data-kelas') || '';

    const tingkat = btn.getAttribute('data-tingkat') || '';
    const formEl = document.getElementById('formAturWaliKelas');
    if (formEl) {
      formEl.action = tingkat
        ? 'index.php?halaman=kelas&tingkat=' + encodeURIComponent(tingkat)
        : 'index.php?halaman=kelas';
    }

    const selectGuru = document.getElementById('modalWaliGuruId');
    if (selectGuru) {
      selectGuru.value = btn.getAttribute('data-wali-id') || '';
    }

    const inputManual = document.getElementById('modalWaliManual');
    if (inputManual) {
      inputManual.value = btn.getAttribute('data-wali-manual') || '';
    }
  });
});
</script>