<?php

declare(strict_types=1);

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if ($roleCek !== 'admin') {
    echo '<div class="alert alert-danger rounded-3">Akses ditolak. Halaman ini khusus Admin.</div>';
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

$daftarGuru = [];

try {
    if ($adaTabel($pdo, 'guru')) {
        $kolGuru = $ambilKolom($pdo, 'guru');
        $hasUser = $adaTabel($pdo, 'users');
        $kolUser = $hasUser ? $ambilKolom($pdo, 'users') : [];

        $kolNamaG = in_array('nama_guru', $kolGuru, true)
            ? 'g.`nama_guru`'
            : (in_array('nama_lengkap', $kolGuru, true) ? 'g.`nama_lengkap`' : "CONCAT('Guru #', g.`id`)");
        $kolNipG  = in_array('nip', $kolGuru, true) ? 'g.`nip`' : "''";
        $kolJkG   = in_array('jenis_kelamin', $kolGuru, true) ? 'g.`jenis_kelamin`' : "''";
        $kolHpG   = in_array('no_hp', $kolGuru, true)
            ? 'g.`no_hp`'
            : (in_array('telepon', $kolGuru, true) ? 'g.`telepon`' : "''");
        $kolAlmtG = in_array('alamat', $kolGuru, true) ? 'g.`alamat`' : "''";

        $joinUser = '';
        $kolUsern = "''";
        if ($hasUser && in_array('user_id', $kolGuru, true) && in_array('username', $kolUser, true)) {
            $joinUser = ' LEFT JOIN `users` u ON u.`id` = g.`user_id` ';
            $kolUsern = 'u.`username`';
        }

        $sql = "SELECT
                    g.`id`,
                    {$kolNipG} AS `nip`,
                    {$kolNamaG} AS `nama_guru`,
                    {$kolJkG} AS `jenis_kelamin`,
                    {$kolHpG} AS `no_hp`,
                    {$kolAlmtG} AS `alamat`,
                    {$kolUsern} AS `username`
                FROM `guru` g
                {$joinUser}
                ORDER BY g.`id` ASC";

        $stmt = $pdo->query($sql);
        if ($stmt) {
            $daftarGuru = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
    }
} catch (Throwable $e) {
    echo '<div class="alert alert-warning rounded-3 small">Info data guru: ' . $escape($e->getMessage()) . '</div>';
}
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div>
      <h1 class="h3 fw-bold text-tosca-dark mb-1">Daftar Guru</h1>
      <p class="text-muted small mb-0">Daftar seluruh guru terdaftar di sistem.</p>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
      <a href="index.php?halaman=guru" class="btn btn-tosca btn-sm fw-semibold rounded-3 px-3 py-2">
        <i class="bi bi-person-plus me-1"></i> Tambah Guru
      </a>
      <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm fw-semibold rounded-3 px-3 py-2">
        &larr; Kembali ke Beranda
      </a>
    </div>
  </div>

  <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div>
        <h2 class="h6 fw-bold mb-0">
          <i class="bi bi-person-badge me-2"></i>Data Guru Terdaftar
        </h2>
      </div>
      <span class="badge rounded-pill bg-light text-tosca-dark px-3 py-2 fw-semibold">
        <?= count($daftarGuru); ?> Guru
      </span>
    </div>

    <div class="card-body p-4">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th style="width: 60px;">No</th>
              <th>NIP / Username</th>
              <th>Nama Guru</th>
              <th>Jenis Kelamin</th>
              <th>No. HP</th>
              <th>Alamat</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($daftarGuru === []): ?>
              <tr>
                <td colspan="6" class="text-center text-muted py-4">Belum ada data guru.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($daftarGuru as $idx => $g): ?>
                <?php
                $nipTampil  = trim((string) ($g['nip'] ?? ''));
                $userTampil = trim((string) ($g['username'] ?? ''));
                $idTampil   = $nipTampil !== '' ? $nipTampil : ($userTampil !== '' ? $userTampil : '-');
                ?>
                <tr>
                  <td><?= $idx + 1; ?></td>
                  <td class="fw-semibold"><?= $escape($idTampil); ?></td>
                  <td class="fw-bold text-tosca-dark"><?= $escape((string) ($g['nama_guru'] ?? '-')); ?></td>
                  <td><?= $escape(trim((string) ($g['jenis_kelamin'] ?? '')) !== '' ? (string) $g['jenis_kelamin'] : '-'); ?></td>
                  <td><?= $escape(trim((string) ($g['no_hp'] ?? '')) !== '' ? (string) $g['no_hp'] : '-'); ?></td>
                  <td><?= $escape(trim((string) ($g['alamat'] ?? '')) !== '' ? (string) $g['alamat'] : '-'); ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</div>