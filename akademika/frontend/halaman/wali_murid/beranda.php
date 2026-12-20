<?php

declare(strict_types=1);

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if ($roleCek !== 'wali_murid') {
    echo '<div class="alert alert-danger rounded-3">Akses ditolak. Halaman ini khusus Wali Murid.</div>';
    return;
}

if (!isset($pdo) || !($pdo instanceof PDO)) {
    echo '<div class="alert alert-danger rounded-3">Koneksi database tidak tersedia.</div>';
    return;
}

$escape = static function (?string $teks): string {
    return function_exists('escapeHtml')
        ? escapeHtml($teks)
        : htmlspecialchars((string) $teks, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$userIdLogin   = (int) ($_SESSION['user_id'] ?? 0);
$usernameLogin = trim((string) ($_SESSION['username'] ?? ''));

$profilWali = [
    'nama_wali' => (string) ($namaLengkap ?? ($usernameLogin !== '' ? $usernameLogin : 'Wali Murid')),
    'hubungan'  => 'Wali',
    'no_hp'     => '-',
    'alamat'    => '-',
];

$dataSiswa = null;

try {
    $cekWm = $pdo->query("SHOW TABLES LIKE 'wali_murid'");
    if ($cekWm && $cekWm->fetchColumn() && $userIdLogin > 0) {
        $stmtWm = $pdo->prepare('SELECT * FROM `wali_murid` WHERE `user_id` = :uid LIMIT 1');
        $stmtWm->execute([':uid' => $userIdLogin]);
        $rowWm = $stmtWm->fetch(PDO::FETCH_ASSOC);
        if (is_array($rowWm)) {
            $profilWali['nama_wali'] = trim((string) ($rowWm['nama_wali'] ?? $profilWali['nama_wali'])) ?: $profilWali['nama_wali'];
            $profilWali['hubungan']  = trim((string) ($rowWm['hubungan'] ?? 'Wali')) ?: 'Wali';
            $profilWali['no_hp']     = trim((string) ($rowWm['no_hp'] ?? '')) ?: '-';
            $profilWali['alamat']    = trim((string) ($rowWm['alamat'] ?? '')) ?: '-';
        }
    }

    $cekSiswa = $pdo->query("SHOW TABLES LIKE 'siswa'");
    if ($cekSiswa && $cekSiswa->fetchColumn()) {
        $kolomSiswa = [];
        foreach ($pdo->query('SHOW COLUMNS FROM `siswa`')->fetchAll(PDO::FETCH_ASSOC) as $col) {
            if (!empty($col['Field'])) {
                $kolomSiswa[] = (string) $col['Field'];
            }
        }

        if (in_array('wali_murid_id', $kolomSiswa, true) && $userIdLogin > 0) {
            $stmtWmId = $pdo->prepare('SELECT `id` FROM `wali_murid` WHERE `user_id` = :uid LIMIT 1');
            $stmtWmId->execute([':uid' => $userIdLogin]);
            $wmId = (int) ($stmtWmId->fetchColumn() ?: 0);
            if ($wmId > 0) {
                $stmtS = $pdo->prepare('SELECT * FROM `siswa` WHERE `wali_murid_id` = :wid LIMIT 1');
                $stmtS->execute([':wid' => $wmId]);
                $dataSiswa = $stmtS->fetch(PDO::FETCH_ASSOC) ?: null;
            }
        }

        if ($dataSiswa === null && in_array('nis', $kolomSiswa, true) && $usernameLogin !== '') {
            $stmtS = $pdo->prepare('SELECT * FROM `siswa` WHERE `nis` = :nis LIMIT 1');
            $stmtS->execute([':nis' => $usernameLogin]);
            $dataSiswa = $stmtS->fetch(PDO::FETCH_ASSOC) ?: null;
        }
    }
} catch (Throwable $e) {
    echo '<div class="alert alert-warning rounded-3 small">Info data: ' . $escape($e->getMessage()) . '</div>';
}
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4">
      <h1 class="h5 fw-bold mb-0">
        <i class="bi bi-house-heart-fill me-2"></i>Beranda Wali Murid
      </h1>
      <small class="text-white-50">Selamat datang, <?= $escape($profilWali['nama_wali']); ?></small>
    </div>

    <div class="card-body p-4">
      <div class="row g-3">
        <div class="col-md-6">
          <div class="p-3 border rounded-3 bg-light h-100">
            <div class="text-muted small mb-1">Profil Wali Murid</div>
            <div class="fw-bold text-tosca-dark fs-6"><?= $escape($profilWali['nama_wali']); ?></div>
            <div class="small text-muted mt-1">Hubungan: <?= $escape($profilWali['hubungan']); ?></div>
            <div class="small text-muted">No. HP: <?= $escape($profilWali['no_hp']); ?></div>
            <div class="small text-muted">Alamat: <?= $escape($profilWali['alamat']); ?></div>
          </div>
        </div>

        <div class="col-md-6">
          <div class="p-3 border rounded-3 bg-light h-100">
            <div class="text-muted small mb-1">Data Siswa Terhubung</div>
            <?php if (is_array($dataSiswa)): ?>
              <div class="fw-bold text-tosca-dark fs-6">
                <?= $escape((string) ($dataSiswa['nama_siswa'] ?? ($dataSiswa['nama'] ?? 'Siswa'))); ?>
              </div>
              <div class="small text-muted mt-1">
                NIS: <?= $escape((string) ($dataSiswa['nis'] ?? '-')); ?>
              </div>
            <?php else: ?>
              <div class="text-muted small mt-1">
                Belum ada data siswa yang terhubung dengan akun ini.
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="d-flex flex-wrap gap-2 mt-4">
        <a href="index.php?halaman=profil_anak" class="btn btn-tosca btn-sm fw-semibold">
          <i class="bi bi-person-lines-fill me-1"></i> Lihat Profil &amp; Data Anak
        </a>
        <a href="index.php?halaman=nilai_anak" class="btn btn-outline-tosca btn-sm fw-semibold">
          <i class="bi bi-journal-check me-1"></i> Cek Nilai &amp; Predikat
        </a>
        <a href="index.php?halaman=ganti_password" class="btn btn-light border btn-sm fw-semibold">
          <i class="bi bi-shield-lock me-1"></i> Ganti Password
        </a>
      </div>
    </div>
  </section>
</div>