<?php

declare(strict_types=1);

PerantaraPeran::wajibRole(['kepala_sekolah'], 'index.php');
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Dashboard Pemantauan Kepala Sekolah</h1>
    <p class="text-muted small mb-0">Ringkasan aktivitas akademik guru, kelas, dan riwayat log sistem (mode baca saja).</p>
  </div>
  <span class="badge rounded-pill text-bg-light border text-tosca-dark px-3 py-2">
    <i class="bi bi-eye me-1"></i> Read-Only
  </span>
</div>

<div class="row g-3 mb-4">
  <div class="col-12 col-sm-6 col-lg-3">
    <div class="card akademika-card akademika-card-hover h-100">
      <div class="card-body p-4">
        <div class="text-muted small mb-1">Jumlah Siswa</div>
        <div class="h3 fw-bold text-tosca-dark mb-0"><?= (int) ($ringkasanSekolah['total_siswa'] ?? 0); ?></div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-lg-3">
    <div class="card akademika-card akademika-card-hover h-100">
      <div class="card-body p-4">
        <div class="text-muted small mb-1">Jumlah Guru</div>
        <div class="h3 fw-bold text-tosca-dark mb-0"><?= (int) ($ringkasanSekolah['total_guru'] ?? 0); ?></div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-lg-3">
    <div class="card akademika-card akademika-card-hover h-100">
      <div class="card-body p-4">
        <div class="text-muted small mb-1">Jumlah Kelas</div>
        <div class="h3 fw-bold text-tosca-dark mb-0"><?= (int) ($ringkasanSekolah['total_kelas'] ?? 0); ?></div>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-lg-3">
    <div class="card akademika-card akademika-card-hover h-100">
      <div class="card-body p-4">
        <div class="text-muted small mb-1">Total Nilai Tercatat</div>
        <div class="h3 fw-bold text-tosca-dark mb-0"><?= (int) ($ringkasanSekolah['total_nilai'] ?? 0); ?></div>
      </div>
    </div>
  </div>
</div>

<div class="card akademika-card">
  <div class="card-body p-4">
    <h2 class="h6 fw-bold text-tosca-dark mb-3">Aktivitas Terbaru Pengguna</h2>
    <?php if (empty($logTerbaru)): ?>
      <p class="text-muted small mb-0">Belum ada aktivitas tercatat.</p>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Waktu</th>
              <th>Pengguna</th>
              <th>Role</th>
              <th>Aktivitas</th>
              <th>Deskripsi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($logTerbaru as $log): ?>
              <tr>
                <td class="text-nowrap small"><?= escapeHtml((string) $log['waktu_aktivitas']); ?></td>
                <td class="fw-medium"><?= escapeHtml((string) $log['nama_pengguna']); ?></td>
                <td><span class="badge text-bg-light border"><?= escapeHtml((string) $log['role_aktif']); ?></span></td>
                <td><span class="fw-semibold text-tosca-primary"><?= escapeHtml((string) $log['jenis_aktivitas']); ?></span></td>
                <td class="small"><?= escapeHtml((string) $log['deskripsi']); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>