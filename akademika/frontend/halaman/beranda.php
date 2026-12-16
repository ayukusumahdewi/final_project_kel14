<?php

declare(strict_types=1);

$roleAktif         = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? 'user'))));
$namaLengkap       = (string) ($namaLengkap ?? ($_SESSION['nama_lengkap'] ?? ($_SESSION['username'] ?? 'Pengguna')));
$jumlahMenungguAcc = (int) ($jumlahMenungguAcc ?? 0);

$escape = static function (string $teks): string {
    return function_exists('escapeHtml') ? escapeHtml($teks) : htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
};

$menuBeranda = [
    [
        'judul'     => 'Beranda',
        'deskripsi' => 'Ringkasan sistem informasi dan akses cepat fitur utama.',
        'ikon'      => 'bi-house-door-fill',
        'url'       => 'index.php?halaman=beranda',
        'badge'     => null,
        'utama'     => false,
    ],
];

if ($roleAktif === 'admin') {
    $menuBeranda[] = [
        'judul'     => 'Persetujuan Akun (ACC)',
        'deskripsi' => 'Tinjau, setujui (ACC), atau tolak pendaftaran akun baru.',
        'ikon'      => 'bi-person-check-fill',
        'url'       => 'index.php?halaman=persetujuan_akun',
        'badge'     => $jumlahMenungguAcc > 0 ? $jumlahMenungguAcc . ' Menunggu' : '0 Menunggu',
        'utama'     => true,
    ];
}
?>

<div class="card akademika-card ak-reveal mb-4">
  <div class="card-body p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
      <div>
        <h1 class="h4 fw-bold text-tosca-dark mb-1">Selamat Datang, <?= $escape($namaLengkap); ?></h1>
        <p class="text-muted small mb-0">Sistem Informasi Pengelolaan Nilai Akademik Siswa</p>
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
    <?php endif; ?>
  </div>
</div>

<div class="card akademika-card ak-reveal">
  <div class="card-body p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
      <div>
        <h2 class="h5 fw-bold text-tosca-dark mb-0">Menu Akses Cepat</h2>
        <small class="text-muted">Menu tersedia sesuai peran aktif Anda</small>
      </div>
    </div>

    <div class="row g-3">
      <?php foreach ($menuBeranda as $item): ?>
        <div class="col-12 col-md-6">
          <a href="<?= $escape((string) $item['url']); ?>" class="text-decoration-none d-block h-100">
            <div class="p-3 rounded-3 border bg-white akademika-card-hover h-100 d-flex flex-column justify-content-between">
              <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                <div class="d-inline-flex align-items-center justify-content-center rounded-3 bg-tosca-gradient text-white" style="width: 42px; height: 42px;">
                  <i class="bi <?= $escape((string) $item['ikon']); ?> fs-5"></i>
                </div>
                <?php if ($item['badge'] !== null): ?>
                  <span class="badge rounded-pill text-bg-warning text-dark">
                    <?= $escape((string) $item['badge']); ?>
                  </span>
                <?php endif; ?>
              </div>

              <div>
                <div class="fw-bold text-tosca-dark mb-1"><?= $escape((string) $item['judul']); ?></div>
                <div class="small text-muted"><?= $escape((string) $item['deskripsi']); ?></div>
              </div>

              <div class="small fw-semibold text-tosca-primary mt-3">
                Buka menu <i class="bi bi-arrow-right-short"></i>
              </div>
            </div>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>