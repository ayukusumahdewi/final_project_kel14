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

$pdoKoneksi  = (isset($pdo) && $pdo instanceof PDO) ? $pdo : null;
$pesanError  = null;
$pesanSukses = null;

// Nilai bawaan jika belum ada di database
$bobotData = [
    'id'      => 0,
    'tugas'   => 20,
    'uh'      => 20,
    'uts'     => 30,
    'uas'     => 30,
    'kkm'     => 75,
];

$namaTabelBobot = null;
$kolomBobot     = [];
$kolTugas       = null;
$kolUh          = null;
$kolUts         = null;
$kolUas         = null;
$kolKkm         = null;

if ($pdoKoneksi instanceof PDO) {
    foreach (['bobot_kkm', 'bobot_nilai', 'pengaturan_nilai'] as $candTbl) {
        if ($adaTabel($pdoKoneksi, $candTbl)) {
            $namaTabelBobot = $candTbl;
            $kolomBobot     = $ambilKolom($pdoKoneksi, $candTbl);
            break;
        }
    }

    if ($namaTabelBobot !== null && $kolomBobot !== []) {
        $kolTugas = $pilihKolom($kolomBobot, ['bobot_tugas', 'tugas', 'pr']);
        $kolUh    = $pilihKolom($kolomBobot, ['bobot_uh', 'bobot_harian', 'uh', 'ulangan_harian', 'formatif']);
        $kolUts   = $pilihKolom($kolomBobot, ['bobot_uts', 'bobot_sts', 'uts', 'sts']);
        $kolUas   = $pilihKolom($kolomBobot, ['bobot_uas', 'bobot_sas', 'uas', 'sas']);
        $kolKkm   = $pilihKolom($kolomBobot, ['kkm', 'nilai_kkm', 'batas_kkm']);

        if (
            $_SERVER['REQUEST_METHOD'] === 'POST'
            && isset($_POST['aksi_bobot'])
            && $_POST['aksi_bobot'] === 'simpan_bobot'
        ) {
            $tokenValid = function_exists('validasiTokenKeamanan')
                ? validasiTokenKeamanan(isset($_POST['token_keamanan_form']) && is_string($_POST['token_keamanan_form']) ? $_POST['token_keamanan_form'] : null)
                : true;

            if (!$tokenValid) {
                $pesanError = 'Token keamanan form tidak valid. Silakan coba lagi.';
            } else {
                $tugasInput = max(0, (int) ($_POST['tugas'] ?? 0));
                $uhInput    = max(0, (int) ($_POST['uh'] ?? 0));
                $utsInput   = max(0, (int) ($_POST['uts'] ?? 0));
                $uasInput   = max(0, (int) ($_POST['uas'] ?? 0));
                $kkmInput   = max(0, min(100, (int) ($_POST['kkm'] ?? 75)));

                $totalBobot = $tugasInput + $uhInput + $utsInput + $uasInput;

                if ($totalBobot !== 100) {
                    $pesanError = "Total bobot nilai harus 100% (saat ini {$totalBobot}%).";
                } else {
                    try {
                        $payload = [];
                        if ($kolTugas !== null) {
                            $payload[$kolTugas] = $tugasInput;
                        }
                        if ($kolUh !== null) {
                            $payload[$kolUh] = $uhInput;
                        }
                        if ($kolUts !== null) {
                            $payload[$kolUts] = $utsInput;
                        }
                        if ($kolUas !== null) {
                            $payload[$kolUas] = $uasInput;
                        }
                        if ($kolKkm !== null) {
                            $payload[$kolKkm] = $kkmInput;
                        }

                        if ($payload === []) {
                            throw new RuntimeException("Kolom bobot tidak ditemukan pada tabel `{$namaTabelBobot}`.");
                        }

                        $stmtCek = $pdoKoneksi->query("SELECT `id` FROM `{$namaTabelBobot}` ORDER BY `id` ASC LIMIT 1");
                        $idAda   = $stmtCek ? (int) ($stmtCek->fetchColumn() ?: 0) : 0;

                        if ($idAda > 0) {
                            $setParts = [];
                            $params   = ['id' => $idAda];
                            foreach ($payload as $col => $val) {
                                $setParts[]     = "`{$col}` = :{$col}";
                                $params[$col] = $val;
                            }
                            $sqlUpd  = "UPDATE `{$namaTabelBobot}` SET " . implode(', ', $setParts) . ' WHERE `id` = :id';
                            $stmtUpd = $pdoKoneksi->prepare($sqlUpd);
                            $stmtUpd->execute($params);
                        } else {
                            $cols = array_keys($payload);
                            $phs  = array_map(static fn(string $c): string => ':' . $c, $cols);
                            $sqlIns = sprintf(
                                'INSERT INTO `%s` (%s) VALUES (%s)',
                                $namaTabelBobot,
                                implode(', ', array_map(static fn(string $c): string => "`{$c}`", $cols)),
                                implode(', ', $phs)
                            );
                            $stmtIns = $pdoKoneksi->prepare($sqlIns);
                            $stmtIns->execute($payload);
                        }

                        if (class_exists('LogAktivitas')) {
                            try {
                                $log = new LogAktivitas($pdoKoneksi);
                                $log->catat(
                                    isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null,
                                    (string) ($_SESSION['nama_lengkap'] ?? 'Admin'),
                                    $roleCek,
                                    'ATUR_BOBOT_NILAI',
                                    "Memperbarui bobot nilai (Tugas: {$tugasInput}%, UH: {$uhInput}%, UTS: {$utsInput}%, UAS: {$uasInput}%, KKM: {$kkmInput})",
                                    $namaTabelBobot
                                );
                            } catch (Throwable) {
                                // Abaikan jika gagal catat log
                            }
                        }

                        $pesanSukses = 'Pengaturan bobot nilai berhasil disimpan.';
                    } catch (Throwable $e) {
                        $pesanError = 'Gagal menyimpan bobot nilai: ' . $e->getMessage();
                    }
                }
            }
        }

        // Muat data tersimpan
        try {
            $stmtRow = $pdoKoneksi->query("SELECT * FROM `{$namaTabelBobot}` ORDER BY `id` ASC LIMIT 1");
            $rowDb   = $stmtRow ? ($stmtRow->fetch(PDO::FETCH_ASSOC) ?: null) : null;
            if (is_array($rowDb)) {
                $bobotData['id'] = (int) ($rowDb['id'] ?? 0);
                if ($kolTugas !== null && isset($rowDb[$kolTugas])) {
                    $bobotData['tugas'] = (int) $rowDb[$kolTugas];
                }
                if ($kolUh !== null && isset($rowDb[$kolUh])) {
                    $bobotData['uh'] = (int) $rowDb[$kolUh];
                }
                if ($kolUts !== null && isset($rowDb[$kolUts])) {
                    $bobotData['uts'] = (int) $rowDb[$kolUts];
                }
                if ($kolUas !== null && isset($rowDb[$kolUas])) {
                    $bobotData['uas'] = (int) $rowDb[$kolUas];
                }
                if ($kolKkm !== null && isset($rowDb[$kolKkm])) {
                    $bobotData['kkm'] = (int) $rowDb[$kolKkm];
                }
            }
        } catch (Throwable $e) {
            $pesanError = $e->getMessage();
        }
    }
}

$totalSaatIni = $bobotData['tugas'] + $bobotData['uh'] + $bobotData['uts'] + $bobotData['uas'];
$tokenCsrf    = function_exists('inputTokenKeamanan') ? inputTokenKeamanan() : '';
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2 ak-reveal">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Bobot &amp; KKM Nilai</h1>
    <p class="text-muted small mb-0">Atur persentase komponen penilaian (berlaku sama untuk semua kelas) dan batas KKM.</p>
  </div>
  <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm">
    <i class="bi bi-arrow-left me-1"></i> Kembali ke Beranda
  </a>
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

<?php if ($namaTabelBobot === null): ?>
  <div class="alert alert-info rounded-3 small ak-reveal" role="alert">
    <i class="bi bi-info-circle-fill me-1"></i>
    Tabel pengaturan bobot belum ditemukan di database. Kamu tetap bisa menguji form atau membuat tabel <code>bobot_kkm</code> di database.
  </div>
<?php endif; ?>

<!-- Form Pengaturan Bobot -->
<div class="card akademika-card mb-4 ak-reveal">
  <div class="card-body p-4">
    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
      <div>
        <h2 class="h5 fw-bold text-tosca-dark mb-0">Pengaturan Bobot Penilaian</h2>
        <small class="text-muted">Pastikan jumlah seluruh komponen bobot tepat 100%</small>
      </div>
      <span id="badgeTotalBobot" class="badge rounded-pill <?= $totalSaatIni === 100 ? 'bg-tosca-gradient' : 'text-bg-warning'; ?>">
        Total: <span id="angkaTotalBobot"><?= $totalSaatIni; ?></span>%
      </span>
    </div>

    <form action="index.php?halaman=bobot_kkm" method="POST" class="row g-3" id="formBobotNilai">
      <?= $tokenCsrf; ?>
      <input type="hidden" name="aksi_bobot" value="simpan_bobot">

      <div class="col-6 col-md-4 col-lg-2">
        <label for="bobotTugas" class="form-label small fw-semibold">Tugas (%)</label>
        <input type="number" min="0" max="100" id="bobotTugas" name="tugas" class="form-control input-bobot" value="<?= (int) $bobotData['tugas']; ?>" required>
      </div>

      <div class="col-6 col-md-4 col-lg-2">
        <label for="bobotUh" class="form-label small fw-semibold">Ulangan Harian (%)</label>
        <input type="number" min="0" max="100" id="bobotUh" name="uh" class="form-control input-bobot" value="<?= (int) $bobotData['uh']; ?>" required>
      </div>

      <div class="col-6 col-md-4 col-lg-2">
        <label for="bobotUts" class="form-label small fw-semibold">UTS / STS (%)</label>
        <input type="number" min="0" max="100" id="bobotUts" name="uts" class="form-control input-bobot" value="<?= (int) $bobotData['uts']; ?>" required>
      </div>

      <div class="col-6 col-md-4 col-lg-2">
        <label for="bobotUas" class="form-label small fw-semibold">UAS / SAS (%)</label>
        <input type="number" min="0" max="100" id="bobotUas" name="uas" class="form-control input-bobot" value="<?= (int) $bobotData['uas']; ?>" required>
      </div>

      <div class="col-6 col-md-4 col-lg-2">
        <label for="nilaiKkm" class="form-label small fw-semibold">KKM</label>
        <input type="number" min="0" max="100" id="nilaiKkm" name="kkm" class="form-control" value="<?= (int) $bobotData['kkm']; ?>" required>
      </div>

      <div class="col-6 col-md-4 col-lg-2 d-flex align-items-end">
        <button type="submit" class="btn btn-tosca w-100 fw-semibold">
          <i class="bi bi-check2-circle me-1"></i> Simpan
        </button>
      </div>
    </form>
  </div>
</div>

<!-- Ringkasan Bobot Aktif -->
<div class="card akademika-card ak-reveal">
  <div class="card-body p-4">
    <h2 class="h6 fw-bold text-tosca-dark mb-3 pb-2 border-bottom">Ringkasan Bobot Berlaku (Semua Kelas)</h2>
    <div class="row g-3 text-center">
      <div class="col-6 col-md">
        <div class="p-3 border rounded-3">
          <div class="small text-muted">Tugas</div>
          <div class="fw-bold text-tosca-dark fs-5"><?= (int) $bobotData['tugas']; ?>%</div>
        </div>
      </div>
      <div class="col-6 col-md">
        <div class="p-3 border rounded-3">
          <div class="small text-muted">Ulangan Harian</div>
          <div class="fw-bold text-tosca-dark fs-5"><?= (int) $bobotData['uh']; ?>%</div>
        </div>
      </div>
      <div class="col-6 col-md">
        <div class="p-3 border rounded-3">
          <div class="small text-muted">UTS / STS</div>
          <div class="fw-bold text-tosca-dark fs-5"><?= (int) $bobotData['uts']; ?>%</div>
        </div>
      </div>
      <div class="col-6 col-md">
        <div class="p-3 border rounded-3">
          <div class="small text-muted">UAS / SAS</div>
          <div class="fw-bold text-tosca-dark fs-5"><?= (int) $bobotData['uas']; ?>%</div>
        </div>
      </div>
      <div class="col-12 col-md">
        <div class="p-3 border rounded-3">
          <div class="small text-muted">KKM</div>
          <div class="fw-bold text-tosca-dark fs-5"><?= (int) $bobotData['kkm']; ?></div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const inputs = document.querySelectorAll('.input-bobot');
  const angkaTotal = document.getElementById('angkaTotalBobot');
  const badgeTotal = document.getElementById('badgeTotalBobot');
  if (!inputs.length || !angkaTotal || !badgeTotal) return;

  const hitungTotal = function () {
    let sum = 0;
    inputs.forEach(function (el) {
      sum += parseInt(el.value || '0', 10) || 0;
    });
    angkaTotal.textContent = String(sum);
    if (sum === 100) {
      badgeTotal.className = 'badge rounded-pill bg-tosca-gradient';
    } else {
      badgeTotal.className = 'badge rounded-pill text-bg-warning';
    }
  };

  inputs.forEach(function (el) {
    el.addEventListener('input', hitungTotal);
  });
});
</script>