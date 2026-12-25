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

$redirectGuru = '../../../../index.php?halaman=guru';
$alihkanKe    = static function (string $url) use ($redirectGuru): void {
    if (function_exists('redirectKe')) {
        redirectKe($url);
    }
    header('Location: ' . ($url !== '' ? $url : $redirectGuru));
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
    $alihkanKe($redirectGuru);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $alihkanKe($redirectGuru);
}

$token = $_POST['token_keamanan_form'] ?? null;
if (!validasiTokenKeamanan(is_string($token) ? $token : null)) {
    setFlashPesan('danger', 'Token keamanan form tidak valid. Silakan coba lagi.');
    $alihkanKe($redirectGuru);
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

$siapkanUserIdGuru = static function (PDO $dbConn, string $namaGuru, string $idGuru, ?int $sessionUserId): int {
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
        $dasarUsername = trim($idGuru) !== ''
            ? trim($idGuru)
            : ('guru_' . strtolower((string) preg_replace('/[^a-zA-Z0-9]+/', '_', $namaGuru)));
        $dasarUsername = trim($dasarUsername, '_');
        if ($dasarUsername === '') {
            $dasarUsername = 'guru_' . time();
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
            $dataUser[$kolomNama] = $namaGuru;
        }
        if (in_array('role', $kolomUsers, true)) {
            $dataUser['role'] = 'guru';
        } elseif (in_array('peran', $kolomUsers, true)) {
            $dataUser['peran'] = 'guru';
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

    throw new RuntimeException('Kolom user_id pada tabel guru wajib diisi dan akun user tidak dapat dibuat.');
};

$aksi = bersihkanTeks($_POST['aksi'] ?? '');
$db   = new Database();
$pdo  = $db->getKoneksi();

$logModel     = class_exists('LogAktivitas') ? new LogAktivitas($pdo) : null;
$userId       = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
$namaPengguna = (string) ($_SESSION['nama_lengkap'] ?? 'Admin');

try {
    $kolomGuru = $ambilKolomTabel($pdo, 'guru');
    if ($kolomGuru === []) {
        throw new RuntimeException('Tabel guru tidak ditemukan di database.');
    }

    $kolomKelas = $ambilKolomTabel($pdo, 'kelas');

    $kolUserId  = $pilihKolom($kolomGuru, ['user_id', 'id_user']);
    $kolIdGuru  = $pilihKolom($kolomGuru, ['nip', 'nip_guru', 'kode_guru', 'id_guru']);
    $kolNama    = $pilihKolom($kolomGuru, ['nama_guru', 'nama_lengkap', 'nama']);
    $kolJk      = $pilihKolom($kolomGuru, ['jenis_kelamin', 'jk']);
    $kolNoHp    = $pilihKolom($kolomGuru, ['no_hp', 'telepon', 'no_telepon', 'hp']);
    $kolEmail   = $pilihKolom($kolomGuru, ['email']);
    $kolAlamat  = $pilihKolom($kolomGuru, ['alamat']);
    $kolMapel   = $pilihKolom($kolomGuru, ['mata_pelajaran', 'bidang_studi', 'mapel']);
    $kolMapelId = $pilihKolom($kolomGuru, ['mapel_id', 'mata_pelajaran_id', 'id_mapel']);
    $kolKelasId = $pilihKolom($kolomGuru, ['kelas_id', 'id_kelas']);
    $kolTingkat = $pilihKolom($kolomGuru, ['tingkat', 'kelas']);
    $kolStatus  = $pilihKolom($kolomGuru, ['status_aktif', 'status']);

    if ($kolNama === null) {
        throw new RuntimeException('Kolom nama guru pada tabel guru tidak dikenali.');
    }

    $susunPayload = static function (array $post) use (
        $pdo,
        $kolomKelas,
        $selesaikanKelasId,
        $kolIdGuru,
        $kolNama,
        $kolJk,
        $kolNoHp,
        $kolEmail,
        $kolAlamat,
        $kolMapel,
        $kolMapelId,
        $kolKelasId,
        $kolTingkat,
        $kolStatus
    ): array {
        $idGuruMentah = bersihkanTeks($post['id_guru'] ?? ($post['nip'] ?? ''));
        $idGuru       = preg_replace('/\s+/', '', $idGuruMentah) ?? '';
        $namaGuru     = bersihkanTeks($post['nama_guru'] ?? '');
        $jk           = strtoupper(bersihkanTeks($post['jenis_kelamin'] ?? 'L'));
        $noHp         = bersihkanTeks($post['no_hp'] ?? '');
        $email        = bersihkanTeks($post['email'] ?? '');
        $alamat       = bersihkanTeks($post['alamat'] ?? '');
        $mapelInput   = bersihkanTeks($post['mata_pelajaran'] ?? '');
        $kelasInput   = bersihkanTeks($post['kelas_id'] ?? ($post['tingkat'] ?? ''));
        $statusAktif  = isset($post['status_aktif']) && (string) $post['status_aktif'] !== '0' ? 1 : 0;

        if (!wajibDiisi($namaGuru)) {
            throw new InvalidArgumentException('Nama guru wajib diisi.');
        }

        $payload = [
            $kolNama => $namaGuru,
        ];

        if ($kolIdGuru !== null) {
            $payload[$kolIdGuru] = $idGuru !== '' ? $idGuru : null;
        }
        if ($kolJk !== null && in_array($jk, ['L', 'P'], true)) {
            $payload[$kolJk] = $jk;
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
        if ($kolMapel !== null) {
            $payload[$kolMapel] = $mapelInput !== '' ? $mapelInput : null;
        }
        if ($kolMapelId !== null) {
            $payload[$kolMapelId] = ($mapelInput !== '' && ctype_digit($mapelInput)) ? (int) $mapelInput : null;
        }
        if ($kolKelasId !== null) {
            $payload[$kolKelasId] = $selesaikanKelasId($pdo, $kolomKelas, $kelasInput);
        }
        if ($kolTingkat !== null) {
            $payload[$kolTingkat] = $kelasInput !== '' ? $kelasInput : null;
        }
        if ($kolStatus !== null) {
            $payload[$kolStatus] = $statusAktif;
        }

        return [
            'id_guru' => $idGuru,
            'nama'    => $namaGuru,
            'payload' => $payload,
        ];
    };

    if ($aksi === 'tambah') {
        $hasil  = $susunPayload($_POST);
        $idGuru = $hasil['id_guru'];
        $nama   = $hasil['nama'];
        $data   = $hasil['payload'];

        if ($kolIdGuru !== null && $idGuru !== '') {
            $stmtCek = $pdo->prepare("SELECT `id` FROM `guru` WHERE `{$kolIdGuru}` = :id_guru LIMIT 1");
            $stmtCek->execute(['id_guru' => $idGuru]);
            if ($stmtCek->fetchColumn()) {
                throw new InvalidArgumentException("ID Guru \"{$idGuru}\" sudah terdaftar pada data guru lain.");
            }
        }

        if ($kolUserId !== null) {
            $data[$kolUserId] = $siapkanUserIdGuru($pdo, $nama, $idGuru, $userId);
        }

        $cols = array_keys($data);
        $phs  = array_map(static fn(string $c): string => ':' . $c, $cols);
        $sql  = sprintf(
            'INSERT INTO `guru` (%s) VALUES (%s)',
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
                'TAMBAH_GURU',
                'Menambahkan data guru baru: ' . $nama . ($idGuru !== '' ? ' (ID Guru: ' . $idGuru . ')' : ''),
                'guru_id:' . $idBaru
            );
        }

        setFlashPesan('success', 'Data guru berhasil ditambahkan.');
    } elseif ($aksi === 'edit') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('ID data guru tidak valid untuk diperbarui.');
        }

        $hasil  = $susunPayload($_POST);
        $idGuru = $hasil['id_guru'];
        $nama   = $hasil['nama'];
        $data   = $hasil['payload'];

        if ($kolIdGuru !== null && $idGuru !== '') {
            $stmtCek = $pdo->prepare("SELECT `id` FROM `guru` WHERE `{$kolIdGuru}` = :id_guru AND `id` != :id LIMIT 1");
            $stmtCek->execute(['id_guru' => $idGuru, 'id' => $id]);
            if ($stmtCek->fetchColumn()) {
                throw new InvalidArgumentException("ID Guru \"{$idGuru}\" sudah digunakan oleh guru lain.");
            }
        }

        $setParts = [];
        $params   = ['id' => $id];
        foreach ($data as $col => $val) {
            $setParts[]     = "`{$col}` = :{$col}";
            $params[$col] = $val;
        }

        $stmtUpd = $pdo->prepare('UPDATE `guru` SET ' . implode(', ', $setParts) . ' WHERE `id` = :id');
        $stmtUpd->execute($params);

        if ($logModel !== null) {
            $logModel->catat(
                $userId,
                $namaPengguna,
                $roleAktif,
                'EDIT_GURU',
                'Memperbarui data guru: ' . $nama . ($idGuru !== '' ? ' (ID Guru: ' . $idGuru . ')' : ''),
                'guru_id:' . $id
            );
        }

        setFlashPesan('success', 'Data guru berhasil diperbarui.');
    } elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('ID data guru tidak valid untuk dihapus.');
        }

        $stmtLama = $pdo->prepare("SELECT `{$kolNama}` FROM `guru` WHERE `id` = :id LIMIT 1");
        $stmtLama->execute(['id' => $id]);
        $namaLama = (string) ($stmtLama->fetchColumn() ?: ('ID #' . $id));

        $stmtDel = $pdo->prepare('DELETE FROM `guru` WHERE `id` = :id');
        $stmtDel->execute(['id' => $id]);

        if ($logModel !== null) {
            $logModel->catat(
                $userId,
                $namaPengguna,
                $roleAktif,
                'HAPUS_GURU',
                'Menghapus data guru: ' . $namaLama,
                'guru_id:' . $id
            );
        }

        setFlashPesan('success', 'Data guru berhasil dihapus.');
    } else {
        throw new InvalidArgumentException('Aksi pengelolaan guru tidak dikenali.');
    }
} catch (Throwable $e) {
    setFlashPesan('danger', 'Gagal memproses data guru: ' . $e->getMessage());
}

$alihkanKe($redirectGuru);