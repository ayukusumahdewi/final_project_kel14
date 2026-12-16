<?php

declare(strict_types=1);

PerantaraPeran::wajibRole(['admin'], 'index.php');

$kelasModel = new Kelas($pdo);
$mapelModel = new MataPelajaran($pdo);
$nilaiModel = new Nilai($pdo);

$daftarKelas = $kelasModel->ambilSemua();
$daftarMapel = $mapelModel->ambilSemua();

$filterKelasId = isset($_GET['kelas_id']) ? (int) $_GET['kelas_id'] : 0;
$filterMapelId = isset($_GET['mapel_id']) ? (int) $_GET['mapel_id'] : 0;

$sqlNilai = 'SELECT n.id, n.nilai_tugas, n.nilai_uts, n.nilai_uas,
                    n.nilai_akhir, n.predikat, n.status_kkm,
                    s.nis, s.nama_siswa,
                    k.nama_kelas,
                    mp.nama_mapel,
                    g.nama_guru,
                    ta.tahun, sem.nama_semester
             FROM nilai n
             JOIN siswa s ON n.siswa_id = s.id
             JOIN kelas k ON n.kelas_id = k.id
             JOIN mata_pelajaran mp ON n.mata_pelajaran_id = mp.id
             JOIN guru g ON n.guru_id = g.id
             JOIN tahun_ajaran ta ON n.tahun_ajaran_id = ta.id
             JOIN semester sem ON n.semester_id = sem.id
             WHERE 1=1';

$params = [];
if ($filterKelasId > 0) {
    $sqlNilai .= ' AND n.kelas_id = :kelas_id';
    $params[':kelas_id'] = $filterKelasId;
}
if ($filterMapelId > 0) {
    $sqlNilai .= ' AND n.mata_pelajaran_id = :mapel_id';
    $params[':mapel_id'] = $filterMapelId;
}

$sqlNilai .= ' ORDER BY k.nama_kelas ASC, s.nama_siswa ASC, mp.nama_mapel ASC';

$stmtNilai = $pdo->prepare($sqlNilai);
$stmtNilai->execute($params);
$daftarNilai = $stmtNilai->fetchAll();

$statistik = $nilaiModel->hitungRingkasanStatistik($daftarNilai);
?>
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Laporan Akademik</h1>
    <p class="text-muted small mb-0">Rekap nilai akhir, predikat, dan ketuntasan KKM seluruh kelas.</p>
  </div>
  <button type="button" class="btn btn-outline-tosca d-print-none" onclick="window.print()">
    <i class="bi bi-printer me-1"></i> Cetak Laporan
  </button>
</div>

<div class="card akademika-card mb-4 d-print-none">
  <div class="card-body p-3 p-md-4">
    <form action="index.php" method="GET" class="row g-3 align-items-end">
      <input type="hidden" name="halaman" value="laporan">
      <div class="col-12 col-md-5">
        <label class="form-label small fw-medium mb-1">Filter Kelas</label>
        <select name="kelas_id" class="form-select">
          <option value="0">Semua Kelas</option>
          <?php foreach ($daftarKelas as $kls): ?>
            <option value="<?= (int) $kls['id']; ?>" <?= $filterKelasId === (int) $kls['id'] ? 'selected' : ''; ?>>
              <?= escapeHtml((string) $kls['nama_kelas']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-12 col-md-5">
        <label class="form-label small fw-medium mb-1">Filter Mata Pelajaran</label>
        <select name="mapel_id" class="form-select">
          <option value="0">Semua Mata Pelajaran</option>
          <?php foreach ($daftarMapel as $mp): ?>
            <option value="<?= (int) $mp['id']; ?>" <?= $filterMapelId === (int) $mp['id'] ? 'selected' : ''; ?>>
              <?= escapeHtml((string) $mp['nama_mapel']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-12 col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-tosca w-100"><i class="bi bi-funnel me-1"></i> Filter</button>
        <a href="index.php?halaman=laporan" class="btn btn-light border" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
      </div>
    </form>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="card akademika-card h-100">
      <div class="card-body p-3">
        <div class="text-muted small">Rata-rata Nilai</div>
        <div class="h4 fw-bold text-tosca-dark mb-0"><?= formatAngka($statistik['rata_rata']); ?></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card akademika-card h-100">
      <div class="card-body p-3">
        <div class="text-muted small">Nilai Tertinggi / Terendah</div>
        <div class="h4 fw-bold text-tosca-dark mb-0"><?= formatAngka($statistik['tertinggi']); ?> / <?= formatAngka($statistik['terendah']); ?></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card akademika-card h-100">
      <div class="card-body p-3">
        <div class="text-muted small">Mencapai KKM</div>
        <div class="h4 fw-bold text-success mb-0"><?= (int) $statistik['mencapai_kkm']; ?></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card akademika-card h-100">
      <div class="card-body p-3">
        <div class="text-muted small">Belum Mencapai KKM</div>
        <div class="h4 fw-bold text-danger mb-0"><?= (int) $statistik['belum_kkm']; ?></div>
      </div>
    </div>
  </div>
</div>

<div class="card akademika-card">
  <div class="card-body p-4">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>No</th>
            <th>NIS / Siswa</th>
            <th>Kelas</th>
            <th>Mata Pelajaran</th>
            <th class="text-center">Tugas</th>
            <th class="text-center">UTS</th>
            <th class="text-center">UAS</th>
            <th class="text-center">Akhir</th>
            <th class="text-center">Predikat</th>
            <th>Status KKM</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($daftarNilai)): ?>
            <tr>
              <td colspan="10" class="text-center text-muted py-4">Belum ada data nilai untuk filter yang dipilih.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($daftarNilai as $idx => $nl): ?>
              <tr>
                <td><?= $idx + 1; ?></td>
                <td>
                  <div class="fw-semibold"><?= escapeHtml((string) $nl['nama_siswa']); ?></div>
                  <small class="text-muted">NIS: <?= escapeHtml((string) $nl['nis']); ?></small>
                </td>
                <td><?= escapeHtml((string) $nl['nama_kelas']); ?></td>
                <td><?= escapeHtml((string) $nl['nama_mapel']); ?></td>
                <td class="text-center"><?= formatAngka($nl['nilai_tugas']); ?></td>
                <td class="text-center"><?= formatAngka($nl['nilai_uts']); ?></td>
                <td class="text-center"><?= formatAngka($nl['nilai_uas']); ?></td>
                <td class="text-center fw-bold text-tosca-dark"><?= formatAngka($nl['nilai_akhir']); ?></td>
                <td class="text-center"><span class="badge text-bg-light border text-tosca-primary"><?= escapeHtml((string) $nl['predikat']); ?></span></td>
                <td>
                  <?php if ((string) $nl['status_kkm'] === 'Tercapai'): ?>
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