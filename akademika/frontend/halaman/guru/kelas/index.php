<?php

declare(strict_types=1);

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if (!in_array($roleCek, ['guru', 'admin', 'kepala_sekolah'], true)) {
    echo '<div class="alert alert-danger rounded-3">Akses ditolak. Halaman ini khusus Guru / Wali Kelas.</div>';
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

$normNama = static function (string $s): string {
    $s = strtolower(trim($s));
    return preg_replace('/\s+/', ' ', $s) ?? $s;
};

$userIdLogin   = (int) ($_SESSION['user_id'] ?? ($_SESSION['id_user'] ?? 0));
$usernameLogin = trim((string) ($_SESSION['username'] ?? ''));
$namaLogin     = trim((string) ($namaLengkap ?? ($_SESSION['nama_lengkap'] ?? ($_SESSION['nama'] ?? ''))));

$guruIdLogin   = 0;
$namaGuruLogin = $namaLogin;
$guruById      = [];
$guruByUserId  = [];
$guruByNama    = [];
$semuaDataGuru = [];

try {
    if ($adaTabel($pdo, 'guru')) {
        $kolGuru  = $ambilKolom($pdo, 'guru');
        $kolNipG  = in_array('nip', $kolGuru, true)
            ? 'nip'
            : (in_array('nip_guru', $kolGuru, true) ? 'nip_guru' : (in_array('nuptk', $kolGuru, true) ? 'nuptk' : null));
        $kolNamaG = in_array('nama_guru', $kolGuru, true)
            ? 'nama_guru'
            : (in_array('nama_lengkap', $kolGuru, true) ? 'nama_lengkap' : (in_array('nama', $kolGuru, true) ? 'nama' : null));

        $stmtAllG = $pdo->query('SELECT * FROM `guru` ORDER BY `id` ASC');
        $rowsAllG = $stmtAllG ? ($stmtAllG->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];

        foreach ($rowsAllG as $rg) {
            $gid       = (int) ($rg['id'] ?? 0);
            $uidG      = isset($rg['user_id']) ? (int) $rg['user_id'] : 0;
            $nipG      = $kolNipG !== null ? trim((string) ($rg[$kolNipG] ?? '')) : '';
            $namaBaris = $kolNamaG !== null ? trim((string) ($rg[$kolNamaG] ?? '')) : '';

            $infoG = [
                'id'        => $gid,
                'user_id'   => $uidG,
                'nip'       => $nipG,
                'nama_guru' => $namaBaris,
            ];

            $semuaDataGuru[] = $infoG;
            if ($gid > 0) {
                $guruById[$gid] = $infoG;
            }
            if ($uidG > 0) {
                $guruByUserId[$uidG] = $infoG;
            }
            if ($namaBaris !== '') {
                $guruByNama[$normNama($namaBaris)] = $infoG;
            }

            $cocokUid  = ($userIdLogin > 0 && $uidG > 0 && $uidG === $userIdLogin);
            $cocokNip  = ($usernameLogin !== '' && $nipG !== '' && strcasecmp($nipG, $usernameLogin) === 0);
            $cocokNama = ($namaLogin !== '' && $namaBaris !== '' && $normNama($namaBaris) === $normNama($namaLogin));

            if ($cocokUid || $cocokNip || $cocokNama) {
                $guruIdLogin = $gid;
                if ($namaBaris !== '') {
                    $namaGuruLogin = $namaBaris;
                }
            }
        }
    }
} catch (Throwable) {
    // Abaikan jika gagal membaca tabel guru
}

$cariGuruUntukKelas = static function (int $wkId, string $wkNama) use ($guruById, $guruByUserId, $guruByNama, $semuaDataGuru, $normNama): ?array {
    if ($wkId > 0 && isset($guruById[$wkId])) {
        return $guruById[$wkId];
    }
    if ($wkId > 0 && isset($guruByUserId[$wkId])) {
        return $guruByUserId[$wkId];
    }
    if ($wkNama !== '' && $wkNama !== '-') {
        $key = $normNama($wkNama);
        if (isset($guruByNama[$key])) {
            return $guruByNama[$key];
        }
        foreach ($semuaDataGuru as $dg) {
            $namaDg = $normNama((string) ($dg['nama_guru'] ?? ''));
            if ($namaDg !== '' && (str_contains($namaDg, $key) || str_contains($key, $namaDg))) {
                return $dg;
            }
        }
    }
    return null;
};

$daftarSemuaKelas  = [];
$daftarKelasDiampu = [];

try {
    if ($adaTabel($pdo, 'kelas')) {
        $stmtK = $pdo->query('SELECT * FROM `kelas` ORDER BY `id` ASC');
        $rowsK = $stmtK ? ($stmtK->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];

        foreach ($rowsK as $rk) {
            $kid     = (int) ($rk['id'] ?? 0);
            $kodeK   = trim((string) ($rk['kode_kelas'] ?? ''));
            $namaK   = trim((string) ($rk['nama_kelas'] ?? ($kodeK !== '' ? $kodeK : "Kelas #{$kid}")));
            $wkId    = (int) ($rk['wali_kelas_id'] ?? 0);
            $wkNmKol = trim((string) ($rk['wali_kelas'] ?? ''));

            $guruCocok = $cariGuruUntukKelas($wkId, $wkNmKol);
            $wkTampil  = $wkNmKol !== ''
                ? $wkNmKol
                : (($guruCocok !== null && ($guruCocok['nama_guru'] ?? '') !== '') ? (string) $guruCocok['nama_guru'] : '-');

            $nipWk = ($guruCocok !== null && trim((string) ($guruCocok['nip'] ?? '')) !== '')
                ? trim((string) $guruCocok['nip'])
                : '-';

            $itemKelas = [
                'id'            => $kid,
                'kode_kelas'    => $kodeK,
                'nama_kelas'    => $namaK,
                'wali_kelas_id' => $wkId,
                'wali_kelas'    => $wkTampil,
                'nip_wali'      => $nipWk,
                'guru_id_cocok' => (int) ($guruCocok['id'] ?? 0),
            ];

            $daftarSemuaKelas[$kid] = $itemKelas;

            $cocokWaliId   = ($guruIdLogin > 0 && ((int) $itemKelas['guru_id_cocok'] === $guruIdLogin || $wkId === $guruIdLogin));
            $cocokWaliNama = ($namaGuruLogin !== '' && $wkTampil !== '-' && $normNama($wkTampil) === $normNama($namaGuruLogin));

            if (in_array($roleCek, ['admin', 'kepala_sekolah'], true) || $cocokWaliId || $cocokWaliNama) {
                $daftarKelasDiampu[$kid] = $itemKelas;
            }
        }
    }
} catch (Throwable $e) {
    echo '<div class="alert alert-warning rounded-3 small">Info data kelas: ' . $escape($e->getMessage()) . '</div>';
}

// Jika role guru dan tidak kebagian wali kelas: tampilkan Kelas, NIP, dan Nama Wali Kelas saja
if ($roleCek === 'guru' && $daftarKelasDiampu === []) {
    $daftarWaliKelasTampil = array_filter(
        $daftarSemuaKelas,
        static fn(array $k): bool => (int) ($k['wali_kelas_id'] ?? 0) > 0 || (string) ($k['wali_kelas'] ?? '-') !== '-'
    );
    ?>
    <div class="d-flex flex-column gap-4 ak-reveal">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
          <h1 class="h3 fw-bold text-tosca-dark mb-1">Data Wali Kelas</h1>
          <p class="text-muted small mb-0">Akun Anda saat ini belum bertugas sebagai wali kelas. Berikut daftar wali kelas yang terdaftar.</p>
        </div>
        <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm fw-semibold rounded-3 px-3 py-2">
          &larr; Kembali ke Beranda
        </a>
      </div>

      <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-tosca-gradient text-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
          <h2 class="h6 fw-bold mb-0"><i class="bi bi-person-check me-2"></i>Daftar Wali Kelas</h2>
          <span class="badge rounded-pill bg-light text-tosca-dark px-3 py-2 fw-semibold">
            <?= count($daftarWaliKelasTampil); ?> Wali Kelas
          </span>
        </div>
        <div class="card-body p-4">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th style="width: 60px;">No</th>
                  <th>Kelas</th>
                  <th>NIP</th>
                  <th>Nama Wali Kelas</th>
                </tr>
              </thead>
              <tbody>
                <?php if ($daftarWaliKelasTampil === []): ?>
                  <tr><td colspan="4" class="text-center text-muted py-4">Belum ada guru yang ditetapkan sebagai wali kelas.</td></tr>
                <?php else: ?>
                  <?php $noUrut = 1; ?>
                  <?php foreach ($daftarWaliKelasTampil as $wk): ?>
                    <tr>
                      <td><?= $noUrut++; ?></td>
                      <td class="fw-bold text-tosca-dark"><?= $escape((string) $wk['nama_kelas']); ?></td>
                      <td><?= $escape((string) $wk['nip_wali']); ?></td>
                      <td class="fw-semibold"><?= $escape((string) $wk['wali_kelas']); ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </section>
    </div>
    <?php
    return;
}

$kelasAktifId = isset($_GET['kelas_id']) ? (int) $_GET['kelas_id'] : 0;
if ($kelasAktifId <= 0 || !isset($daftarKelasDiampu[$kelasAktifId])) {
    $kelasAktifId = (int) array_key_first($daftarKelasDiampu);
}
$kelasAktifInfo = $daftarKelasDiampu[$kelasAktifId] ?? null;

$pesanKunci = null;
$statusTerkunciKelas = false;
$tabelNilaiAda = $adaTabel($pdo, 'nilai');
$kolomNilai    = $tabelNilaiAda ? $ambilKolom($pdo, 'nilai') : [];

$kolKunciNilai = null;
foreach (['terkunci', 'is_terkunci', 'dikunci', 'status_kunci', 'locked'] as $candKunci) {
    if (in_array($candKunci, $kolomNilai, true)) {
        $kolKunciNilai = $candKunci;
        break;
    }
}

$kolKelasNilai = null;
foreach (['kelas_id', 'id_kelas'] as $candKlsN) {
    if (in_array($candKlsN, $kolomNilai, true)) {
        $kolKelasNilai = $candKlsN;
        break;
    }
}

$kolSiswaNilai = null;
foreach (['siswa_id', 'id_siswa'] as $candSwN) {
    if (in_array($candSwN, $kolomNilai, true)) {
        $kolSiswaNilai = $candSwN;
        break;
    }
}

$kolMapelNilai = null;
foreach (['mata_pelajaran_id', 'mapel_id', 'id_mapel'] as $candMpN) {
    if (in_array($candMpN, $kolomNilai, true)) {
        $kolMapelNilai = $candMpN;
        break;
    }
}

$kolAngkaNilai = null;
foreach (['nilai_akhir', 'nilai', 'skor', 'rata_rata'] as $candAngN) {
    if (in_array($candAngN, $kolomNilai, true)) {
        $kolAngkaNilai = $candAngN;
        break;
    }
}

// Aksi kunci / buka kunci nilai kelas oleh Wali Kelas
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $kelasAktifId > 0 && in_array($roleCek, ['guru', 'admin'], true)) {
    $aksiKunci = trim((string) ($_POST['aksi_kunci'] ?? ''));
    if (in_array($aksiKunci, ['kunci_nilai', 'buka_kunci_nilai'], true)) {
        $nilaiKunciBaru = $aksiKunci === 'kunci_nilai' ? 1 : 0;
        if ($tabelNilaiAda && $kolKunciNilai !== null && $kolKelasNilai !== null) {
            try {
                $stmtUpdKunci = $pdo->prepare("UPDATE `nilai` SET `{$kolKunciNilai}` = :kunci WHERE `{$kolKelasNilai}` = :kid");
                $stmtUpdKunci->execute([
                    ':kunci' => $nilaiKunciBaru,
                    ':kid'   => $kelasAktifId,
                ]);
                $pesanKunci = [
                    'tipe' => 'success',
                    'teks' => $nilaiKunciBaru === 1
                        ? 'Nilai pada kelas ini berhasil dikunci.'
                        : 'Kunci nilai pada kelas ini berhasil dibuka.',
                ];
            } catch (Throwable $e) {
                $pesanKunci = ['tipe' => 'danger', 'teks' => 'Gagal memperbarui status kunci nilai: ' . $e->getMessage()];
            }
        } else {
            $_SESSION['kunci_nilai_kelas'][$kelasAktifId] = $nilaiKunciBaru === 1;
            $pesanKunci = [
                'tipe' => 'success',
                'teks' => $nilaiKunciBaru === 1
                    ? 'Status kunci nilai kelas dicatat sebagai TERKUNCI.'
                    : 'Status kunci nilai kelas dicatat sebagai TERBUKA.',
            ];
        }
    }
}

// Ambil daftar siswa kelas
$daftarSiswaKelas = [];
try {
    if ($kelasAktifId > 0 && $adaTabel($pdo, 'siswa')) {
        $kolSiswa = $ambilKolom($pdo, 'siswa');
        if (in_array('kelas_id', $kolSiswa, true)) {
            $kolNamaS = in_array('nama_siswa', $kolSiswa, true) ? '`nama_siswa`' : "CONCAT('Siswa #', `id`)";
            $kolNisS  = in_array('nis', $kolSiswa, true) ? '`nis`' : "''";
            $kolNisnS = in_array('nisn', $kolSiswa, true) ? '`nisn`' : "''";
            $kolJkS   = in_array('jenis_kelamin', $kolSiswa, true) ? '`jenis_kelamin`' : "''";
            $kolStatS = in_array('status_aktif', $kolSiswa, true) ? '`status_aktif`' : '1';

            $sqlS = "SELECT `id`, {$kolNisS} AS `nis`, {$kolNisnS} AS `nisn`, {$kolNamaS} AS `nama_siswa`, {$kolJkS} AS `jenis_kelamin`, {$kolStatS} AS `status_aktif`
                     FROM `siswa`
                     WHERE `kelas_id` = :kid
                     ORDER BY `id` ASC";
            $stmtS = $pdo->prepare($sqlS);
            $stmtS->execute([':kid' => $kelasAktifId]);
            $daftarSiswaKelas = $stmtS->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
    }
} catch (Throwable $e) {
    echo '<div class="alert alert-warning rounded-3 small">Info siswa kelas: ' . $escape($e->getMessage()) . '</div>';
}

// Ambil daftar mata pelajaran & KKM bila tersedia
$daftarMapel = [];
$kkmDefault  = 75.0;
if ($adaTabel($pdo, 'mata_pelajaran')) {
    try {
        $kolMp    = $ambilKolom($pdo, 'mata_pelajaran');
        $kolNamaM = in_array('nama_mapel', $kolMp, true)
            ? '`nama_mapel`'
            : (in_array('nama_mata_pelajaran', $kolMp, true) ? '`nama_mata_pelajaran`' : "CONCAT('Mapel #', `id`)");
        $kolKkmM  = in_array('kkm', $kolMp, true) ? '`kkm`' : '75';

        $stmtMp = $pdo->query("SELECT `id`, {$kolNamaM} AS `nama_mapel`, {$kolKkmM} AS `kkm` FROM `mata_pelajaran` ORDER BY `id` ASC");
        $daftarMapel = $stmtMp ? ($stmtMp->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
    } catch (Throwable) {
        $daftarMapel = [];
    }
}

// Ambil nilai per siswa & mapel jika tabel nilai tersedia
$nilaiSiswaMapel = [];
$jumlahNilaiTerisi = 0;
if ($tabelNilaiAda && $kolSiswaNilai !== null && $kolAngkaNilai !== null) {
    try {
        $sqlN = "SELECT * FROM `nilai`";
        $paramsN = [];
        if ($kolKelasNilai !== null && $kelasAktifId > 0) {
            $sqlN .= " WHERE `{$kolKelasNilai}` = :kid";
            $paramsN[':kid'] = $kelasAktifId;
        }
        $stmtN = $pdo->prepare($sqlN);
        $stmtN->execute($paramsN);
        $rowsN = $stmtN->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($rowsN as $rn) {
            $sid = (int) ($rn[$kolSiswaNilai] ?? 0);
            $mid = $kolMapelNilai !== null ? (int) ($rn[$kolMapelNilai] ?? 0) : 0;
            $val = $rn[$kolAngkaNilai] ?? null;

            if ($sid > 0 && $val !== null && $val !== '') {
                $nilaiSiswaMapel[$sid][$mid] = (float) $val;
                $jumlahNilaiTerisi++;
            }
            if ($kolKunciNilai !== null && (int) ($rn[$kolKunciNilai] ?? 0) === 1) {
                $statusTerkunciKelas = true;
            }
        }
    } catch (Throwable) {
        // Abaikan jika gagal memuat nilai
    }
}

if (!$statusTerkunciKelas && !empty($_SESSION['kunci_nilai_kelas'][$kelasAktifId])) {
    $statusTerkunciKelas = true;
}

$siswaRaporDipilihId = isset($_GET['rapor_siswa_id']) ? (int) $_GET['rapor_siswa_id'] : 0;
$siswaRaporDipilih   = null;
foreach ($daftarSiswaKelas as $swItem) {
    if ((int) ($swItem['id'] ?? 0) === $siswaRaporDipilihId) {
        $siswaRaporDipilih = $swItem;
        break;
    }
}
if ($siswaRaporDipilih === null && $daftarSiswaKelas !== []) {
    $siswaRaporDipilih = $daftarSiswaKelas[0];
}
?>

<style>
  @media print {
    .no-print, #sidebarUtama, nav, footer, .btn {
      display: none !important;
    }
    .card {
      box-shadow: none !important;
      border: 1px solid #ccc !important;
    }
  }
</style>

<div class="d-flex flex-column gap-4 ak-reveal">
  <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div>
        <h1 class="h5 fw-bold mb-0">
          <i class="bi bi-building me-2"></i>Wali Kelas &mdash; Kelas <?= $escape((string) ($kelasAktifInfo['nama_kelas'] ?? '')); ?>
        </h1>
        <small class="text-white-50">
          Wali Kelas: <?= $escape((string) ($kelasAktifInfo['wali_kelas'] ?? $namaGuruLogin)); ?>
          &middot; Status Nilai: <strong><?= $statusTerkunciKelas ? 'TERKUNCI' : 'TERBUKA'; ?></strong>
        </small>
      </div>

      <div class="d-flex flex-wrap align-items-center gap-2 no-print">
        <?php if (count($daftarKelasDiampu) > 1): ?>
          <form method="GET" class="d-flex align-items-center gap-1 m-0">
            <input type="hidden" name="halaman" value="kelas">
            <select name="kelas_id" class="form-select form-select-sm" onchange="this.form.submit()">
              <?php foreach ($daftarKelasDiampu as $dkOpt): ?>
                <?php $optKid = (int) $dkOpt['id']; ?>
                <option value="<?= $optKid; ?>" <?= $optKid === $kelasAktifId ? 'selected' : ''; ?>>
                  Kelas <?= $escape((string) $dkOpt['nama_kelas']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </form>
        <?php endif; ?>

        <?php if (in_array($roleCek, ['guru', 'admin'], true)): ?>
          <form method="POST" class="d-inline m-0">
            <input type="hidden" name="aksi_kunci" value="<?= $statusTerkunciKelas ? 'buka_kunci_nilai' : 'kunci_nilai'; ?>">
            <button type="submit" class="btn btn-sm <?= $statusTerkunciKelas ? 'btn-warning text-dark' : 'btn-light text-tosca-dark'; ?> fw-semibold rounded-3">
              <i class="bi <?= $statusTerkunciKelas ? 'bi-unlock' : 'bi-lock'; ?> me-1"></i>
              <?= $statusTerkunciKelas ? 'Buka Kunci Nilai' : 'Kunci Nilai'; ?>
            </button>
          </form>
        <?php endif; ?>

        <button type="button" class="btn btn-light btn-sm fw-semibold text-tosca-dark rounded-3" onclick="window.print()">
          <i class="bi bi-printer me-1"></i> Cetak Rapor
        </button>

        <a href="index.php?halaman=beranda" class="btn btn-outline-light btn-sm fw-semibold rounded-3">
          &larr; Beranda
        </a>
      </div>
    </div>

    <div class="card-body p-4 d-flex flex-column gap-4">
      <?php if ($pesanKunci !== null): ?>
        <div class="alert alert-<?= $escape($pesanKunci['tipe']); ?> rounded-3 mb-0">
          <?= $escape($pesanKunci['teks']); ?>
        </div>
      <?php endif; ?>

      <!-- Ringkasan Kelengkapan Nilai Kelas -->
      <?php
      $targetSelNilai = max(1, count($daftarSiswaKelas) * max(1, count($daftarMapel)));
      $persenLengkap  = $daftarSiswaKelas === [] ? 0 : min(100, (int) round(($jumlahNilaiTerisi / $targetSelNilai) * 100));
      ?>
      <div class="row g-3">
        <div class="col-md-4">
          <div class="border rounded-3 p-3 bg-light">
            <div class="text-muted small">Jumlah Siswa</div>
            <div class="h4 fw-bold text-tosca-dark mb-0"><?= count($daftarSiswaKelas); ?> Siswa</div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="border rounded-3 p-3 bg-light">
            <div class="text-muted small">Kelengkapan Input Nilai</div>
            <div class="h4 fw-bold text-tosca-dark mb-0"><?= $persenLengkap; ?>%</div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="border rounded-3 p-3 bg-light">
            <div class="text-muted small">Status Penguncian Nilai</div>
            <div class="h4 fw-bold <?= $statusTerkunciKelas ? 'text-danger' : 'text-success'; ?> mb-0">
              <?= $statusTerkunciKelas ? 'Terkunci' : 'Terbuka'; ?>
            </div>
          </div>
        </div>
      </div>

      <!-- Tabel Rekapitulasi Nilai Seluruh Mata Pelajaran & Kelengkapan -->
      <div>
        <h2 class="h6 fw-bold text-tosca-dark mb-3">
          <i class="bi bi-table me-1"></i> Rekapitulasi Nilai &amp; Kelengkapan Siswa
        </h2>

        <?php if ($daftarSiswaKelas === []): ?>
          <div class="alert alert-info mb-0 rounded-3">
            Belum ada data siswa di kelas <?= $escape((string) ($kelasAktifInfo['nama_kelas'] ?? '')); ?>.
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th style="width: 55px;">No</th>
                  <th>NIS</th>
                  <th>Nama Siswa</th>
                  <?php foreach ($daftarMapel as $mp): ?>
                    <th class="text-center"><?= $escape((string) $mp['nama_mapel']); ?></th>
                  <?php endforeach; ?>
                  <th class="text-center">Rata-Rata</th>
                  <th class="text-center">Kelengkapan</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($daftarSiswaKelas as $idx => $sw): ?>
                  <?php
                  $sidSw = (int) ($sw['id'] ?? 0);
                  $mapNilaiSw = $nilaiSiswaMapel[$sidSw] ?? [];
                  $jumlahMapelAcuan = max(1, count($daftarMapel));
                  $terisiSw = 0;
                  $totalNilaiSw = 0.0;

                  if ($daftarMapel !== []) {
                      foreach ($daftarMapel as $mp) {
                          $mid = (int) ($mp['id'] ?? 0);
                          if (isset($mapNilaiSw[$mid])) {
                              $terisiSw++;
                              $totalNilaiSw += (float) $mapNilaiSw[$mid];
                          }
                      }
                  } else {
                      $terisiSw = count($mapNilaiSw);
                      $totalNilaiSw = array_sum($mapNilaiSw);
                  }

                  $rataSw = $terisiSw > 0 ? round($totalNilaiSw / $terisiSw, 1) : null;
                  $lengkapSw = $terisiSw >= ($daftarMapel !== [] ? count($daftarMapel) : ($terisiSw > 0 ? $terisiSw : 1));
                  ?>
                  <tr>
                    <td><?= $idx + 1; ?></td>
                    <td class="fw-semibold"><?= $escape(trim((string) ($sw['nis'] ?? '')) !== '' ? (string) $sw['nis'] : '-'); ?></td>
                    <td class="fw-bold text-tosca-dark"><?= $escape((string) ($sw['nama_siswa'] ?? '-')); ?></td>
                    <?php foreach ($daftarMapel as $mp): ?>
                      <?php $mid = (int) ($mp['id'] ?? 0); ?>
                      <td class="text-center">
                        <?= isset($mapNilaiSw[$mid]) ? number_format((float) $mapNilaiSw[$mid], 1) : '<span class="text-muted">-</span>'; ?>
                      </td>
                    <?php endforeach; ?>
                    <td class="text-center fw-bold">
                      <?= $rataSw !== null ? number_format($rataSw, 1) : '-'; ?>
                    </td>
                    <td class="text-center">
                      <span class="badge rounded-pill <?= $lengkapSw && $terisiSw > 0 ? 'bg-success' : 'bg-warning text-dark'; ?>">
                        <?= $lengkapSw && $terisiSw > 0 ? 'Lengkap' : 'Belum Lengkap'; ?>
                      </span>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>

      <!-- Pratinjau Cetak Rapor Siswa -->
      <?php if ($siswaRaporDipilih !== null): ?>
        <div class="border rounded-4 p-4 bg-light">
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
              <h2 class="h6 fw-bold text-tosca-dark mb-1">
                <i class="bi bi-file-earmark-text me-1"></i> Rapor Siswa &mdash; <?= $escape((string) ($siswaRaporDipilih['nama_siswa'] ?? '')); ?>
              </h2>
              <small class="text-muted">
                NIS: <?= $escape((string) ($siswaRaporDipilih['nis'] ?? '-')); ?>
                &middot; Kelas: <?= $escape((string) ($kelasAktifInfo['nama_kelas'] ?? '-')); ?>
              </small>
            </div>

            <form method="GET" class="d-flex align-items-center gap-2 m-0 no-print">
              <input type="hidden" name="halaman" value="kelas">
              <input type="hidden" name="kelas_id" value="<?= $kelasAktifId; ?>">
              <select name="rapor_siswa_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <?php foreach ($daftarSiswaKelas as $swOpt): ?>
                  <?php $optSid = (int) ($swOpt['id'] ?? 0); ?>
                  <option value="<?= $optSid; ?>" <?= $optSid === (int) ($siswaRaporDipilih['id'] ?? 0) ? 'selected' : ''; ?>>
                    <?= $escape((string) ($swOpt['nama_siswa'] ?? '')); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </form>
          </div>

          <div class="table-responsive bg-white rounded-3 border">
            <table class="table table-sm align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th style="width: 50px;">No</th>
                  <th>Mata Pelajaran</th>
                  <th class="text-center">KKM</th>
                  <th class="text-center">Nilai</th>
                  <th class="text-center">Keterangan</th>
                </tr>
              </thead>
              <tbody>
                <?php if ($daftarMapel === []): ?>
                  <tr><td colspan="5" class="text-center text-muted py-3">Belum ada data mata pelajaran untuk rapor.</td></tr>
                <?php else: ?>
                  <?php
                  $sidRap = (int) ($siswaRaporDipilih['id'] ?? 0);
                  $mapRap = $nilaiSiswaMapel[$sidRap] ?? [];
                  ?>
                  <?php foreach ($daftarMapel as $mIdx => $mp): ?>
                    <?php
                    $midRap = (int) ($mp['id'] ?? 0);
                    $kkmRap = isset($mp['kkm']) && is_numeric($mp['kkm']) ? (float) $mp['kkm'] : $kkmDefault;
                    $valRap = $mapRap[$midRap] ?? null;
                    $tuntas = $valRap !== null && $valRap >= $kkmRap;
                    ?>
                    <tr>
                      <td><?= $mIdx + 1; ?></td>
                      <td class="fw-semibold"><?= $escape((string) $mp['nama_mapel']); ?></td>
                      <td class="text-center"><?= number_format($kkmRap, 0); ?></td>
                      <td class="text-center fw-bold"><?= $valRap !== null ? number_format($valRap, 1) : '-'; ?></td>
                      <td class="text-center">
                        <?php if ($valRap === null): ?>
                          <span class="badge bg-secondary">Belum Ada Nilai</span>
                        <?php else: ?>
                          <span class="badge <?= $tuntas ? 'bg-success' : 'bg-danger'; ?>">
                            <?= $tuntas ? 'Tuntas' : 'Belum Tuntas'; ?>
                          </span>
                        <?php endif; ?>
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