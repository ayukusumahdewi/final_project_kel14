<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bantuan/token_keamanan.php';
require_once __DIR__ . '/../../bantuan/validasi.php';
require_once __DIR__ . '/../../bantuan/functions.php';
require_once __DIR__ . '/../../konfigurasi/Database.php';
require_once __DIR__ . '/../../kelas/Guru.php';
require_once __DIR__ . '/../../kelas/Nilai.php';
require_once __DIR__ . '/../../kelas/Admin.php';
require_once __DIR__ . '/../../kelas/LogAktivitas.php';
require_once __DIR__ . '/../../perantara/PerantaraPeran.php';

PerantaraPeran::wajibRole(['guru'], '../../../../index.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectKe('../../../../index.php?halaman=nilai');
}

$token = $_POST['token_keamanan_form'] ?? null;
if (!validasiTokenKeamanan(is_string($token) ? $token : null)) {
    setFlashPesan('danger', 'Token keamanan form tidak valid. Silakan muat ulang halaman.');
    redirectKe('../../../../index.php?halaman=nilai');
}

$kelasId = (int) ($_POST['kelas_id'] ?? 0);
$mapelId = (int) ($_POST['mata_pelajaran_id'] ?? 0);
$redirectTarget = '../../../../index.php?halaman=nilai&kelas_id=' . $kelasId . '&mapel_id=' . $mapelId;

$db = new Database();
$pdo = $db->getKoneksi();
$guruModel  = new Guru($pdo);
$nilaiModel = new Nilai($pdo);
$adminModel = new Admin($pdo);
$logModel   = new LogAktivitas($pdo);

$userId       = (int) ($_SESSION['user_id'] ?? 0);
$namaPengguna = (string) ($_SESSION['nama_lengkap'] ?? 'Guru');
$roleAktif    = PerantaraPeran::roleAktif();

$formatNis = static function (string $nis, int $idFallback = 0): string {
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

    $stmtSeq = $dbConn->prepare('SELECT `id` FROM `nilai` WHERE `id` LIKE :prefix');
    $stmtSeq->execute([':prefix' => $prefix . '%']);

    $maxUrut = 0;
    foreach ($stmtSeq->fetchAll(PDO::FETCH_COLUMN) ?: [] as $kodeLama) {
        if (preg_match('/-(\d+)$/', (string) $kodeLama, $mUrut)) {
            $maxUrut = max($maxUrut, (int) $mUrut[1]);
        }
    }

    return $prefix . str_pad((string) ($maxUrut + 1), 3, '0', STR_PAD_LEFT);
};

try {
    $profilGuru = $guruModel->cariBerdasarkanUserId($userId);
    if ($profilGuru === null) {
        throw new RuntimeException('Profil guru tidak ditemukan untuk akun Anda.');
    }
    $guruId = (int) $profilGuru['id'];
    $kodeGuru = $formatKodeGuru(
        (string) ($profilGuru['kode_guru'] ?? ($profilGuru['nip'] ?? '')),
        $guruId
    );

    $periodeAktif = $adminModel->ambilPeriodeAktif();
    $taId  = (int) ($periodeAktif['tahun_ajaran']['id'] ?? 0);
    $semId = (int) ($periodeAktif['semester']['id'] ?? 0);

    if ($kelasId <= 0 || $mapelId <= 0) {
        throw new InvalidArgumentException('Pilih kelas dan mata pelajaran terlebih dahulu.');
    }

    if (!$guruModel->cekPenugasanMengajar($guruId, $kelasId, $mapelId, $taId, $semId)) {
        throw new RuntimeException('Anda tidak memiliki penugasan mengajar pada kelas dan mata pelajaran tersebut.');
    }

    $daftarNilaiInput = $_POST['nilai'] ?? [];
    if (!is_array($daftarNilaiInput) || empty($daftarNilaiInput)) {
        throw new InvalidArgumentException('Tidak ada data nilai siswa yang dikirimkan.');
    }

    // Ambil kode mata pelajaran jika tersedia di tabel mata_pelajaran
    $kodeMapelSimpan = (string) $mapelId;
    try {
        $stmtMp = $pdo->prepare('SELECT * FROM `mata_pelajaran` WHERE `id` = :mid LIMIT 1');
        $stmtMp->execute([':mid' => $mapelId]);
        $rowMp = $stmtMp->fetch(PDO::FETCH_ASSOC);
        if ($rowMp) {
            $kodeMpRaw = trim((string) ($rowMp['kode_mapel'] ?? ($rowMp['kode_mata_pelajaran'] ?? '')));
            if ($kodeMpRaw !== '') {
                $kodeMapelSimpan = $kodeMpRaw;
            }
        }
    } catch (Throwable) {
        $kodeMapelSimpan = (string) $mapelId;
    }

    $pdo->beginTransaction();
    $jumlahTersimpan = 0;

    foreach ($daftarNilaiInput as $siswaIdStr => $komponen) {
        $siswaId = (int) $siswaIdStr;
        if ($siswaId <= 0 || !is_array($komponen)) {
            continue;
        }

        $tugas = $komponen['tugas'] ?? null;
        $uts   = $komponen['uts'] ?? null;
        $uas   = $komponen['uas'] ?? null;

        if (!nilaiAngkaValid($tugas, 0.0, 100.0) || !nilaiAngkaValid($uts, 0.0, 100.0) || !nilaiAngkaValid($uas, 0.0, 100.0)) {
            throw new InvalidArgumentException('Semua nilai Tugas, UTS, dan UAS harus berupa angka pada rentang 0 hingga 100.');
        }

        $stmtCekSiswa = $pdo->prepare('SELECT `id`, `nis` FROM `siswa` WHERE `id` = :siswa_id AND `kelas_id` = :kelas_id LIMIT 1');
        $stmtCekSiswa->execute([
            ':siswa_id' => $siswaId,
            ':kelas_id' => $kelasId,
        ]);
        $dataSiswa = $stmtCekSiswa->fetch(PDO::FETCH_ASSOC);
        if (!$dataSiswa) {
            throw new RuntimeException('Terdapat siswa yang bukan anggota kelas terpilih.');
        }

        $kodeSiswa = $formatNis((string) ($dataSiswa['nis'] ?? ''), $siswaId);
        $fTugas = (float) $tugas;
        $fUts   = (float) $uts;
        $fUas   = (float) $uas;

        // Hitung nilai akhir, predikat, dan status KKM jika helper tersedia di $nilaiModel
        $nilaiAkhir = round(($fTugas + $fUts + $fUas) / 3, 2);
        $predikat   = $nilaiAkhir >= 90 ? 'A' : ($nilaiAkhir >= 80 ? 'B' : ($nilaiAkhir >= 75 ? 'C' : 'D'));
        $statusKkm  = $nilaiAkhir >= 75 ? 'Tercapai' : 'Belum Tercapai';

        if (method_exists($nilaiModel, 'hitungNilaiAkhir')) {
            $nilaiAkhir = (float) $nilaiModel->hitungNilaiAkhir($fTugas, $fUts, $fUas, $mapelId, $kelasId);
        }
        if (method_exists($nilaiModel, 'tentukanPredikat')) {
            $predikat = (string) $nilaiModel->tentukanPredikat($nilaiAkhir);
        }
        if (method_exists($nilaiModel, 'tentukanStatusKkm')) {
            $statusKkm = (string) $nilaiModel->tentukanStatusKkm($nilaiAkhir, $mapelId, $kelasId);
        }

        $stmtCekNilai = $pdo->prepare(
            'SELECT `id` FROM `nilai`
             WHERE UPPER(TRIM(CAST(`siswa_id` AS CHAR))) IN (:kode_siswa, :id_siswa)
               AND `kelas_id` = :kelas_id
               AND UPPER(TRIM(CAST(`mata_pelajaran_id` AS CHAR))) IN (:kode_mapel, :id_mapel)
             LIMIT 1'
        );
        $stmtCekNilai->execute([
            ':kode_siswa' => strtoupper($kodeSiswa),
            ':id_siswa'   => (string) $siswaId,
            ':kelas_id'   => $kelasId,
            ':kode_mapel' => strtoupper($kodeMapelSimpan),
            ':id_mapel'   => (string) $mapelId,
        ]);
        $idNilaiAda = $stmtCekNilai->fetchColumn();

        if ($idNilaiAda !== false && $idNilaiAda !== null) {
            $stmtUpd = $pdo->prepare(
                'UPDATE `nilai`
                 SET `siswa_id` = :siswa_id,
                     `guru_id` = :guru_id,
                     `kelas_id` = :kelas_id,
                     `mata_pelajaran_id` = :mata_pelajaran_id,
                     `nilai_tugas` = :nilai_tugas,
                     `nilai_uts` = :nilai_uts,
                     `nilai_uas` = :nilai_uas,
                     `nilai_akhir` = :nilai_akhir,
                     `predikat` = :predikat,
                     `status_kkm` = :status_kkm
                 WHERE `id` = :id'
            );
            $stmtUpd->execute([
                ':siswa_id'          => $kodeSiswa,
                ':guru_id'           => $kodeGuru,
                ':kelas_id'          => $kelasId,
                ':mata_pelajaran_id' => $kodeMapelSimpan,
                ':nilai_tugas'       => $fTugas,
                ':nilai_uts'         => $fUts,
                ':nilai_uas'         => $fUas,
                ':nilai_akhir'       => $nilaiAkhir,
                ':predikat'          => $predikat,
                ':status_kkm'        => $statusKkm,
                ':id'                => (string) $idNilaiAda,
            ]);
        } else {
            $idNilaiBaru = $buatIdNilaiBaru($pdo, $kodeSiswa);
            $stmtIns = $pdo->prepare(
                'INSERT INTO `nilai` (
                    `id`, `siswa_id`, `guru_id`, `kelas_id`, `mata_pelajaran_id`,
                    `nilai_tugas`, `nilai_uts`, `nilai_uas`, `nilai_akhir`, `predikat`, `status_kkm`
                ) VALUES (
                    :id, :siswa_id, :guru_id, :kelas_id, :mata_pelajaran_id,
                    :nilai_tugas, :nilai_uts, :nilai_uas, :nilai_akhir, :predikat, :status_kkm
                )'
            );
            $stmtIns->execute([
                ':id'                => $idNilaiBaru,
                ':siswa_id'          => $kodeSiswa,
                ':guru_id'           => $kodeGuru,
                ':kelas_id'          => $kelasId,
                ':mata_pelajaran_id' => $kodeMapelSimpan,
                ':nilai_tugas'       => $fTugas,
                ':nilai_uts'         => $fUts,
                ':nilai_uas'         => $fUas,
                ':nilai_akhir'       => $nilaiAkhir,
                ':predikat'          => $predikat,
                ':status_kkm'        => $statusKkm,
            ]);
        }

        $jumlahTersimpan++;
    }

    $pdo->commit();

    $logModel->catat(
        $userId,
        $namaPengguna,
        $roleAktif,
        'SIMPAN_NILAI',
        'Menyimpan/memperbarui ' . $jumlahTersimpan . ' nilai siswa pada kelas ID #' . $kelasId . ' dan mapel ID #' . $mapelId,
        'kelas_id:' . $kelasId . ';mapel_id:' . $mapelId
    );

    setFlashPesan('success', 'Berhasil menyimpan nilai untuk ' . $jumlahTersimpan . ' siswa.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlashPesan('danger', 'Gagal menyimpan nilai: ' . $e->getMessage());
}

redirectKe($redirectTarget);