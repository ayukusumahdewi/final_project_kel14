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

$dataSiswa   = null;
$jumlahNilai = 0;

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

        $cekNilai = $pdo->query("SHOW TABLES LIKE 'nilai'");
        if ($dataSiswa !== null && $cekNilai && $cekNilai->fetchColumn()) {
            $siswaId = (int) ($dataSiswa['id'] ?? 0);
            if ($siswaId > 0) {
                $stmtN = $pdo->prepare('SELECT COUNT(*) FROM `nilai` WHERE `siswa_id` = :sid');
                $stmtN->execute([':sid' => $siswaId]);
                $jumlahNilai = (int) ($stmtN->fetchColumn() ?: 0);
            }
        }
    }
} catch (Throwable $e) {
    echo '<div class="alert alert-warning rounded-3 small">Info data: ' . $escape($e->getMessage()) . '</div>';
}

$namaSiswaTampil = is_array($dataSiswa)
    ? (string) ($dataSiswa['nama_siswa'] ?? ($dataSiswa['nama'] ?? '-'))
    : 'Belum Terhubung';
$nisSiswaTampil  = is_array($dataSiswa)
    ? (string) ($dataSiswa['nis'] ?? '-')
    : '-';
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div>
        <h1 class="h5 fw-bold mb-0">
          <i class="bi bi-house-door-fill me-2"></i>Beranda Wali Murid
        </h1>
        <small class="text-white-50">Ringkasan informasi akun dan perkembangan akademik siswa</small>
      </div>
      <span class="badge rounded-pill bg-light text-tosca-dark px-3 py-2 fw-semibold">
        <?= $escape($profilWali['hubungan']); ?>
      </span>
    </div>

    <div class="card-body p-4">
      <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
          <div class="p-3 border rounded-3 bg-white h-100 shadow-2xs">
            <div class="text-muted small mb-1">
              <i class="bi bi-person-check me-1 text-tosca-primary"></i> Nama Wali Murid
            </div>
            <div class="fw-bold text-tosca-dark fs-6"><?= $escape($profilWali['nama_wali']); ?></div>
            <div class="small text-muted mt-1">Username: <?= $escape($usernameLogin !== '' ? $usernameLogin : '-'); ?></div>
          </div>
        </div>

        <div class="col-12 col-md-4">
          <div class="p-3 border rounded-3 bg-white h-100 shadow-2xs">
            <div class="text-muted small mb-1">
              <i class="bi bi-people me-1 text-tosca-primary"></i> Siswa Terhubung
            </div>
            <div class="fw-bold text-tosca-dark fs-6"><?= $escape($namaSiswaTampil); ?></div>
            <div class="small text-muted mt-1">NIS: <?= $escape($nisSiswaTampil); ?></div>
          </div>
        </div>

        <div class="col-12 col-md-4">
          <div class="p-3 border rounded-3 bg-white h-100 shadow-2xs">
            <div class="text-muted small mb-1">
              <i class="bi bi-journal-check me-1 text-tosca-primary"></i> Rekap Nilai Tercatat
            </div>
            <div class="fw-bold text-tosca-dark fs-6"><?= $jumlahNilai; ?> Data Nilai</div>
            <div class="small text-muted mt-1">No. HP Wali: <?= $escape($profilWali['no_hp']); ?></div>
          </div>
        </div>
      </div>

      <div class="p-3 border rounded-3 bg-light mb-4">
        <div class="fw-semibold text-tosca-dark small mb-1">Alamat Tercatat</div>
        <div class="small text-muted"><?= $escape($profilWali['alamat']); ?></div>
      </div>

      <div class="d-flex flex-wrap gap-2">
        <a href="index.php?halaman=profil_anak" class="btn btn-tosca fw-semibold px-3 py-2 rounded-3">
          <i class="bi bi-person-lines-fill me-1"></i> Profil &amp; Data Anak
        </a>
        <a href="index.php?halaman=nilai_anak" class="btn btn-outline-tosca fw-semibold px-3 py-2 rounded-3">
          <i class="bi bi-journal-check me-1"></i> Nilai &amp; Predikat
        </a>
        <a href="index.php?halaman=ganti_password" class="btn btn-light border fw-semibold px-3 py-2 rounded-3">
          <i class="bi bi-shield-lock me-1"></i> Ganti Password
        </a>
      </div>
    </div>
  </section>
</div>