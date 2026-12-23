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

$hitungPredikat = static function (float $nilai): string {
    if ($nilai >= 90.0) {
        return 'A';
    }
    if ($nilai >= 80.0) {
        return 'B';
    }
    if ($nilai >= 70.0) {
        return 'C';
    }
    if ($nilai >= 60.0) {
        return 'D';
    }
    return 'E';
};

// Ambil ID guru login bila ada di tabel guru
$userIdLogin = (int) ($_SESSION['user_id'] ?? ($_SESSION['id_user'] ?? 0));
$guruIdAktif = 0;
try {
    $stmtG = $pdo->prepare('SELECT `id` FROM `guru` WHERE `user_id` = :uid LIMIT 1');
    $stmtG->execute([':uid' => $userIdLogin]);
    $guruIdAktif = (int) ($stmtG->fetchColumn() ?: 0);
} catch (Throwable) {
    $guruIdAktif = 0;
}
if ($guruIdAktif <= 0) {
    try {
        $guruIdAktif = (int) ($pdo->query('SELECT `id` FROM `guru` ORDER BY `id` ASC LIMIT 1')->fetchColumn() ?: 0);
    } catch (Throwable) {
        $guruIdAktif = 1;
    }
}
if ($guruIdAktif <= 0) {
    $guruIdAktif = 1;
}

// Ambil tahun_ajaran_id & semester_id default (fallback 1)
$tahunAjaranId = 1;
$semesterId    = 1;
try {
    $cekTa = $pdo->query("SHOW TABLES LIKE 'tahun_ajaran'");
    if ($cekTa && $cekTa->fetchColumn()) {
        $taVal = (int) ($pdo->query('SELECT `id` FROM `tahun_ajaran` ORDER BY `id` DESC LIMIT 1')->fetchColumn() ?: 0);
        if ($taVal > 0) {
            $tahunAjaranId = $taVal;
        }
    }
    $cekSem = $pdo->query("SHOW TABLES LIKE 'semester'");
    if ($cekSem && $cekSem->fetchColumn()) {
        $semVal = (int) ($pdo->query('SELECT `id` FROM `semester` ORDER BY `id` DESC LIMIT 1')->fetchColumn() ?: 0);
        if ($semVal > 0) {
            $semesterId = $semVal;
        }
    }
} catch (Throwable) {
    // Tetap gunakan 1
}

// Daftar kelas
$daftarKelas = [];
try {
    $stmtK = $pdo->query('SELECT `id`, `nama_kelas` FROM `kelas` ORDER BY `id` ASC');
    $daftarKelas = $stmtK ? ($stmtK->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
} catch (Throwable) {
    $daftarKelas = [];
}

// Daftar mata pelajaran & KKM
$daftarMapel = [];
$kkmById     = [];
try {
    $stmtM = $pdo->query('SELECT `id`, `nama_mapel`, `kkm` FROM `mata_pelajaran` ORDER BY `id` ASC');
    $daftarMapel = $stmtM ? ($stmtM->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
    foreach ($daftarMapel as $mRow) {
        $kkmById[(int) ($mRow['id'] ?? 0)] = isset($mRow['kkm']) && is_numeric($mRow['kkm']) ? (float) $mRow['kkm'] : 75.0;
    }
} catch (Throwable) {
    $daftarMapel = [];
}

$kelasDipilihId = isset($_GET['kelas_id']) ? (int) $_GET['kelas_id'] : (int) ($daftarKelas[0]['id'] ?? 0);
$mapelDipilihId = isset($_GET['mapel_id']) ? (int) $_GET['mapel_id'] : (int) ($daftarMapel[0]['id'] ?? 0);

// Bobot komponen penilaian (default 30% tugas, 30% UTS, 40% UAS)
$bobotTugas = isset($_SESSION['bobot_penilaian']['tugas']) ? (float) $_SESSION['bobot_penilaian']['tugas'] : 30.0;
$bobotUts   = isset($_SESSION['bobot_penilaian']['uts']) ? (float) $_SESSION['bobot_penilaian']['uts'] : 30.0;
$bobotUas   = isset($_SESSION['bobot_penilaian']['uas']) ? (float) $_SESSION['bobot_penilaian']['uas'] : 40.0;

$pesanAksi = null;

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

        $kkmMapel = $kkmById[$mapelDipilihId] ?? 75.0;

        try {
            $pdo->beginTransaction();
            $tersimpan = 0;

            $stmtCari = $pdo->prepare(
                'SELECT `id` FROM `nilai`
                 WHERE `siswa_id` = :sid AND `kelas_id` = :kid AND `mata_pelajaran_id` = :mid
                 LIMIT 1'
            );

            $stmtUpd = $pdo->prepare(
                'UPDATE `nilai`
                 SET `guru_id` = :gid,
                     `nilai_tugas` = :tugas,
                     `nilai_uts` = :uts,
                     `nilai_uas` = :uas,
                     `nilai_akhir` = :akhir,
                     `predikat` = :predikat,
                     `status_kkm` = :status_kkm
                 WHERE `id` = :id'
            );

            $stmtIns = $pdo->prepare(
                'INSERT INTO `nilai`
                 (`siswa_id`, `guru_id`, `kelas_id`, `mata_pelajaran_id`, `tahun_ajaran_id`, `semester_id`, `nilai_tugas`, `nilai_uts`, `nilai_uas`, `nilai_akhir`, `predikat`, `status_kkm`)
                 VALUES
                 (:sid, :gid, :kid, :mid, :ta_id, :sem_id, :tugas, :uts, :uas, :akhir, :predikat, :status_kkm)'
            );

            foreach ($inputTugas as $sidRaw => $valTugasRaw) {
                $sid = (int) $sidRaw;
                if ($sid <= 0) {
                    continue;
                }

                $tVal = ($valTugasRaw !== '' && is_numeric($valTugasRaw)) ? (float) $valTugasRaw : 0.0;
                $uVal = (isset($inputUts[$sidRaw]) && $inputUts[$sidRaw] !== '' && is_numeric($inputUts[$sidRaw])) ? (float) $inputUts[$sidRaw] : 0.0;
                $aVal = (isset($inputUas[$sidRaw]) && $inputUas[$sidRaw] !== '' && is_numeric($inputUas[$sidRaw])) ? (float) $inputUas[$sidRaw] : 0.0;

                if ($valTugasRaw === '' && ($inputUts[$sidRaw] ?? '') === '' && ($inputUas[$sidRaw] ?? '') === '') {
                    continue;
                }

                $nilaiAkhir = round(($tVal * $wTugas) + ($uVal * $wUts) + ($aVal * $wUas), 2);
                $predikat   = $hitungPredikat($nilaiAkhir);
                $statusKkm  = $nilaiAkhir >= $kkmMapel ? 'Tercapai' : 'Belum Tercapai';

                $stmtCari->execute([
                    ':sid' => $sid,
                    ':kid' => $kelasDipilihId,
                    ':mid' => $mapelDipilihId,
                ]);
                $existingId = (int) ($stmtCari->fetchColumn() ?: 0);

                if ($existingId > 0) {
                    $stmtUpd->execute([
                        ':gid'        => $guruIdAktif,
                        ':tugas'      => $tVal,
                        ':uts'        => $uVal,
                        ':uas'        => $aVal,
                        ':akhir'      => $nilaiAkhir,
                        ':predikat'   => $predikat,
                        ':status_kkm' => $statusKkm,
                        ':id'         => $existingId,
                    ]);
                } else {
                    $stmtIns->execute([
                        ':sid'        => $sid,
                        ':gid'        => $guruIdAktif,
                        ':kid'        => $kelasDipilihId,
                        ':mid'        => $mapelDipilihId,
                        ':ta_id'      => $tahunAjaranId,
                        ':sem_id'     => $semesterId,
                        ':tugas'      => $tVal,
                        ':uts'        => $uVal,
                        ':uas'        => $aVal,
                        ':akhir'      => $nilaiAkhir,
                        ':predikat'   => $predikat,
                        ':status_kkm' => $statusKkm,
                    ]);
                }
                $tersimpan++;
            }

            $pdo->commit();
            $pesanAksi = ['tipe' => 'success', 'teks' => "{$tersimpan} data nilai siswa berhasil disimpan ke database."];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $pesanAksi = ['tipe' => 'danger', 'teks' => 'Gagal menyimpan nilai: ' . $e->getMessage()];
        }
    }
}

// Daftar siswa sesuai kelas
$daftarSiswa = [];
try {
    $stmtS = $pdo->prepare('SELECT `id`, `nis`, `nama_siswa` FROM `siswa` WHERE `kelas_id` = :kid ORDER BY `id` ASC');
    $stmtS->execute([':kid' => $kelasDipilihId]);
    $daftarSiswa = $stmtS->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable) {
    $daftarSiswa = [];
}

// Ambil nilai tersimpan per siswa untuk kelas & mapel terpilih
$nilaiAdaPerSiswa = [];
try {
    $stmtN = $pdo->prepare(
        'SELECT `id`, `siswa_id`, `nilai_tugas`, `nilai_uts`, `nilai_uas`, `nilai_akhir`, `predikat`, `status_kkm`
         FROM `nilai`
         WHERE `kelas_id` = :kid AND `mata_pelajaran_id` = :mid'
    );
    $stmtN->execute([
        ':kid' => $kelasDipilihId,
        ':mid' => $mapelDipilihId,
    ]);
    foreach ($stmtN->fetchAll(PDO::FETCH_ASSOC) ?: [] as $rn) {
        $sid = (int) ($rn['siswa_id'] ?? 0);
        if ($sid > 0) {
            $nilaiAdaPerSiswa[$sid] = $rn;
        }
    }
} catch (Throwable) {
    $nilaiAdaPerSiswa = [];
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
                  <th style="width: 110px;">Tugas</th>
                  <th style="width: 110px;">UTS</th>
                  <th style="width: 110px;">UAS</th>
                  <th style="width: 115px;" class="text-center">Nilai Akhir</th>
                  <th style="width: 90px;" class="text-center">Predikat</th>
                  <th style="width: 135px;" class="text-center">Status KKM</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($daftarSiswa as $i => $s): ?>
                  <?php
                  $sid = (int) ($s['id'] ?? 0);
                  $rowN = $nilaiAdaPerSiswa[$sid] ?? null;
                  $valTugas = ($rowN !== null && isset($rowN['nilai_tugas'])) ? (string) $rowN['nilai_tugas'] : '';
                  $valUts   = ($rowN !== null && isset($rowN['nilai_uts'])) ? (string) $rowN['nilai_uts'] : '';
                  $valUas   = ($rowN !== null && isset($rowN['nilai_uas'])) ? (string) $rowN['nilai_uas'] : '';
                  $valAkhir = ($rowN !== null && isset($rowN['nilai_akhir'])) ? number_format((float) $rowN['nilai_akhir'], 2) : '-';
                  $predikat = ($rowN !== null && !empty($rowN['predikat'])) ? (string) $rowN['predikat'] : '-';
                  $statKkm  = ($rowN !== null && !empty($rowN['status_kkm'])) ? (string) $rowN['status_kkm'] : 'Belum Tercapai';
                  ?>
                  <tr>
                    <td><?= $i + 1; ?></td>
                    <td><?= $escape((string) ($s['nis'] ?? '-')); ?></td>
                    <td class="fw-semibold text-tosca-dark"><?= $escape((string) ($s['nama_siswa'] ?? '-')); ?></td>
                    <td>
                      <input type="number" step="0.01" min="0" max="100" name="nilai_tugas[<?= $sid; ?>]" class="form-control form-control-sm" value="<?= $escape($valTugas); ?>">
                    </td>
                    <td>
                      <input type="number" step="0.01" min="0" max="100" name="nilai_uts[<?= $sid; ?>]" class="form-control form-control-sm" value="<?= $escape($valUts); ?>">
                    </td>
                    <td>
                      <input type="number" step="0.01" min="0" max="100" name="nilai_uas[<?= $sid; ?>]" class="form-control form-control-sm" value="<?= $escape($valUas); ?>">
                    </td>
                    <td class="text-center fw-bold"><?= $escape($valAkhir); ?></td>
                    <td class="text-center fw-semibold"><?= $escape($predikat); ?></td>
                    <td class="text-center">
                      <span class="badge <?= $statKkm === 'Tercapai' ? 'bg-success' : 'bg-warning text-dark'; ?>">
                        <?= $escape($statKkm); ?>
                      </span>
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