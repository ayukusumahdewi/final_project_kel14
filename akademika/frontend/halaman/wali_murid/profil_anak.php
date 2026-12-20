<?php

declare(strict_types=1);

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if ($roleCek !== 'wali_murid') {
    echo '<div class="alert alert-danger rounded-3">Akses ditolak. Halaman ini khusus Wali Murid.</div>';
    return;
}

$escape = static function (?string $teks): string {
    return function_exists('escapeHtml')
        ? escapeHtml($teks)
        : htmlspecialchars((string) $teks, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$usernameLogin = trim((string) ($_SESSION['username'] ?? ''));
$siswaRow      = null;

if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $cekSiswa = $pdo->query("SHOW TABLES LIKE 'siswa'");
        if ($cekSiswa && $cekSiswa->fetchColumn()) {
            if ($usernameLogin !== '') {
                $stmt = $pdo->prepare('SELECT * FROM `siswa` WHERE `nis` = :nis LIMIT 1');
                $stmt->execute([':nis' => $usernameLogin]);
                $siswaRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
            }
        }
    } catch (Throwable $e) {
        echo '<div class="alert alert-warning rounded-3 small">' . $escape($e->getMessage()) . '</div>';
    }
}
?>

<div class="card akademika-card border-0 shadow-sm rounded-4 ak-reveal">
  <div class="card-header bg-tosca-gradient text-white py-3 px-4 rounded-top-4 d-flex justify-content-between align-items-center">
    <h1 class="h5 fw-bold mb-0"><i class="bi bi-person-lines-fill me-2"></i>Profil &amp; Data Anak</h1>
    <a href="index.php?halaman=beranda" class="btn btn-light btn-sm fw-semibold text-tosca-dark">Kembali</a>
  </div>
  <div class="card-body p-4">
    <?php if (!is_array($siswaRow)): ?>
      <div class="alert alert-info mb-0 rounded-3">
        Data profil anak belum ditemukan untuk akun <strong><?= $escape($usernameLogin !== '' ? $usernameLogin : '-'); ?></strong>.
      </div>
    <?php else: ?>
      <dl class="row mb-0">
        <dt class="col-sm-3">NIS</dt>
        <dd class="col-sm-9"><?= $escape((string) ($siswaRow['nis'] ?? '-')); ?></dd>
        <dt class="col-sm-3">Nama Siswa</dt>
        <dd class="col-sm-9 fw-semibold"><?= $escape((string) ($siswaRow['nama_siswa'] ?? ($siswaRow['nama'] ?? '-'))); ?></dd>
        <dt class="col-sm-3">Jenis Kelamin</dt>
        <dd class="col-sm-9"><?= $escape((string) ($siswaRow['jenis_kelamin'] ?? '-')); ?></dd>
        <dt class="col-sm-3">Alamat</dt>
        <dd class="col-sm-9"><?= $escape((string) ($siswaRow['alamat'] ?? '-')); ?></dd>
      </dl>
    <?php endif; ?>
  </div>
</div>