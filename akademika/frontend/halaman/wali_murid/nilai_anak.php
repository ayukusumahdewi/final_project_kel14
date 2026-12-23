<?php

declare(strict_types=1);

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if (!in_array($roleCek, ['wali_murid', 'admin'], true)) {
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

$adaTabel = static function (PDO $dbConn, string $tabel): bool {
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
        return false;
    }
    try {
        $stmt = $dbConn->query('SHOW TABLES LIKE ' . $dbConn->quote($tabel));
        return (bool) ($stmt && $stmt->fetchColumn());
    } catch (Throwable) {
        return false;
    }
};

$ambilKolom = static function (PDO $dbConn, string $tabel): array {
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
        return [];
    }
    $kolom = [];
    try {
        $stmt = $dbConn->query("SHOW COLUMNS FROM `{$tabel}`");
        if ($stmt) {
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                if (!empty($row['Field'])) {
                    $kolom[] = (string) $row['Field'];
                }
            }
        }
    } catch (Throwable) {
        return [];
    }
    return $kolom;
};

$userIdLogin   = (int) ($_SESSION['user_id'] ?? ($_SESSION['id_user'] ?? 0));
$usernameLogin = trim((string) ($_SESSION['username'] ?? ''));

$daftarAnak = [];
if ($adaTabel($pdo, 'siswa')) {
    try {
        $kolSw = $ambilKolom($pdo, 'siswa');
        if (in_array('wali_murid_id', $kolSw, true) && $adaTabel($pdo, 'wali_murid')) {
            $kolWm = $ambilKolom($pdo, 'wali_murid');
            if (in_array('user_id', $kolWm, true) && $userIdLogin > 0) {
                $stmtWm = $pdo->prepare('SELECT `id` FROM `wali_murid` WHERE `user_id` = :uid');
                $stmtWm->execute([':uid' => $userIdLogin]);
                $wmIds = $stmtWm->fetchAll(PDO::FETCH_COLUMN) ?: [];

                if ($wmIds !== []) {
                    $placeholders = implode(',', array_fill(0, count($wmIds), '?'));
                    $stmtAnak = $pdo->prepare("SELECT * FROM `siswa` WHERE `wali_murid_id` IN ({$placeholders}) ORDER BY `id` ASC");
                    $stmtAnak->execute($wmIds);
                    $daftarAnak = $stmtAnak->fetchAll(PDO::FETCH_ASSOC) ?: [];
                }
            }
        }

        if ($daftarAnak === [] && $usernameLogin !== '' && in_array('nis', $kolSw, true)) {
            $stmtAnakNis = $pdo->prepare('SELECT * FROM `siswa` WHERE `nis` = :nis ORDER BY `id` ASC');
            $stmtAnakNis->execute([':nis' => $usernameLogin]);
            $daftarAnak = $stmtAnakNis->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
    } catch (Throwable) {
        $daftarAnak = [];
    }
}

$anakDipilih = $daftarAnak[0] ?? null;
$daftarNilaiAnak = [];

if ($anakDipilih !== null && $adaTabel($pdo, 'nilai')) {
    try {
        $kolN = $ambilKolom($pdo, 'nilai');
        $kolSwN = in_array('siswa_id', $kolN, true) ? 'siswa_id' : (in_array('id_siswa', $kolN, true) ? 'id_siswa' : null);
        $kolAngN = in_array('nilai_akhir', $kolN, true)
            ? 'nilai_akhir'
            : (in_array('nilai', $kolN, true) ? 'nilai' : (in_array('skor', $kolN, true) ? 'skor' : null));

        if ($kolSwN !== null) {
            $sqlN = "SELECT * FROM `nilai` WHERE `{$kolSwN}` = :sid ORDER BY `id` ASC";
            $stmtN = $pdo->prepare($sqlN);
            $stmtN->execute([':sid' => (int) ($anakDipilih['id'] ?? 0)]);
            $daftarNilaiAnak = $stmtN->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
    } catch (Throwable) {
        $daftarNilaiAnak = [];
    }
}
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div>
        <h1 class="h5 fw-bold mb-0"><i class="bi bi-journal-check me-2"></i>Nilai &amp; Rapor Anak</h1>
        <small class="text-white-50">Akses informasi akademik anak (hanya lihat, tanpa pengubahan data)</small>
      </div>
      <a href="index.php?halaman=beranda" class="btn btn-light btn-sm fw-semibold text-tosca-dark rounded-3">
        &larr; Kembali ke Beranda
      </a>
    </div>

    <div class="card-body p-4">
      <?php if ($anakDipilih === null): ?>
        <div class="alert alert-info mb-0 rounded-3">
          Data anak yang terhubung dengan akun wali murid ini belum ditemukan.
        </div>
      <?php else: ?>
        <div class="mb-3">
          <div class="fw-bold text-tosca-dark fs-6">
            <?= $escape((string) ($anakDipilih['nama_siswa'] ?? 'Siswa')); ?>
          </div>
          <small class="text-muted">
            NIS: <?= $escape((string) ($anakDipilih['nis'] ?? '-')); ?>
          </small>
        </div>

        <?php if ($daftarNilaiAnak === []): ?>
          <div class="alert alert-info mb-0 rounded-3">
            Belum ada nilai rapor yang tercatat untuk anak ini.
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th style="width: 60px;">No</th>
                  <?php foreach (array_keys($daftarNilaiAnak[0]) as $kolN): ?>
                    <th><?= $escape((string) $kolN); ?></th>
                  <?php endforeach; ?>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($daftarNilaiAnak as $i => $rowN): ?>
                  <tr>
                    <td><?= $i + 1; ?></td>
                    <?php foreach ($rowN as $valN): ?>
                      <td><?= $escape((string) ($valN ?? '-')); ?></td>
                    <?php endforeach; ?>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </section>
</div>