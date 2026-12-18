<?php

declare(strict_types=1);

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if ($roleCek !== 'admin') {
    echo '<div class="alert alert-danger rounded-3">Akses ditolak. Halaman ini khusus Admin.</div>';
    return;
}

$escape = static function (string $teks): string {
    return function_exists('escapeHtml') ? escapeHtml($teks) : htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
};

$adaTabel = static function (?PDO $dbConn, string $tabel): bool {
    if (!($dbConn instanceof PDO) || !preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
        return false;
    }
    try {
        $stmt = $dbConn->query("SHOW TABLES LIKE " . $dbConn->quote($tabel));
        return (bool) ($stmt && $stmt->fetchColumn());
    } catch (Throwable $e) {
        return false;
    }
};

$pdoKoneksi    = (isset($pdo) && $pdo instanceof PDO) ? $pdo : null;
$tabelDipakai  = null;
$daftarAturan  = [];
$pesanKendala  = null;

if ($pdoKoneksi instanceof PDO) {
    foreach (['bobot_kkm', 'kkm_predikat', 'pengaturan_nilai', 'bobot_nilai', 'kkm'] as $kandidatTabel) {
        if ($adaTabel($pdoKoneksi, $kandidatTabel)) {
            $tabelDipakai = $kandidatTabel;
            break;
        }
    }

    if ($tabelDipakai !== null) {
        try {
            $stmt = $pdoKoneksi->query("SELECT * FROM `{$tabelDipakai}` ORDER BY id DESC");
            if ($stmt) {
                $daftarAturan = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            }
        } catch (Throwable $e) {
            $pesanKendala = $e->getMessage();
        }
    }
}
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2 ak-reveal">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Bobot, KKM &amp; Predikat</h1>
    <p class="text-muted small mb-0">Aturan pembobotan nilai, batas ketuntasan (KKM), dan predikat akademik.</p>
  </div>
  <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm">
    <i class="bi bi-arrow-left me-1"></i> Kembali ke Beranda
  </a>
</div>

<?php if ($pesanKendala !== null): ?>
  <div class="alert alert-warning rounded-3 ak-reveal" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    Kendala memuat data bobot &amp; KKM: <?= $escape($pesanKendala); ?>
  </div>
<?php endif; ?>

<div class="card akademika-card ak-reveal">
  <div class="card-body p-4">
    <?php if ($tabelDipakai === null): ?>
      <div class="alert alert-info mb-0 rounded-3" role="alert">
        <i class="bi bi-info-circle-fill me-2"></i>
        Tabel pengaturan bobot, KKM, atau predikat belum ditemukan di database. Halaman sudah aktif dan siap digunakan setelah tabelnya dibuat.
      </div>
    <?php elseif ($daftarAturan === []): ?>
      <div class="text-center py-4 text-muted">
        <i class="bi bi-sliders fs-2 d-block mb-2"></i>
        Belum ada data bobot, KKM, atau predikat yang tersimpan.
      </div>
    <?php else: ?>
      <?php $kolomKeys = array_keys($daftarAturan[0]); ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th style="width: 55px;">No</th>
              <?php foreach ($kolomKeys as $col): ?>
                <th><?= $escape(ucwords(str_replace('_', ' ', (string) $col))); ?></th>
              <?php endforeach; ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($daftarAturan as $idx => $baris): ?>
              <tr>
                <td><?= $idx + 1; ?></td>
                <?php foreach ($kolomKeys as $col): ?>
                  <td><?= $escape((string) ($baris[$col] ?? '-')); ?></td>
                <?php endforeach; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>