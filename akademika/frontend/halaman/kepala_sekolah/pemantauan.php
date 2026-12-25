<?php

declare(strict_types=1);

PerantaraPeran::wajibRole(['kepala_sekolah'], 'index.php');

$logModel   = new LogAktivitas($pdo);
$kelasModel = new Kelas($pdo);
$nilaiModel = new Nilai($pdo);

$daftarLog = $logModel->ambilSemua(100);
$daftarKelas = $kelasModel->ambilSemua();

$sqlNilaiSekolah = 'SELECT n.nilai_tugas, n.nilai_uts, n.nilai_uas, n.nilai_akhir, n.predikat, n.status_kkm,
                           s.nis, s.nama_siswa,
                           k.nama_kelas,
                           mp.nama_mapel,
                           g.nama_guru
                    FROM nilai n
                    JOIN siswa s ON n.siswa_id = s.id
                    JOIN kelas k ON n.kelas_id = k.id
                    JOIN mata_pelajaran mp ON n.mata_pelajaran_id = mp.id
                    JOIN guru g ON n.guru_id = g.id
                    ORDER BY k.nama_kelas ASC, s.nama_siswa ASC, mp.nama_mapel ASC';
$semuaNilaiSekolah = $pdo->query($sqlNilaiSekolah)->fetchAll();
$statistikSekolah = $nilaiModel->hitungRingkasanStatistik($semuaNilaiSekolah);
?>
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Pemantauan &amp; Laporan Kepala Sekolah</h1>
    <p class="text-muted small mb-0">Tinjauan rekap nilai, ketuntasan KKM, dan log aktivitas sistem secara read-only.</p>
  </div>
  <div class="d-flex align-items-center gap-2">
    <span class="badge rounded-pill text-bg-light border text-tosca-dark px-3 py-2">Read-Only</span>
    <button type="button" class="btn btn-outline-tosca btn-sm d-print-none" onclick="window.print()">
      <i class="bi bi-printer me-1"></i> Cetak
    </button>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="card akademika-card h-100"><div class="card-body p-3"><div class="text-muted small">Rata-rata Sekolah</div><div class="h4 fw-bold text-tosca-dark mb-0"><?= formatAngka($statistikSekolah['rata_rata']); ?></div></div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card akademika-card h-100"><div class="card-body p-3"><div class="text-muted small">Tertinggi / Terendah</div><div class="h4 fw-bold text-tosca-dark mb-0"><?= formatAngka($statistikSekolah['tertinggi']); ?> / <?= formatAngka($statistikSekolah['terendah']); ?></div></div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card akademika-card h-100"><div class="card-body p-3"><div class="text-muted small">Mencapai KKM</div><div class="h4 fw-bold text-success mb-0"><?= (int) $statistikSekolah['mencapai_kkm']; ?></div></div></div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card akademika-card h-100"><div class="card-body p-3"><div class="text-muted small">Belum Mencapai KKM</div><div class="h4 fw-bold text-danger mb-0"><?= (int) $statistikSekolah['belum_kkm']; ?></div></div></div>
  </div>
</div>

<div class="card akademika-card mb-4">
  <div class="card-body p-4">
    <h2 class="h6 fw-bold text-tosca-dark mb-3">Rekap Nilai Akademik Per Kelas &amp; Mapel</h2>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>No</th>
            <th>Siswa</th>
            <th>Kelas</th>
            <th>Mapel</th>
            <th>Guru</th>
            <th class="text-center">Nilai Akhir</th>
            <th class="text-center">Predikat</th>
            <th>Status KKM</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($semuaNilaiSekolah)): ?>
            <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data nilai tercatat.</td></tr>
          <?php else: ?>
            <?php foreach ($semuaNilaiSekolah as $idx => $ns): ?>
              <tr>
                <td><?= $idx + 1; ?></td>
                <td>
                  <div class="fw-semibold"><?= escapeHtml((string) $ns['nama_siswa']); ?></div>
                  <small class="text-muted">NIS: <?= escapeHtml((string) $ns['nis']); ?></small>
                </td>
                <td><?= escapeHtml((string) $ns['nama_kelas']); ?></td>
                <td><?= escapeHtml((string) $ns['nama_mapel']); ?></td>
                <td class="small"><?= escapeHtml((string) $ns['nama_guru']); ?></td>
                <td class="text-center fw-bold text-tosca-dark"><?= formatAngka($ns['nilai_akhir']); ?></td>
                <td class="text-center"><span class="badge text-bg-light border text-tosca-primary"><?= escapeHtml((string) $ns['predikat']); ?></span></td>
                <td>
                  <?php if ((string) $ns['status_kkm'] === 'Tercapai'): ?>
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

<div class="card akademika-card">
  <div class="card-body p-4">
    <h2 class="h6 fw-bold text-tosca-dark mb-3">Log Aktivitas Sistem (100 Terakhir)</h2>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Waktu</th>
            <th>Pengguna</th>
            <th>Role Aktif</th>
            <th>Jenis Aktivitas</th>
            <th>Deskripsi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($daftarLog)): ?>
            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada log aktivitas.</td></tr>
          <?php else: ?>
            <?php foreach ($daftarLog as $log): ?>
              <tr>
                <td class="text-nowrap small"><?= escapeHtml((string) $log['waktu_aktivitas']); ?></td>
                <td class="fw-medium"><?= escapeHtml((string) $log['nama_pengguna']); ?></td>
                <td><span class="badge text-bg-light border"><?= escapeHtml((string) $log['role_aktif']); ?></span></td>
                <td><span class="fw-semibold text-tosca-primary"><?= escapeHtml((string) $log['jenis_aktivitas']); ?></span></td>
                <td class="small"><?= escapeHtml((string) $log['deskripsi']); ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>