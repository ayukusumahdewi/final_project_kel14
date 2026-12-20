<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bantuan/token_keamanan.php';
require_once __DIR__ . '/../../bantuan/validasi.php';
require_once __DIR__ . '/../../bantuan/functions.php';
require_once __DIR__ . '/../../konfigurasi/Database.php';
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

$redirectWali = '../../../../index.php?halaman=wali_murid';
$alihkanKe    = static function (string $url) use ($redirectWali): void {
    if (function_exists('redirectKe')) {
        redirectKe($url);
    }
    header('Location: ' . ($url !== '' ? $url : $redirectWali));
    exit;
};

$roleAktif = strtolower((string) ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? '')));
if (class_exists('PerantaraPeran') && method_exists('PerantaraPeran', 'roleAktif')) {
    $roleDariPerantara = strtolower((string) PerantaraPeran::roleAktif());
    if ($roleDariPerantara !== '') {
        $roleAktif = $roleDariPerantara;
    }
}

if ($roleAktif !== 'admin') {
    if (function_exists('setFlashPesan')) {
        setFlashPesan('danger', 'Akses ditolak. Halaman ini khusus Admin.');
    }
    $alihkanKe($redirectWali);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $alihkanKe($redirectWali);
}

$token = $_POST['token_keamanan_form'] ?? null;
if (!validasiTokenKeamanan(is_string($token) ? $token : null)) {
    setFlashPesan('danger', 'Token keamanan form tidak valid. Silakan coba lagi.');
    $alihkanKe($redirectWali);
}

$ambilKolomTabel = static function (PDO $dbConn, string $tabel): array {
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
        return [];
    }
    $cek = $dbConn->query('SHOW TABLES LIKE ' . $dbConn->quote($tabel));
    if (!$cek || !$cek->fetchColumn()) {
        return [];
    }
    $kolom = [];
    $stmt  = $dbConn->query("SHOW COLUMNS FROM `{$tabel}`");
    if ($stmt) {
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if (!empty($row['Field'])) {
                $kolom[] = (string) $row['Field'];
            }
        }
    }
    return $kolom;
};

$pilihKolom = static function (array $kolomTersedia, array $kandidat): ?string {
    foreach ($kandidat as $k) {
        if (in_array($k, $kolomTersedia, true)) {
            return $k;
        }
    }
    return null;
};

$selesaikanKelasId = static function (PDO $dbConn, array $kolomKelas, string $kelasInput): ?int {
    if ($kelasInput === '') {
        return null;
    }

    if ($kolomKelas === []) {
        return ctype_digit($kelasInput) ? (int) $kelasInput : null;
    }

    $kolNamaKls = 'nama_kelas';
    foreach (['nama_kelas', 'nama', 'kelas'] as $cand) {
        if (in_array($cand, $kolomKelas, true)) {
            $kolNamaKls = $cand;
            break;
        }
    }

    if (preg_match('/^[1-6]$/', $kelasInput)) {
        if (in_array('tingkat', $kolomKelas, true)) {
            $stmtTgk = $dbConn->prepare('SELECT `id` FROM `kelas` WHERE `tingkat` = :tgk ORDER BY `id` ASC LIMIT 1');
            $stmtTgk->execute(['tgk' => $kelasInput]);
            $idTgk = $stmtTgk->fetchColumn();
            if ($idTgk !== false) {
                return (int) $idTgk;
            }
        }

        $stmtLike = $dbConn->prepare("SELECT `id` FROM `kelas` WHERE `{$kolNamaKls}` LIKE :awal ORDER BY `id` ASC LIMIT 1");
        $stmtLike->execute(['awal' => $kelasInput . '%']);
        $idLike = $stmtLike->fetchColumn();
        if ($idLike !== false) {
            return (int) $idLike;
        }

        $stmtId = $dbConn->prepare('SELECT `id` FROM `kelas` WHERE `id` = :id LIMIT 1');
        $stmtId->execute(['id' => (int) $kelasInput]);
        $idExact = $stmtId->fetchColumn();
        if ($idExact !== false) {
            return (int) $idExact;
        }

        return null;
    }

    if (ctype_digit($kelasInput)) {
        $stmtId = $dbConn->prepare('SELECT `id` FROM `kelas` WHERE `id` = :id LIMIT 1');
        $stmtId->execute(['id' => (int) $kelasInput]);
        $idExact = $stmtId->fetchColumn();
        return $idExact !== false ? (int) $idExact : null;
    }

    return null;
};

$siapkanUserIdWali = static function (PDO $dbConn, string $namaWali, string $noHp, ?int $sessionUserId): int {
    $kolomUsers = [];
    $cekUsers   = $dbConn->query("SHOW TABLES LIKE 'users'");
    if ($cekUsers && $cekUsers->fetchColumn()) {
        $stmtKolom = $dbConn->query('SHOW COLUMNS FROM `users`');
        if ($stmtKolom) {
            foreach ($stmtKolom->fetchAll(PDO::FETCH_ASSOC) as $rowKolom) {
                if (!empty($rowKolom['Field'])) {
                    $kolomUsers[] = (string) $rowKolom['Field'];
                }
            }
        }
    }

    if ($kolomUsers !== []) {
        $dasarUsername = preg_replace('/[^a-zA-Z0-9]+/', '', $noHp);
        $dasarUsername = $dasarUsername !== ''
            ? 'wali_' . $dasarUsername
            : ('wali_' . strtolower((string) preg_replace('/[^a-zA-Z0-9]+/', '_', $namaWali)));
        $dasarUsername = trim($dasarUsername, '_');
        if ($dasarUsername === '') {
            $dasarUsername = 'wali_' . time();
        }

        $usernameFinal = $dasarUsername;
        $counter       = 1;
        while (true) {
            $stmtCek = $dbConn->prepare('SELECT `id` FROM `users` WHERE LOWER(`username`) = LOWER(:u) LIMIT 1');
            $stmtCek->execute(['u' => $usernameFinal]);
            $adaId = (int) ($stmtCek->fetchColumn() ?: 0);
            if ($adaId === 0) {
                break;
            }
            $usernameFinal = $dasarUsername . '_' . $counter;
            $counter++;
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

        $dataUser = [
            'username'     => $usernameFinal,
            $kolomPassword => password_hash('123456', PASSWORD_DEFAULT),
        ];

        if ($kolomNama !== null) {
            $dataUser[$kolomNama] = $namaWali;
        }
        if (in_array('role', $kolomUsers, true)) {
            $dataUser['role'] = 'wali_murid';
        } elseif (in_array('peran', $kolomUsers, true)) {
            $dataUser['peran'] = 'wali_murid';
        }
        if (in_array('status_akun', $kolomUsers, true)) {
            $dataUser['status_akun'] = 'aktif';
        } elseif (in_array('status', $kolomUsers, true)) {
            $dataUser['status'] = 'aktif';
        }

        $cols = array_keys($dataUser);
        $phs  = array_map(static fn(string $c): string => ':' . $c, $cols);
        $sql  = sprintf(
            'INSERT INTO `users` (%s) VALUES (%s)',
            implode(', ', array_map(static fn(string $c): string => "`{$c}`", $cols)),
            implode(', ', $phs)
        );
        $stmtIns = $dbConn->prepare($sql);
        $stmtIns->execute($dataUser);
        $newUserId = (int) $dbConn->lastInsertId();
        if ($newUserId > 0) {
            return $newUserId;
        }
    }

    if ($sessionUserId !== null && $sessionUserId > 0) {
        return $sessionUserId;
    }

    throw new RuntimeException('Kolom user_id pada tabel wali_murid wajib diisi dan akun user tidak dapat dibuat.');
};

$aksi = bersihkanTeks($_POST['aksi'] ?? '');
$db   = new Database();
$pdo  = $db->getKoneksi();

$logModel     = class_exists('LogAktivitas') ? new LogAktivitas($pdo) : null;
$userId       = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
$namaPengguna = (string) ($_SESSION['nama_lengkap'] ?? 'Admin');

try {
    $kolomWali = $ambilKolomTabel($pdo, 'wali_murid');
    if ($kolomWali === []) {
        throw new RuntimeException('Tabel wali_murid tidak ditemukan di database.');
    }

    $kolomKelas = $ambilKolomTabel($pdo, 'kelas');

    $kolUserId    = $pilihKolom($kolomWali, ['user_id', 'id_user']);
    $kolNama      = $pilihKolom($kolomWali, ['nama_wali', 'nama_wali_murid', 'nama_lengkap', 'nama']);
    $kolJk        = $pilihKolom($kolomWali, ['jenis_kelamin', 'jk']);
    $kolPekerjaan = $pilihKolom($kolomWali, ['pekerjaan', 'profesi']);
    $kolNoHp      = $pilihKolom($kolomWali, ['no_hp', 'telepon', 'no_telepon', 'hp']);
    $kolEmail     = $pilihKolom($kolomWali, ['email']);
    $kolAlamat    = $pilihKolom($kolomWali, ['alamat']);
    $kolKelasId   = $pilihKolom($kolomWali, ['kelas_id', 'id_kelas']);
    $kolTingkat   = $pilihKolom($kolomWali, ['tingkat', 'kelas']);
    $kolStatus    = $pilihKolom($kolomWali, ['status_aktif', 'status']);

    if ($kolNama === null) {
        throw new RuntimeException('Kolom nama wali murid pada tabel wali_murid tidak dikenali.');
    }

    $susunPayload = static function (array $post) use (
        $pdo,
        $kolomKelas,
        $selesaikanKelasId,
        $kolNama,
        $kolJk,
        $kolPekerjaan,
        $kolNoHp,
        $kolEmail,
        $kolAlamat,
        $kolKelasId,
        $kolTingkat,
        $kolStatus
    ): array {
        $namaWali   = bersihkanTeks($post['nama_wali'] ?? '');
        $jk         = strtoupper(bersihkanTeks($post['jenis_kelamin'] ?? 'L'));
        $pekerjaan  = bersihkanTeks($post['pekerjaan'] ?? '');
        $noHp       = bersihkanTeks($post['no_hp'] ?? '');
        $email      = bersihkanTeks($post['email'] ?? '');
        $alamat     = bersihkanTeks($post['alamat'] ?? '');
        $kelasInput = bersihkanTeks($post['kelas_id'] ?? ($post['tingkat'] ?? ''));

        if (!wajibDiisi($namaWali)) {
            throw new InvalidArgumentException('Nama wali murid wajib diisi.');
        }

        $payload = [
            $kolNama => $namaWali,
        ];

        if ($kolJk !== null && in_array($jk, ['L', 'P'], true)) {
            $payload[$kolJk] = $jk;
        }
        if ($kolPekerjaan !== null) {
            $payload[$kolPekerjaan] = $pekerjaan !== '' ? $pekerjaan : null;
        }
        if ($kolNoHp !== null) {
            $payload[$kolNoHp] = $noHp !== '' ? $noHp : null;
        }
        if ($kolEmail !== null) {
            $payload[$kolEmail] = $email !== '' ? $email : null;
        }
        if ($kolAlamat !== null) {
            $payload[$kolAlamat] = $alamat !== '' ? $alamat : null;
        }
        if ($kolKelasId !== null) {
            $payload[$kolKelasId] = $selesaikanKelasId($pdo, $kolomKelas, $kelasInput);
        }
        if ($kolTingkat !== null) {
            $payload[$kolTingkat] = $kelasInput !== '' ? $kelasInput : null;
        }
        if ($kolStatus !== null) {
            $payload[$kolStatus] = 1;
        }

        return [
            'nama'    => $namaWali,
            'no_hp'   => $noHp,
            'payload' => $payload,
        ];
    };

    if ($aksi === 'tambah') {
        $hasil = $susunPayload($_POST);
        $nama  = $hasil['nama'];
        $noHp  = $hasil['no_hp'];
        $data  = $hasil['payload'];

        if ($kolUserId !== null) {
            $data[$kolUserId] = $siapkanUserIdWali($pdo, $nama, $noHp, $userId);
        }

        $cols = array_keys($data);
        $phs  = array_map(static fn(string $c): string => ':' . $c, $cols);
        $sql  = sprintf(
            'INSERT INTO `wali_murid` (%s) VALUES (%s)',
            implode(', ', array_map(static fn(string $c): string => "`{$c}`", $cols)),
            implode(', ', $phs)
        );
        $stmtIns = $pdo->prepare($sql);
        $stmtIns->execute($data);
        $idBaru = (int) $pdo->lastInsertId();

        if ($logModel !== null) {
            $logModel->catat(
                $userId,
                $namaPengguna,
                $roleAktif,
                'TAMBAH_WALI_MURID',
                'Menambahkan data wali murid baru: ' . $nama,
                'wali_murid_id:' . $idBaru
            );
        }

        setFlashPesan('success', 'Data wali murid berhasil ditambahkan.');
    } elseif ($aksi === 'edit') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('ID wali murid tidak valid untuk diperbarui.');
        }

        $hasil = $susunPayload($_POST);
        $nama  = $hasil['nama'];
        $data  = $hasil['payload'];

        $setParts = [];
        $params   = ['id' => $id];
        foreach ($data as $col => $val) {
            $setParts[]     = "`{$col}` = :{$col}";
            $params[$col] = $val;
        }

        $stmtUpd = $pdo->prepare('UPDATE `wali_murid` SET ' . implode(', ', $setParts) . ' WHERE `id` = :id');
        $stmtUpd->execute($params);

        if ($logModel !== null) {
            $logModel->catat(
                $userId,
                $namaPengguna,
                $roleAktif,
                'EDIT_WALI_MURID',
                'Memperbarui data wali murid: ' . $nama,
                'wali_murid_id:' . $id
            );
        }

        setFlashPesan('success', 'Data wali murid berhasil diperbarui.');
    } elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('ID wali murid tidak valid untuk dihapus.');
        }

        $stmtLama = $pdo->prepare("SELECT `{$kolNama}` FROM `wali_murid` WHERE `id` = :id LIMIT 1");
        $stmtLama->execute(['id' => $id]);
        $namaLama = (string) ($stmtLama->fetchColumn() ?: ('ID #' . $id));

        $stmtDel = $pdo->prepare('DELETE FROM `wali_murid` WHERE `id` = :id');
        $stmtDel->execute(['id' => $id]);

        if ($logModel !== null) {
            $logModel->catat(
                $userId,
                $namaPengguna,
                $roleAktif,
                'HAPUS_WALI_MURID',
                'Menghapus data wali murid: ' . $namaLama,
                'wali_murid_id:' . $id
            );
        }

        setFlashPesan('success', 'Data wali murid berhasil dihapus.');
    } else {
        throw new InvalidArgumentException('Aksi pengelolaan wali murid tidak dikenali.');
    }
} catch (Throwable $e) {
    setFlashPesan('danger', 'Gagal memproses data wali murid: ' . $e->getMessage());
}

$alihkanKe($redirectWali);