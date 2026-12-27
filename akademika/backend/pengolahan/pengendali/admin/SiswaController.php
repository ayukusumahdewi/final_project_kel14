<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bantuan/token_keamanan.php';
require_once __DIR__ . '/../../bantuan/validasi.php';
require_once __DIR__ . '/../../bantuan/functions.php';
require_once __DIR__ . '/../../konfigurasi/Database.php';
require_once __DIR__ . '/../../kelas/Siswa.php';
require_once __DIR__ . '/../../kelas/LogAktivitas.php';
require_once __DIR__ . '/../../perantara/PerantaraAutentikasi.php';

$filePerantaraPeran = __DIR__ . '/../../perantara/PerantaraPeran.php';
if (is_file($filePerantaraPeran)) {
    require_once $filePerantaraPeran;
}

if (function_exists('mulaiSessionAman')) {
    mulaiSessionAman();
} elseif (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$awalanNis  = 'NIS-';
$awalanNisn = '00';

$terapkanAwalan = static function (string $nilai, string $awalan): string {
    $bersih = trim($nilai);
    if ($bersih === '' || $awalan === '') {
        return $bersih;
    }
    if (str_starts_with(strtoupper($bersih), strtoupper($awalan))) {
        return $bersih;
    }
    return $awalan . ltrim($bersih, '-');
};

$redirectDefault = '../../../../index.php?halaman=siswa';
$tentukanTujuanRedirect = static function (string $defaultUrl): string {
    $raw = isset($_POST['redirect_ke']) && is_string($_POST['redirect_ke']) ? trim($_POST['redirect_ke']) : '';
    if ($raw === '') {
        return $defaultUrl;
    }
    if (str_starts_with($raw, 'index.php?') || str_starts_with($raw, '/')) {
        return '../../../../' . ltrim($raw, '/');
    }
    if (str_starts_with($raw, '../../../../index.php?')) {
        return $raw;
    }
    return $defaultUrl;
};

$tujuanRedirect = $tentukanTujuanRedirect($redirectDefault);
$alihkanKe      = static function (string $url) use ($tujuanRedirect): void {
    $target = $url !== '' ? $url : $tujuanRedirect;
    if (function_exists('redirectKe')) {
        redirectKe($target);
    }
    header('Location: ' . $target);
    exit;
};

$simpanFlash = static function (string $tipe, string $pesan): void {
    if (function_exists('setFlashPesan')) {
        setFlashPesan($tipe, $pesan);
    }
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
    if ($tipe === 'success') {
        $_SESSION['pesan_sukses'] = $pesan;
        unset($_SESSION['pesan_error']);
    } else {
        $_SESSION['pesan_error'] = $pesan;
        unset($_SESSION['pesan_sukses']);
    }
};

$roleAktif = strtolower((string) ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? '')));
if (class_exists('PerantaraPeran') && method_exists('PerantaraPeran', 'roleAktif')) {
    $roleDariPerantara = strtolower((string) PerantaraPeran::roleAktif());
    if ($roleDariPerantara !== '') {
        $roleAktif = $roleDariPerantara;
    }
}

if ($roleAktif !== 'admin') {
    $simpanFlash('danger', 'Akses ditolak. Halaman ini khusus Admin.');
    $alihkanKe($tujuanRedirect);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $alihkanKe($tujuanRedirect);
}

$token = $_POST['token_keamanan_form'] ?? null;
if (!validasiTokenKeamanan(is_string($token) ? $token : null)) {
    $simpanFlash('danger', 'Token keamanan form tidak valid. Silakan coba lagi.');
    $alihkanKe($tujuanRedirect);
}

$sinkronAkunWaliMurid = static function (
    PDO $dbConn,
    string $nis,
    string $namaSiswa,
    ?string $tanggalLahir,
    ?string $nisLama = null
): void {
    $nisBersih = trim($nis);
    if ($nisBersih === '') {
        return;
    }

    $cekTabelUsers = $dbConn->query("SHOW TABLES LIKE 'users'");
    if (!$cekTabelUsers || !$cekTabelUsers->fetchColumn()) {
        return;
    }

    $kolomUsers = [];
    $stmtKolom  = $dbConn->query('SHOW COLUMNS FROM `users`');
    if ($stmtKolom) {
        foreach ($stmtKolom->fetchAll(PDO::FETCH_ASSOC) as $rowKolom) {
            if (!empty($rowKolom['Field'])) {
                $kolomUsers[] = (string) $rowKolom['Field'];
            }
        }
    }

    $kolomPassword = 'password';
    foreach (['password', 'password_hash', 'kata_sandi'] as $kPw) {
        if (in_array($kPw, $kolomUsers, true)) {
            $kolomPassword = $kPw;
            break;
        }
    }

    $kolomNama = null;
    foreach (['nama_lengkap', 'nama', 'full_name'] as $kNama) {
        if (in_array($kNama, $kolomUsers, true)) {
            $kolomNama = $kNama;
            break;
        }
    }

    $passwordAwal = '123456';
    if ($tanggalLahir !== null && trim($tanggalLahir) !== '') {
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', trim($tanggalLahir));
        if ($dt instanceof DateTimeImmutable) {
            $passwordAwal = $dt->format('dmY');
        } else {
            $ts = strtotime(trim($tanggalLahir));
            if ($ts !== false) {
                $passwordAwal = date('dmY', $ts);
            }
        }
    }

    $hashPw      = password_hash($passwordAwal, PASSWORD_DEFAULT);
    $namaAkunWali = 'Wali ' . trim($namaSiswa);

    $userId = 0;
    $nisLamaBersih = $nisLama !== null ? trim($nisLama) : '';
    if ($nisLamaBersih !== '' && strcasecmp($nisLamaBersih, $nisBersih) !== 0) {
        $stmtCariLama = $dbConn->prepare('SELECT `id` FROM `users` WHERE LOWER(`username`) = LOWER(:username_lama) LIMIT 1');
        $stmtCariLama->execute(['username_lama' => $nisLamaBersih]);
        $userId = (int) ($stmtCariLama->fetchColumn() ?: 0);
    }

    if ($userId <= 0) {
        $stmtCari = $dbConn->prepare('SELECT `id` FROM `users` WHERE LOWER(`username`) = LOWER(:username) LIMIT 1');
        $stmtCari->execute(['username' => $nisBersih]);
        $userId = (int) ($stmtCari->fetchColumn() ?: 0);
    }

    if ($userId > 0) {
        $setParts = [
            '`username` = :username_baru',
            "`{$kolomPassword}` = :password_val",
        ];
        $params   = [
            'username_baru' => $nisBersih,
            'password_val'  => $hashPw,
            'id'            => $userId,
        ];

        if ($kolomNama !== null) {
            $setParts[]         = "`{$kolomNama}` = :nama_val";
            $params['nama_val'] = $namaAkunWali;
        }
        if (in_array('role', $kolomUsers, true)) {
            $setParts[]         = '`role` = :role_val';
            $params['role_val'] = 'wali_murid';
        } elseif (in_array('peran', $kolomUsers, true)) {
            $setParts[]         = '`peran` = :role_val';
            $params['role_val'] = 'wali_murid';
        }

        $stmtUpd = $dbConn->prepare('UPDATE `users` SET ' . implode(', ', $setParts) . ' WHERE `id` = :id');
        $stmtUpd->execute($params);
    } else {
        $cols = ['username', $kolomPassword];
        $vals = [
            'username'     => $nisBersih,
            'password_val' => $hashPw,
        ];

        if ($kolomNama !== null) {
            $cols[]         = $kolomNama;
            $vals['nama_val'] = $namaAkunWali;
        }
        if (in_array('status_akun', $kolomUsers, true)) {
            $cols[]                = 'status_akun';
            $vals['status_akun_val'] = 'aktif';
        } elseif (in_array('status', $kolomUsers, true)) {
            $cols[]             = 'status';
            $vals['status_val'] = 'aktif';
        }
        if (in_array('role', $kolomUsers, true)) {
            $cols[]           = 'role';
            $vals['role_val'] = 'wali_murid';
        } elseif (in_array('peran', $kolomUsers, true)) {
            $cols[]            = 'peran';
            $vals['peran_val'] = 'wali_murid';
        }

        $placeholders = [];
        $execParams   = [];
        foreach ($cols as $col) {
            if ($col === 'username') {
                $placeholders[]         = ':username';
                $execParams['username'] = $vals['username'];
            } elseif ($col === $kolomPassword) {
                $placeholders[]             = ':password_val';
                $execParams['password_val'] = $vals['password_val'];
            } elseif ($col === $kolomNama) {
                $placeholders[]           = ':nama_val';
                $execParams['nama_val'] = $vals['nama_val'];
            } elseif ($col === 'status_akun') {
                $placeholders[]               = ':status_akun_val';
                $execParams['status_akun_val'] = $vals['status_akun_val'];
            } elseif ($col === 'status') {
                $placeholders[]            = ':status_val';
                $execParams['status_val']  = $vals['status_val'];
            } elseif ($col === 'role' || $col === 'peran') {
                $placeholders[]          = ':role_val';
                $execParams['role_val']  = $vals['role_val'];
            }
        }

        $sqlIns = sprintf(
            'INSERT INTO `users` (%s) VALUES (%s)',
            implode(', ', array_map(static fn(string $c): string => "`{$c}`", $cols)),
            implode(', ', $placeholders)
        );
        $stmtIns = $dbConn->prepare($sqlIns);
        $stmtIns->execute($execParams);
    }
};

$aksi       = bersihkanTeks($_POST['aksi'] ?? '');
$db         = new Database();
$pdo        = $db->getKoneksi();
$siswaModel = new Siswa($pdo);
$logModel   = new LogAktivitas($pdo);

$userId       = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
$namaPengguna = (string) ($_SESSION['nama_lengkap'] ?? 'Admin');
$nisDiproses  = '';

try {
    if ($aksi === 'tambah') {
        $nisRaw       = bersihkanTeks($_POST['nis'] ?? '');
        $nisnRaw      = bersihkanTeks($_POST['nisn'] ?? '');
        $nis          = $nisRaw !== '' ? $terapkanAwalan($nisRaw, $awalanNis) : '';
        $nisn         = $nisnRaw !== '' ?$terapkanAwalan($nisnRaw,$awalanNisn) : '';
        $nisDiproses  =$nis;
        $namaSiswa    = bersihkanTeks($_POST['nama_siswa'] ?? '');
        $jenisKelamin = strtoupper(bersihkanTeks($_POST['jenis_kelamin'] ?? ''));
        $tanggalLahir = bersihkanTeks($_POST['tanggal_lahir'] ?? '');
        $alamat       = bersihkanTeks($_POST['alamat'] ?? '');
        $kelasId      = (int) ($_POST['kelas_id'] ?? 0);
        $statusAktif  = isset($_POST['status_aktif']) ? 1 : 0;

        if (!wajibDiisi($nis) || !wajibDiisi($nisn) || !wajibDiisi($namaSiswa) || !in_array($jenisKelamin, ['L', 'P'], true)) {
            throw new InvalidArgumentException('NIS, NISN, nama siswa, dan jenis kelamin (L/P) wajib diisi.');
        }

        $stmtCekNis =$pdo->prepare('SELECT `id` FROM `siswa` WHERE `nis` = :nis LIMIT 1');
        $stmtCekNis->execute([':nis' =>$nis]);
        if ($stmtCekNis->fetchColumn() !== false) {
            $simpanFlash('danger', "NIS '{$nis}' sudah terdaftar. Silakan gunakan NIS lain.");
            $alihkanKe($tujuanRedirect);
        }

        $tglValid = $tanggalLahir !== '' ?$tanggalLahir : null;
        $idBaru   =$siswaModel->tambah(
            $nis,$nisn,
            $namaSiswa,$jenisKelamin,
            $tglValid,$alamat !== '' ? $alamat : null,$kelasId > 0 ? $kelasId : null,$statusAktif
        );

        $sinkronAkunWaliMurid($pdo,$nis, $namaSiswa,$tglValid);

        $logModel->catat($userId,
            $namaPengguna,$roleAktif,
            'TAMBAH_SISWA',
            'Menambahkan data siswa baru: ' . $namaSiswa . ' (NIS: ' .$nis . ')',
            'siswa_id:' . $idBaru
        );

        $simpanFlash('success', 'Data siswa dan akun wali murid (NIS: ' .$nis . ') berhasil ditambahkan.');

        $tujuanSetelahTambah = '../../../../index.php?halaman=siswa_kelas&tingkat=semua';
        if ($kelasId > 0) {
            $stmtKls =$pdo->prepare('SELECT `nama_kelas` FROM `kelas` WHERE `id` = :id LIMIT 1');
            $stmtKls->execute([':id' =>$kelasId]);
            $namaKls = trim((string) ($stmtKls->fetchColumn() ?: ''));
            if (preg_match('/^([1-6])/', $namaKls, $mTgk)) {$tujuanSetelahTambah = '../../../../index.php?halaman=siswa_kelas&tingkat=' . $mTgk[1] . '&kelas_id=' .$kelasId;
            }
        }
        $alihkanKe($tujuanSetelahTambah);
    } elseif ($aksi === 'edit') {
        $id           = (int) ($_POST['id'] ?? 0);
        $dataLama     =$id > 0 ? $siswaModel->cariBerdasarkanId($id) : null;
        $nisLama      = $dataLama !== null ? trim((string) ($dataLama['nis'] ?? '')) : '';
        $nisInput     = bersihkanTeks($_POST['nis'] ?? '');
        $nis          =$nisInput !== '' ? $terapkanAwalan($nisInput, $awalanNis) :$nisLama;
        $nisnLama     = $dataLama !== null ? trim((string) ($dataLama['nisn'] ?? '')) : '';
        $nisnInput    = bersihkanTeks($_POST['nisn'] ?? '');
        $nisn         =$nisnInput !== '' ? $terapkanAwalan($nisnInput, $awalanNisn) :$nisnLama;
        $nisDiproses  =$nis;
        $namaSiswa    = bersihkanTeks($_POST['nama_siswa'] ?? '');
        $jenisKelamin = strtoupper(bersihkanTeks($_POST['jenis_kelamin'] ?? ''));
        $tanggalLahir = bersihkanTeks($_POST['tanggal_lahir'] ?? '');
        $alamat       = bersihkanTeks($_POST['alamat'] ?? '');
        $kelasId      = (int) ($_POST['kelas_id'] ?? 0);
        $statusAktif  = isset($_POST['status_aktif']) ? 1 : 0;

        if ($id <= 0 ||$dataLama === null || !wajibDiisi($nis) || !wajibDiisi($nisn) || !wajibDiisi($namaSiswa) || !in_array($jenisKelamin, ['L', 'P'], true)) {
            throw new InvalidArgumentException('Data edit siswa tidak lengkap atau tidak valid.');
        }

        $stmtCekNis =$pdo->prepare('SELECT `id` FROM `siswa` WHERE `nis` = :nis AND `id` != :id LIMIT 1');
        $stmtCekNis->execute([':nis' => $nis, ':id' =>$id]);
        if ($stmtCekNis->fetchColumn() !== false) {
            $simpanFlash('danger', "NIS '{$nis}' sudah terdaftar pada siswa lain. Silakan gunakan NIS lain.");
            $alihkanKe($tujuanRedirect);
        }

        $stmtCekNisn =$pdo->prepare('SELECT `id` FROM `siswa` WHERE `nisn` = :nisn AND `id` != :id LIMIT 1');
        $stmtCekNisn->execute([':nisn' => $nisn, ':id' =>$id]);
        if ($stmtCekNisn->fetchColumn() !== false) {
            $simpanFlash('danger', "NISN '{$nisn}' sudah terdaftar pada siswa lain. Silakan gunakan NISN lain.");
            $alihkanKe($tujuanRedirect);
        }

        $tglValid = $tanggalLahir !== '' ?$tanggalLahir : null;
        $siswaModel->perbarui($id,
            $nis,$nisn,
            $namaSiswa,$jenisKelamin,
            $tglValid,$alamat !== '' ? $alamat : null,$kelasId > 0 ? $kelasId : null,$statusAktif
        );

        $sinkronAkunWaliMurid($pdo, $nis,$namaSiswa, $tglValid,$nisLama);

        $logModel->catat($userId,
            $namaPengguna,$roleAktif,
            'EDIT_SISWA',
            'Memperbarui data siswa: ' . $namaSiswa . ' (NIS: ' . $nis . ', NISN: ' .$nisn . ')',
            'siswa_id:' . $id
        );

        $simpanFlash('success', 'Data berhasil diupdate.');
    } elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('ID siswa tidak valid untuk dihapus.');
        }

        $dataLama = $siswaModel->cariBerdasarkanId($id);
        $siswaModel->hapus($id);

        $labelSiswa =$dataLama !== null ? (string) $dataLama['nama_siswa'] : 'ID #' . $id;
        $logModel->catat($userId,
            $namaPengguna,$roleAktif,
            'HAPUS_SISWA',
            'Menghapus data siswa: ' . $labelSiswa,
            'siswa_id:' . $id
        );

        $simpanFlash('success', 'Data siswa berhasil dihapus.');
    } else {
        throw new InvalidArgumentException('Aksi pengelolaan siswa tidak dikenali.');
    }
} catch (Throwable $e) {
    $pesanErrorSql =$e->getMessage();
    $sqlState      =$e instanceof PDOException ? (string) $e->getCode() : '';
    $driverCode    = ($e instanceof PDOException && isset($e->errorInfo[1])) ? (int)$e->errorInfo[1] : 0;

    if ($sqlState === '23000' ||$driverCode === 1062 || str_contains($pesanErrorSql, '1062 Duplicate entry')) {$labelNis = $nisDiproses !== '' ? " '{$nisDiproses}'" : '';
        $simpanFlash('danger', "NIS atau NISN{$labelNis} sudah terdaftar. Silakan gunakan data lain.");
    } else {
        $simpanFlash('danger', 'Gagal memproses data siswa: ' .$pesanErrorSql);
    }
}

$alihkanKe($tujuanRedirect);