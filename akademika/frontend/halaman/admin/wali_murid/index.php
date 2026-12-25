<?php

declare(strict_types=1);

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if ($roleCek !== 'admin') {
    echo '<div class="alert alert-danger rounded-3">Akses ditolak. Halaman ini khusus Admin.</div>';
    return;
}

$escape = static function (string $teks): string {
    return function_exists('escapeHtml') ? escapeHtml($teks) : htmlspecialchars($teks, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$adaTabel = static function (?PDO $dbConn, string $tabel): bool {
    if (!($dbConn instanceof PDO) || !preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
        return false;
    }
    try {
        $stmt = $dbConn->query('SHOW TABLES LIKE ' . $dbConn->quote($tabel));
        return (bool) ($stmt && $stmt->fetchColumn());
    } catch (Throwable) {
        return false;
    }
};

$ambilInfoKolom = static function (?PDO $dbConn, string $tabel): array {
    if (!($dbConn instanceof PDO) || !preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
        return [];
    }
    $info = [];
    try {
        $stmt = $dbConn->query("SHOW COLUMNS FROM `{$tabel}`");
        if ($stmt) {
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                if (!empty($row['Field'])) {
                    $info[(string) $row['Field']] = $row;
                }
            }
        }
    } catch (Throwable) {
        return [];
    }
    return $info;
};

$pilihKolom = static function (array $kolom, array $kandidat): ?string {
    foreach ($kandidat as $k) {
        if (in_array($k, $kolom, true)) {
            return $k;
        }
    }
    return null;
};

$ekstrakTingkat = static function (string $teks): string {
    $teks = trim($teks);
    if ($teks === '') {
        return '';
    }
    if (preg_match('/^(?:kelas\s*)?([1-6])(?:\b|[^0-9a-zA-Z]|$)/i', $teks, $m)) {
        return $m[1];
    }
    if (preg_match('/\b([1-6])[A-Za-z0-9]*\b/', $teks, $m2)) {
        return $m2[1];
    }
    return '';
};

$pdoKoneksi = (isset($pdo) && $pdo instanceof PDO) ? $pdo : null;
$filterWali = isset($_GET['filter']) && is_string($_GET['filter']) ? trim($_GET['filter']) : '';
$pesanError = null;
$pesanSukses = null;

$idWaliInput   = '';
$namaWaliInput = '';
$noHpInput     = '';
$siswaIdInput  = '';
$kelasIdInput  = '';

$daftarSiswa = [];
$petaSiswa   = [];
$daftarKelas = [];
$petaKelas   = [];
$semuaWali   = [];

$countPerKelas = ['1' => 0, '2' => 0, '3' => 0, '4' => 0, '5' => 0, '6' => 0];
$countTanpaKelas = 0;

if ($pdoKoneksi instanceof PDO) {
    $hasWali  = $adaTabel($pdoKoneksi, 'wali_murid');
    $infoWali = $hasWali ? $ambilInfoKolom($pdoKoneksi, 'wali_murid') : [];
    $kolWali  = array_keys($infoWali);

    $kolPkW    = $pilihKolom($kolWali, ['id_wali_murid', 'id_wali', 'id']);
    $kolKodeW  = $pilihKolom($kolWali, ['kode_wali_murid', 'kode_wali', 'nip', 'nik', 'id_wali_murid', 'id_wali']);
    $kolNamaW  = $pilihKolom($kolWali, ['nama_wali_murid', 'nama_wali', 'nama_lengkap', 'nama']);
    $kolHpW    = $pilihKolom($kolWali, ['no_hp', 'telepon', 'no_telp', 'hp', 'kontak']);
    $kolSiswaW = $pilihKolom($kolWali, ['siswa_id', 'id_siswa', 'anak_id']);
    $kolKelasW = $pilihKolom($kolWali, ['kelas_id', 'id_kelas', 'kelas']);

    $pkInfoW   = ($kolPkW !== null && isset($infoWali[$kolPkW])) ? $infoWali[$kolPkW] : [];
    $pkTipeW   = strtolower((string) ($pkInfoW['Type'] ?? ''));
    $pkExtraW  = strtolower((string) ($pkInfoW['Extra'] ?? ''));
    $pkIsIntW  = (bool) preg_match('/\b(tiny|small|medium|big)?int\b/', $pkTipeW);
    $pkIsAutoW = str_contains($pkExtraW, 'auto_increment');

    if ($adaTabel($pdoKoneksi, 'kelas')) {
        $infoKelas = $ambilInfoKolom($pdoKoneksi, 'kelas');
        $kolKelas  = array_keys($infoKelas);
        $kolPkK    = $pilihKolom($kolKelas, ['id_kelas', 'id']);
        $kolNamaK  = $pilihKolom($kolKelas, ['nama_kelas', 'kode_kelas', 'kelas']) ?? $kolPkK;
        if ($kolPkK !== null && $kolNamaK !== null) {
            try {
                $stmtK = $pdoKoneksi->query("SELECT `{$kolPkK}` AS `id`, `{$kolNamaK}` AS `nama_kelas` FROM `kelas` ORDER BY `{$kolNamaK}` ASC, `{$kolPkK}` ASC");
                foreach ($stmtK ? ($stmtK->fetchAll(PDO::FETCH_ASSOC) ?: []) : [] as $kRow) {
                    $kid = trim((string) ($kRow['id'] ?? ''));
                    if ($kid === '') {
                        continue;
                    }
                    $knama = trim((string) ($kRow['nama_kelas'] ?? 'Kelas ' . $kid));
                    $daftarKelas[] = ['id' => $kid, 'nama_kelas' => $knama];
                    $petaKelas[$kid] = $knama;
                }
            } catch (Throwable) {
                $daftarKelas = [];
            }
        }
    }

    if ($adaTabel($pdoKoneksi, 'siswa')) {
        $infoSiswa = $ambilInfoKolom($pdoKoneksi, 'siswa');
        $kolSiswa  = array_keys($infoSiswa);
        $kolPkS    = $pilihKolom($kolSiswa, ['id_siswa', 'id']);
        $kolNamaS  = $pilihKolom($kolSiswa, ['nama_siswa', 'nama_lengkap', 'nama']) ?? $kolPkS;
        $kolNisS   = $pilihKolom($kolSiswa, ['nis', 'nisn']);
        $kolKlsS   = $pilihKolom($kolSiswa, ['kelas_id', 'id_kelas', 'kelas']);

        if ($kolPkS !== null && $kolNamaS !== null) {
            try {
                $selS = ["`{$kolPkS}` AS `id`", "`{$kolNamaS}` AS `nama_siswa`"];
                $selS[] = $kolNisS !== null ? "`{$kolNisS}` AS `nis`" : "'' AS `nis`";
                $selS[] = $kolKlsS !== null ? "`{$kolKlsS}` AS `kelas_id`" : "'' AS `kelas_id`";

                $stmtS = $pdoKoneksi->query('SELECT ' . implode(', ', $selS) . " FROM `siswa` ORDER BY `{$kolNamaS}` ASC");
                foreach ($stmtS ? ($stmtS->fetchAll(PDO::FETCH_ASSOC) ?: []) : [] as $sRow) {
                    $sid = trim((string) ($sRow['id'] ?? ''));
                    if ($sid === '') {
                        continue;
                    }
                    $snama = trim((string) ($sRow['nama_siswa'] ?? 'Siswa #' . $sid));
                    $snis  = trim((string) ($sRow['nis'] ?? ''));
                    $skls  = trim((string) ($sRow['kelas_id'] ?? ''));
                    $labelS = $snis !== '' ? "{$snama} ({$snis})" : $snama;
                    $daftarSiswa[] = [
                        'id'         => $sid,
                        'nama_siswa' => $labelS,
                        'kelas_id'   => $skls,
                    ];
                    $petaSiswa[$sid] = [
                        'nama_siswa' => $snama,
                        'nis'        => $snis,
                        'kelas_id'   => $skls,
                    ];
                }
            } catch (Throwable) {
                $daftarSiswa = [];
            }
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_wali'])) {
        $tokenValid = function_exists('validasiTokenKeamanan')
            ? validasiTokenKeamanan(isset($_POST['token_keamanan_form']) && is_string($_POST['token_keamanan_form']) ? $_POST['token_keamanan_form'] : null)
            : true;

        $aksiWali = trim((string) ($_POST['aksi_wali'] ?? ''));

        if (!$tokenValid) {
            $pesanError = 'Token keamanan form tidak valid. Silakan coba lagi.';
        } elseif (!$hasWali || $kolPkW === null || $kolNamaW === null) {
            $pesanError = 'Tabel atau kolom wali_murid belum tersedia di database.';
        } else {
            try {
                if ($aksiWali === 'tambah') {
                    $idWaliInput   = trim((string) ($_POST['id_wali_murid'] ?? ''));
                    $namaWaliInput = trim((string) ($_POST['nama_wali'] ?? ''));
                    $noHpInput     = trim((string) ($_POST['no_hp'] ?? ''));
                    $siswaIdInput  = trim((string) ($_POST['siswa_id'] ?? ''));
                    $kelasIdInput  = trim((string) ($_POST['kelas_id'] ?? ''));

                    if ($namaWaliInput === '') {
                        throw new InvalidArgumentException('Nama Wali Murid wajib diisi.');
                    }

                    if ($kelasIdInput === '' && $siswaIdInput !== '' && isset($petaSiswa[$siswaIdInput]['kelas_id'])) {
                        $kelasIdInput = (string) $petaSiswa[$siswaIdInput]['kelas_id'];
                    }

                    $payload = [$kolNamaW => $namaWaliInput];

                    if ($idWaliInput !== '') {
                        if ($kolKodeW !== null && $kolKodeW !== $kolPkW) {
                            $payload[$kolKodeW] = $idWaliInput;
                        } elseif (!$pkIsInt && !$pkIsAutoW) {
                            $payload[$kolPkW] = $idWaliInput;
                        } elseif ($pkIsInt && ctype_digit($idWaliInput) && !$pkIsAutoW) {
                            $payload[$kolPkW] = (int) $idWaliInput;
                        }
                    }

                    if ($kolHpW !== null) {
                        $payload[$kolHpW] = $noHpInput !== '' ? $noHpInput : null;
                    }
                    if ($kolSiswaW !== null) {
                        $payload[$kolSiswaW] = $siswaIdInput !== '' ? $siswaIdInput : null;
                    }
                    if ($kolKelasW !== null) {
                        $payload[$kolKelasW] = $kelasIdInput !== '' ? $kelasIdInput : null;
                    }

                    $cols = array_keys($payload);
                    $phs  = array_map(static fn(string $c): string => ':' . $c, $cols);
                    $paramsIns = [];
                    foreach ($payload as $c => $v) {
                        $paramsIns[':' . $c] = $v;
                    }

                    $sqlIns = 'INSERT INTO `wali_murid` (' . implode(', ', array_map(static fn(string $c): string => "`{$c}`", $cols)) . ') VALUES (' . implode(', ', $phs) . ')';
                    $pdoKoneksi->prepare($sqlIns)->execute($paramsIns);

                    $pesanSukses = 'Data wali murid berhasil ditambahkan.';
                    $idWaliInput   = '';
                    $namaWaliInput = '';
                    $noHpInput     = '';
                    $siswaIdInput  = '';
                    $kelasIdInput  = '';
                } elseif ($aksiWali === 'hapus') {
                    $idHapus = trim((string) ($_POST['id_wali'] ?? ''));
                    if ($idHapus !== '') {
                        $stmtDel = $pdoKoneksi->prepare("DELETE FROM `wali_murid` WHERE `{$kolPkW}` = :id");
                        $stmtDel->execute([':id' => $idHapus]);
                        $pesanSukses = 'Data wali murid berhasil dihapus.';
                    }
                }
            } catch (Throwable $e) {
                $pesanError = 'Gagal memproses data wali murid: ' . $e->getMessage();
            }
        }
    }

    if ($hasWali && $kolPkW !== null && $kolNamaW !== null) {
        try {
            $stmtW = $pdoKoneksi->query("SELECT * FROM `wali_murid` ORDER BY `{$kolPkW}` DESC");
            foreach ($stmtW ? ($stmtW->fetchAll(PDO::FETCH_ASSOC) ?: []) : [] as $wRow) {
                $wid = (string) ($wRow[$kolPkW] ?? '');
                $wkode = ($kolKodeW !== null && isset($wRow[$kolKodeW]) && trim((string) $wRow[$kolKodeW]) !== '')
                    ? trim((string) $wRow[$kolKodeW])
                    : $wid;
                $wnama = (string) ($wRow[$kolNamaW] ?? '-');
                $whp   = ($kolHpW !== null && isset($wRow[$kolHpW])) ? trim((string) $wRow[$kolHpW]) : '';
                $wsid  = ($kolSiswaW !== null && isset($wRow[$kolSiswaW])) ? trim((string) $wRow[$kolSiswaW]) : '';
                $wkid  = ($kolKelasW !== null && isset($wRow[$kolKelasW])) ? trim((string) $wRow[$kolKelasW]) : '';

                if ($wkid === '' && $wsid !== '' && isset($petaSiswa[$wsid]['kelas_id'])) {
                    $wkid = (string) $petaSiswa[$wsid]['kelas_id'];
                }

                $namaKelasW = ($wkid !== '' && isset($petaKelas[$wkid])) ? $petaKelas[$wkid] : ($wkid !== '' ? 'Kelas ' . $wkid : '');
                $tgkAngka = $ekstrakTingkat($namaKelasW !== '' ? $namaKelasW : $wkid);

                if ($tgkAngka !== '' && isset($countPerKelas[$tgkAngka])) {
                    $countPerKelas[$tgkAngka]++;
                } else {
                    $countTanpaKelas++;
                }

                $infoAnak = '-';
                if ($wsid !== '' && isset($petaSiswa[$wsid])) {
                    $sObj = $petaSiswa[$wsid];
                    $infoAnak = $sObj['nama_siswa'] . ($sObj['nis'] !== '' ? ' (' . $sObj['nis'] . ')' : '');
                } elseif ($wsid !== '') {
                    $infoAnak = 'Siswa #' . $wsid;
                }

                $semuaWali[] = [
                    'id'            => $wid,
                    'id_wali_tampil'=> $wkode,
                    'nama_wali'     => $wnama,
                    'no_hp'         => $whp,
                    'info_anak'     => $infoAnak,
                    'kelas_label'   => $namaKelasW !== '' ? $namaKelasW : 'Belum Diatur',
                    'tingkat_angka' => $tgkAngka,
                ];
            }
        } catch (Throwable $e) {
            $pesanError = $e->getMessage();
        }
    }
}

$waliTampil = [];
if ($filterWali === 'semua') {
    $waliTampil = $semuaWali;
} elseif ($filterWali === 'tanpa_kelas') {
    $waliTampil = array_values(array_filter(
        $semuaWali,
        static fn(array $w): bool => $w['tingkat_angka'] === ''
    ));
} elseif (preg_match('/^[1-6]$/', $filterWali)) {
    $waliTampil = array_values(array_filter(
        $semuaWali,
        static fn(array $w): bool => $w['tingkat_angka'] === $filterWali
    ));
}

$tokenCsrf = function_exists('inputTokenKeamanan') ? inputTokenKeamanan() : '';
$rombelHint = [
    '1' => 'Rombel 1A – 1C',
    '2' => 'Rombel 2A – 2C',
    '3' => 'Rombel 3A – 3C',
    '4' => 'Rombel 4A – 4C',
    '5' => 'Rombel 5A – 5C',
    '6' => 'Rombel 6A – 6C',
];
?>

<div class="d-flex flex-column gap-4 ak-reveal ak-visible">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div>
      <h1 class="h4 fw-bold text-tosca-dark mb-1">Data Wali Murid</h1>
      <p class="text-muted small mb-0">Tambah data wali murid dan pilih kotak kelas (1–6 / rombel A–C) untuk melihat data orang tua / wali murid sesuai kelas anak.</p>
    </div>
    <a href="index.php?halaman=beranda" class="btn btn-outline-secondary btn-sm bg-white rounded-3 px-3">
      &larr; Kembali ke Beranda
    </a>
  </div>

  <?php if ($pesanSukses !== null): ?>
    <div class="alert alert-success alert-dismissible fade show rounded-3 mb-0" role="alert">
      <i class="bi bi-check-circle-fill me-2"></i><?= $escape($pesanSukses); ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
  <?php endif; ?>

  <?php if ($pesanError !== null): ?>
    <div class="alert alert-warning alert-dismissible fade show rounded-3 mb-0" role="alert">
      <i class="bi bi-exclamation-triangle-fill me-2"></i><?= $escape($pesanError); ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
  <?php endif; ?>

  <section class="card akademika-card border-0 rounded-4">
    <div class="card-body p-4">
      <h2 class="h6 fw-bold text-tosca-dark mb-1">Tambah Data Wali Murid</h2>
      <p class="text-muted small mb-3">Isi ID dan nama wali murid lalu kaitkan dengan siswa / kelas anak kemudian klik Simpan.</p>

      <form method="POST" class="row g-3 align-items-end">
        <?= $tokenCsrf; ?>
        <input type="hidden" name="aksi_wali" value="tambah">

        <div class="col-12 col-md-2">
          <label for="idWaliMuridInput" class="form-label small fw-semibold text-tosca-dark">ID Wali Murid</label>
          <input type="text" id="idWaliMuridInput" name="id_wali_murid" class="form-control" value="<?= $escape($idWaliInput); ?>" placeholder="Contoh: WM001">
        </div>

        <div class="col-12 col-md-3">
          <label for="namaWaliInput" class="form-label small fw-semibold text-tosca-dark">Nama Wali Murid <span class="text-danger">*</span></label>
          <input type="text" id="namaWaliInput" name="nama_wali" class="form-control" value="<?= $escape($namaWaliInput); ?>" placeholder="Contoh: Budi Santoso" required>
        </div>

        <div class="col-12 col-md-2">
          <label for="noHpWaliInput" class="form-label small fw-semibold text-tosca-dark">No. HP / Kontak</label>
          <input type="text" id="noHpWaliInput" name="no_hp" class="form-control" value="<?= $escape($noHpInput); ?>" placeholder="Contoh: 081234567890">
        </div>

        <div class="col-12 col-md-3">
          <label for="siswaWaliSelect" class="form-label small fw-semibold text-tosca-dark">Siswa / Anak</label>
          <select id="siswaWaliSelect" name="siswa_id" class="form-select">
            <option value="">-- Pilih Siswa --</option>
            <?php foreach ($daftarSiswa as $swOpt): ?>
              <?php $swIdOpt = (string) $swOpt['id']; ?>
              <option value="<?= $escape($swIdOpt); ?>" data-kelas-id="<?= $escape((string) $swOpt['kelas_id']); ?>" <?= $siswaIdInput === $swIdOpt ? 'selected' : ''; ?>>
                <?= $escape((string) $swOpt['nama_siswa']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-12 col-md-2">
          <label for="kelasWaliSelect" class="form-label small fw-semibold text-tosca-dark">Kelas Anak</label>
          <select id="kelasWaliSelect" name="kelas_id" class="form-select">
            <option value="">-- Pilih Kelas --</option>
            <?php foreach ($daftarKelas as $klOpt): ?>
              <?php $klIdOpt = (string) $klOpt['id']; ?>
              <option value="<?= $escape($klIdOpt); ?>" <?= $kelasIdInput === $klIdOpt ? 'selected' : ''; ?>>
                <?= $escape((string) $klOpt['nama_kelas']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-12 d-flex justify-content-end">
          <button type="submit" class="btn btn-tosca fw-semibold px-4 rounded-3">
            <i class="bi bi-person-plus me-1"></i> Simpan Data Wali Murid
          </button>
        </div>
      </form>
    </div>
  </section>

  <section class="card akademika-card border-0 rounded-4">
    <div class="card-body p-4">
      <h2 class="h6 fw-bold text-tosca-dark mb-1">Data Wali Murid Per Kelas</h2>
      <p class="text-muted small mb-3">Klik salah satu kotak kelas untuk membuka daftar wali murid sesuai kelas anak (termasuk rombel A – C).</p>

      <div class="row g-3 mb-3">
        <?php foreach (['1', '2', '3', '4', '5', '6'] as $tgkBox): ?>
          <?php $jmlWaliBox = (int) $countPerKelas[$tgkBox]; ?>
          <div class="col-6 col-md-4 col-lg-2">
            <a href="index.php?halaman=wali_murid&amp;filter=<?= $tgkBox; ?>"
               class="d-block text-center text-decoration-none p-3 rounded-3 border bg-white h-100 <?= $filterWali === $tgkBox ? 'border-primary fw-bold text-tosca-dark' : 'text-tosca-dark'; ?>">
              <div class="fw-bold">Kelas <?= $tgkBox; ?></div>
              <div class="small text-muted mb-2"><?= $escape($rombelHint[$tgkBox]); ?></div>
              <span class="badge rounded-pill <?= $jmlWaliBox > 0 ? 'text-bg-primary' : 'text-bg-light border text-muted'; ?>">
                <?= $jmlWaliBox; ?> Wali
              </span>
            </a>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="row g-2">
        <div class="col-12 col-md-6">
          <a href="index.php?halaman=wali_murid&amp;filter=tanpa_kelas"
             class="btn btn-light border w-100 py-2 rounded-3 small fw-semibold">
            <i class="bi bi-folder2-open me-1"></i> Lihat Wali Murid Belum Ada Kelas Anak (<?= (int) $countTanpaKelas; ?>)
          </a>
        </div>
        <div class="col-12 col-md-6">
          <a href="index.php?halaman=wali_murid&amp;filter=semua"
             class="btn btn-light border w-100 py-2 rounded-3 small fw-semibold">
            <i class="bi bi-people me-1"></i> Lihat Semua Data Wali Murid (<?= count($semuaWali); ?>)
          </a>
        </div>
      </div>

      <?php if ($filterWali !== ''): ?>
        <div class="mt-4 pt-3 border-top">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <h3 class="h6 fw-bold text-tosca-dark mb-0">
              Daftar Wali Murid (<?= count($waliTampil); ?>)
            </h3>
            <a href="index.php?halaman=wali_murid" class="btn btn-sm btn-outline-secondary">Tutup Daftar</a>
          </div>

          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th style="width: 50px;">No</th>
                  <th>ID Wali</th>
                  <th>Nama Wali Murid</th>
                  <th>No. HP / Kontak</th>
                  <th>Siswa / Anak</th>
                  <th>Kelas Anak</th>
                  <th class="text-end" style="width: 90px;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if ($waliTampil === []): ?>
                  <tr>
                    <td colspan="7" class="text-center text-muted py-3">Belum ada data wali murid pada pilihan ini.</td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($waliTampil as $idxW => $wItem): ?>
                    <tr>
                      <td><?= $idxW + 1; ?></td>
                      <td class="fw-semibold"><?= $escape($wItem['id_wali_tampil']); ?></td>
                      <td class="fw-semibold text-tosca-dark"><?= $escape($wItem['nama_wali']); ?></td>
                      <td><?= $wItem['no_hp'] !== '' ? $escape($wItem['no_hp']) : '<span class="text-muted">-</span>'; ?></td>
                      <td><?= $escape($wItem['info_anak']); ?></td>
                      <td><?= $escape($wItem['kelas_label']); ?></td>
                      <td class="text-end">
                        <form method="POST" class="d-inline" onsubmit="return confirm('Hapus data wali murid ini?');">
                          <?= $tokenCsrf; ?>
                          <input type="hidden" name="aksi_wali" value="hapus">
                          <input type="hidden" name="id_wali" value="<?= $escape($wItem['id']); ?>">
                          <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const selectSiswa = document.getElementById('siswaWaliSelect');
  const selectKelas = document.getElementById('kelasWaliSelect');
  if (selectSiswa && selectKelas) {
    selectSiswa.addEventListener('change', function () {
      const opt = selectSiswa.options[selectSiswa.selectedIndex];
      const kId = opt ? (opt.getAttribute('data-kelas-id') || '') : '';
      if (kId !== '') {
        selectKelas.value = kId;
      }
    });
  }
});
</script>