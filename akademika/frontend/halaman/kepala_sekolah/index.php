<?php

declare(strict_types=1);

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if (!in_array($roleCek, ['kepala_sekolah', 'admin'], true)) {
    echo '<div class="alert alert-danger rounded-3">Akses ditolak. Halaman ini khusus Kepala Sekolah.</div>';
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

$hitungBaris = static function (PDO $dbConn, string $tabel) use ($adaTabel): int {
    if (!$adaTabel($dbConn, $tabel)) {
        return 0;
    }
    try {
        $stmt = $dbConn->query("SELECT COUNT(*) FROM `{$tabel}`");
        return $stmt ? (int) $stmt->fetchColumn() : 0;
    } catch (Throwable) {
        return 0;
    }
};

$subHalaman = isset($_GET['halaman']) && is_string($_GET['halaman']) ? trim($_GET['halaman']) : 'data_guru';
if (!in_array($subHalaman, ['data_guru', 'data_kelas', 'rekap_nilai'], true)) {
    $subHalaman = 'data_guru';
}

$totalGuru  = $hitungBaris($pdo, 'guru');
$totalKelas = $hitungBaris($pdo, 'kelas');
$totalSiswa = $hitungBaris($pdo, 'siswa');
$totalMapel = $hitungBaris($pdo, 'mata_pelajaran');

$daftarGuru = [];
if ($adaTabel($pdo, 'guru')) {
    try {
        $kolGuru  = $ambilKolom($pdo, 'guru');
        $kolNip   = in_array('nip', $kolGuru, true) ? '`nip`' : "'-'";
        $kolNama  = in_array('nama_guru', $kolGuru, true) ? '`nama_guru`' : "CONCAT('Guru #', `id`)";
        $kolMapel = in_array('mata_pelajaran', $kolGuru, true) ? '`mata_pelajaran`' : "'-'";
        $stmtG    = $pdo->query("SELECT `id`, {$kolNip} AS `nip`, {$kolNama} AS `nama_guru`, {$kolMapel} AS `mata_pelajaran` FROM `guru` ORDER BY `id` ASC");
        $daftarGuru = $stmtG ? ($stmtG->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
    } catch (Throwable) {
        $daftarGuru = [];
    }
}

$daftarKelas = [];
if ($adaTabel($pdo, 'kelas')) {
    try {
        $kolKelas = $ambilKolom($pdo, 'kelas');
        $kolNamaK = in_array('nama_kelas', $kolKelas, true) ? '`nama_kelas`' : "CONCAT('Kelas #', `id`)";
        $kolKodeK = in_array('kode_kelas', $kolKelas, true) ? '`kode_kelas`' : "'-'";
        $kolWk    = in_array('wali_kelas', $kolKelas, true) ? '`wali_kelas`' : "'-'";
        $stmtK    = $pdo->query("SELECT `id`, {$kolKodeK} AS `kode_kelas`, {$kolNamaK} AS `nama_kelas`, {$kolWk} AS `wali_kelas` FROM `kelas` ORDER BY `id` ASC");
        $daftarKelas = $stmtK ? ($stmtK->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
    } catch (Throwable) {
        $daftarKelas = [];
    }
}

$tabelNilaiAda = $adaTabel($pdo, 'nilai');
$daftarNilai   = [];
if ($tabelNilaiAda) {
    try {
        $stmtN = $pdo->query('SELECT * FROM `nilai` ORDER BY `id` DESC LIMIT 50');
        $daftarNilai = $stmtN ? ($stmtN->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
    } catch (Throwable) {
        $daftarNilai = [];
    }
}
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div>
      <h1 class="h3 fw-bold text-tosca-dark mb-1">Monitoring Kepala Sekolah</h1>
      <p class="text-muted small mb-0">Ringkasan data guru, kelas, siswa, dan rekap akademik sekolah.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <a href="index.php?halaman=data_guru" class="btn btn-sm <?= $subHalaman === 'data_guru' ? 'btn-tosca' : 'btn-outline-tosca'; ?> fw-semibold rounded-3">
        Data Guru
      </a>
      <a href="index.php?halaman=data_kelas" class="btn btn-sm <?= $subHalaman === 'data_kelas' ? 'btn-tosca' : 'btn-outline-tosca'; ?> fw-semibold rounded-3">
        Data Kelas
      </a>
      <a href="index.php?halaman=rekap_nilai" class="btn btn-sm <?= $subHalaman === 'rekap_nilai' ? 'btn-tosca' : 'btn-outline-tosca'; ?> fw-semibold rounded-3">
        Rekap Nilai
      </a>
    </div>
  </div>

  <!-- Kartu Ringkasan -->
  <div class="row g-3">
    <div class="col-6 col-lg-3">
      <div class="card akademika-card border-0 shadow-sm rounded-4 p-3">
        <div class="text-muted small">Total Guru</div>
        <div class="h3 fw-bold text-tosca-dark mb-0"><?= $totalGuru; ?></div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="card akademika-card border-0 shadow-sm rounded-4 p-3">
        <div class="text-muted small">Total Kelas</div>
        <div class="h3 fw-bold text-tosca-dark mb-0"><?= $totalKelas; ?></div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="card akademika-card border-0 shadow-sm rounded-4 p-3">
        <div class="text-muted small">Total Siswa</div>
        <div class="h3 fw-bold text-tosca-dark mb-0"><?= $totalSiswa; ?></div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="card akademika-card border-0 shadow-sm rounded-4 p-3">
        <div class="text-muted small">Mata Pelajaran</div>
        <div class="h3 fw-bold text-tosca-dark mb-0"><?= $totalMapel; ?></div>
      </div>
    </div>
  </div>

  <?php if ($subHalaman === 'data_guru'): ?>
    <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
      <div class="card-header bg-tosca-gradient text-white py-3 px-4">
        <h2 class="h6 fw-bold mb-0"><i class="bi bi-person-badge me-2"></i>Daftar Guru</h2>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th class="ps-4" style="width: 60px;">No</th>
                <th>NIP</th>
                <th>Nama Guru</th>
                <th class="pe-4">Mata Pelajaran</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($daftarGuru === []): ?>
                <tr><td colspan="4" class="text-center text-muted py-4">Belum ada data guru.</td></tr>
              <?php else: ?>
                <?php foreach ($daftarGuru as $i => $g): ?>
                  <tr>
                    <td class="ps-4"><?= $i + 1; ?></td>
                    <td><?= $escape(trim((string) ($g['nip'] ?? '')) !== '' ? (string) $g['nip'] : '-'); ?></td>
                    <td class="fw-semibold text-tosca-dark"><?= $escape((string) ($g['nama_guru'] ?? '-')); ?></td>
                    <td class="pe-4"><?= $escape(trim((string) ($g['mata_pelajaran'] ?? '')) !== '' ? (string) $g['mata_pelajaran'] : '-'); ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </section>
  <?php elseif ($subHalaman === 'data_kelas'): ?>
    <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
      <div class="card-header bg-tosca-gradient text-white py-3 px-4">
        <h2 class="h6 fw-bold mb-0"><i class="bi bi-building me-2"></i>Daftar Kelas &amp; Wali Kelas</h2>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th class="ps-4" style="width: 60px;">No</th>
                <th>Kode Kelas</th>
                <th>Nama Kelas</th>
                <th class="pe-4">Wali Kelas</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($daftarKelas === []): ?>
                <tr><td colspan="4" class="text-center text-muted py-4">Belum ada data kelas.</td></tr>
              <?php else: ?>
                <?php foreach ($daftarKelas as $i => $k): ?>
                  <tr>
                    <td class="ps-4"><?= $i + 1; ?></td>
                    <td><?= $escape(trim((string) ($k['kode_kelas'] ?? '')) !== '' ? (string) $k['kode_kelas'] : '-'); ?></td>
                    <td class="fw-bold text-tosca-dark"><?= $escape((string) ($k['nama_kelas'] ?? '-')); ?></td>
                    <td class="pe-4"><?= $escape(trim((string) ($k['wali_kelas'] ?? '')) !== '' ? (string) $k['wali_kelas'] : '-'); ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </section>
  <?php else: ?>
    <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
      <div class="card-header bg-tosca-gradient text-white py-3 px-4">
        <h2 class="h6 fw-bold mb-0"><i class="bi bi-journal-check me-2"></i>Rekap Nilai</h2>
      </div>
      <div class="card-body p-4">
        <?php if (!$tabelNilaiAda): ?>
          <div class="alert alert-info mb-0 rounded-3">Tabel nilai belum tersedia di database.</div>
        <?php elseif ($daftarNilai === []): ?>
          <div class="alert alert-info mb-0 rounded-3">Belum ada data nilai yang tercatat.</div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th style="width: 60px;">No</th>
                  <?php foreach (array_keys($daftarNilai[0]) as $kolN): ?>
                    <th><?= $escape((string) $kolN); ?></th>
                  <?php endforeach; ?>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($daftarNilai as $i => $barisN): ?>
                  <tr>
                    <td><?= $i + 1; ?></td>
                    <?php foreach ($barisN as $valN): ?>
                      <td><?= $escape((string) ($valN ?? '-')); ?></td>
                    <?php endforeach; ?>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </section>
  <?php endif; ?>
</div>