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

$ambilKolom = static function (?PDO $dbConn, string $tabel): array {
    if (!($dbConn instanceof PDO) || !preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
        return [];
    }
    try {
        $kolom = [];
        $stmt  = $dbConn->query("SHOW COLUMNS FROM `{$tabel}`");
        if ($stmt) {
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                if (!empty($row['Field'])) {
                    $kolom[] = (string) $row['Field'];
                }
            }
        }
        return $kolom;
    } catch (Throwable $e) {
        return [];
    }
};

$kataKunci      = isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '';
$daftarWali     = [];
$tabelDipakai   = null;
$pesanKendala   = null;

$pdoKoneksi = (isset($pdo) && $pdo instanceof PDO) ? $pdo : null;

if ($pdoKoneksi instanceof PDO) {
    foreach (['wali_murid', 'data_wali_murid', 'orang_tua', 'wali'] as $kandidatTabel) {
        if ($adaTabel($pdoKoneksi, $kandidatTabel)) {
            $tabelDipakai = $kandidatTabel;
            break;
        }
    }

    if ($tabelDipakai !== null) {
        try {
            $kolomWali = $ambilKolom($pdoKoneksi, $tabelDipakai);

            $kolomNama = 'nama_wali';
            foreach (['nama_wali', 'nama_wali_murid', 'nama_lengkap', 'nama'] as $k) {
                if (in_array($k, $kolomWali, true)) {
                    $kolomNama = $k;
                    break;
                }
            }

            $kolomKontak = null;
            foreach (['no_hp', 'telepon', 'no_telepon', 'kontak', 'hp'] as $k) {
                if (in_array($k, $kolomWali, true)) {
                    $kolomKontak = $k;
                    break;
                }
            }

            $kolomAlamat = in_array('alamat', $kolomWali, true) ? 'alamat' : null;
            $kolomId     = in_array('id', $kolomWali, true) ? 'id' : null;

            $sql = "SELECT * FROM `{$tabelDipakai}`";
            $params = [];

            if ($kataKunci !== '') {
                $kondisiCari = ["`{$kolomNama}` LIKE :cari"];
                if ($kolomKontak !== null) {
                    $kondisiCari[] = "`{$kolomKontak}` LIKE :cari";
                }
                $sql .= ' WHERE (' . implode(' OR ', $kondisiCari) . ')';
                $params['cari'] = '%' . $kataKunci . '%';
            }

            if ($kolomId !== null) {
                $sql .= " ORDER BY `{$kolomId}` DESC";
            }

            $stmt = $pdoKoneksi->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            foreach ($rows as $r) {
                $daftarWali[] = [
                    'nama'   => (string) ($r[$kolomNama] ?? ($r['nama_lengkap'] ?? ($r['nama'] ?? '-'))),
                    'kontak' => $kolomKontak !== null ? (string) ($r[$kolomKontak] ?? '-') : '-',
                    'alamat' => $kolomAlamat !== null ? (string) ($r[$kolomAlamat] ?? '-') : '-',
                ];
            }
        } catch (Throwable $e) {
            $pesanKendala = $e->getMessage();
        }
    }
}
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2 ak-reveal">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Data Wali Murid</h1>
    <p class="text-muted small mb-0">Kelola dan pantau informasi wali murid yang terdaftar di sistem.</p>
  </div>
  <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm">
    <i class="bi bi-arrow-left me-1"></i> Kembali ke Beranda
  </a>
</div>

<?php if ($pesanKendala !== null): ?>
  <div class="alert alert-warning rounded-3 ak-reveal" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    Kendala membaca data wali murid: <?= $escape($pesanKendala); ?>
  </div>
<?php endif; ?>

<div class="card akademika-card mb-4 ak-reveal">
  <div class="card-body p-3 p-md-4">
    <form action="index.php" method="GET" class="row g-2 align-items-end">
      <input type="hidden" name="halaman" value="wali_murid">
      <div class="col-12 col-md-9">
        <label for="cariWali" class="form-label small fw-medium mb-1">Cari Nama Wali Murid / Kontak</label>
        <input type="text" id="cariWali" name="cari" class="form-control" value="<?= $escape($kataKunci); ?>" placeholder="Ketik nama wali murid atau nomor kontak...">
      </div>
      <div class="col-12 col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-tosca w-100"><i class="bi bi-search me-1"></i> Cari</button>
        <a href="index.php?halaman=wali_murid" class="btn btn-light border" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
      </div>
    </form>
  </div>
</div>

<div class="card akademika-card ak-reveal">
  <div class="card-body p-4">
    <?php if ($tabelDipakai === null): ?>
      <div class="alert alert-info mb-0 rounded-3" role="alert">
        <i class="bi bi-info-circle-fill me-2"></i>
        Tabel data wali murid belum ditemukan di database. Halaman sudah aktif dan siap digunakan setelah tabel wali murid dibuat.
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th style="width: 55px;">No</th>
              <th>Nama Wali Murid</th>
              <th>Kontak</th>
              <th>Alamat</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($daftarWali === []): ?>
              <tr>
                <td colspan="4" class="text-center text-muted py-4">Belum ada data wali murid yang tercatat.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($daftarWali as $idx => $wali): ?>
                <tr>
                  <td><?= $idx + 1; ?></td>
                  <td class="fw-semibold"><?= $escape($wali['nama']); ?></td>
                  <td><?= $escape($wali['kontak']); ?></td>
                  <td><?= $escape($wali['alamat']); ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>