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

$pesanAdmin = null;
$kolKelas   = $adaTabel($pdo, 'kelas') ? $ambilKolom($pdo, 'kelas') : [];
$kolGuru    = $adaTabel($pdo, 'guru') ? $ambilKolom($pdo, 'guru') : [];

$daftarGuru = [];
if ($kolGuru !== []) {
    try {
        $kolNamaG = in_array('nama_guru', $kolGuru, true)
            ? '`nama_guru`'
            : (in_array('nama_lengkap', $kolGuru, true) ? '`nama_lengkap`' : "CONCAT('Guru #', `id`)");
        $kolNipG = in_array('nip', $kolGuru, true) ? '`nip`' : "''";
        $stmtG = $pdo->query("SELECT `id`, {$kolNipG} AS `nip`, {$kolNamaG} AS `nama_guru` FROM `guru` ORDER BY `id` ASC");
        $daftarGuru = $stmtG ? ($stmtG->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
    } catch (Throwable) {
        $daftarGuru = [];
    }
}

$guruById = [];
foreach ($daftarGuru as $gItem) {
    $guruById[(int) ($gItem['id'] ?? 0)] = $gItem;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && trim((string) ($_POST['aksi'] ?? '')) === 'set_wali_kelas' && $kolKelas !== []) {
    $kelasId    = (int) ($_POST['kelas_id'] ?? 0);
    $guruIdRaw  = strtolower(trim((string) ($_POST['guru_id'] ?? '0')));
    $guruId     = ($guruIdRaw === '' || $guruIdRaw === '0' || $guruIdRaw === 'tidak_ada') ? 0 : (int) $guruIdRaw;

    if ($kelasId > 0) {
        try {
            $guruDipilih  = $guruId > 0 ? ($guruById[$guruId] ?? null) : null;
            $namaWaliBaru = $guruDipilih !== null ? trim((string) ($guruDipilih['nama_guru'] ?? '')) : '';
            $idWaliSimpan = $guruDipilih !== null ? (int) ($guruDipilih['id'] ?? 0) : 0;

            $setParts = [];
            $params   = [':kid' => $kelasId];

            if (in_array('wali_kelas_id', $kolKelas, true)) {
                $setParts[]       = '`wali_kelas_id` = :wk_id';
                $params[':wk_id'] = $idWaliSimpan > 0 ? $idWaliSimpan : null;
            }
            if (in_array('wali_kelas', $kolKelas, true)) {
                $setParts[]         = '`wali_kelas` = :wk_nama';
                $params[':wk_nama'] = $namaWaliBaru !== '' ? $namaWaliBaru : null;
            }

            if ($setParts !== []) {
                $pdo->prepare("UPDATE `kelas` SET " . implode(', ', $setParts) . " WHERE `id` = :kid")
                    ->execute($params);
                $pesanAdmin = [
                    'tipe' => 'success',
                    'teks' => $idWaliSimpan > 0
                        ? 'Penugasan wali kelas berhasil diperbarui.'
                        : 'Wali kelas berhasil dikosongkan (Tidak Ada).',
                ];
            }
        } catch (Throwable $e) {
            $pesanAdmin = ['tipe' => 'danger', 'teks' => 'Gagal memperbarui wali kelas: ' . $e->getMessage()];
        }
    }
}

$daftarKelas = [];
if ($kolKelas !== []) {
    try {
        $kolNamaK = in_array('nama_kelas', $kolKelas, true) ? '`nama_kelas`' : "CONCAT('Kelas #', `id`)";
        $kolWkId  = in_array('wali_kelas_id', $kolKelas, true) ? '`wali_kelas_id`' : '0';
        $kolWkNm  = in_array('wali_kelas', $kolKelas, true) ? '`wali_kelas`' : "''";
        $stmtK = $pdo->query("SELECT `id`, {$kolNamaK} AS `nama_kelas`, {$kolWkId} AS `wali_kelas_id`, {$kolWkNm} AS `wali_kelas` FROM `kelas` ORDER BY `id` ASC");
        $daftarKelas = $stmtK ? ($stmtK->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
    } catch (Throwable) {
        $daftarKelas = [];
    }
}
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div>
      <h1 class="h3 fw-bold text-tosca-dark mb-1">Pengaturan Wali Kelas</h1>
      <p class="text-muted small mb-0">Atur wali kelas setiap kelas agar nama dan NIP guru sinkron dengan data guru.</p>
    </div>
    <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm fw-semibold rounded-3 px-3 py-2">
      &larr; Kembali ke Beranda
    </a>
  </div>

  <?php if ($pesanAdmin !== null): ?>
    <div class="alert alert-<?= $escape($pesanAdmin['tipe']); ?> rounded-3 mb-0">
      <?= $escape($pesanAdmin['teks']); ?>
    </div>
  <?php endif; ?>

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
              <th>Kelas</th>
              <th>NIP</th>
              <th>Wali Kelas Saat Ini</th>
              <th class="pe-4" style="width: 320px;">Tetapkan Wali Kelas</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($daftarKelas === []): ?>
              <tr><td colspan="5" class="text-center text-muted py-4">Belum ada data kelas.</td></tr>
            <?php else: ?>
              <?php foreach ($daftarKelas as $i => $k): ?>
                <?php
                $kid       = (int) ($k['id'] ?? 0);
                $wkId      = (int) ($k['wali_kelas_id'] ?? 0);
                $wkNama    = trim((string) ($k['wali_kelas'] ?? ''));
                $guruCocok = $wkId > 0 ? ($guruById[$wkId] ?? null) : null;

                if ($guruCocok === null && $wkNama !== '') {
                    foreach ($daftarGuru as $gCand) {
                        if (strcasecmp(trim((string) ($gCand['nama_guru'] ?? '')), $wkNama) === 0) {
                            $guruCocok = $gCand;
                            break;
                        }
                    }
                }

                // Hanya tampilkan jika benar-benar ada di data guru aktif
                $nipTampil = ($guruCocok !== null && trim((string) ($guruCocok['nip'] ?? '')) !== '')
                    ? (string) $guruCocok['nip']
                    : '-';
                $wkTampil  = ($guruCocok !== null && trim((string) ($guruCocok['nama_guru'] ?? '')) !== '')
                    ? (string) $guruCocok['nama_guru']
                    : 'Tidak Ada';
                ?>
                <tr>
                  <td class="ps-4"><?= $i + 1; ?></td>
                  <td class="fw-bold text-tosca-dark"><?= $escape((string) ($k['nama_kelas'] ?? '-')); ?></td>
                  <td><?= $escape($nipTampil); ?></td>
                  <td class="fw-semibold"><?= $escape($wkTampil); ?></td>
                  <td class="pe-4">
                    <form method="POST" class="d-flex gap-2 m-0">
                      <input type="hidden" name="aksi" value="set_wali_kelas">
                      <input type="hidden" name="kelas_id" value="<?= $kid; ?>">
                      <select name="guru_id" class="form-select form-select-sm">
                        <option value="0" <?= $guruCocok === null ? 'selected' : ''; ?>>Tidak Ada</option>
                        <?php foreach ($daftarGuru as $gOpt): ?>
                          <?php $gidOpt = (int) ($gOpt['id'] ?? 0); ?>
                          <option value="<?= $gidOpt; ?>" <?= ($guruCocok !== null && (int) ($guruCocok['id'] ?? 0) === $gidOpt) ? 'selected' : ''; ?>>
                            <?= $escape((string) ($gOpt['nama_guru'] ?? '')); ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                      <button type="submit" class="btn btn-sm btn-tosca fw-semibold rounded-3">Simpan</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</div>