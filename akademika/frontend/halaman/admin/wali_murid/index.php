<?php

declare(strict_types=1);

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if ($roleCek !== 'admin') {
    echo '<div class="alert alert-danger rounded-3 ak-reveal ak-visible">Akses ditolak. Halaman ini khusus Admin.</div>';
    return;
}

if (!isset($pdo) || !($pdo instanceof PDO)) {
    echo '<div class="alert alert-danger rounded-3 ak-reveal ak-visible">Koneksi database tidak tersedia.</div>';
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

$ekstrakTingkat = static function (string $teks): string {
    $teks = trim($teks);
    if ($teks === '') {
        return '';
    }
    if (preg_match('/^(?:kelas\s*)?([1-6])(?:\b|[^0-9]|$)/i', $teks, $m)) {
        return $m[1];
    }
    return '';
};

$jumlahPerTingkat = ['1' => 0, '2' => 0, '3' => 0, '4' => 0, '5' => 0, '6' => 0];
$totalWaliMurid   = 0;

try {
    $hasSiswa     = $adaTabel($pdo, 'siswa');
    $hasKelas     = $adaTabel($pdo, 'kelas');
    $hasRelasiWms = $adaTabel($pdo, 'wali_murid_siswa');
    $hasWali      = $adaTabel($pdo, 'wali_murid');

    $petaKelasTingkat = [];
    if ($hasKelas) {
        $kolKelas   = $ambilKolom($pdo, 'kelas');
        $kolPkKls   = in_array('id', $kolKelas, true) ? 'id' : (in_array('id_kelas', $kolKelas, true) ? 'id_kelas' : ($kolKelas[0] ?? 'id'));
        $kolNamaKls = in_array('nama_kelas', $kolKelas, true)
            ? 'nama_kelas'
            : (in_array('nama', $kolKelas, true) ? 'nama' : (in_array('kelas', $kolKelas, true) ? 'kelas' : $kolPkKls));
        $hasTgkKls  = in_array('tingkat', $kolKelas, true);

        $sqlKls = $hasTgkKls
            ? "SELECT `{$kolPkKls}` AS `id`, `{$kolNamaKls}` AS `nama_kelas`, `tingkat` FROM `kelas`"
            : "SELECT `{$kolPkKls}` AS `id`, `{$kolNamaKls}` AS `nama_kelas` FROM `kelas`";
        $stmtKls = $pdo->query($sqlKls);
        if ($stmtKls) {
            foreach ($stmtKls->fetchAll(PDO::FETCH_ASSOC) ?: [] as $kRow) {
                $kid = (string) ($kRow['id'] ?? '');
                $knm = trim((string) ($kRow['nama_kelas'] ?? ''));
                $tgk = trim((string) ($kRow['tingkat'] ?? ''));
                if ($tgk === '') {
                    $tgk = $ekstrakTingkat($knm);
                }
                if ($kid !== '') {
                    $petaKelasTingkat[$kid] = $tgk;
                }
            }
        }
    }

    $siswaTingkatById = [];
    if ($hasSiswa) {
        $kolSiswa = $ambilKolom($pdo, 'siswa');
        $kolPkS   = in_array('id', $kolSiswa, true) ? 'id' : (in_array('id_siswa', $kolSiswa, true) ? 'id_siswa' : ($kolSiswa[0] ?? 'id'));
        $kolKlsS  = in_array('kelas_id', $kolSiswa, true) ? 'kelas_id' : (in_array('id_kelas', $kolSiswa, true) ? 'id_kelas' : null);

        if ($kolKlsS !== null) {
            $stmtS = $pdo->query("SELECT `{$kolPkS}` AS `id`, `{$kolKlsS}` AS `kelas_id` FROM `siswa`");
            if ($stmtS) {
                foreach ($stmtS->fetchAll(PDO::FETCH_ASSOC) ?: [] as $swRow) {
                    $sidInt = (int) ($swRow['id'] ?? 0);
                    $kidSw  = trim((string) ($swRow['kelas_id'] ?? ''));
                    if ($sidInt > 0 && $kidSw !== '' && $kidSw !== '0') {
                        $siswaTingkatById[$sidInt] = $petaKelasTingkat[$kidSw] ?? $ekstrakTingkat($kidSw);
                    }
                }
            }
        }
    }

    $relasiByWali = [];
    if ($hasRelasiWms) {
        $stmtRel = $pdo->query('SELECT `wali_murid_id`, `siswa_id` FROM `wali_murid_siswa`');
        if ($stmtRel) {
            foreach ($stmtRel->fetchAll(PDO::FETCH_ASSOC) ?: [] as $relRow) {
                $widR = (int) ($relRow['wali_murid_id'] ?? 0);
                $sidR = (int) ($relRow['siswa_id'] ?? 0);
                if ($widR > 0 && $sidR > 0) {
                    $relasiByWali[$widR][] = $sidR;
                }
            }
        }
    }

    if ($hasWali) {
        $kolWali = $ambilKolom($pdo, 'wali_murid');
        $kolPkW  = in_array('id', $kolWali, true) ? 'id' : (in_array('wali_murid_id', $kolWali, true) ? 'wali_murid_id' : ($kolWali[0] ?? 'id'));

        $stmtW = $pdo->query("SELECT `{$kolPkW}` AS `id` FROM `wali_murid`");
        $rawW  = $stmtW ? ($stmtW->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        $totalWaliMurid = count($rawW);

        foreach ($rawW as $rw) {
            $widCurr    = (int) ($rw['id'] ?? 0);
            $tingkatSet = [];
            foreach ($relasiByWali[$widCurr] ?? [] as $sidItem) {
                $tgkAnak = $siswaTingkatById[$sidItem] ?? '';
                if ($tgkAnak !== '') {
                    $tingkatSet[$tgkAnak] = true;
                }
            }
            foreach (array_keys($tingkatSet) as $tgkKey) {
                if (isset($jumlahPerTingkat[$tgkKey])) {
                    $jumlahPerTingkat[$tgkKey]++;
                }
            }
        }
    }
} catch (Throwable $e) {
    echo '<div class="alert alert-warning rounded-3 small ak-reveal ak-visible">Info data wali murid: ' . $escape($e->getMessage()) . '</div>';
}
?>

<div class="d-flex flex-column gap-4 ak-reveal ak-visible">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div>
      <h1 class="h3 fw-bold text-tosca-dark mb-1">Data Wali Murid</h1>
      <p class="text-muted small mb-0">Pilih kotak kelas (1–6 / rombel A–C) untuk melihat data orang tua / wali murid sesuai kelas anak.</p>
    </div>
    <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm fw-semibold rounded-3 px-3 py-2">
      &larr; Kembali ke Beranda
    </a>
  </div>

  <!-- 6 Kotak Pilihan Tingkat Kelas (Mencakup Rombel A-C) -->
  <div class="card akademika-card">
    <div class="card-body p-4">
      <div class="mb-3 pb-2 border-bottom">
        <h2 class="h5 fw-bold text-tosca-dark mb-0">Data Wali Murid Per Kelas</h2>
        <small class="text-muted">Klik salah satu kotak kelas untuk membuka daftar wali murid sesuai kelas anak (termasuk rombel A – C)</small>
      </div>

      <div class="row g-3">
        <?php foreach (['1', '2', '3', '4', '5', '6'] as $tgkAngka): ?>
          <div class="col-6 col-md-4 col-lg-2">
            <a href="index.php?halaman=wali_murid_kelas&amp;tingkat=<?= $tgkAngka; ?>"
               class="card akademika-card ak-hover-lift text-decoration-none h-100 border">
              <div class="card-body p-3 text-center">
                <div class="fw-bold text-tosca-dark fs-5 mb-1">Kelas <?= $tgkAngka; ?></div>
                <div class="small text-muted mb-2">Rombel <?= $tgkAngka; ?>A – <?= $tgkAngka; ?>C</div>
                <span class="badge rounded-pill bg-tosca-gradient"><?= (int) ($jumlahPerTingkat[$tgkAngka] ?? 0); ?> Wali</span>
              </div>
            </a>
          </div>
        <?php endforeach; ?>

        <div class="col-12 col-md-6">
          <a href="index.php?halaman=wali_murid_kelas&amp;tingkat=tanpa_kelas"
             class="btn btn-outline-secondary w-100 py-2">
            <i class="bi bi-folder-x me-1"></i> Lihat Wali Murid Belum Ada Kelas Anak
          </a>
        </div>

        <div class="col-12 col-md-6">
          <a href="index.php?halaman=wali_murid_kelas&amp;tingkat=semua"
             class="btn btn-outline-tosca w-100 py-2">
            <i class="bi bi-person-hearts me-1"></i> Lihat Semua Data Wali Murid (<?= $totalWaliMurid; ?>)
          </a>
        </div>
      </div>
    </div>
  </div>
</div>