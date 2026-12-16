<?php

declare(strict_types=1);

PerantaraPeran::wajibRole(['admin'], 'index.php');

$pengaturanModel = new PengaturanNilai($pdo);
$cfg = $pengaturanModel->ambilPengaturanAktif();
?>
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Pengaturan Bobot, KKM &amp; Predikat</h1>
    <p class="text-muted small mb-0">Atur komposisi penilaian, batas ketuntasan (KKM), dan rentang predikat nilai akhir.</p>
  </div>
  <span class="badge rounded-pill text-bg-light border text-tosca-primary px-3 py-2">Konfigurasi Nilai</span>
</div>

<form action="backend/pengolahan/pengendali/admin/PengaturanNilaiController.php" method="POST">
  <?= inputTokenKeamanan(); ?>

  <div class="row g-4">
    <div class="col-12 col-lg-6">
      <div class="card akademika-card h-100">
        <div class="card-body p-4">
          <h2 class="h6 fw-bold text-tosca-dark mb-3">Bobot Komponen Nilai &amp; KKM</h2>
          <p class="text-muted small mb-3">Total bobot Tugas + UTS + UAS harus bernilai tepat <strong>100%</strong>.</p>

          <div class="mb-3">
            <label for="bobot_tugas" class="form-label fw-medium">Bobot Nilai Tugas (%)</label>
            <input type="number" step="0.01" min="0" max="100" id="bobot_tugas" name="bobot_tugas" class="form-control" value="<?= escapeHtml((string) $cfg['bobot_tugas']); ?>" required>
          </div>

          <div class="mb-3">
            <label for="bobot_uts" class="form-label fw-medium">Bobot Nilai UTS (%)</label>
            <input type="number" step="0.01" min="0" max="100" id="bobot_uts" name="bobot_uts" class="form-control" value="<?= escapeHtml((string) $cfg['bobot_uts']); ?>" required>
          </div>

          <div class="mb-3">
            <label for="bobot_uas" class="form-label fw-medium">Bobot Nilai UAS (%)</label>
            <input type="number" step="0.01" min="0" max="100" id="bobot_uas" name="bobot_uas" class="form-control" value="<?= escapeHtml((string) $cfg['bobot_uas']); ?>" required>
          </div>

          <div class="mb-0">
            <label for="kkm_default" class="form-label fw-medium">Batas KKM Default</label>
            <input type="number" step="0.01" min="0" max="100" id="kkm_default" name="kkm_default" class="form-control" value="<?= escapeHtml((string) $cfg['kkm_default']); ?>" required>
          </div>
        </div>
      </div>
    </div>

    <div class="col-12 col-lg-6">
      <div class="card akademika-card h-100">
        <div class="card-body p-4">
          <h2 class="h6 fw-bold text-tosca-dark mb-3">Batas Minimum Predikat</h2>
          <p class="text-muted small mb-3">Nilai di bawah batas minimum Predikat D otomatis mendapatkan predikat <strong>E</strong>.</p>

          <div class="mb-3">
            <label for="min_predikat_a" class="form-label fw-medium">Minimum Predikat A</label>
            <input type="number" step="0.01" min="0" max="100" id="min_predikat_a" name="min_predikat_a" class="form-control" value="<?= escapeHtml((string) $cfg['min_predikat_a']); ?>" required>
          </div>

          <div class="mb-3">
            <label for="min_predikat_b" class="form-label fw-medium">Minimum Predikat B</label>
            <input type="number" step="0.01" min="0" max="100" id="min_predikat_b" name="min_predikat_b" class="form-control" value="<?= escapeHtml((string) $cfg['min_predikat_b']); ?>" required>
          </div>

          <div class="mb-3">
            <label for="min_predikat_c" class="form-label fw-medium">Minimum Predikat C</label>
            <input type="number" step="0.01" min="0" max="100" id="min_predikat_c" name="min_predikat_c" class="form-control" value="<?= escapeHtml((string) $cfg['min_predikat_c']); ?>" required>
          </div>

          <div class="mb-0">
            <label for="min_predikat_d" class="form-label fw-medium">Minimum Predikat D</label>
            <input type="number" step="0.01" min="0" max="100" id="min_predikat_d" name="min_predikat_d" class="form-control" value="<?= escapeHtml((string) $cfg['min_predikat_d']); ?>" required>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="mt-4 d-flex justify-content-end">
    <button type="submit" class="btn btn-tosca px-4 py-2 fw-semibold">
      <i class="bi bi-check2-circle me-1"></i> Simpan Pengaturan
    </button>
  </div>
</form>