<?php

declare(strict_types=1);

PerantaraPeran::wajibRole(['admin'], 'index.php');

$taLabel = $periodeAktif['tahun_ajaran']['tahun'] ?? 'Belum diatur';
$semLabel = $periodeAktif['semester']['nama_semester'] ?? 'Belum diatur';
$kartuStatistik = [
    ['label' => 'Total Siswa', 'nilai' => $ringkasanAdmin['total_siswa'] ?? 0, 'ikon' => 'bi-people-fill'],
    ['label' => 'Total Guru', 'nilai' => $ringkasanAdmin['total_guru'] ?? 0, 'ikon' => 'bi-person-workspace'],
    ['label' => 'Total Kelas', 'nilai' => $ringkasanAdmin['total_kelas'] ?? 0, 'ikon' => 'bi-building'],
    ['label' => 'Total Mapel', 'nilai' => $ringkasanAdmin['total_mapel'] ?? 0, 'ikon' => 'bi-journal-bookmark-fill'],
];
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Dashboard Admin</h1>
    <p class="text-muted small mb-0">Periode Aktif: <strong><?= escapeHtml((string) $taLabel); ?></strong> - Semester <strong><?= escapeHtml((string) $semLabel); ?></strong></p>
  </div>
  <span class="badge rounded-pill bg-tosca-gradient px-3 py-2">Hak Akses Penuh</span>
</div>

<div class="row g-3 mb-4">
  <?php foreach ($kartuStatistik as $item): ?>
    <div class="col-12 col-sm-6 col-xl-3">
      <div class="card akademika-card akademika-card-hover h-100">
        <div class="card-body d-flex align-items-center justify-content-between p-3 p-md-4">
          <div>
            <div class="text-muted small mb-1"><?= escapeHtml((string) $item['label']); ?></div>
            <div class="h3 fw-bold text-tosca-dark mb-0"><?= (int) $item['nilai']; ?></div>
          </div>
          <div class="rounded-3 bg-tosca-gradient text-white p-3">
            <i class="bi <?= escapeHtml((string) $item['ikon']); ?> fs-4"></i>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="card akademika-card">
  <div class="card-body p-4">
    <h2 class="h6 fw-bold text-tosca-dark mb-2">Ringkasan Pengelolaan Sistem</h2>
    <p class="text-muted small mb-3">Kelola master data siswa, guru, wali murid, kelas, mata pelajaran, penugasan guru &amp; wali kelas, serta bobot/KKM/predikat nilai melalui menu di sidebar.</p>
    <div class="small text-tosca-primary fw-medium">
      Total data nilai tersimpan saat ini: <?= (int) ($ringkasanAdmin['total_nilai'] ?? 0); ?> baris
    </div>
  </div>
</div>