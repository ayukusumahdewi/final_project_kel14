<?php

declare(strict_types=1);

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if (!in_array($roleCek, ['guru', 'admin'], true)) {
    echo '<div class="alert alert-danger rounded-3">Akses ditolak. Halaman ini khusus Guru.</div>';
    return;
}

if (!isset($pdo) || !($pdo instanceof PDO)) {
    echo '<div class="alert alert-danger rounded-3">Koneksi database tidak tersedia.</div>';
    return;
}

$escape = static function (?string $teks): string {
    return function_exists('escapeHtml')
        ? escapeHtml($teks)
        : htmlspecialchars((string) $teks, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$adaTabel = static function (PDO $dbConn, string $tabel): bool {
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
        return false;
    }
    try {
        $stmt = $dbConn->query('SHOW TABLES LIKE ' . $dbConn->quote($tabel));
        return (bool) ($stmt && $stmt->fetchColumn());
    } catch (Throwable) {
        return false;
    }
};

$ambilKolom = static function (PDO $dbConn, string $tabel): array {
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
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

$daftarKelas = [];
if ($adaTabel($pdo, 'kelas')) {
    try {
        $kolK = $ambilKolom($pdo, 'kelas');
        $kolNamaK = in_array('nama_kelas', $kolK, true) ? '`nama_kelas`' : "CONCAT('Kelas #', `id`)";
        $stmtK = $pdo->query("SELECT `id`, {$kolNamaK} AS `nama_kelas` FROM `kelas` ORDER BY `id` ASC");
        $daftarKelas = $stmtK ? ($stmtK->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
    } catch (Throwable) {
        $daftarKelas = [];
    }
}

$daftarMapel = [];
if ($adaTabel($pdo, 'mata_pelajaran')) {
    try {
        $kolM = $ambilKolom($pdo, 'mata_pelajaran');
        $kolNamaM = in_array('nama_mapel', $kolM, true)
            ? '`nama_mapel`'
            : (in_array('nama_mata_pelajaran', $kolM, true) ? '`nama_mata_pelajaran`' : "CONCAT('Mapel #', `id`)");
        $kolKkmM = in_array('kkm', $kolM, true) ? '`kkm`' : '75';
        $stmtM = $pdo->query("SELECT `id`, {$kolNamaM} AS `nama_mapel`, {$kolKkmM} AS `kkm` FROM `mata_pelajaran` ORDER BY `id` ASC");
        $daftarMapel = $stmtM ? ($stmtM->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
    } catch (Throwable) {
        $daftarMapel = [];
    }
}

$kelasDipilihId = isset($_GET['kelas_id']) ? (int) $_GET['kelas_id'] : (int) ($daftarKelas[0]['id'] ?? 0);
$mapelDipilihId = isset($_GET['mapel_id']) ? (int) $_GET['mapel_id'] : (int) ($daftarMapel[0]['id'] ?? 0);

// Bobot komponen penilaian (default 30% tugas, 30% UTS, 40% UAS)
$bobotTugas = isset($_SESSION['bobot_penilaian']['tugas']) ? (float) $_SESSION['bobot_penilaian']['tugas'] : 30.0;
$bobotUts   = isset($_SESSION['bobot_penilaian']['uts']) ? (float) $_SESSION['bobot_penilaian']['uts'] : 30.0;
$bobotUas   = isset($_SESSION['bobot_penilaian']['uas']) ? (float) $_SESSION['bobot_penilaian']['uas'] : 40.0;

$pesanAksi = null;
$tabelNilaiAda = $adaTabel($pdo, 'nilai');
$kolomNilai    = $tabelNilaiAda ? $ambilKolom($pdo, 'nilai') : [];

$kolSwN = in_array('siswa_id', $kolomNilai, true) ? 'siswa_id' : (in_array('id_siswa', $kolomNilai, true) ? 'id_siswa' : null);
$kolKlsN = in_array('kelas_id', $kolomNilai, true) ? 'kelas_id' : (in_array('id_kelas', $kolomNilai, true) ? 'id_kelas' : null);
$kolMpN = in_array('mata_pelajaran_id', $kolomNilai, true)
    ? 'mata_pelajaran_id'
    : (in_array('mapel_id', $kolomNilai, true) ? 'mapel_id' : (in_array('id_mapel', $kolomNilai, true) ? 'id_mapel' : null));
$kolAngN = in_array('nilai_akhir', $kolomNilai, true)
    ? 'nilai_akhir'
    : (in_array('nilai', $kolomNilai, true) ? 'nilai' : (in_array('skor', $kolomNilai, true) ? 'skor' : null));
$kolKunciN = null;
foreach (['terkunci', 'is_terkunci', 'dikunci', 'status_kunci', 'locked'] as $candK) {
    if (in_array($candK, $kolomNilai, true)) {
        $kolKunciN = $candK;
        break;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = trim((string) ($_POST['aksi'] ?? ''));

    if ($aksi === 'simpan_bobot') {
        $bobotTugas = max(0.0, min(100.0, (float) ($_POST['bobot_tugas'] ?? 30)));
        $bobotUts   = max(0.0, min(100.0, (float) ($_POST['bobot_uts'] ?? 30)));
        $bobotUas   = max(0.0, min(100.0, (float) ($_POST['bobot_uas'] ?? 40)));
        $_SESSION['bobot_penilaian'] = [
            'tugas' => $bobotTugas,
            'uts'   => $bobotUts,
            'uas'   => $bobotUas,
        ];
        $pesanAksi = ['tipe' => 'success', 'teks' => 'Komponen dan bobot penilaian diperbarui.'];
    } elseif ($aksi === 'simpan_nilai') {
        $kelasDipilihId = (int) ($_POST['kelas_id'] ?? $kelasDipilihId);
        $mapelDipilihId = (int) ($_POST['mapel_id'] ?? $mapelDipilihId);
        $inputTugas     = $_POST['nilai_tugas'] ?? [];
        $inputUts       = $_POST['nilai_uts'] ?? [];
        $inputUas       = $_POST['nilai_uas'] ?? [];

        $totalBobot = $bobotTugas + $bobotUts + $bobotUas;
        $wTugas = $totalBobot > 0 ? ($bobotTugas / $totalBobot) : 0.3;
        $wUts   = $totalBobot > 0 ? ($bobotUts / $totalBobot) : 0.3;
        $wUas   = $totalBobot > 0 ? ($bobotUas / $totalBobot) : 0.4;

        if (!$tabelNilaiAda || $kolSwN === null || $kolAngN === null) {
            $pesanAksi = ['tipe' => 'warning', 'teks' => 'Tabel nilai belum memiliki kolom siswa atau nilai yang sesuai.'];
        } else {
            try {
                $pdo->beginTransaction();
                $tersimpan = 0;

                foreach ($inputTugas as $sidRaw => $valTugasRaw) {
                    $sid = (int) $sidRaw;
                    if ($sid <= 0) {
                        continue;
                    }

                    $tVal = is_numeric($valTugasRaw) ? (float) $valTugasRaw : null;
                    $uVal = isset($inputUts[$sidRaw]) && is_numeric($inputUts[$sidRaw]) ? (float) $inputUts[$sidRaw] : null;
                    $aVal = isset($inputUas[$sidRaw]) && is_numeric($inputUas[$sidRaw]) ? (float) $inputUas[$sidRaw] : null;

                    if ($tVal === null && $uVal === null && $aVal === null) {
                        continue;
                    }

                    $nilaiAkhir = round(
                        (($tVal ?? 0.0) * $wTugas) +
                        (($uVal ?? 0.0) * $wUts) +
                        (($aVal ?? 0.0) * $wUas),
                        2
                    );

                    // Cek apakah nilai terkunci
                    if ($kolKunciN !== null) {
                        $sqlCekKunci = "SELECT MAX(`{$kolKunciN}`) FROM `nilai` WHERE `{$kolSwN}` = :sid";
                        $paramsKunci = [':sid' => $sid];
                        if ($kolMpN !== null && $mapelDipilihId > 0) {
                            $sqlCekKunci .= " AND `{$kolMpN}` = :mid";
                            $paramsKunci[':mid'] = $mapelDipilihId;
                        }
                        $stmtKunci = $pdo->prepare($sqlCekKunci);
                        $stmtKunci->execute($paramsKunci);
                        if ((int) ($stmtKunci->fetchColumn() ?: 0) === 1) {
                            continue;
                        }
                    }

                    // Cek baris yang sudah ada
                    $sqlCari = "SELECT `id` FROM `nilai` WHERE `{$kolSwN}` = :sid";
                    $paramsCari = [':sid' => $sid];
                    if ($kolMpN !== null && $mapelDipilihId > 0) {
                        $sqlCari .= " AND `{$kolMpN}` = :mid";
                        $paramsCari[':mid'] = $mapelDipilihId;
                    }
                    $sqlCari .= " LIMIT 1";
                    $stmtCari = $pdo->prepare($sqlCari);
                    $stmtCari->execute($paramsCari);
                    $existingId = (int) ($stmtCari->fetchColumn() ?: 0);

                    if ($existingId > 0) {
                        $setKol = ["`{$kolAngN}` = :nilai_akhir"];
                        $paramsUpd = [':nilai_akhir' => $nilaiAkhir, ':id' => $existingId];

                        if (in_array('nilai_tugas', $kolomNilai, true) && $tVal !== null) {
                            $setKol[] = '`nilai_tugas` = :tugas';
                            $paramsUpd[':tugas'] = $tVal;
                        }
                        if (in_array('nilai_uts', $kolomNilai, true) && $uVal !== null) {
                            $setKol[] = '`nilai_uts` = :uts';
                            $paramsUpd[':uts'] = $uVal;
                        }
                        if (in_array('nilai_uas', $kolomNilai, true) && $aVal !== null) {
                            $setKol[] = '`nilai_uas` = :uas';
                            $paramsUpd[':uas'] = $aVal;
                        }
                        if ($kolKlsN !== null && $kelasDipilihId > 0) {
                            $setKol[] = "`{$kolKlsN}` = :kid";
                            $paramsUpd[':kid'] = $kelasDipilihId;
                        }

                        $pdo->prepare("UPDATE `nilai` SET " . implode(', ', $setKol) . " WHERE `id` = :id")
                            ->execute($paramsUpd);
                    } else {
                        $colsIns = [$kolSwN, $kolAngN];
                        $valsIns = [':sid', ':nilai_akhir'];
                        $paramsIns = [':sid' => $sid, ':nilai_akhir' => $nilaiAkhir];

                        if ($kolKlsN !== null && $kelasDipilihId > 0) {
                            $colsIns[] = $kolKlsN;
                            $valsIns[] = ':kid';
                            $paramsIns[':kid'] = $kelasDipilihId;
                        }
                        if ($kolMpN !== null && $mapelDipilihId > 0) {
                            $colsIns[] = $kolMpN;
                            $valsIns[] = ':mid';
                            $paramsIns[':mid'] = $mapelDipilihId;
                        }
                        if (in_array('nilai_tugas', $kolomNilai, true) && $tVal !== null) {
                            $colsIns[] = 'nilai_tugas';
                            $valsIns[] = ':tugas';
                            $paramsIns[':tugas'] = $tVal;
                        }
                        if (in_array('nilai_uts', $kolomNilai, true) && $uVal !== null) {
                            $colsIns[] = 'nilai_uts';
                            $valsIns[] = ':uts';
                            $paramsIns[':uts'] = $uVal;
                        }
                        if (in_array('nilai_uas', $kolomNilai, true) && $aVal !== null) {
                            $colsIns[] = 'nilai_uas';
                            $valsIns[] = ':uas';
                            $paramsIns[':uas'] = $aVal;
                        }

                        $sqlIns = sprintf(
                            'INSERT INTO `nilai` (%s) VALUES (%s)',
                            implode(', ', array_map(static fn(string $c): string => "`{$c}`", $colsIns)),
                            implode(', ', $valsIns)
                        );
                        $pdo->prepare($sqlIns)->execute($paramsIns);
                    }
                    $tersimpan++;
                }

                $pdo->commit();
                $pesanAksi = ['tipe' => 'success', 'teks' => "{$tersimpan} data nilai siswa berhasil disimpan/diperbarui."];
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $pesanAksi = ['tipe' => 'danger', 'teks' => 'Gagal menyimpan nilai: ' . $e->getMessage()];
            }
        }
    }
}

$daftarSiswa = [];
if ($adaTabel($pdo, 'siswa')) {
    try {
        $kolS = $ambilKolom($pdo, 'siswa');
        $kolNamaS = in_array('nama_siswa', $kolS, true) ? '`nama_siswa`' : "CONCAT('Siswa #', `id`)";
        $kolNisS  = in_array('nis', $kolS, true) ? '`nis`' : "'-'";
        $sqlS = "SELECT `id`, {$kolNisS} AS `nis`, {$kolNamaS} AS `nama_siswa` FROM `siswa`";
        $paramsS = [];
        if ($kelasDipilihId > 0 && in_array('kelas_id', $kolS, true)) {
            $sqlS .= " WHERE `kelas_id` = :kid";
            $paramsS[':kid'] = $kelasDipilihId;
        }
        $sqlS .= " ORDER BY `id` ASC";
        $stmtS = $pdo->prepare($sqlS);
        $stmtS->execute($paramsS);
        $daftarSiswa = $stmtS->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable) {
        $daftarSiswa = [];
    }
}

$nilaiAdaPerSiswa = [];
if ($tabelNilaiAda && $kolSwN !== null && $kolAngN !== null) {
    try {
        $sqlN = "SELECT * FROM `nilai`";
        $paramsN = [];
        $whereN = [];
        if ($kolMpN !== null && $mapelDipilihId > 0) {
            $whereN[] = "`{$kolMpN}` = :mid";
            $paramsN[':mid'] = $mapelDipilihId;
        }
        if ($whereN !== []) {
            $sqlN .= " WHERE " . implode(' AND ', $whereN);
        }
        $stmtN = $pdo->prepare($sqlN);
        $stmtN->execute($paramsN);
        foreach ($stmtN->fetchAll(PDO::FETCH_ASSOC) ?: [] as $rn) {
            $sid = (int) ($rn[$kolSwN] ?? 0);
            if ($sid > 0) {
                $nilaiAdaPerSiswa[$sid] = $rn;
            }
        }
    } catch (Throwable) {
        $nilaiAdaPerSiswa = [];
    }
}
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div>
      <h1 class="h3 fw-bold text-tosca-dark mb-1">Komponen Penilaian &amp; Input Nilai</h1>
      <p class="text-muted small mb-0">Atur bobot komponen penilaian serta masukkan atau perbarui nilai siswa sesuai kelas dan mata pelajaran.</p>
    </div>
    <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm fw-semibold rounded-3 px-3 py-2">
      &larr; Kembali ke Beranda
    </a>
  </div>

  <?php if ($pesanAksi !== null): ?>
    <div class="alert alert-<?= $escape($pesanAksi['tipe']); ?> rounded-3 mb-0">
      <?= $escape($pesanAksi['teks']); ?>
    </div>
  <?php endif; ?>

  <!-- Komponen Penilaian -->
  <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4">
      <h2 class="h6 fw-bold mb-0"><i class="bi bi-sliders me-2"></i>Komponen &amp; Bobot Penilaian</h2>
    </div>
    <div class="card-body p-4">
      <form method="POST" class="row g-3 align-items-end">
        <input type="hidden" name="aksi" value="simpan_bobot">
        <div class="col-md-3">
          <label class="form-label small fw-semibold text-tosca-dark">Bobot Tugas (%)</label>
          <input type="number" step="0.5" min="0" max="100" name="bobot_tugas" class="form-control" value="<?= $escape((string) $bobotTugas); ?>" required>
        </div>
        <div class="col-md-3">
          <label class="form-label small fw-semibold text-tosca-dark">Bobot UTS (%)</label>
          <input type="number" step="0.5" min="0" max="100" name="bobot_uts" class="form-control" value="<?= $escape((string) $bobotUts); ?>" required>
        </div>
        <div class="col-md-3">
          <label class="form-label small fw-semibold text-tosca-dark">Bobot UAS (%)</label>
          <input type="number" step="0.5" min="0" max="100" name="bobot_uas" class="form-control" value="<?= $escape((string) $bobotUas); ?>" required>
        </div>
        <div class="col-md-3">
          <button type="submit" class="btn btn-tosca fw-semibold w-100 rounded-3">
            Simpan Bobot
          </button>
        </div>
      </form>
    </div>
  </section>

  <!-- Filter & Form Input Nilai Siswa -->
  <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4">
      <h2 class="h6 fw-bold mb-0"><i class="bi bi-pencil-square me-2"></i>Input / Perbarui Nilai Siswa</h2>
    </div>
    <div class="card-body p-4 d-flex flex-column gap-4">
      <form method="GET" class="row g-3">
        <input type="hidden" name="halaman" value="input_nilai">
        <div class="col-md-5">
          <label class="form-label small fw-semibold text-tosca-dark">Kelas</label>
          <select name="kelas_id" class="form-select" onchange="this.form.submit()">
            <?php foreach ($daftarKelas as $k): ?>
              <?php $kid = (int) ($k['id'] ?? 0); ?>
              <option value="<?= $kid; ?>" <?= $kid === $kelasDipilihId ? 'selected' : ''; ?>>
                <?= $escape((string) ($k['nama_kelas'] ?? '')); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-5">
          <label class="form-label small fw-semibold text-tosca-dark">Mata Pelajaran</label>
          <select name="mapel_id" class="form-select" onchange="this.form.submit()">
            <?php foreach ($daftarMapel as $m): ?>
              <?php $mid = (int) ($m['id'] ?? 0); ?>
              <option value="<?= $mid; ?>" <?= $mid === $mapelDipilihId ? 'selected' : ''; ?>>
                <?= $escape((string) ($m['nama_mapel'] ?? '')); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2 d-flex align-items-end">
          <button type="submit" class="btn btn-outline-tosca fw-semibold w-100 rounded-3">Tampilkan</button>
        </div>
      </form>

      <?php if ($daftarSiswa === []): ?>
        <div class="alert alert-info mb-0 rounded-3">Belum ada data siswa pada kelas yang dipilih.</div>
      <?php else: ?>
        <form method="POST">
          <input type="hidden" name="aksi" value="simpan_nilai">
          <input type="hidden" name="kelas_id" value="<?= $kelasDipilihId; ?>">
          <input type="hidden" name="mapel_id" value="<?= $mapelDipilihId; ?>">

          <div class="table-responsive">
            <table class="table table-hover align-middle mb-3">
              <thead class="table-light">
                <tr>
                  <th style="width: 55px;">No</th>
                  <th>NIS</th>
                  <th>Nama Siswa</th>
                  <th style="width: 120px;">Tugas</th>
                  <th style="width: 120px;">UTS</th>
                  <th style="width: 120px;">UAS</th>
                  <th style="width: 130px;" class="text-center">Nilai Akhir</th>
                  <th style="width: 120px;" class="text-center">Status</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($daftarSiswa as $i => $s): ?>
                  <?php
                  $sid = (int) ($s['id'] ?? 0);
                  $rowN = $nilaiAdaPerSiswa[$sid] ?? null;
                  $valTugas = isset($rowN['nilai_tugas']) && $rowN['nilai_tugas'] !== null ? (string) $rowN['nilai_tugas'] : '';
                  $valUts   = isset($rowN['nilai_uts']) && $rowN['nilai_uts'] !== null ? (string) $rowN['nilai_uts'] : '';
                  $valUas   = isset($rowN['nilai_uas']) && $rowN['nilai_uas'] !== null ? (string) $rowN['nilai_uas'] : '';
                  $valAkhir = ($rowN !== null && $kolAngN !== null && isset($rowN[$kolAngN]) && $rowN[$kolAngN] !== '')
                      ? number_format((float) $rowN[$kolAngN], 1)
                      : '-';
                  $terkunciBaris = ($kolKunciN !== null && $rowN !== null && (int) ($rowN[$kolKunciN] ?? 0) === 1);
                  ?>
                  <tr>
                    <td><?= $i + 1; ?></td>
                    <td><?= $escape((string) ($s['nis'] ?? '-')); ?></td>
                    <td class="fw-semibold text-tosca-dark"><?= $escape((string) ($s['nama_siswa'] ?? '-')); ?></td>
                    <td>
                      <input type="number" step="0.1" min="0" max="100" name="nilai_tugas[<?= $sid; ?>]" class="form-control form-control-sm" value="<?= $escape($valTugas); ?>" <?= $terkunciBaris ? 'readonly' : ''; ?>>
                    </td>
                    <td>
                      <input type="number" step="0.1" min="0" max="100" name="nilai_uts[<?= $sid; ?>]" class="form-control form-control-sm" value="<?= $escape($valUts); ?>" <?= $terkunciBaris ? 'readonly' : ''; ?>>
                    </td>
                    <td>
                      <input type="number" step="0.1" min="0" max="100" name="nilai_uas[<?= $sid; ?>]" class="form-control form-control-sm" value="<?= $escape($valUas); ?>" <?= $terkunciBaris ? 'readonly' : ''; ?>>
                    </td>
                    <td class="text-center fw-bold"><?= $escape($valAkhir); ?></td>
                    <td class="text-center">
                      <?php if ($terkunciBaris): ?>
                        <span class="badge bg-danger">Terkunci</span>
                      <?php elseif ($rowN !== null): ?>
                        <span class="badge bg-success">Tersimpan</span>
                      <?php else: ?>
                        <span class="badge bg-secondary">Kosong</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <button type="submit" class="btn btn-tosca fw-semibold px-4 rounded-3">
            <i class="bi bi-check-circle me-1"></i> Simpan Nilai Siswa
          </button>
        </form>
      <?php endif; ?>
    </div>
  </section>
</div>