<?php

declare(strict_types=1);

$roleAktif         = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? 'user'))));
$namaLengkap       = (string) ($namaLengkap ?? ($_SESSION['nama_lengkap'] ?? ($_SESSION['username'] ?? 'Pengguna')));
$jumlahMenungguAcc = (int) ($jumlahMenungguAcc ?? 0);

$escape = static function (string $teks): string {
    return function_exists('escapeHtml') ? escapeHtml($teks) : htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
};
?>

<div class="card akademika-card akademika-card-hover ak-reveal">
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