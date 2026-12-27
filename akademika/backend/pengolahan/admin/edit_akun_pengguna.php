<?php

declare(strict_types=1);

$pathToken = __DIR__ . '/../../bantuan/token_keamanan.php';
if (!is_file($pathToken)) {
    $pathToken = __DIR__ . '/../bantuan/token_keamanan.php';
}
if (is_file($pathToken)) {
    require_once $pathToken;
}

if (function_exists('mulaiSessionAman')) {
    mulaiSessionAman();
} elseif (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

foreach ([
    __DIR__ . '/../../bantuan/validasi.php',
    __DIR__ . '/../bantuan/validasi.php',
    __DIR__ . '/../../bantuan/functions.php',
    __DIR__ . '/../bantuan/functions.php',
    __DIR__ . '/../konfigurasi/Database.php',
    __DIR__ . '/../../konfigurasi/Database.php',
    __DIR__ . '/../../pengolahan/konfigurasi/Database.php',
    __DIR__ . '/../../kelas/LogAktivitas.php',
    __DIR__ . '/../kelas/LogAktivitas.php',
] as $filePendukung) {
    if (is_file($filePendukung)) {
        require_once $filePendukung;
    }
}

$setPesan = static function (string $tipe, string $teks): void {
    if (function_exists('setFlashPesan')) {
        setFlashPesan($tipe, $teks);
    }
    $_SESSION['flash_pesan'] = ['tipe' => $tipe, 'pesan' => $teks];
    $_SESSION['flash']       = ['tipe' => $tipe, 'pesan' => $teks];
};

$redirectAman = static function (string $url): never {
    if (function_exists('redirectKe')) {
        redirectKe($url);
    }
    header('Location: ' . $url);
    exit;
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

$kembaliKe = isset($_POST['kembali_ke']) && in_array($_POST['kembali_ke'], ['guru', 'wali_murid', 'kepala_sekolah'], true)
    ? (string) $_POST['kembali_ke']
    : 'guru';

$urlKembali = '../../../index.php?halaman=akun_pengguna&lihat=' . urlencode($kembaliKe);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $redirectAman($urlKembali);
}

$tokenPost = isset($_POST['token_keamanan_form']) && is_string($_POST['token_keamanan_form'])
    ? $_POST['token_keamanan_form']
    : null;

$tokenValid = false;
if (function_exists('validasiTokenKeamanan')) {
    $tokenValid = (bool) validasiTokenKeamanan($tokenPost);
}
if (!$tokenValid && is_string($tokenPost) && $tokenPost !== '' && !empty($_SESSION['token_keamanan_form']) && is_string($_SESSION['token_keamanan_form'])) {
    $tokenValid = hash_equals($_SESSION['token_keamanan_form'], $tokenPost);
}

if (!$tokenValid) {
    $setPesan('danger', 'Token keamanan form tidak valid. Silakan muat ulang halaman lalu coba edit kembali.');
    $redirectAman($urlKembali);
}

$idAkun       = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$rolePost     = strtolower(trim((string) ($_POST['role'] ?? $kembaliKe)));
$nisAnak      = function_exists('bersihkanTeks')
    ? bersihkanTeks($_POST['nis_anak'] ?? '')
    : trim((string) ($_POST['nis_anak'] ?? ''));
$namaLengkap  = function_exists('bersihkanTeks')
    ? bersihkanTeks($_POST['nama_lengkap'] ?? '')
    : trim((string) ($_POST['nama_lengkap'] ?? ''));
$statusAkun   = strtolower(function_exists('bersihkanTeks')
    ? bersihkanTeks($_POST['status_akun'] ?? 'aktif')
    : trim((string) ($_POST['status_akun'] ?? 'aktif')));
$passwordBaru = (string) ($_POST['password_baru'] ?? '');

$wajibOk = function_exists('wajibDiisi') ? wajibDiisi($namaLengkap) : ($namaLengkap !== '');

if ($idAkun <= 0 || !$wajibOk) {
    $setPesan('danger', 'ID akun dan nama lengkap wajib diisi.');
    $redirectAman($urlKembali);
}

if (!in_array($statusAkun, ['aktif', 'menunggu', 'ditolak'], true)) {
    $statusAkun = 'aktif';
}

$pdo = null;
if (class_exists('Database')) {
    $db = new Database();
    if (method_exists($db, 'getKoneksi')) {
        $conn = $db->getKoneksi();
        if ($conn instanceof PDO) {
            $pdo = $conn;
        }
    } elseif (property_exists($db, 'koneksi') && $db->koneksi instanceof PDO) {
        $pdo = $db->koneksi;
    }
}

if (!($pdo instanceof PDO)) {
    $setPesan('danger', 'Koneksi database gagal.');
    $redirectAman($urlKembali);
}

try {
    $kolUsers = $ambilKolom($pdo, 'users');
    $kolPk    = in_array('id', $kolUsers, true) ? 'id' : (in_array('id_user', $kolUsers, true) ? 'id_user' : null);
    if ($kolPk === null || !in_array('username', $kolUsers, true)) {
        throw new RuntimeException('Struktur kolom tabel users tidak sesuai.');
    }

    $stmtAkun = $pdo->prepare("SELECT `{$kolPk}` AS `id`, `username` FROM `users` WHERE `{$kolPk}` = :id LIMIT 1");
    $stmtAkun->execute([':id' => $idAkun]);
    $akunAda = $stmtAkun->fetch(PDO::FETCH_ASSOC);

    if (!$akunAda) {
        $setPesan('danger', 'Data akun tidak ditemukan.');
        $redirectAman($urlKembali);
    }

    $usernameTetap = (string) ($akunAda['username'] ?? '');
    $isWaliMurid   = ($rolePost === 'wali_murid' || $kembaliKe === 'wali_murid');

    $siswaIdTarget = 0;
    $kelasIdSiswa  = null;
    $tingkatSiswa  = null;

    if ($isWaliMurid && $nisAnak !== '') {
        if (!$adaTabel($pdo, 'siswa')) {
            throw new RuntimeException('Tabel siswa belum tersedia di database.');
        }
        $kolSiswa = $ambilKolom($pdo, 'siswa');
        if (!in_array('nis', $kolSiswa, true)) {
            throw new RuntimeException('Kolom nis pada tabel siswa tidak ditemukan.');
        }

        $selSiswa = ['`id`'];
        if (in_array('kelas_id', $kolSiswa, true)) {
            $selSiswa[] = '`kelas_id`';
        }
        if (in_array('tingkat', $kolSiswa, true)) {
            $selSiswa[] = '`tingkat`';
        }

        $stmtSiswa = $pdo->prepare(
            'SELECT ' . implode(', ', $selSiswa) . ' FROM `siswa` WHERE TRIM(`nis`) = :nis LIMIT 1'
        );
        $stmtSiswa->execute([':nis' => $nisAnak]);
        $rowSiswa = $stmtSiswa->fetch(PDO::FETCH_ASSOC);

        if (!$rowSiswa) {
            throw new RuntimeException("Siswa dengan NIS \"{$nisAnak}\" tidak ditemukan.");
        }

        $siswaIdTarget = (int) ($rowSiswa['id'] ?? 0);
        if (array_key_exists('kelas_id', $rowSiswa) && $rowSiswa['kelas_id'] !== null && $rowSiswa['kelas_id'] !== '') {
            $kelasIdSiswa = (int) $rowSiswa['kelas_id'];
        }
        if (array_key_exists('tingkat', $rowSiswa) && $rowSiswa['tingkat'] !== null && trim((string) $rowSiswa['tingkat']) !== '') {
            $tingkatSiswa = trim((string) $rowSiswa['tingkat']);
        }
    }

    $pdo->beginTransaction();

    $setSql = [];
    $params = [':id' => $idAkun];

    if (in_array('nama_lengkap', $kolUsers, true)) {
        $setSql[]              = '`nama_lengkap` = :nama_lengkap';
        $params[':nama_lengkap'] = $namaLengkap;
    } elseif (in_array('nama', $kolUsers, true)) {
        $setSql[]       = '`nama` = :nama';
        $params[':nama'] = $namaLengkap;
    }

    if (in_array('status_akun', $kolUsers, true)) {
        $setSql[]              = '`status_akun` = :status_akun';
        $params[':status_akun']  = $statusAkun;
    } elseif (in_array('status', $kolUsers, true)) {
        $setSql[]          = '`status` = :status';
        $params[':status'] = $statusAkun;
    }

    if ($passwordBaru !== '') {
        $kolPw = in_array('password', $kolUsers, true)
            ? 'password'
            : (in_array('password_hash', $kolUsers, true) ? 'password_hash' : null);
        if ($kolPw !== null) {
            $setSql[]             = "`{$kolPw}` = :password";
            $params[':password'] = password_hash($passwordBaru, PASSWORD_DEFAULT);
        }
    }

    if (in_array('diperbarui_pada', $kolUsers, true)) {
        $setSql[] = '`diperbarui_pada` = NOW()';
    }

    if ($setSql !== []) {
        $sql = 'UPDATE `users` SET ' . implode(', ', $setSql) . " WHERE `{$kolPk}` = :id";
        $stmtUpdate = $pdo->prepare($sql);
        $stmtUpdate->execute($params);
    }

    if ($isWaliMurid && $adaTabel($pdo, 'wali_murid')) {
        $kolWm = $ambilKolom($pdo, 'wali_murid');
        if (in_array('user_id', $kolWm, true)) {
            $kolPkWm   = in_array('id', $kolWm, true) ? 'id' : null;
            $kolNamaWm = in_array('nama_wali', $kolWm, true)
                ? 'nama_wali'
                : (in_array('nama_wali_murid', $kolWm, true) ? 'nama_wali_murid' : (in_array('nama_lengkap', $kolWm, true) ? 'nama_lengkap' : null));

            $stmtCekWm = $pdo->prepare(
                'SELECT ' . ($kolPkWm !== null ? "`{$kolPkWm}`" : '1') . ' FROM `wali_murid` WHERE `user_id` = :uid LIMIT 1'
            );
            $stmtCekWm->execute([':uid' => $idAkun]);
            $adaWm = $stmtCekWm->fetchColumn();

            $waliMuridId = 0;

            if ($adaWm !== false && $kolPkWm !== null) {
                $waliMuridId = (int) $adaWm;
                $setWm       = [];
                $paramsWmUpd = [':id' => $waliMuridId];

                if ($kolNamaWm !== null) {
                    $setWm[]            = "`{$kolNamaWm}` = :nama";
                    $paramsWmUpd[':nama'] = $namaLengkap;
                }
                if ($kelasIdSiswa !== null && in_array('kelas_id', $kolWm, true)) {
                    $setWm[]                = '`kelas_id` = :kelas_id';
                    $paramsWmUpd[':kelas_id'] = $kelasIdSiswa;
                }
                if ($tingkatSiswa !== null && in_array('tingkat', $kolWm, true)) {
                    $setWm[]                = '`tingkat` = :tingkat';
                    $paramsWmUpd[':tingkat'] = $tingkatSiswa;
                }

                if ($setWm !== []) {
                    $pdo->prepare('UPDATE `wali_murid` SET ' . implode(', ', $setWm) . " WHERE `{$kolPkWm}` = :id")
                        ->execute($paramsWmUpd);
                }
            } elseif ($adaWm === false) {
                $insColsWm = ['`user_id`'];
                $insValsWm = [':uid'];
                $paramsWm  = [':uid' => $idAkun];

                if ($kolNamaWm !== null) {
                    $insColsWm[]       = "`{$kolNamaWm}`";
                    $insValsWm[]       = ':nama';
                    $paramsWm[':nama'] = $namaLengkap;
                }
                if (in_array('hubungan', $kolWm, true)) {
                    $insColsWm[]           = '`hubungan`';
                    $insValsWm[]           = ':hubungan';
                    $paramsWm[':hubungan'] = 'Wali';
                }
                if ($kelasIdSiswa !== null && in_array('kelas_id', $kolWm, true)) {
                    $insColsWm[]           = '`kelas_id`';
                    $insValsWm[]           = ':kelas_id';
                    $paramsWm[':kelas_id'] = $kelasIdSiswa;
                }
                if ($tingkatSiswa !== null && in_array('tingkat', $kolWm, true)) {
                    $insColsWm[]          = '`tingkat`';
                    $insValsWm[]          = ':tingkat';
                    $paramsWm[':tingkat'] = $tingkatSiswa;
                }

                $pdo->prepare('INSERT INTO `wali_murid` (' . implode(', ', $insColsWm) . ') VALUES (' . implode(', ', $insValsWm) . ')')
                    ->execute($paramsWm);
                $waliMuridId = (int) $pdo->lastInsertId();
            }

            if ($waliMuridId > 0 && $adaTabel($pdo, 'wali_murid_siswa')) {
                $kolWms = $ambilKolom($pdo, 'wali_murid_siswa');
                if (in_array('wali_murid_id', $kolWms, true) && in_array('siswa_id', $kolWms, true)) {
                    $pdo->prepare('DELETE FROM `wali_murid_siswa` WHERE `wali_murid_id` = :wid')
                        ->execute([':wid' => $waliMuridId]);

                    if ($siswaIdTarget > 0) {
                        $pdo->prepare(
                            'INSERT INTO `wali_murid_siswa` (`wali_murid_id`, `siswa_id`) VALUES (:wid, :sid)'
                        )->execute([':wid' => $waliMuridId, ':sid' => $siswaIdTarget]);
                    }
                }
            }
        }
    }

    $pdo->commit();

    if (class_exists('LogAktivitas')) {
        try {
            $logModel = new LogAktivitas($pdo);
            if (method_exists($logModel, 'catat')) {
                $logModel->catat(
                    isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null,
                    (string) ($_SESSION['nama_lengkap'] ?? 'Admin'),
                    (string) ($_SESSION['role_aktif'] ?? 'admin'),
                    'EDIT_AKUN',
                    'Memperbarui akun pengguna ID ' . $idAkun . ' (' . $usernameTetap . ')',
                    $usernameTetap
                );
            }
        } catch (Throwable) {
            // Abaikan error log aktivitas agar pembaruan akun tetap tersimpan
        }
    }

    $setPesan('success', 'Perubahan akun berhasil disimpan.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $setPesan('danger', 'Gagal menyimpan perubahan akun: ' . $e->getMessage());
}

$redirectAman($urlKembali);