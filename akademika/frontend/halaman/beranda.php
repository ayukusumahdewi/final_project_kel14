<?php

declare(strict_types=1);

$roleAktif         = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? 'user'))));
$namaLengkap       = (string) ($namaLengkap ?? ($_SESSION['nama_lengkap'] ?? ($_SESSION['username'] ?? 'Pengguna')));
$jumlahMenungguAcc = (int) ($jumlahMenungguAcc ?? 0);
$daftarMenu        = is_array($daftarMenuDashboard ?? null) ? $daftarMenuDashboard : [];

$escape = static function (string $teks): string {
    return function_exists('escapeHtml') ? escapeHtml($teks) : htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
};
?>

<div class="card akademika-card akademika-card-hover ak-reveal mb-4">
  <div class="card-body p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div>
        <h1 class="h4 fw-bold text-tosca-dark mb-1">Selamat Datang, <?= $escape($namaLengkap); ?></h1>
        <p class="text-muted small mb-0">
          <?= $roleAktif === 'admin' ? 'Menu Pengelolaan Admin — AKADEMIKA' : 'Sistem Informasi Pengelolaan Nilai Akademik Siswa'; ?>
        </p>
      </div>
      <span class="badge rounded-pill text-bg-light border text-tosca-primary px-3 py-2">
        Peran Aktif: <?= $escape($roleAktif); ?>
      </span>
    </div>

    <?php if ($roleAktif === 'admin'): ?>
      <div class="p-3 rounded-3 bg-light border d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <div class="fw-semibold text-tosca-dark">Antrean Persetujuan Akun (ACC)</div>
          <div class="small text-muted">
            Terdapat <strong><?= $jumlahMenungguAcc; ?></strong> akun pendaftar baru berstatus menunggu.
          </div>
        </div>
        <a href="index.php?halaman=persetujuan_akun" class="btn btn-tosca btn-sm px-3 py-2 fw-semibold">
          <i class="bi bi-person-check me-1"></i>Buka Halaman ACC
        </a>
      </div>
    <?php else: ?>
      <p class="text-muted mb-0">
        Akun Anda telah aktif dan siap digunakan sesuai peran <strong><?= $escape($roleAktif); ?></strong>.
      </p>
    <?php endif; ?>
  </div>
</div>

<?php if ($daftarMenu !== []): ?>
  <div class="card akademika-card ak-reveal">
    <div class="card-body p-4">
      <div class="mb-3 pb-2 border-bottom">
        <h2 class="h5 fw-bold text-tosca-dark mb-0">Menu Pengelolaan</h2>
        <small class="text-muted">Akses fitur pengelolaan sesuai peran aktif Anda</small>
      </div>

      <div class="row g-3">
        <?php foreach ($daftarMenu as $menu): ?>
          <div class="col-12 col-md-6">
            <a href="<?= $escape((string) $menu['url']); ?>" class="text-decoration-none d-block h-100">
              <div class="p-3 rounded-3 border bg-white akademika-card-hover h-100 d-flex flex-column justify-content-between">
                <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                  <div class="d-inline-flex align-items-center justify-content-center rounded-3 bg-tosca-gradient text-white" style="width: 40px; height: 40px;">
                    <i class="bi <?= $escape((string) $menu['ikon']); ?>"></i>
                  </div>
                  <?php if ($menu['badge'] !== null): ?>
                    <span class="badge rounded-pill text-bg-warning text-dark">
                      <?= $escape((string) $menu['badge']); ?> Menunggu
                    </span>
                  <?php endif; ?>
                </div>

                <div>
                  <div class="fw-bold text-tosca-dark mb-1"><?= $escape((string) $menu['label']); ?></div>
                  <div class="small text-muted"><?= $escape((string) $menu['deskripsi']); ?></div>
                </div>
              </div>
            </a>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
<?php endif; ?>