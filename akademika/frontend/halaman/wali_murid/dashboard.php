<?php

declare(strict_types=1);

PerantaraPeran::wajibRole(['wali_murid'], 'index.php');

$taLabel = $periodeAktif['tahun_ajaran']['tahun'] ?? 'Belum diatur';
$semLabel = $periodeAktif['semester']['nama_semester'] ?? 'Belum diatur';
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Dashboard Wali Murid</h1>
    <p class="text-muted small mb-0">Periode Aktif: <strong><?= escapeHtml((string) $taLabel); ?></strong> - Semester <strong><?= escapeHtml((string) $semLabel); ?></strong></p>
  </div>
  <span class="badge rounded-pill bg-tosca-gradient px-3 py-2">Pemantauan Belajar Anak</span>
</div>

<div class="card akademika-card">
  <div class="card-body p-4">
    <h2 class="h6 fw-bold text-tosca-dark mb-3">Data Anak Terhubung</h2>
    <?php if (empty($daftarAnak)): ?>
      <p class="text-muted small mb-0">Akun wali murid Anda belum dihubungkan dengan data siswa oleh Admin.</p>
    <?php else: ?>
      <div class="row g-3">
        <?php foreach ($daftarAnak as $anak): ?>
          <div class="col-12 col-md-6">
            <div class="border rounded-3 p-3 bg-light bg-opacity-50 h-100">
              <div class="fw-bold text-tosca-dark"><?= escapeHtml((string) $anak['nama_siswa']); ?></div>
              <div class="text-muted small mb-2">NIS: <?= escapeHtml((string) $anak['nis']); ?></div>
              <span class="badge rounded-pill text-bg-white border text-tosca-primary">
                Kelas: <?= escapeHtml((string) ($anak['nama_kelas'] ?? 'Belum ada kelas')); ?>
              </span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>