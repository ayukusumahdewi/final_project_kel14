<?php

declare(strict_types=1);

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if (!in_array($roleCek, ['guru', 'admin', 'kepala_sekolah'], true)) {
    echo '<div class="alert alert-danger rounded-3">Akses ditolak. Halaman ini khusus Wali Kelas.</div>';
    return;
}

if (!isset($pdo) || !($pdo instanceof PDO)) {
    echo '<div class="alert alert-danger rounded-3">Koneksi database tidak tersedia.</div>';
    return;
}

$escape = static function (?string $teks): string {
    return function_exists('escapeHtml')
        ? (string) escapeHtml($teks)
        : htmlspecialchars((string) $teks, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$fmtAngka = static function (mixed $nilai): string {
    if (function_exists('formatAngka')) {
        return (string) formatAngka($nilai);
    }
    $angka = is_numeric($nilai) ? (float) $nilai : 0.0;
    return number_format($angka, 2, ',', '.');
};

$halamanTujuan = isset($halamanAktif) && is_string($halamanAktif) && $halamanAktif !== ''
    ? $halamanAktif
    : (string) ($_GET['halaman'] ?? 'wali_kelas');

$userIdLogin   = (int) ($_SESSION['user_id'] ?? ($_SESSION['id_user'] ?? 0));
$usernameLogin = trim((string) ($_SESSION['username'] ?? ''));

$guruId = 0;
if ($roleCek === 'guru') {
    try {
        $stmtG = $pdo->prepare(
            'SELECT `id` FROM `guru` WHERE `user_id` = :uid OR (`nip` <> \'\' AND `nip` = :nip) LIMIT 1'
        );
        $stmtG->execute([':uid' => $userIdLogin, ':nip' => $usernameLogin]);
        $guruId = (int) ($stmtG->fetchColumn() ?: 0);
    } catch (Throwable $e) {
        echo '<div class="alert alert-warning rounded-3 small">Info data guru: ' . $escape($e->getMessage()) . '</div>';
    }

    if ($guruId <= 0) {
        echo '<div class="alert alert-warning rounded-3">Profil guru untuk akun ini belum terdaftar di database.</div>';
        return;
    }
}

$daftarKelasWali = [];
try {
    if ($roleCek === 'guru') {
        $stmtKw = $pdo->prepare(
            'SELECT pwk.`kelas_id`, pwk.`tahun_ajaran_id`, pwk.`semester_id`,
                    k.`nama_kelas`,
                    ta.`tahun`,
                    sm.`nama_semester`
             FROM `penugasan_wali_kelas` pwk
             JOIN `kelas` k ON k.`id` = pwk.`kelas_id`
             LEFT JOIN `tahun_ajaran` ta ON ta.`id` = pwk.`tahun_ajaran_id`
             LEFT JOIN `semester` sm ON sm.`id` = pwk.`semester_id`
             WHERE pwk.`guru_id` = :guru_id
             ORDER BY COALESCE(ta.`status_aktif`, 0) DESC, COALESCE(sm.`status_aktif`, 0) DESC, k.`nama_kelas` ASC'
        );
        $stmtKw->execute([':guru_id' => $guruId]);
    } else {
        $stmtKw = $pdo->query(
            'SELECT pwk.`kelas_id`, pwk.`tahun_ajaran_id`, pwk.`semester_id`,
                    k.`nama_kelas`,
                    ta.`tahun`,
                    sm.`nama_semester`
             FROM `penugasan_wali_kelas` pwk
             JOIN `kelas` k ON k.`id` = pwk.`kelas_id`
             LEFT JOIN `tahun_ajaran` ta ON ta.`id` = pwk.`tahun_ajaran_id`
             LEFT JOIN `semester` sm ON sm.`id` = pwk.`semester_id`
             ORDER BY COALESCE(ta.`status_aktif`, 0) DESC, COALESCE(sm.`status_aktif`, 0) DESC, k.`nama_kelas` ASC'
        );
    }
    $daftarKelasWali = $stmtKw ? ($stmtKw->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
} catch (Throwable $e) {
    echo '<div class="alert alert-warning rounded-3 small">Info penugasan wali kelas: ' . $escape($e->getMessage()) . '</div>';
}

if ($daftarKelasWali === []) {
    ?>
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2">
      <div>
        <h1 class="h4 fw-bold text-tosca-dark mb-1">Pemantauan &amp; Rekap Wali Kelas</h1>
        <p class="text-muted small mb-0">Memantau hasil penilaian seluruh mata pelajaran di kelas binaan (mode pantau/baca).</p>
      </div>
      <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm fw-semibold rounded-3 px-3 py-2">
        &larr; Kembali ke Beranda
      </a>
    </div>
    <div class="alert alert-info rounded-3 mb-0">
      <?= $roleCek === 'guru'
          ? 'Akun Anda saat ini belum ditetapkan sebagai wali kelas pada periode mana pun.'
          : 'Belum ada penugasan wali kelas yang terdaftar.'; ?>
    </div>
    <?php
    return;
}

$kelasDiminta  = isset($_GET['kelas_id']) ? (int) $_GET['kelas_id'] : 0;
$kelasTerpilih = $daftarKelasWali[0];
foreach ($daftarKelasWali as $kwCek) {
    if ((int) ($kwCek['kelas_id'] ?? 0) === $kelasDiminta) {
        $kelasTerpilih = $kwCek;
        break;
    }
}

$kelasWaliId = (int) ($kelasTerpilih['kelas_id'] ?? 0);
$taWaliId    = (int) ($kelasTerpilih['tahun_ajaran_id'] ?? 0);
$smWaliId    = (int) ($kelasTerpilih['semester_id'] ?? 0);

$nilaiKelasBinaan = [];
try {
    $sqlRekapWali = 'SELECT n.`nilai_tugas`, n.`nilai_uts`, n.`nilai_uas`, n.`nilai_akhir`, n.`predikat`, n.`status_kkm`,
                            s.`nis`, s.`nama_siswa`,
                            mp.`nama_mapel`,
                            g.`nama_guru`
                     FROM `nilai` n
                     JOIN `siswa` s ON n.`siswa_id` = s.`id`
                     JOIN `mata_pelajaran` mp ON n.`mata_pelajaran_id` = mp.`id`
                     JOIN `guru` g ON n.`guru_id` = g.`id`
                     WHERE n.`kelas_id` = :kelas_id';
    $paramsRekap = [':kelas_id' => $kelasWaliId];

    if ($taWaliId > 0) {
        $sqlRekapWali .= ' AND n.`tahun_ajaran_id` = :ta_id';
        $paramsRekap[':ta_id'] = $taWaliId;
    }
    if ($smWaliId > 0) {
        $sqlRekapWali .= ' AND n.`semester_id` = :sm_id';
        $paramsRekap[':sm_id'] = $smWaliId;
    }
    $sqlRekapWali .= ' ORDER BY s.`nama_siswa` ASC, mp.`nama_mapel` ASC';

    $stmtRekap = $pdo->prepare($sqlRekapWali);
    $stmtRekap->execute($paramsRekap);
    $nilaiKelasBinaan = $stmtRekap->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {
    echo '<div class="alert alert-warning rounded-3 small">Info rekap nilai: ' . $escape($e->getMessage()) . '</div>';
}

$statistikKelas = [
    'rata_rata'    => 0.0,
    'tertinggi'    => 0.0,
    'terendah'     => 0.0,
    'mencapai_kkm' => 0,
    'belum_kkm'    => 0,
];
if ($nilaiKelasBinaan !== []) {
    $kumpulanNilai = [];
    foreach ($nilaiKelasBinaan as $barisN) {
        $kumpulanNilai[] = (float) ($barisN['nilai_akhir'] ?? 0);
        if ((string) ($barisN['status_kkm'] ?? '') === 'Tercapai') {
            $statistikKelas['mencapai_kkm']++;
        } else {
            $statistikKelas['belum_kkm']++;
        }
    }
    $statistikKelas['rata_rata'] = array_sum($kumpulanNilai) / count($kumpulanNilai);
    $statistikKelas['tertinggi'] = max($kumpulanNilai);
    $statistikKelas['terendah']  = min($kumpulanNilai);
}
?>
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Pemantauan &amp; Rekap Wali Kelas</h1>
    <p class="text-muted small mb-0">Memantau hasil penilaian seluruh mata pelajaran di kelas binaan (mode pantau/baca).</p>
  </div>
  <span class="badge rounded-pill bg-tosca-gradient px-3 py-2">Wali Kelas (Read-Only)</span>
</div>

<div class="card akademika-card mb-4">
  <div class="card-body p-3 p-md-4">
    <form action="index.php" method="GET" class="row g-3 align-items-end">
      <input type="hidden" name="halaman" value="<?= $escape($halamanTujuan); ?>">
      <div class="col-12 col-md-8">
        <label class="form-label small fw-medium mb-1">Kelas Binaan Wali Kelas</label>
        <select name="kelas_id" class="form-select">
          <?php foreach ($daftarKelasWali as $kw): ?>
            <?php
            $labelPeriode = trim(
                (string) ($kw['tahun'] ?? '')
                . (!empty($kw['tahun']) && !empty($kw['nama_semester']) ? ' - ' : '')
                . (string) ($kw['nama_semester'] ?? '')
            );
            $labelOpsi = (string) $kw['nama_kelas'] . ($labelPeriode !== '' ? ' (' . $labelPeriode . ')' : '');
            ?>
            <option value="<?= (int) $kw['kelas_id']; ?>" <?= (int) $kw['kelas_id'] === $kelasWaliId ? 'selected' : ''; ?>>
              <?= $escape($labelOpsi); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-12 col-md-4 d-flex gap-2">
        <button type="submit" class="btn btn-tosca w-100">Tampilkan</button>
        <button type="button" class="btn btn-outline-tosca" onclick="window.print()" title="Cetak Rekap Kelas"><i class="bi bi-printer"></i></button>
      </div>
    </form>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="card akademika-card h-100"><div class="card-body p-3"><div class="text-muted small">Rata-rata Kelas</div><div class="h4 fw-bold text-tosca-dark mb-0"><?= $fmtAngka($statistikKelas['rata_rata']); ?></div></div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card akademika-card h-100"><div class="card-body p-3"><div class="text-muted small">Tertinggi / Terendah</div><div class="h4 fw-bold text-tosca-dark mb-0"><?= $fmtAngka($statistikKelas['tertinggi']); ?> / <?= $fmtAngka($statistikKelas['terendah']); ?></div></div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card akademika-card h-100"><div class="card-body p-3"><div class="text-muted small">Mencapai KKM</div><div class="h4 fw-bold text-success mb-0"><?= (int) $statistikKelas['mencapai_kkm']; ?></div></div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card akademika-card h-100"><div class="card-body p-3"><div class="text-muted small">Belum Mencapai KKM</div><div class="h4 fw-bold text-danger mb-0"><?= (int) $statistikKelas['belum_kkm']; ?></div></div></div>
  </div>
</div>

<div class="card akademika-card">
  <div class="card-body p-4">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>No</th>
            <th>Siswa</th>
            <th>Mata Pelajaran</th>
            <th>Guru Pengampu</th>
            <th class="text-center">Nilai Akhir</th>
            <th class="text-center">Predikat</th>
            <th>Status KKM</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($nilaiKelasBinaan === []): ?>
            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada nilai yang masuk pada kelas binaan ini.</td></tr>
          <?php else: ?>
            <?php foreach ($nilaiKelasBinaan as $idx => $nk): ?>
              <tr>
                <td><?= $idx + 1; ?></td>
                <td>
                  <div class="fw-semibold"><?= $escape((string) $nk['nama_siswa']); ?></div>
                  <small class="text-muted">NIS: <?= $escape((string) $nk['nis']); ?></small>
                </td>
                <td><?= $escape((string) $nk['nama_mapel']); ?></td>
                <td class="small"><?= $escape((string) $nk['nama_guru']); ?></td>
                <td class="text-center fw-bold text-tosca-dark"><?= $fmtAngka($nk['nilai_akhir']); ?></td>
                <td class="text-center"><span class="badge text-bg-light border text-tosca-primary"><?= $escape((string) $nk['predikat']); ?></span></td>
                <td>
                  <?php if ((string) $nk['status_kkm'] === 'Tercapai'): ?>
                    <span class="badge rounded-pill text-bg-success bg-opacity-75">Tercapai</span>
                  <?php else: ?>
                    <span class="badge rounded-pill text-bg-danger bg-opacity-75">Belum Tercapai</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>