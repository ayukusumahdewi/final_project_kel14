<?php

declare(strict_types=1);

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if (!in_array($roleCek, ['wali_murid', 'admin'], true)) {
    echo '<div class="alert alert-danger rounded-3">Akses ditolak. Halaman ini khusus Wali Murid.</div>';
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

$formatNisAnak = static function (string $nilai, int $idFallback = 0): string {
    $bersih = strtoupper(trim($nilai));
    if (preg_match('/^NIS[-_]?(\d+)$/i', $bersih, $m)) {
        return 'NIS-' . str_pad($m[1], 3, '0', STR_PAD_LEFT);
    }
    if ($bersih !== '' && !ctype_digit($bersih)) {
        return $bersih;
    }
    $num = ctype_digit($bersih) ? (int) $bersih : $idFallback;
    return 'NIS-' . str_pad((string) max(1, $num), 3, '0', STR_PAD_LEFT);
};

$formatIdGuru = static function (string $nilai, int $idFallback = 0): string {
    $bersih = strtoupper(trim($nilai));
    if (preg_match('/^G[-_]?(\d+)$/i', $bersih, $m)) {
        return 'G' . str_pad($m[1], 3, '0', STR_PAD_LEFT);
    }
    if ($bersih !== '' && !ctype_digit($bersih)) {
        return $bersih;
    }
    $num = ctype_digit($bersih) ? (int) $bersih : $idFallback;
    return 'G' . str_pad((string) max(1, $num), 3, '0', STR_PAD_LEFT);
};

$formatIdKelas = static function (string $nilai, int $idFallback = 0): string {
    $bersih = strtoupper(trim($nilai));
    if ($bersih !== '' && !ctype_digit($bersih)) {
        return $bersih;
    }
    if (preg_match('/^KLS[-_]?(\d+)$/i', $bersih, $m)) {
        return 'KLS-' . str_pad($m[1], 3, '0', STR_PAD_LEFT);
    }
    $num = ctype_digit($bersih) ? (int) $bersih : $idFallback;
    return 'KLS-' . str_pad((string) max(1, $num), 3, '0', STR_PAD_LEFT);
};

$formatKodeNilai = static function (string $nisAnak, int $urutanNilai): string {
    if (preg_match('/(\d+)$/', trim($nisAnak), $m)) {
        $bagianNis = str_pad($m[1], 3, '0', STR_PAD_LEFT);
    } else {
        $bagianNis = '000';
    }
    $bagianUrut = str_pad((string) max(1, $urutanNilai), 3, '0', STR_PAD_LEFT);

    return 'N' . $bagianNis . '-' . $bagianUrut;
};

$formatJudulKolom = static function (string $kolom): string {
    $lower = strtolower(trim($kolom));
    $petaJudul = [
        'id'                => 'ID Nilai',
        'id_nilai'          => 'ID Nilai',
        'siswa_id'          => 'ID Siswa',
        'id_siswa'          => 'ID Siswa',
        'guru_id'           => 'ID Guru',
        'id_guru'           => 'ID Guru',
        'kelas_id'          => 'ID Kelas',
        'id_kelas'          => 'ID Kelas',
        'mata_pelajaran_id' => 'Mata Pelajaran',
        'id_mata_pelajaran' => 'Mata Pelajaran',
        'mapel_id'          => 'Mata Pelajaran',
        'nilai_tugas'       => 'Nilai Tugas',
        'nilai_uts'         => 'Nilai UTS',
        'nilai_uas'         => 'Nilai UAS',
        'nilai_akhir'       => 'Nilai Akhir',
        'predikat'          => 'Predikat',
        'status_kkm'        => 'Status KKM',
    ];

    if (isset($petaJudul[$lower])) {
        return $petaJudul[$lower];
    }

    $bersih = preg_replace('/_id$/i', '', trim($kolom)) ?? trim($kolom);
    $bersih = str_replace('_', ' ', $bersih);
    return ucwords($bersih);
};

$userIdLogin = 0;
foreach (['user_id', 'id_user', 'id', 'id_pengguna', 'akun_id'] as $kId) {
    if (!empty($_SESSION[$kId]) && is_numeric($_SESSION[$kId]) && (int) $_SESSION[$kId] > 0) {
        $userIdLogin = (int) $_SESSION[$kId];
        break;
    }
}

$usernameLogin = trim((string) ($_SESSION['username'] ?? ''));
$namaLogin     = trim((string) ($_SESSION['nama_lengkap'] ?? ($_SESSION['nama'] ?? '')));

$daftarAnak = [];
if ($adaTabel($pdo, 'siswa')) {
    try {
        $kolSw = $ambilKolom($pdo, 'siswa');
        $wmIds = [];

        if ($adaTabel($pdo, 'wali_murid')) {
            $kolWm  = $ambilKolom($pdo, 'wali_murid');
            $kolPkW = in_array('id', $kolWm, true) ? 'id' : (in_array('wali_murid_id', $kolWm, true) ? 'wali_murid_id' : null);

            if ($kolPkW !== null) {
                if ($userIdLogin > 0 && in_array('user_id', $kolWm, true)) {
                    $stmtWm = $pdo->prepare("SELECT `{$kolPkW}` FROM `wali_murid` WHERE `user_id` = :uid");
                    $stmtWm->execute([':uid' => $userIdLogin]);
                    $wmIds = array_map('intval', $stmtWm->fetchAll(PDO::FETCH_COLUMN) ?: []);
                }

                if ($wmIds === [] && $usernameLogin !== '' && $adaTabel($pdo, 'users') && in_array('user_id', $kolWm, true)) {
                    $kolU   = $ambilKolom($pdo, 'users');
                    $kolPkU = in_array('id', $kolU, true) ? 'id' : (in_array('id_user', $kolU, true) ? 'id_user' : null);
                    if ($kolPkU !== null && in_array('username', $kolU, true)) {
                        $stmtWmU = $pdo->prepare(
                            "SELECT w.`{$kolPkW}` FROM `wali_murid` w
                             INNER JOIN `users` u ON u.`{$kolPkU}` = w.`user_id`
                             WHERE LOWER(TRIM(u.`username`)) = LOWER(:usr)"
                        );
                        $stmtWmU->execute([':usr' => $usernameLogin]);
                        $wmIds = array_map('intval', $stmtWmU->fetchAll(PDO::FETCH_COLUMN) ?: []);
                    }
                }

                if ($wmIds === [] && $namaLogin !== '') {
                    $kolNamaW = in_array('nama_wali', $kolWm, true)
                        ? 'nama_wali'
                        : (in_array('nama_wali_murid', $kolWm, true) ? 'nama_wali_murid' : (in_array('nama_lengkap', $kolWm, true) ? 'nama_lengkap' : null));
                    if ($kolNamaW !== null) {
                        $stmtWmN = $pdo->prepare("SELECT `{$kolPkW}` FROM `wali_murid` WHERE LOWER(TRIM(`{$kolNamaW}`)) = LOWER(:nama)");
                        $stmtWmN->execute([':nama' => $namaLogin]);
                        $wmIds = array_map('intval', $stmtWmN->fetchAll(PDO::FETCH_COLUMN) ?: []);
                    }
                }
            }
        }

        $wmIds = array_values(array_unique(array_filter($wmIds, static fn(int $id): bool => $id > 0)));

        if ($wmIds !== [] && $adaTabel($pdo, 'wali_murid_siswa')) {
            $placeholders = implode(',', array_fill(0, count($wmIds), '?'));
            $sqlWms = "SELECT DISTINCT s.*
                       FROM `wali_murid_siswa` wms
                       INNER JOIN `siswa` s ON s.`id` = wms.`siswa_id`
                       WHERE wms.`wali_murid_id` IN ({$placeholders})
                       ORDER BY s.`id` ASC";
            $stmtWms = $pdo->prepare($sqlWms);
            $stmtWms->execute($wmIds);
            $daftarAnak = $stmtWms->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        if ($daftarAnak === [] && $wmIds !== [] && in_array('wali_murid_id', $kolSw, true)) {
            $placeholders = implode(',', array_fill(0, count($wmIds), '?'));
            $stmtAnak = $pdo->prepare("SELECT * FROM `siswa` WHERE `wali_murid_id` IN ({$placeholders}) ORDER BY `id` ASC");
            $stmtAnak->execute($wmIds);
            $daftarAnak = $stmtAnak->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        if ($daftarAnak === [] && $usernameLogin !== '' && in_array('nis', $kolSw, true)) {
            $stmtAnakNis = $pdo->prepare('SELECT * FROM `siswa` WHERE TRIM(`nis`) = :nis ORDER BY `id` ASC');
            $stmtAnakNis->execute([':nis' => $usernameLogin]);
            $daftarAnak = $stmtAnakNis->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
    } catch (Throwable) {
        $daftarAnak = [];
    }
}

$nisBySiswaId = [];
if ($adaTabel($pdo, 'siswa')) {
    try {
        $kolS  = $ambilKolom($pdo, 'siswa');
        $pkS   = in_array('id', $kolS, true) ? 'id' : (in_array('id_siswa', $kolS, true) ? 'id_siswa' : null);
        $kodeS = null;
        foreach (['nis', 'nisn', 'kode_siswa', 'id_siswa'] as $candS) {
            if (in_array($candS, $kolS, true) && $candS !== $pkS) {
                $kodeS = $candS;
                break;
            }
        }
        if ($pkS !== null) {
            $sqlS  = "SELECT `{$pkS}` AS `id`" . ($kodeS !== null ? ", `{$kodeS}` AS `kode`" : '') . ' FROM `siswa`';
            $stmtS = $pdo->query($sqlS);
            foreach ($stmtS?->fetchAll(PDO::FETCH_ASSOC) ?: [] as $rS) {
                $idS = (int) ($rS['id'] ?? 0);
                if ($idS > 0) {
                    $nisBySiswaId[$idS] = $formatNisAnak((string) ($rS['kode'] ?? ''), $idS);
                }
            }
        }
    } catch (Throwable) {
        $nisBySiswaId = [];
    }
}

$kodeByGuruId = [];
if ($adaTabel($pdo, 'guru')) {
    try {
        $kolG  = $ambilKolom($pdo, 'guru');
        $pkG   = in_array('id', $kolG, true) ? 'id' : (in_array('id_guru', $kolG, true) ? 'id_guru' : null);
        $kodeG = null;
        foreach (['kode_guru', 'nip', 'nip_guru', 'id_guru'] as $candG) {
            if (in_array($candG, $kolG, true) && $candG !== $pkG) {
                $kodeG = $candG;
                break;
            }
        }
        if ($pkG !== null) {
            $sqlG  = "SELECT `{$pkG}` AS `id`" . ($kodeG !== null ? ", `{$kodeG}` AS `kode`" : '') . ' FROM `guru`';
            $stmtG = $pdo->query($sqlG);
            foreach ($stmtG?->fetchAll(PDO::FETCH_ASSOC) ?: [] as $rG) {
                $idG = (int) ($rG['id'] ?? 0);
                if ($idG > 0) {
                    $kodeByGuruId[$idG] = $formatIdGuru((string) ($rG['kode'] ?? ''), $idG);
                }
            }
        }
    } catch (Throwable) {
        $kodeByGuruId = [];
    }
}

$kodeByKelasId = [];
if ($adaTabel($pdo, 'kelas')) {
    try {
        $kolK  = $ambilKolom($pdo, 'kelas');
        $pkK   = in_array('id', $kolK, true) ? 'id' : (in_array('id_kelas', $kolK, true) ? 'id_kelas' : null);
        $kodeK = in_array('kode_kelas', $kolK, true) ? 'kode_kelas' : null;
        if ($pkK !== null) {
            $sqlK  = "SELECT `{$pkK}` AS `id`" . ($kodeK !== null ? ", `{$kodeK}` AS `kode`" : '') . ' FROM `kelas`';
            $stmtK = $pdo->query($sqlK);
            foreach ($stmtK?->fetchAll(PDO::FETCH_ASSOC) ?: [] as $rK) {
                $idK = (int) ($rK['id'] ?? 0);
                if ($idK > 0) {
                    $kodeByKelasId[$idK] = $formatIdKelas((string) ($rK['kode'] ?? ''), $idK);
                }
            }
        }
    } catch (Throwable) {
        $kodeByKelasId = [];
    }
}

$anakDipilih     = $daftarAnak[0] ?? null;
$daftarNilaiAnak = [];

if ($anakDipilih !== null && $adaTabel($pdo, 'nilai')) {
    try {
        $kolN   = $ambilKolom($pdo, 'nilai');
        $kolSwN = in_array('siswa_id', $kolN, true) ? 'siswa_id' : (in_array('id_siswa', $kolN, true) ? 'id_siswa' : null);

        if ($kolSwN !== null) {
            $idAnakInt    = (int) ($anakDipilih['id'] ?? 0);
            $nisAnakAsli  = trim((string) ($anakDipilih['nis'] ?? ''));
            $nisFormatted = $formatNisAnak($nisAnakAsli, $idAnakInt);

            $kandidatSiswa = array_values(array_unique(array_filter([
                $nisFormatted,
                $nisAnakAsli !== '' ? strtoupper($nisAnakAsli) : null,
                $idAnakInt > 0 ? (string) $idAnakInt : null,
            ])));

            if ($kandidatSiswa !== []) {
                $placeholders = implode(', ', array_fill(0, count($kandidatSiswa), '?'));
                $orderKol     = in_array('id', $kolN, true) ? ' ORDER BY `id` ASC' : '';
                $sqlN         = "SELECT * FROM `nilai` WHERE UPPER(TRIM(CAST(`{$kolSwN}` AS CHAR))) IN ({$placeholders}){$orderKol}";
                $stmtN        = $pdo->prepare($sqlN);
                $stmtN->execute(array_map('strtoupper', $kandidatSiswa));
                $daftarNilaiAnak = $stmtN->fetchAll(PDO::FETCH_ASSOC) ?: [];
            }
        }
    } catch (Throwable) {
        $daftarNilaiAnak = [];
    }
}

$kolomDikecualikan = [
    'tahun_ajaran_id',
    'tahun_ajaran',
    'semester_id',
    'semester',
    'dibuat_pada',
    'diperbarui_pada',
];
$kolomTampilNilai = $daftarNilaiAnak !== []
    ? array_values(array_filter(
        array_keys($daftarNilaiAnak[0]),
        static fn(string $kol): bool => !in_array(strtolower($kol), $kolomDikecualikan, true)
    ))
    : [];

$idAnakDipilih = (int) ($anakDipilih['id'] ?? 0);
$nisAnakTampil = $anakDipilih !== null
    ? ($nisBySiswaId[$idAnakDipilih] ?? $formatNisAnak((string) ($anakDipilih['nis'] ?? ''), $idAnakDipilih))
    : '-';
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div>
        <h1 class="h5 fw-bold mb-0"><i class="bi bi-journal-check me-2"></i>Nilai &amp; Rapor Anak</h1>
        <small class="text-white-50">Akses informasi akademik anak (hanya lihat, tanpa pengubahan data)</small>
      </div>
      <a href="index.php?halaman=beranda" class="btn btn-light btn-sm fw-semibold text-tosca-dark rounded-3">
        &larr; Kembali ke Beranda
      </a>
    </div>

    <div class="card-body p-4">
      <?php if ($anakDipilih === null): ?>
        <div class="alert alert-info mb-0 rounded-3">
          Data anak yang terhubung dengan akun wali murid ini belum ditemukan.
        </div>
      <?php else: ?>
        <div class="mb-3">
          <div class="fw-bold text-tosca-dark fs-6">
            <?= $escape((string) ($anakDipilih['nama_siswa'] ?? 'Siswa')); ?>
          </div>
          <small class="text-muted">
            NIS: <?= $escape($nisAnakTampil); ?>
          </small>
        </div>

        <?php if ($daftarNilaiAnak === []): ?>
          <div class="alert alert-info mb-0 rounded-3">
            Belum ada nilai rapor yang tercatat untuk anak ini.
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th style="width: 60px;">No</th>
                  <?php foreach ($kolomTampilNilai as $kolN): ?>
                    <th><?= $escape($formatJudulKolom((string) $kolN)); ?></th>
                  <?php endforeach; ?>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($daftarNilaiAnak as $i => $rowN): ?>
                  <?php
                  $sidRowRaw = (string) ($rowN['siswa_id'] ?? ($rowN['id_siswa'] ?? $idAnakDipilih));
                  $sidRowInt = ctype_digit($sidRowRaw) ? (int) $sidRowRaw : $idAnakDipilih;
                  $nisRow    = $sidRowInt > 0
                      ? ($nisBySiswaId[$sidRowInt] ?? $formatNisAnak($sidRowRaw, $sidRowInt))
                      : $formatNisAnak($sidRowRaw, $idAnakDipilih);
                  ?>
                  <tr>
                    <td><?= $i + 1; ?></td>
                    <?php foreach ($kolomTampilNilai as $kolN): ?>
                      <?php
                      $kolLower = strtolower($kolN);
                      $valRaw   = (string) ($rowN[$kolN] ?? '-');

                      if (in_array($kolLower, ['id', 'id_nilai'], true)) {
                          $valTampil = (preg_match('/^N/i', trim($valRaw)) && trim($valRaw) !== '')
                              ? strtoupper(trim($valRaw))
                              : $formatKodeNilai($nisRow, $i + 1);
                      } elseif (in_array($kolLower, ['siswa_id', 'id_siswa'], true)) {
                          $valTampil = $nisRow;
                      } elseif (in_array($kolLower, ['guru_id', 'id_guru'], true)) {
                          $gidVal    = ctype_digit($valRaw) ? (int) $valRaw : 0;
                          $valTampil = $gidVal > 0 ? ($kodeByGuruId[$gidVal] ?? $formatIdGuru($valRaw, $gidVal)) : $formatIdGuru($valRaw);
                      } elseif (in_array($kolLower, ['kelas_id', 'id_kelas'], true)) {
                          $kidVal    = ctype_digit($valRaw) ? (int) $valRaw : 0;
                          $valTampil = $kidVal > 0 ? ($kodeByKelasId[$kidVal] ?? $formatIdKelas($valRaw, $kidVal)) : $formatIdKelas($valRaw);
                      } else {
                          $valTampil = $valRaw;
                      }
                      ?>
                      <td><?= $escape($valTampil !== '' ? $valTampil : '-'); ?></td>
                    <?php endforeach; ?>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </section>
</div>