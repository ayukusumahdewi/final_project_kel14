<?php

declare(strict_types=1);

PerantaraPeran::wajibWaliKelas(null, 'index.php');

$guruModel  = new Guru($pdo);
$nilaiModel = new Nilai($pdo);

$profilGuru = $guruModel->cariBerdasarkanUserId((int) $_SESSION['user_id']);
$guruId = (int) $profilGuru['id'];

$daftarKelasWali = $guruModel->ambilPenugasanWaliKelas($guruId);
$kelasWaliId = isset($_GET['kelas_id']) ? (int) $_GET['kelas_id'] : (int) ($daftarKelasWali[0]['kelas_id'] ?? 0);

// Pastikan kelas yang dipilih memang kelas binaan wali kelas ini
if (!$guruModel->adalahWaliKelas($guruId, $kelasWaliId)) {
    $kelasWaliId = (int) ($daftarKelasWali[0]['kelas_id'] ?? 0);
}

$sqlRekapWali = 'SELECT n.nilai_tugas, n.nilai_uts, n.nilai_uas, n.nilai_akhir, n.predikat, n.status_kkm,
                        s.nis, s.nama_siswa,
                        mp.nama_mapel,
                        g.nama_guru
                 FROM nilai n
                 JOIN siswa s ON n.siswa_id = s.id
                 JOIN mata_pelajaran mp ON n.mata_pelajaran_id = mp.id
                 JOIN guru g ON n.guru_id = g.id
                 WHERE n.kelas_id = :kelas_id
                 ORDER BY s.nama_siswa ASC, mp.nama_mapel ASC';
$stmtRekap = $pdo->prepare($sqlRekapWali);
$stmtRekap->execute([':kelas_id' => $kelasWaliId]);
$nilaiKelasBinaan = $stmtRekap->fetchAll();

$statistikKelas = $nilaiModel->hitungRingkasanStatistik($nilaiKelasBinaan);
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
      <input type="hidden" name="halaman" value="<?= escapeHtml($halamanAktif); ?>">
      <div class="col-12 col-md-8">
        <label class="form-label small fw-medium mb-1">Kelas Binaan Wali Kelas</label>
        <select name="kelas_id" class="form-select">
          <?php foreach ($daftarKelasWali as $kw): ?>
            <option value="<?= (int) $kw['kelas_id']; ?>" <?= (int) $kw['kelas_id'] === $kelasWaliId ? 'selected' : ''; ?>>
              <?= escapeHtml((string) $kw['nama_kelas'] . ' (' . (string) $kw['tahun'] . ' - ' . (string) $kw['nama_semester'] . ')'); ?>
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
    <div class="card akademika-card h-100"><div class="card-body p-3"><div class="text-muted small">Rata-rata Kelas</div><div class="h4 fw-bold text-tosca-dark mb-0"><?= formatAngka($statistikKelas['rata_rata']); ?></div></div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card akademika-card h-100"><div class="card-body p-3"><div class="text-muted small">Tertinggi / Terendah</div><div class="h4 fw-bold text-tosca-dark mb-0"><?= formatAngka($statistikKelas['tertinggi']); ?> / <?= formatAngka($statistikKelas['terendah']); ?></div></div></div>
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
          <?php if (empty($nilaiKelasBinaan)): ?>
            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada nilai yang masuk pada kelas binaan ini.</td></tr>
          <?php else: ?>
            <?php foreach ($nilaiKelasBinaan as $idx => $nk): ?>
              <tr>
                <td><?= $idx + 1; ?></td>
                <td>
                  <div class="fw-semibold"><?= escapeHtml((string) $nk['nama_siswa']); ?></div>
                  <small class="text-muted">NIS: <?= escapeHtml((string) $nk['nis']); ?></small>
                </td>
                <td><?= escapeHtml((string) $nk['nama_mapel']); ?></td>
                <td class="small"><?= escapeHtml((string) $nk['nama_guru']); ?></td>
                <td class="text-center fw-bold text-tosca-dark"><?= formatAngka($nk['nilai_akhir']); ?></td>
                <td class="text-center"><span class="badge text-bg-light border text-tosca-primary"><?= escapeHtml((string) $nk['predikat']); ?></span></td>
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