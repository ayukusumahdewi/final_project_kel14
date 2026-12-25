<?php

declare(strict_types=1);

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if ($roleCek !== 'guru') {
    echo '<div class="alert alert-danger rounded-3">Akses ditolak. Halaman ini khusus Guru.</div>';
    return;
}

$escape = static function (?string $teks): string {
    if (function_exists('escapeHtml')) {
        return (string) escapeHtml($teks);
    }
    return htmlspecialchars((string) ($teks ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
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

$ambilKolom = static function (?PDO $dbConn, string $tabel): array {
    if (!($dbConn instanceof PDO) || !preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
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

$pilihKolom = static function (array $kolom, array $kandidat): ?string {
    foreach ($kandidat as $k) {
        if (in_array($k, $kolom, true)) {
            return $k;
        }
    }
    return null;
};

$normalisasiKodeKelas = static function (string $teks): string {
    $bersih = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $teks) ?? '');
    if (preg_match('/^([1-6])([A-C])$/', $bersih, $m)) {
        return $m[1] . $m[2];
    }
    return '';
};

$pdoKoneksi = (isset($pdo) && $pdo instanceof PDO) ? $pdo : null;

$daftarKode18Kelas = [];
foreach (['1', '2', '3', '4', '5', '6'] as $tingkat) {
    foreach (['A', 'B', 'C'] as $rombel) {
        $daftarKode18Kelas[] = $tingkat . $rombel;
    }
}

$waliPerKodeKelas  = [];
$kelasIdPerKode    = [];
$kelasIdKeKode     = [];
$guruNamaById      = [];
$guruNipById       = [];
$guruNamaByNip     = [];
$siswaPerKodeKelas = [];
$pesanErrorDb      = '';

if ($pdoKoneksi instanceof PDO) {
    try {
        if ($adaTabel($pdoKoneksi, 'guru')) {
            $kolGuru     = $ambilKolom($pdoKoneksi, 'guru');
            $kolGuruPk   = $pilihKolom($kolGuru, ['id', 'id_guru']);
            $kolGuruNama = $pilihKolom($kolGuru, ['nama_guru', 'nama_lengkap', 'nama']);
            $kolGuruNip  = $pilihKolom($kolGuru, ['nip', 'id_guru', 'kode_guru']);
            $kolGuruUid  = $pilihKolom($kolGuru, ['user_id', 'id_user']);

            $stmtG = $pdoKoneksi->query('SELECT * FROM `guru`');
            if ($stmtG) {
                foreach ($stmtG->fetchAll(PDO::FETCH_ASSOC) as $gRow) {
                    $namaG = ($kolGuruNama !== null && !empty($gRow[$kolGuruNama])) ? trim((string) $gRow[$kolGuruNama]) : '';
                    $nipG  = ($kolGuruNip !== null && !empty($gRow[$kolGuruNip])) ? trim((string) $gRow[$kolGuruNip]) : '';

                    if ($kolGuruPk !== null && !empty($gRow[$kolGuruPk])) {
                        $gid = (string) $gRow[$kolGuruPk];
                        if ($namaG !== '') {
                            $guruNamaById[$gid] = $namaG;
                        }
                        if ($nipG !== '') {
                            $guruNipById[$gid] = $nipG;
                        }
                    }
                    if ($kolGuruUid !== null && !empty($gRow[$kolGuruUid])) {
                        $uidG = (string) $gRow[$kolGuruUid];
                        if ($namaG !== '' && !isset($guruNamaById[$uidG])) {
                            $guruNamaById[$uidG] = $namaG;
                        }
                    }
                    if ($nipG !== '' && $namaG !== '') {
                        $guruNamaByNip[strtolower($nipG)] = $namaG;
                    }
                }
            }
        }

        if ($adaTabel($pdoKoneksi, 'users')) {
            $kolUsers    = $ambilKolom($pdoKoneksi, 'users');
            $kolUserNama = $pilihKolom($kolUsers, ['nama_lengkap', 'nama']);
            $kolUserUsn  = $pilihKolom($kolUsers, ['username']);
            if ($kolUserNama !== null) {
                $stmtU = $pdoKoneksi->query('SELECT * FROM `users`');
                if ($stmtU) {
                    foreach ($stmtU->fetchAll(PDO::FETCH_ASSOC) as $uRow) {
                        $uidU  = (string) ($uRow['id'] ?? '');
                        $namaU = trim((string) ($uRow[$kolUserNama] ?? ''));
                        $usnU  = ($kolUserUsn !== null) ? trim((string) ($uRow[$kolUserUsn] ?? '')) : '';
                        if ($uidU !== '' && $namaU !== '' && !isset($guruNamaById[$uidU])) {
                            $guruNamaById[$uidU] = $namaU;
                        }
                        if ($usnU !== '' && $namaU !== '' && !isset($guruNamaByNip[strtolower($usnU)])) {
                            $guruNamaByNip[strtolower($usnU)] = $namaU;
                        }
                    }
                }
            }
        }

        if ($adaTabel($pdoKoneksi, 'kelas')) {
            $kolKelas     = $ambilKolom($pdoKoneksi, 'kelas');
            $kolKelasPk   = $pilihKolom($kolKelas, ['id', 'id_kelas']);
            $kolKelasKode = $pilihKolom($kolKelas, ['nama_kelas', 'kode_kelas', 'kelas']);
            $kolWaliNama  = $pilihKolom($kolKelas, ['nama_wali_kelas', 'wali_kelas']);
            $kolWaliNip   = $pilihKolom($kolKelas, ['nip_wali_kelas', 'nip_guru', 'nip']);
            $kolWaliGuru  = $pilihKolom($kolKelas, ['wali_kelas_id', 'guru_id', 'id_guru']);

            $stmtK = $pdoKoneksi->query('SELECT * FROM `kelas`');
            if ($stmtK) {
                foreach ($stmtK->fetchAll(PDO::FETCH_ASSOC) as $kRow) {
                    $kandidatKode = '';
                    if ($kolKelasKode !== null && !empty($kRow[$kolKelasKode])) {
                        $kandidatKode = (string) $kRow[$kolKelasKode];
                    }
                    $kode18 = $normalisasiKodeKelas($kandidatKode);
                    if ($kode18 === '') {
                        continue;
                    }

                    if ($kolKelasPk !== null && isset($kRow[$kolKelasPk]) && (string) $kRow[$kolKelasPk] !== '') {
                        $kidStr = (string) $kRow[$kolKelasPk];
                        $kelasIdPerKode[$kode18] = $kidStr;
                        $kelasIdKeKode[$kidStr]  = $kode18;
                    }

                    $namaWali = '';
                    $nipWali  = '';

                    if ($kolWaliNip !== null && !empty($kRow[$kolWaliNip])) {
                        $nipWali = trim((string) $kRow[$kolWaliNip]);
                    }

                    if ($kolWaliNama !== null && !empty($kRow[$kolWaliNama])) {
                        $rawWali = trim((string) $kRow[$kolWaliNama]);
                        if (ctype_digit($rawWali) && isset($guruNamaById[$rawWali])) {
                            $namaWali = $guruNamaById[$rawWali];
                            if ($nipWali === '' && isset($guruNipById[$rawWali])) {
                                $nipWali = $guruNipById[$rawWali];
                            }
                        } elseif (isset($guruNamaByNip[strtolower($rawWali)])) {
                            $nipWali  = $rawWali;
                            $namaWali = $guruNamaByNip[strtolower($rawWali)];
                        } else {
                            $namaWali = $rawWali;
                        }
                    }

                    if ($namaWali === '' && $kolWaliGuru !== null && !empty($kRow[$kolWaliGuru])) {
                        $gidRef = trim((string) $kRow[$kolWaliGuru]);
                        if (isset($guruNamaById[$gidRef])) {
                            $namaWali = $guruNamaById[$gidRef];
                        }
                        if ($nipWali === '' && isset($guruNipById[$gidRef])) {
                            $nipWali = $guruNipById[$gidRef];
                        }
                    }

                    if ($namaWali === '' && $nipWali !== '' && isset($guruNamaByNip[strtolower($nipWali)])) {
                        $namaWali = $guruNamaByNip[strtolower($nipWali)];
                    }

                    $waliPerKodeKelas[$kode18] = [
                        'nama' => $namaWali,
                        'nip'  => $nipWali,
                    ];
                }
            }
        }

        if ($adaTabel($pdoKoneksi, 'siswa')) {
            $kolSiswa     = $ambilKolom($pdoKoneksi, 'siswa');
            $kolSiswaNis  = $pilihKolom($kolSiswa, ['nis', 'nisn']);
            $kolSiswaNama = $pilihKolom($kolSiswa, ['nama_siswa', 'nama_lengkap', 'nama']);
            $kolSiswaKls  = $pilihKolom($kolSiswa, ['kelas', 'nama_kelas', 'kode_kelas']);
            $kolSiswaKid  = $pilihKolom($kolSiswa, ['kelas_id', 'id_kelas']);

            $stmtS = $pdoKoneksi->query('SELECT * FROM `siswa`');
            if ($stmtS) {
                foreach ($stmtS->fetchAll(PDO::FETCH_ASSOC) as $sRow) {
                    $kode18 = '';

                    if ($kolSiswaKls !== null && !empty($sRow[$kolSiswaKls])) {
                        $kode18 = $normalisasiKodeKelas((string) $sRow[$kolSiswaKls]);
                    }
                    if ($kode18 === '' && $kolSiswaKid !== null && !empty($sRow[$kolSiswaKid])) {
                        $kidS = (string) $sRow[$kolSiswaKid];
                        if (isset($kelasIdKeKode[$kidS])) {
                            $kode18 = $kelasIdKeKode[$kidS];
                        } else {
                            $kode18 = $normalisasiKodeKelas($kidS);
                        }
                    }

                    if ($kode18 === '') {
                        continue;
                    }

                    $nisS  = ($kolSiswaNis !== null && !empty($sRow[$kolSiswaNis])) ? trim((string) $sRow[$kolSiswaNis]) : '-';
                    $namaS = ($kolSiswaNama !== null && !empty($sRow[$kolSiswaNama])) ? trim((string) $sRow[$kolSiswaNama]) : '-';

                    $siswaPerKodeKelas[$kode18][] = [
                        'nis'  => $nisS,
                        'nama' => $namaS,
                    ];
                }
            }
        }
    } catch (Throwable $e) {
        $pesanErrorDb = 'Kendala memuat data kelas/siswa: ' . $e->getMessage();
    }
}

$kelasAktif = isset($_GET['kelas']) && is_string($_GET['kelas'])
    ? $normalisasiKodeKelas($_GET['kelas'])
    : '';
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2 ak-reveal">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">
      <?= $kelasAktif !== '' ? 'Data Siswa Kelas ' . $escape($kelasAktif) : 'Data Wali Kelas &amp; Siswa (1A – 6C)'; ?>
    </h1>
    <p class="text-muted small mb-0">
      <?= $kelasAktif !== ''
          ? 'Daftar siswa untuk kelas yang dipilih beserta nama wali kelasnya.'
          : 'Pilih salah satu dari 18 kotak kelas di bawah untuk membuka data siswa kelas tersebut.'; ?>
    </p>
  </div>

  <?php if ($kelasAktif !== ''): ?>
    <a href="index.php?halaman=kelas" class="btn btn-outline-tosca btn-sm">
      <i class="bi bi-arrow-left me-1"></i> Kembali ke Data Wali Kelas
    </a>
  <?php else: ?>
    <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm">
      <i class="bi bi-arrow-left me-1"></i> Kembali ke Beranda
    </a>
  <?php endif; ?>
</div>

<?php if ($pesanErrorDb !== ''): ?>
  <div class="alert alert-danger rounded-3 mb-4" role="alert">
    <?= $escape($pesanErrorDb); ?>
  </div>
<?php endif; ?>

<?php if ($kelasAktif === ''): ?>
  <div class="card akademika-card border-0 shadow-sm rounded-4 ak-reveal">
    <div class="card-body p-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 pb-2 border-bottom gap-2">
        <div>
          <h2 class="h5 fw-bold text-tosca-dark mb-0">Daftar 18 Kelas (1A s.d. 6C)</h2>
          <small class="text-muted">Nama wali kelas tertera di bawah nama kelas di dalam setiap kotak</small>
        </div>
        <span class="badge rounded-pill bg-tosca-gradient px-3 py-2">18 Kelas</span>
      </div>

      <div class="row g-3">
        <?php foreach ($daftarKode18Kelas as $kodeKls): ?>
          <?php
            $waliInfo  = $waliPerKodeKelas[$kodeKls] ?? ['nama' => '', 'nip' => ''];
            $namaWali  = trim((string) ($waliInfo['nama'] ?? ''));
            $nipWali   = trim((string) ($waliInfo['nip'] ?? ''));
            $listSiswa = $siswaPerKodeKelas[$kodeKls] ?? [];
            $jmlSiswa  = count($listSiswa);
          ?>
          <div class="col-6 col-sm-4 col-md-3 col-lg-2">
            <a href="index.php?halaman=kelas&amp;kelas=<?= $escape($kodeKls); ?>"
               class="card akademika-card akademika-card-hover text-decoration-none h-100 border">
              <div class="card-body p-3 d-flex flex-column justify-content-between text-center">
                <div>
                  <div class="fw-bold text-tosca-dark fs-4 mb-1">Kelas <?= $escape($kodeKls); ?></div>
                  <div class="small fw-semibold <?= $namaWali !== '' ? 'text-dark' : 'text-muted fst-italic'; ?>">
                    <?= $namaWali !== '' ? $escape($namaWali) : 'Belum ada wali kelas'; ?>
                  </div>
                  <?php if ($nipWali !== ''): ?>
                    <div class="text-muted" style="font-size: 0.72rem;">NIP/ID: <?= $escape($nipWali); ?></div>
                  <?php endif; ?>
                </div>

                <div class="mt-3 pt-2 border-top">
                  <span class="badge rounded-pill <?= $jmlSiswa > 0 ? 'text-bg-success' : 'text-bg-light text-muted border'; ?>">
                    <?= $jmlSiswa; ?> Siswa
                  </span>
                </div>
              </div>
            </a>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
<?php else: ?>
  <?php
    $waliDetail  = $waliPerKodeKelas[$kelasAktif] ?? ['nama' => '', 'nip' => ''];
    $siswaDetail = $siswaPerKodeKelas[$kelasAktif] ?? [];
  ?>
  <div class="card akademika-card border-0 shadow-sm rounded-4 ak-reveal">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4 rounded-top-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div>
        <h2 class="h5 fw-bold mb-0">Data Siswa Kelas <?= $escape($kelasAktif); ?></h2>
        <small class="opacity-90">
          Wali Kelas: <strong><?= $waliDetail['nama'] !== '' ? $escape($waliDetail['nama']) : 'Belum ditetapkan'; ?></strong>
          <?= $waliDetail['nip'] !== '' ? ' (NIP/ID: ' . $escape($waliDetail['nip']) . ')' : ''; ?>
        </small>
      </div>
      <span class="badge rounded-pill bg-light text-dark px-3 py-2"><?= count($siswaDetail); ?> Siswa</span>
    </div>

    <div class="card-body p-4">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light">
            <tr>
              <th style="width: 70px;">No</th>
              <th style="width: 160px;">NIS</th>
              <th>Nama Siswa</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($siswaDetail === []): ?>
              <tr>
                <td colspan="3" class="text-center text-muted py-4">
                  Belum ada data siswa pada Kelas <?= $escape($kelasAktif); ?>.
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($siswaDetail as $i => $sw): ?>
                <tr>
                  <td><?= $i + 1; ?></td>
                  <td class="fw-semibold"><?= $escape((string) ($sw['nis'] ?? '-')); ?></td>
                  <td><?= $escape((string) ($sw['nama'] ?? '-')); ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
<?php endif; ?>