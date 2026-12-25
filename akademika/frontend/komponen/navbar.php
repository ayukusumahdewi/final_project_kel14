<?php

declare(strict_types=1);

$labelRoleMap = [
    'admin'          => 'Admin',
    'guru'           => 'Guru',
    'kepala_sekolah' => 'Kepala Sekolah',
    'wali_murid'     => 'Wali Murid',
];

$labelRoleAktif = $labelRoleMap[$roleAktif] ?? strtoupper(str_replace('_', ' ', $roleAktif));
?>
<div class="flex-grow-1 d-flex flex-column min-w-0">
  <nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top px-3 px-lg-4 py-2 shadow-sm">
    <div class="container-fluid px-0">
      <div class="d-flex align-items-center gap-2">
        <button
          id="btnToggleSidebar"
          class="btn btn-outline-tosca"
          type="button"
          aria-controls="sidebarUtama"
          aria-label="Buka atau Tutup Menu"
        >
          <i class="bi bi-list fs-5"></i>
        </button>
        <span class="fw-bold text-tosca-dark d-lg-none">AKADEMIKA</span>
      </div>

      <div class="d-flex align-items-center gap-2 gap-md-3 ms-auto">
        <span class="badge rounded-pill bg-tosca-gradient px-3 py-2">
          <i class="bi bi-shield-check me-1"></i> Role: <?= escapeHtml($labelRoleAktif); ?>
        </span>

        <?php if (count($daftarRole) > 1): ?>
          <form action="backend/pengolahan/autentikasi/ganti_peran.php" method="POST" class="d-flex align-items-center m-0">
            <?= inputTokenKeamanan(); ?>
            <select name="role_tujuan" class="form-select form-select-sm" aria-label="Ganti Peran Aktif" onchange="this.form.submit()">
              <?php foreach ($daftarRole as $peran): ?>
                <?php $peranStr = (string) $peran; ?>
                <option value="<?= escapeHtml($peranStr); ?>" <?= $peranStr === $roleAktif ? 'selected' : ''; ?>>
                  Ganti: <?= escapeHtml($labelRoleMap[$peranStr] ?? $peranStr); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </form>
        <?php endif; ?>

        <div class="dropdown">
          <button class="btn btn-light border dropdown-toggle d-flex align-items-center gap-2 rounded-pill px-3" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="bi bi-person-circle text-tosca-primary fs-5"></i>
            <span class="d-none d-sm-inline fw-medium text-truncate" style="max-width: 140px;">
              <?= escapeHtml($namaPengguna); ?>
            </span>
          </button>
          <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 mt-2">
            <li class="px-3 py-2 border-bottom">
              <div class="fw-semibold small text-tosca-dark"><?= escapeHtml($namaPengguna); ?></div>
              <div class="text-muted" style="font-size: 0.75rem;">Aktif: <?= escapeHtml($labelRoleAktif); ?></div>
            </li>
            <li>
              <a class="dropdown-item py-2 text-danger" href="backend/pengolahan/autentikasi/logout.php">
                <i class="bi bi-box-arrow-right me-2"></i> Logout
              </a>
            </li>
          </ul>
        </div>
      </div>
    </div>
  </nav>

  <main class="flex-grow-1 p-3 p-lg-4">