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
$daftarNilai   = [];

if (isset($pdo) && $pdo instanceof PDO && $usernameLogin !== '') {
    try {
        $cekNilai = $pdo->query("SHOW TABLES LIKE 'nilai'");
        $cekSiswa = $pdo->query("SHOW TABLES LIKE 'siswa'");
        if ($cekNilai && $cekNilai->fetchColumn() && $cekSiswa && $cekSiswa->fetchColumn()) {
            $stmtS = $pdo->prepare('SELECT `id` FROM `siswa` WHERE `nis` = :nis LIMIT 1');
            $stmtS->execute([':nis' => $usernameLogin]);
            $siswaId = (int) ($stmtS->fetchColumn() ?: 0);

            if ($siswaId > 0) {
                $stmtN = $pdo->prepare('SELECT * FROM `nilai` WHERE `siswa_id` = :sid ORDER BY `id` DESC');
                $stmtN->execute([':sid' => $siswaId]);
                $daftarNilai = $stmtN->fetchAll(PDO::FETCH_ASSOC) ?: [];
            }
        }
    } catch (Throwable $e) {
        echo '<div class="alert alert-warning rounded-3 small">' . $escape($e->getMessage()) . '</div>';
    }
}
?>

<div class="card akademika-card border-0 shadow-sm rounded-4 ak-reveal">
  <div class="card-header bg-tosca-gradient text-white py-3 px-4 rounded-top-4 d-flex justify-content-between align-items-center">
    <h1 class="h5 fw-bold mb-0"><i class="bi bi-journal-check me-2"></i>Nilai &amp; Predikat Anak</h1>
    <a href="index.php?halaman=beranda" class="btn btn-light btn-sm fw-semibold text-tosca-dark">Kembali</a>
  </div>
  <div class="card-body p-4">
    <?php if ($daftarNilai === []): ?>
      <div class="alert alert-info mb-0 rounded-3">
        Belum ada data nilai yang tercatat untuk akun <strong><?= $escape($usernameLogin); ?></strong>.
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>#</th>
              <th>Mata Pelajaran ID</th>
              <th>Tugas</th>
              <th>UTS</th>
              <th>UAS</th>
              <th>Nilai Akhir</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($daftarNilai as $idx => $n): ?>
              <tr>
                <td><?= $idx + 1; ?></td>
                <td><?= $escape((string) ($n['mata_pelajaran_id'] ?? '-')); ?></td>
                <td><?= $escape((string) ($n['nilai_tugas'] ?? ($n['tugas'] ?? '-'))); ?></td>
                <td><?= $escape((string) ($n['nilai_uts'] ?? ($n['uts'] ?? '-'))); ?></td>
                <td><?= $escape((string) ($n['nilai_uas'] ?? ($n['uas'] ?? '-'))); ?></td>
                <td class="fw-semibold"><?= $escape((string) ($n['nilai_akhir'] ?? '-')); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>