<?php

declare(strict_types=1);

PerantaraPeran::wajibRole(['guru'], 'index.php');

$taLabel = $periodeAktif['tahun_ajaran']['tahun'] ?? 'Belum diatur';
$semLabel = $periodeAktif['semester']['nama_semester'] ?? 'Belum diatur';
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Dashboard Guru</h1>
    <p class="text-muted small mb-0">Periode Aktif: <strong><?= escapeHtml((string) $taLabel); ?></strong> - Semester <strong><?= escapeHtml((string) $semLabel); ?></strong></p>
  </div>
  <?php if (!empty($penugasanWaliKelas)): ?>
    <span class="badge rounded-pill bg-tosca-gradient px-3 py-2">Guru Mapel &amp; Wali Kelas</span>
  <?php else: ?>
    <span class="badge rounded-pill text-bg-light border text-tosca-primary px-3 py-2">Guru Mata Pelajaran</span>
  <?php endif; ?>
</div>

<div class="row g-3 mb-4">
  <div class="col-12 col-md-6">
    <div class="card akademika-card akademika-card-hover h-100">
      <div class="card-body p-4">
        <div class="text-muted small mb-1">Penugasan Mengajar</div>
        <div class="h3 fw-bold text-tosca-dark mb-2"><?= count($penugasanMengajar); ?> Kelas/Mapel</div>
        <p class="text-muted small mb-0">Input dan perbarui nilai tugas, UTS, dan UAS hanya untuk kelas serta mata pelajaran yang ditugaskan.</p>
      </div>
    </div>
  </div>

  <div class="col-12 col-md-6">
    <div class="card akademika-card akademika-card-hover h-100">
      <div class="card-body p-4">
        <div class="text-muted small mb-1">Penugasan Wali Kelas</div>
        <div class="h3 fw-bold text-tosca-dark mb-2"><?= count($penugasanWaliKelas); ?> Kelas</div>
        <p class="text-muted small mb-0">
          <?php if (!empty($penugasanWaliKelas)): ?>
            Akses pemantauan nilai, KKM, dan rekap kelas aktif pada menu Wali Kelas di sidebar (bersifat pantau/baca).
          <?php else: ?>
            Anda belum memiliki penugasan wali kelas pada periode ini.
          <?php endif; ?>
        </p>
      </div>
    </div>
  </div>
</div>

<div class="card akademika-card">
  <div class="card-body p-4">
    <h2 class="h6 fw-bold text-tosca-dark mb-3">Daftar Penugasan Mengajar Anda</h2>
    <?php if (empty($penugasanMengajar)): ?>
      <p class="text-muted small mb-0">Belum ada penugasan mengajar yang tercatat untuk akun Anda.</p>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Kelas</th>
              <th>Mata Pelajaran</th>
              <th>Tahun Ajaran</th>
              <th>Semester</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($penugasanMengajar as $tugas): ?>
              <tr>
                <td><span class="fw-semibold"><?= escapeHtml((string) $tugas['nama_kelas']); ?></span></td>
                <td><?= escapeHtml((string) $tugas['nama_mapel']); ?></td>
                <td><?= escapeHtml((string) $tugas['tahun']); ?></td>
                <td><?= escapeHtml((string) $tugas['nama_semester']); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>