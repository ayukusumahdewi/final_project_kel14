<?php

declare(strict_types=1);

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

$formatIdKelas = static function (array $rowKelas): string {
    $kode = strtoupper(trim((string) ($rowKelas['kode_kelas'] ?? '')));
    if ($kode !== '') {
        return $kode;
    }

    $idNum = (int) ($rowKelas['id'] ?? ($rowKelas['kelas_id'] ?? 0));
    if ($idNum > 0) {
        return 'KLS-' . str_pad((string) $idNum, 3, '0', STR_PAD_LEFT);
    }

    return '-';
};

$daftarKelas = [];
$daftarGuru  = [];

if ($adaTabel($pdo, 'kelas')) {
    try {
        $kolK = $ambilKolom($pdo, 'kelas');
        $orderK = in_array('id', $kolK, true) ? ' ORDER BY `id` ASC' : '';
        $stmtK = $pdo->query("SELECT * FROM `kelas`{$orderK}");
        $daftarKelas = $stmtK?->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable) {
        $daftarKelas = [];
    }
}

if ($adaTabel($pdo, 'guru')) {
    try {
        $kolG = $ambilKolom($pdo, 'guru');
        $orderG = in_array('id', $kolG, true) ? ' ORDER BY `id` ASC' : '';
        $stmtG = $pdo->query("SELECT * FROM `guru`{$orderG}");
        $daftarGuru = $stmtG?->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable) {
        $daftarGuru = [];
    }
}

// Proses simpan penetapan wali kelas bila form dikirim dari baris tabel
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_wali_kelas']) && $adaTabel($pdo, 'kelas')) {
    $kelasIdPost = (int) ($_POST['kelas_id'] ?? 0);
    $guruIdPost  = (int) ($_POST['wali_kelas_id'] ?? 0);

    if ($kelasIdPost > 0) {
        try {
            $guruDipilih = null;
            foreach ($daftarGuru as $gRow) {
                if ((int) ($gRow['id'] ?? 0) === $guruIdPost) {
                    $guruDipilih = $gRow;
                    break;
                }
            }

            $namaWaliBaru = $guruDipilih !== null
                ? (string) ($guruDipilih['nama_guru'] ?? ($guruDipilih['nama_lengkap'] ?? ($guruDipilih['nama'] ?? 'Tidak Ada')))
                : 'Tidak Ada';

            $kolK = $ambilKolom($pdo, 'kelas');
            $sets = [];
            $params = [':kid' => $kelasIdPost];

            if (in_array('wali_kelas_id', $kolK, true)) {
                $sets[] = '`wali_kelas_id` = :wid';
                $params[':wid'] = $guruIdPost > 0 ? $guruIdPost : null;
            }
            if (in_array('wali_kelas', $kolK, true)) {
                $sets[] = '`wali_kelas` = :wnama';
                $params[':wnama'] = $guruIdPost > 0 ? $namaWaliBaru : 'Tidak Ada';
            }

            if ($sets !== []) {
                $sqlUpd = 'UPDATE `kelas` SET ' . implode(', ', $sets) . ' WHERE `id` = :kid';
                $stmtUpd = $pdo->prepare($sqlUpd);
                $stmtUpd->execute($params);

                $stmtK = $pdo->query('SELECT * FROM `kelas` ORDER BY `id` ASC');
                $daftarKelas = $stmtK?->fetchAll(PDO::FETCH_ASSOC) ?: [];
            }
        } catch (Throwable) {
            // Biarkan halaman tetap me-render tabel terakhir jika gagal
        }
    }
}
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div>
        <h1 class="h5 fw-bold mb-0">Pengaturan Wali Kelas</h1>
        <small class="text-white-50">Atur wali kelas setiap kelas agar nama dan NIP guru sinkron dengan data guru.</small>
      </div>
      <a href="index.php?halaman=beranda" class="btn btn-light btn-sm fw-semibold text-tosca-dark rounded-3">
        &larr; Kembali ke Beranda
      </a>
    </div>

    <div class="card-body p-4">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th style="width: 60px;">No</th>
              <th>ID Kelas</th>
              <th>Kelas</th>
              <th>NIP</th>
              <th>Wali Kelas Saat Ini</th>
              <th>Tetapkan Wali Kelas</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($daftarKelas as $idx => $kRow): ?>
              <?php
              $idKelasRow   = (int) ($kRow['id'] ?? 0);
              $idKelasTampil = $formatIdKelas($kRow);
              $waliIdKini   = (int) ($kRow['wali_kelas_id'] ?? 0);
              $waliNamaKini = trim((string) ($kRow['wali_kelas'] ?? ''));

              $guruWaliKini = null;
              foreach ($daftarGuru as $gRow) {
                  $gid = (int) ($gRow['id'] ?? 0);
                  $gnm = trim((string) ($gRow['nama_guru'] ?? ($gRow['nama_lengkap'] ?? ($gRow['nama'] ?? ''))));
                  if (($waliIdKini > 0 && $gid === $waliIdKini) || ($waliIdKini === 0 && $waliNamaKini !== '' && strcasecmp($gnm, $waliNamaKini) === 0)) {
                      $guruWaliKini = $gRow;
                      break;
                  }
              }

              $nipTampil = '-';
              if ($guruWaliKini !== null) {
                  $nipRaw = trim((string) ($guruWaliKini['nip'] ?? ($guruWaliKini['kode_guru'] ?? '')));
                  if ($nipRaw !== '') {
                      $nipTampil = $nipRaw;
                  } elseif (!empty($guruWaliKini['id'])) {
                      $nipTampil = 'G' . str_pad((string) (int) $guruWaliKini['id'], 3, '0', STR_PAD_LEFT);
                  }
              }

              $namaWaliTampil = $guruWaliKini !== null
                  ? (string) ($guruWaliKini['nama_guru'] ?? ($guruWaliKini['nama_lengkap'] ?? ($guruWaliKini['nama'] ?? 'Tidak Ada')))
                  : ($waliNamaKini !== '' ? $waliNamaKini : 'Tidak Ada');
              ?>
              <tr>
                <td><?= $idx + 1; ?></td>
                <td>
                  <span class="badge bg-light text-dark border">
                    <?= $escape($idKelasTampil); ?>
                  </span>
                </td>
                <td><?= $escape((string) ($kRow['nama_kelas'] ?? '-')); ?></td>
                <td><?= $escape($nipTampil); ?></td>
                <td><?= $escape($namaWaliTampil); ?></td>
                <td>
                  <form method="post" class="d-flex align-items-center gap-2 mb-0">
                    <input type="hidden" name="kelas_id" value="<?= $idKelasRow; ?>">
                    <select name="wali_kelas_id" class="form-select form-select-sm" style="max-width: 200px;">
                      <option value="0" <?= $waliIdKini === 0 ? 'selected' : ''; ?>>Tidak Ada</option>
                      <?php foreach ($daftarGuru as $gOpt): ?>
                        <?php
                        $gidOpt = (int) ($gOpt['id'] ?? 0);
                        $gnmOpt = (string) ($gOpt['nama_guru'] ?? ($gOpt['nama_lengkap'] ?? ($gOpt['nama'] ?? ('Guru #' . $gidOpt))));
                        ?>
                        <option value="<?= $gidOpt; ?>" <?= $gidOpt === $waliIdKini ? 'selected' : ''; ?>>
                          <?= $escape($gnmOpt); ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                    <button type="submit" name="simpan_wali_kelas" value="1" class="btn btn-primary btn-sm">
                      Simpan
                    </button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</div>