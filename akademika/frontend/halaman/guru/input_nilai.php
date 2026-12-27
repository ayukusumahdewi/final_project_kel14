<?php

declare(strict_types=1);

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if (!in_array($roleCek, ['guru', 'admin'], true)) {
    echo '<div class="alert alert-danger rounded-3">Akses ditolak. Halaman ini khusus Guru.</div>';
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

$ambilInfoKolom = static function (PDO $dbConn, string $tabel): array {
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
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

$ambilKolom = static function (PDO $dbConn, string $tabel) use ($ambilInfoKolom): array {
    return array_keys($ambilInfoKolom($dbConn, $tabel));
};

$pilihKolom = static function (array $kolom, array $kandidat): ?string {
    foreach ($kandidat as $k) {
        if (in_array($k, $kolom, true)) {
            return $k;
        }
    }
    return null;
};

$hitungPredikat = static function (float $nilai): string {
    if ($nilai >= 90.0) {
        return 'A';
    }
    if ($nilai >= 80.0) {
        return 'B';
    }
    if ($nilai >= 70.0) {
        return 'C';
    }
    if ($nilai >= 60.0) {
        return 'D';
    }
    return 'E';
};

$formatKodeSiswa = static function (string $nis, int $idFallback = 0): string {
    $bersih = strtoupper(trim($nis));
    if (preg_match('/^NIS[-_]?(\d+)$/i', $bersih, $m)) {
        return 'NIS-' . str_pad($m[1], 3, '0', STR_PAD_LEFT);
    }
    if ($bersih !== '' && !ctype_digit($bersih)) {
        return $bersih;
    }
    $num = ctype_digit($bersih) ? (int) $bersih : $idFallback;
    return 'NIS-' . str_pad((string) max(1, $num), 3, '0', STR_PAD_LEFT);
};

$formatKodeGuru = static function (string $kode, int $idFallback = 0): string {
    $bersih = strtoupper(trim($kode));
    if (preg_match('/^G[-_]?(\d+)$/i', $bersih, $m)) {
        return 'G' . str_pad($m[1], 3, '0', STR_PAD_LEFT);
    }
    if ($bersih !== '' && !ctype_digit($bersih)) {
        return $bersih;
    }
    $num = ctype_digit($bersih) ? (int) $bersih : $idFallback;
    return 'G' . str_pad((string) max(1, $num), 3, '0', STR_PAD_LEFT);
};

$buatIdNilaiBaru = static function (PDO $dbConn, string $kodeSiswa): string {
    $bagianNis = preg_match('/(\d+)$/', $kodeSiswa, $m)
        ? str_pad($m[1], 3, '0', STR_PAD_LEFT)
        : '000';
    $prefix = 'N' . $bagianNis . '-';

    $stmt = $dbConn->prepare('SELECT `id` FROM `nilai` WHERE `id` LIKE :prefix');
    $stmt->execute([':prefix' => $prefix . '%']);

    $maxUrut = 0;
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) ?: [] as $kodeLama) {
        if (preg_match('/-(\d+)$/', (string) $kodeLama, $mUrut)) {
            $maxUrut = max($maxUrut, (int) $mUrut[1]);
        }
    }

    return $prefix . str_pad((string) ($maxUrut + 1), 3, '0', STR_PAD_LEFT);
};

// Deteksi Guru login & kode guru (Gxxx)
$userIdLogin   = (int) ($_SESSION['user_id'] ?? ($_SESSION['id_user'] ?? 0));
$usernameLogin = trim((string) ($_SESSION['username'] ?? ''));
$guruIdAktif   = '';
$kodeGuruAktif = '';

try {
    if ($adaTabel($pdo, 'guru')) {
        $kolGuru = $ambilKolom($pdo, 'guru');
        $kolPkG  = $pilihKolom($kolGuru, ['id_guru', 'id']);
        $kolUidG = $pilihKolom($kolGuru, ['user_id', 'id_user']);
        $kolNipG = $pilihKolom($kolGuru, ['nip', 'kode_guru']);

        if ($kolPkG !== null) {
            $selG = ["`{$kolPkG}` AS `pk`"];
            $selG[] = $kolNipG !== null ? "`{$kolNipG}` AS `kode`" : "'' AS `kode`";

            $kondisi = [];
            $params  = [];
            if ($userIdLogin > 0 && $kolUidG !== null) {
                $kondisi[]      = "`{$kolUidG}` = :uid";
                $params[':uid'] = $userIdLogin;
            }
            if ($usernameLogin !== '' && $kolNipG !== null) {
                $kondisi[]      = "`{$kolNipG}` = :nip";
                $params[':nip'] = $usernameLogin;
            }

            $rowGuru = null;
            if ($kondisi !== []) {
                $stmtG = $pdo->prepare('SELECT ' . implode(', ', $selG) . ' FROM `guru` WHERE ' . implode(' OR ', $kondisi) . ' LIMIT 1');
                $stmtG->execute($params);
                $rowGuru = $stmtG->fetch(PDO::FETCH_ASSOC) ?: null;
            }
            if ($rowGuru === null) {
                $rowGuru = $pdo->query('SELECT ' . implode(', ', $selG) . " FROM `guru` ORDER BY `{$kolPkG}` ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC) ?: null;
            }

            if ($rowGuru !== null) {
                $guruIdAktif   = trim((string) ($rowGuru['pk'] ?? ''));
                $kodeGuruAktif = $formatKodeGuru((string) ($rowGuru['kode'] ?? ''), (int) $guruIdAktif);
            }
        }
    }
} catch (Throwable) {
    $guruIdAktif   = '';
    $kodeGuruAktif = '';
}
if ($guruIdAktif === '') {
    $guruIdAktif = '1';
}
if ($kodeGuruAktif === '') {
    $kodeGuruAktif = $formatKodeGuru('', (int) $guruIdAktif);
}

// Ambil Daftar Kelas
$daftarKelas = [];
try {
    if ($adaTabel($pdo, 'kelas')) {
        $kolKelas     = $ambilKolom($pdo, 'kelas');
        $kolPkKelas   = $pilihKolom($kolKelas, ['id_kelas', 'id']);
        $kolNamaKelas = $pilihKolom($kolKelas, ['nama_kelas', 'kode_kelas', 'kelas']) ?? $kolPkKelas;
        if ($kolPkKelas !== null && $kolNamaKelas !== null) {
            $stmtK = $pdo->query("SELECT `{$kolPkKelas}` AS `id`, `{$kolNamaKelas}` AS `nama_kelas` FROM `kelas` ORDER BY `{$kolPkKelas}` ASC");
            $daftarKelas = $stmtK ? ($stmtK->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        }
    }
} catch (Throwable) {
    $daftarKelas = [];
}

// Ambil Daftar Mata Pelajaran
$daftarMapel = [];
$kkmByKey    = [];
try {
    if ($adaTabel($pdo, 'mata_pelajaran')) {
        $kolMapel  = $ambilKolom($pdo, 'mata_pelajaran');
        $kolPkMp   = $pilihKolom($kolMapel, ['id_mapel', 'id']);
        $kolKodeMp = $pilihKolom($kolMapel, ['kode_mapel', 'kode_mata_pelajaran', 'kode']);
        $kolNamaMp = $pilihKolom($kolMapel, ['nama_mapel', 'nama_mata_pelajaran', 'nama', 'mapel']);
        $kolKkmMp  = $pilihKolom($kolMapel, ['kkm', 'nilai_kkm']);

        if ($kolNamaMp !== null && ($kolPkMp !== null || $kolKodeMp !== null)) {
            $kolValMp  = $kolKodeMp ?? $kolPkMp;
            $selCols   = ["`{$kolValMp}` AS `id`", "`{$kolNamaMp}` AS `nama_mapel`"];
            $selCols[] = ($kolKodeMp !== null && $kolKodeMp !== $kolValMp) ? "`{$kolKodeMp}` AS `kode_mapel`" : "'' AS `kode_mapel`";
            $selCols[] = $kolKkmMp !== null ? "`{$kolKkmMp}` AS `kkm`" : 'NULL AS `kkm`';

            $kolUrutMp = $kolKodeMp ?? $kolValMp;
            $stmtM     = $pdo->query('SELECT ' . implode(', ', $selCols) . " FROM `mata_pelajaran` ORDER BY `{$kolUrutMp}` ASC");
            foreach ($stmtM ? ($stmtM->fetchAll(PDO::FETCH_ASSOC) ?: []) : [] as $mRow) {
                $valId = trim((string) ($mRow['id'] ?? ''));
                if ($valId === '') {
                    continue;
                }
                $kodeStr = trim((string) ($mRow['kode_mapel'] ?? ''));
                $namaStr = trim((string) ($mRow['nama_mapel'] ?? '-'));
                $labelMp = ($kodeStr !== '' && strcasecmp($kodeStr, $valId) !== 0)
                    ? "{$kodeStr} - {$namaStr}"
                    : $namaStr;
                $kkmVal  = (isset($mRow['kkm']) && is_numeric($mRow['kkm'])) ? (float) $mRow['kkm'] : 75.0;

                $daftarMapel[] = [
                    'id'         => $valId,
                    'nama_mapel' => $labelMp,
                    'kkm'        => $kkmVal,
                ];
                $kkmByKey[strtoupper($valId)] = $kkmVal;
            }
        }
    }
} catch (Throwable) {
    $daftarMapel = [];
}

$kelasDipilihId = isset($_REQUEST['kelas_id']) && trim((string) $_REQUEST['kelas_id']) !== ''
    ? trim((string) $_REQUEST['kelas_id'])
    : (string) ($daftarKelas[0]['id'] ?? '');

$mapelDipilihId = isset($_REQUEST['mapel_id']) && trim((string) $_REQUEST['mapel_id']) !== ''
    ? trim((string) $_REQUEST['mapel_id'])
    : (string) ($daftarMapel[0]['id'] ?? '');

$bobotTugas = isset($_SESSION['bobot_penilaian']['tugas']) ? (float) $_SESSION['bobot_penilaian']['tugas'] : 30.0;
$bobotUts   = isset($_SESSION['bobot_penilaian']['uts']) ? (float) $_SESSION['bobot_penilaian']['uts'] : 30.0;
$bobotUas   = isset($_SESSION['bobot_penilaian']['uas']) ? (float) $_SESSION['bobot_penilaian']['uas'] : 40.0;

$pesanAksi = null;

// Deteksi kolom tabel nilai
$kolNilai  = $adaTabel($pdo, 'nilai') ? $ambilKolom($pdo, 'nilai') : [];
$kolPkN    = $pilihKolom($kolNilai, ['id_nilai', 'id']) ?? 'id';
$kolMapelN = $pilihKolom($kolNilai, ['mata_pelajaran_id', 'id_mapel', 'mapel_id', 'kode_mapel']) ?? 'mata_pelajaran_id';
$kolKelasN = $pilihKolom($kolNilai, ['kelas_id', 'id_kelas']) ?? 'kelas_id';
$kolSiswaN = $pilihKolom($kolNilai, ['siswa_id', 'id_siswa']) ?? 'siswa_id';
$kolGuruN  = $pilihKolom($kolNilai, ['guru_id', 'id_guru']) ?? 'guru_id';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = trim((string) ($_POST['aksi'] ?? ''));

    if ($aksi === 'simpan_bobot') {
        $bobotTugas = max(0.0, min(100.0, (float) ($_POST['bobot_tugas'] ?? 30)));
        $bobotUts   = max(0.0, min(100.0, (float) ($_POST['bobot_uts'] ?? 30)));
        $bobotUas   = max(0.0, min(100.0, (float) ($_POST['bobot_uas'] ?? 40)));
        $_SESSION['bobot_penilaian'] = [
            'tugas' => $bobotTugas,
            'uts'   => $bobotUts,
            'uas'   => $bobotUas,
        ];
        $pesanAksi = ['tipe' => 'success', 'teks' => 'Komponen dan bobot penilaian berhasil diperbarui.'];
    } elseif ($aksi === 'simpan_nilai') {
        $inputTugas = $_POST['nilai_tugas'] ?? [];
        $inputUts   = $_POST['nilai_uts'] ?? [];
        $inputUas   = $_POST['nilai_uas'] ?? [];

        $totalBobot = $bobotTugas + $bobotUts + $bobotUas;
        $wTugas     = $totalBobot > 0 ? ($bobotTugas / $totalBobot) : 0.3;
        $wUts       = $totalBobot > 0 ? ($bobotUts / $totalBobot) : 0.3;
        $wUas       = $totalBobot > 0 ? ($bobotUas / $totalBobot) : 0.4;
        $kkmMapel   = $kkmByKey[strtoupper($mapelDipilihId)] ?? 75.0;

        try {
            $pdo->beginTransaction();
            $tersimpan = 0;

            $stmtSiswaInfo = $pdo->prepare('SELECT `nis` FROM `siswa` WHERE `id` = :sid LIMIT 1');

            $stmtCari = $pdo->prepare(
                "SELECT `{$kolPkN}` FROM `nilai`
                 WHERE UPPER(TRIM(CAST(`{$kolSiswaN}` AS CHAR))) IN (:kode_siswa, :id_siswa)
                   AND CAST(`{$kolKelasN}` AS CHAR) = :kid
                   AND UPPER(TRIM(CAST(`{$kolMapelN}` AS CHAR))) = UPPER(:mid)
                 LIMIT 1"
            );

            $stmtUpd = $pdo->prepare(
                "UPDATE `nilai`
                 SET `{$kolSiswaN}` = :sid_kode,
                     `{$kolGuruN}` = :gid,
                     `{$kolKelasN}` = :kid,
                     `{$kolMapelN}` = :mid,
                     `nilai_tugas` = :tugas,
                     `nilai_uts` = :uts,
                     `nilai_uas` = :uas,
                     `nilai_akhir` = :akhir,
                     `predikat` = :predikat,
                     `status_kkm` = :status_kkm
                 WHERE `{$kolPkN}` = :id"
            );

            $stmtIns = $pdo->prepare(
                "INSERT INTO `nilai`
                 (`{$kolPkN}`, `{$kolSiswaN}`, `{$kolGuruN}`, `{$kolKelasN}`, `{$kolMapelN}`, `nilai_tugas`, `nilai_uts`, `nilai_uas`, `nilai_akhir`, `predikat`, `status_kkm`)
                 VALUES
                 (:id, :sid_kode, :gid, :kid, :mid, :tugas, :uts, :uas, :akhir, :predikat, :status_kkm)"
            );

            foreach ($inputTugas as $sidRaw => $valTugasRaw) {
                $sid = (int) $sidRaw;
                if ($sid <= 0) {
                    continue;
                }

                $uRaw = $inputUts[$sidRaw] ?? '';
                $aRaw = $inputUas[$sidRaw] ?? '';
                if ($valTugasRaw === '' && $uRaw === '' && $aRaw === '') {
                    continue;
                }

                $tVal = ($valTugasRaw !== '' && is_numeric($valTugasRaw)) ? (float) $valTugasRaw : 0.0;
                $uVal = ($uRaw !== '' && is_numeric($uRaw)) ? (float) $uRaw : 0.0;
                $aVal = ($aRaw !== '' && is_numeric($aRaw)) ? (float) $aRaw : 0.0;

                $nilaiAkhir = round(($tVal * $wTugas) + ($uVal * $wUts) + ($aVal * $wUas), 2);
                $predikat   = $hitungPredikat($nilaiAkhir);
                $statusKkm  = $nilaiAkhir >= $kkmMapel ? 'Tercapai' : 'Belum Tercapai';

                $stmtSiswaInfo->execute([':sid' => $sid]);
                $nisAsli    = (string) ($stmtSiswaInfo->fetchColumn() ?: '');
                $kodeSiswa  = $formatKodeSiswa($nisAsli, $sid);

                $stmtCari->execute([
                    ':kode_siswa' => strtoupper($kodeSiswa),
                    ':id_siswa'   => (string) $sid,
                    ':kid'        => (string) $kelasDipilihId,
                    ':mid'        => (string) $mapelDipilihId,
                ]);
                $existingId = $stmtCari->fetchColumn();

                if ($existingId !== false && $existingId !== null && (string) $existingId !== '') {
                    $stmtUpd->execute([
                        ':sid_kode'   => $kodeSiswa,
                        ':gid'        => $kodeGuruAktif,
                        ':kid'        => $kelasDipilihId,
                        ':mid'        => $mapelDipilihId,
                        ':tugas'      => $tVal,
                        ':uts'        => $uVal,
                        ':uas'        => $aVal,
                        ':akhir'      => $nilaiAkhir,
                        ':predikat'   => $predikat,
                        ':status_kkm' => $statusKkm,
                        ':id'         => (string) $existingId,
                    ]);
                } else {
                    $idNilaiBaru = $buatIdNilaiBaru($pdo, $kodeSiswa);
                    $stmtIns->execute([
                        ':id'         => $idNilaiBaru,
                        ':sid_kode'   => $kodeSiswa,
                        ':gid'        => $kodeGuruAktif,
                        ':kid'        => $kelasDipilihId,
                        ':mid'        => $mapelDipilihId,
                        ':tugas'      => $tVal,
                        ':uts'        => $uVal,
                        ':uas'        => $aVal,
                        ':akhir'      => $nilaiAkhir,
                        ':predikat'   => $predikat,
                        ':status_kkm' => $statusKkm,
                    ]);
                }
                $tersimpan++;
            }

            $pdo->commit();
            $pesanAksi = ['tipe' => 'success', 'teks' => "{$tersimpan} data nilai siswa berhasil disimpan/diperbarui."];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $pesanAksi = ['tipe' => 'danger', 'teks' => 'Gagal menyimpan nilai: ' . $e->getMessage()];
        }
    } elseif ($aksi === 'hapus_nilai') {
        $nilaiIdHapus = trim((string) ($_POST['nilai_id'] ?? ''));
        if ($nilaiIdHapus !== '') {
            try {
                $stmtDel = $pdo->prepare("DELETE FROM `nilai` WHERE `{$kolPkN}` = :id");
                $stmtDel->execute([':id' => $nilaiIdHapus]);
                $pesanAksi = ['tipe' => 'success', 'teks' => 'Data nilai siswa berhasil dihapus.'];
            } catch (Throwable $e) {
                $pesanAksi = ['tipe' => 'danger', 'teks' => 'Gagal menghapus nilai: ' . $e->getMessage()];
            }
        }
    }
}

// Ambil Siswa per Kelas
$daftarSiswa = [];
$nisKeSiswaId = [];
try {
    if ($adaTabel($pdo, 'siswa') && $kelasDipilihId !== '') {
        $kolSiswa      = $ambilKolom($pdo, 'siswa');
        $kolPkSiswa    = $pilihKolom($kolSiswa, ['id_siswa', 'id']) ?? 'id';
        $kolNamaSiswa  = $pilihKolom($kolSiswa, ['nama_siswa', 'nama_lengkap', 'nama']) ?? 'nama_siswa';
        $kolKelasSiswa = $pilihKolom($kolSiswa, ['kelas_id', 'id_kelas', 'kelas']) ?? 'kelas_id';
        $stmtS         = $pdo->prepare("SELECT `{$kolPkSiswa}` AS `id`, `nis`, `{$kolNamaSiswa}` AS `nama_siswa` FROM `siswa` WHERE `{$kolKelasSiswa}` = :kid ORDER BY `{$kolPkSiswa}` ASC");
        $stmtS->execute([':kid' => $kelasDipilihId]);
        $daftarSiswa = $stmtS->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($daftarSiswa as $swRow) {
            $sidSw = (int) ($swRow['id'] ?? 0);
            if ($sidSw > 0) {
                $nisKeSiswaId[(string) $sidSw] = $sidSw;
                $kodeSw = strtoupper($formatKodeSiswa((string) ($swRow['nis'] ?? ''), $sidSw));
                $nisKeSiswaId[$kodeSw] = $sidSw;
            }
        }
    }
} catch (Throwable) {
    $daftarSiswa = [];
}

// Ambil Nilai yang sudah tersimpan
$nilaiAdaPerSiswa = [];
try {
    if ($adaTabel($pdo, 'nilai') && $kelasDipilihId !== '' && $mapelDipilihId !== '') {
        $stmtN = $pdo->prepare(
            "SELECT `{$kolPkN}` AS `nilai_id`, `{$kolSiswaN}` AS `siswa_id`, `nilai_tugas`, `nilai_uts`, `nilai_uas`, `nilai_akhir`, `predikat`, `status_kkm`
             FROM `nilai`
             WHERE CAST(`{$kolKelasN}` AS CHAR) = :kid AND UPPER(TRIM(CAST(`{$kolMapelN}` AS CHAR))) = UPPER(:mid)"
        );
        $stmtN->execute([
            ':kid' => (string) $kelasDipilihId,
            ':mid' => (string) $mapelDipilihId,
        ]);
        foreach ($stmtN->fetchAll(PDO::FETCH_ASSOC) ?: [] as $rn) {
            $rawSw = strtoupper(trim((string) ($rn['siswa_id'] ?? '')));
            $sid = $nisKeSiswaId[$rawSw] ?? (ctype_digit($rawSw) ? (int) $rawSw : 0);
            if ($sid > 0) {
                $nilaiAdaPerSiswa[$sid] = $rn;
            }
        }
    }
} catch (Throwable) {
    $nilaiAdaPerSiswa = [];
}
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div>
      <h1 class="h3 fw-bold text-tosca-dark mb-1">Komponen Penilaian &amp; Input Nilai</h1>
      <p class="text-muted small mb-0">Atur bobot komponen penilaian serta kelola (tambah, ubah, hapus) nilai siswa sesuai kelas dan mata pelajaran.</p>
    </div>
    <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm fw-semibold rounded-3 px-3 py-2">
      &larr; Kembali ke Beranda
    </a>
  </div>

  <?php if ($pesanAksi !== null): ?>
    <div class="alert alert-<?= $escape($pesanAksi['tipe']); ?> rounded-3 mb-0">
      <?= $escape($pesanAksi['teks']); ?>
    </div>
  <?php endif; ?>

  <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4">
      <h2 class="h6 fw-bold mb-0"><i class="bi bi-sliders me-2"></i>Komponen &amp; Bobot Penilaian</h2>
    </div>
    <div class="card-body p-4">
      <form method="POST" class="row g-3 align-items-end">
        <input type="hidden" name="aksi" value="simpan_bobot">
        <div class="col-md-3">
          <label class="form-label small fw-semibold text-tosca-dark">Bobot Tugas (%)</label>
          <input type="number" step="0.5" min="0" max="100" name="bobot_tugas" class="form-control" value="<?= $escape((string) $bobotTugas); ?>" required>
        </div>
        <div class="col-md-3">
          <label class="form-label small fw-semibold text-tosca-dark">Bobot UTS (%)</label>
          <input type="number" step="0.5" min="0" max="100" name="bobot_uts" class="form-control" value="<?= $escape((string) $bobotUts); ?>" required>
        </div>
        <div class="col-md-3">
          <label class="form-label small fw-semibold text-tosca-dark">Bobot UAS (%)</label>
          <input type="number" step="0.5" min="0" max="100" name="bobot_uas" class="form-control" value="<?= $escape((string) $bobotUas); ?>" required>
        </div>
        <div class="col-md-3">
          <button type="submit" class="btn btn-tosca fw-semibold w-100 rounded-3">
            Simpan Bobot
          </button>
        </div>
      </form>
    </div>
  </section>

  <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4">
      <h2 class="h6 fw-bold mb-0"><i class="bi bi-pencil-square me-2"></i>Input / Perbarui Nilai Siswa</h2>
    </div>
    <div class="card-body p-4 d-flex flex-column gap-4">
      <form method="GET" class="row g-3">
        <input type="hidden" name="halaman" value="input_nilai">
        <div class="col-md-5">
          <label class="form-label small fw-semibold text-tosca-dark">Kelas</label>
          <select name="kelas_id" class="form-select" onchange="this.form.submit()">
            <?php foreach ($daftarKelas as $k): ?>
              <?php $kid = (string) ($k['id'] ?? ''); ?>
              <option value="<?= $escape($kid); ?>" <?= $kid === $kelasDipilihId ? 'selected' : ''; ?>>
                <?= $escape((string) ($k['nama_kelas'] ?? '')); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-5">
          <label class="form-label small fw-semibold text-tosca-dark">Mata Pelajaran</label>
          <select name="mapel_id" class="form-select" onchange="this.form.submit()">
            <?php if ($daftarMapel === []): ?>
              <option value="">-- Belum ada mata pelajaran --</option>
            <?php else: ?>
              <?php foreach ($daftarMapel as $m): ?>
                <?php $mid = (string) ($m['id'] ?? ''); ?>
                <option value="<?= $escape($mid); ?>" <?= $mid === $mapelDipilihId ? 'selected' : ''; ?>>
                  <?= $escape((string) ($m['nama_mapel'] ?? '')); ?>
                </option>
              <?php endforeach; ?>
            <?php endif; ?>
          </select>
        </div>
        <div class="col-md-2 d-flex align-items-end">
          <button type="submit" class="btn btn-outline-tosca fw-semibold w-100 rounded-3">Tampilkan</button>
        </div>
      </form>

      <?php if ($daftarSiswa === []): ?>
        <div class="alert alert-info mb-0 rounded-3">Belum ada data siswa pada kelas yang dipilih.</div>
      <?php else: ?>
        <form method="POST" id="formSimpanNilai">
          <input type="hidden" name="aksi" value="simpan_nilai">
          <input type="hidden" name="kelas_id" value="<?= $escape($kelasDipilihId); ?>">
          <input type="hidden" name="mapel_id" value="<?= $escape($mapelDipilihId); ?>">

          <div class="table-responsive">
            <table class="table table-hover align-middle mb-3">
              <thead class="table-light">
                <tr>
                  <th style="width: 50px;">No</th>
                  <th>NIS</th>
                  <th>Nama Siswa</th>
                  <th style="width: 95px;">Tugas</th>
                  <th style="width: 95px;">UTS</th>
                  <th style="width: 95px;">UAS</th>
                  <th style="width: 100px;" class="text-center">Nilai Akhir</th>
                  <th style="width: 80px;" class="text-center">Predikat</th>
                  <th style="width: 125px;" class="text-center">Status KKM</th>
                  <th style="width: 135px;" class="text-center">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($daftarSiswa as $i => $s): ?>
                  <?php
                  $sid      = (int) ($s['id'] ?? 0);
                  $rowN     = $nilaiAdaPerSiswa[$sid] ?? null;
                  $nilaiId  = $rowN !== null ? (string) ($rowN['nilai_id'] ?? '') : '';
                  $valTugas = ($rowN !== null && isset($rowN['nilai_tugas'])) ? (string) $rowN['nilai_tugas'] : '';
                  $valUts   = ($rowN !== null && isset($rowN['nilai_uts'])) ? (string) $rowN['nilai_uts'] : '';
                  $valUas   = ($rowN !== null && isset($rowN['nilai_uas'])) ? (string) $rowN['nilai_uas'] : '';
                  $valAkhir = ($rowN !== null && isset($rowN['nilai_akhir'])) ? number_format((float) $rowN['nilai_akhir'], 2) : '-';
                  $predikat = ($rowN !== null && !empty($rowN['predikat'])) ? (string) $rowN['predikat'] : '-';
                  $statKkm  = ($rowN !== null && !empty($rowN['status_kkm'])) ? (string) $rowN['status_kkm'] : 'Belum Tercapai';
                  $terkunciAwal = ($rowN !== null);
                  ?>
                  <tr>
                    <td><?= $i + 1; ?></td>
                    <td><?= $escape((string) ($s['nis'] ?? '-')); ?></td>
                    <td class="fw-semibold text-tosca-dark"><?= $escape((string) ($s['nama_siswa'] ?? '-')); ?></td>
                    <td>
                      <input type="number" step="0.01" min="0" max="100" name="nilai_tugas[<?= $sid; ?>]" class="form-control form-control-sm input-nilai-siswa" value="<?= $escape($valTugas); ?>" <?= $terkunciAwal ? 'readonly' : ''; ?>>
                    </td>
                    <td>
                      <input type="number" step="0.01" min="0" max="100" name="nilai_uts[<?= $sid; ?>]" class="form-control form-control-sm input-nilai-siswa" value="<?= $escape($valUts); ?>" <?= $terkunciAwal ? 'readonly' : ''; ?>>
                    </td>
                    <td>
                      <input type="number" step="0.01" min="0" max="100" name="nilai_uas[<?= $sid; ?>]" class="form-control form-control-sm input-nilai-siswa" value="<?= $escape($valUas); ?>" <?= $terkunciAwal ? 'readonly' : ''; ?>>
                    </td>
                    <td class="text-center fw-bold"><?= $escape($valAkhir); ?></td>
                    <td class="text-center fw-semibold"><?= $escape($predikat); ?></td>
                    <td class="text-center">
                      <span class="badge <?= $statKkm === 'Tercapai' ? 'bg-success' : 'bg-warning text-dark'; ?>">
                        <?= $escape($statKkm); ?>
                      </span>
                    </td>
                    <td class="text-center text-nowrap">
                      <button type="button" class="btn btn-outline-tosca btn-sm btn-edit-nilai me-1">
                        Edit
                      </button>
                      <?php if ($nilaiId !== ''): ?>
                        <button type="submit"
                                form="formHapusNilai_<?= $escape($nilaiId); ?>"
                                class="btn btn-outline-danger btn-sm"
                                onclick="return confirm('Hapus nilai siswa ini?');">
                          Hapus
                        </button>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <button type="submit" class="btn btn-tosca fw-semibold px-4 rounded-3">
            <i class="bi bi-check-circle me-1"></i> Simpan Nilai Siswa
          </button>
        </form>

        <?php foreach ($nilaiAdaPerSiswa as $rnForm): ?>
          <?php $nidForm = (string) ($rnForm['nilai_id'] ?? ''); ?>
          <?php if ($nidForm !== ''): ?>
            <form method="POST" id="formHapusNilai_<?= $escape($nidForm); ?>" class="d-none">
              <input type="hidden" name="aksi" value="hapus_nilai">
              <input type="hidden" name="nilai_id" value="<?= $escape($nidForm); ?>">
              <input type="hidden" name="kelas_id" value="<?= $escape($kelasDipilihId); ?>">
              <input type="hidden" name="mapel_id" value="<?= $escape($mapelDipilihId); ?>">
            </form>
          <?php endif; ?>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </section>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.btn-edit-nilai').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const tr = btn.closest('tr');
        if (!tr) return;

        const inputs = tr.querySelectorAll('.input-nilai-siswa');
        inputs.forEach(function (inp) {
          inp.removeAttribute('readonly');
        });

        tr.classList.add('table-active');
        if (inputs.length > 0) {
          inputs[0].focus();
          inputs[0].select();
        }
      });
    });
  });
</script>