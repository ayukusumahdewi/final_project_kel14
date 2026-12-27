<?php

declare(strict_types=1);

$backendDir = dirname(__DIR__, 4) . '/backend';

foreach ([
    $backendDir . '/bantuan/token_keamanan.php',
    $backendDir . '/bantuan/functions.php',
] as $fileBantuan) {
    if (is_file($fileBantuan)) {
        require_once $fileBantuan;
    }
}

if (!isset($pdo) || !($pdo instanceof PDO)) {
    $fileDb = $backendDir . '/konfigurasi/Database.php';
    if (is_file($fileDb)) {
        require_once $fileDb;
        if (class_exists('Database')) {
            try {
                $dbInstance = new Database();
                if (method_exists($dbInstance, 'getKoneksi')) {
                    $pdo = $dbInstance->getKoneksi();
                }
            } catch (Throwable) {
                // Ditangani pada pemeriksaan koneksi di bawah
            }
        }
    }
}

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if ($roleCek !== 'admin') {
    echo '<div class="alert alert-danger rounded-3">Akses ditolak. Halaman ini khusus Admin.</div>';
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

$formatPesanErrorGuru = static function (Throwable $e, string $aksiDefault = 'memproses data guru'): string {
    $pesanAsli = $e->getMessage();
    $errCode   = ($e instanceof PDOException) ? (string) ($e->errorInfo[1] ?? '') : '';
    $sqlState  = (string) $e->getCode();

    if ($errCode === '1364' || ($sqlState === 'HY000' && stripos($pesanAsli, "Field 'nip'") !== false)) {
        return 'ID Guru (NIP) wajib diisi sebelum menyimpan data guru.';
    }
    if ($errCode === '1062' || $sqlState === '23000') {
        return 'ID Guru (NIP) sudah terdaftar. Gunakan ID Guru yang berbeda.';
    }

    return 'Gagal ' . $aksiDefault . ': ' . $pesanAsli;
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

$pilihKolom = static function (array $kolom, array $kandidat): ?string {
    foreach ($kandidat as $k) {
        if (in_array($k, $kolom, true)) {
            return $k;
        }
    }
    return null;
};

$tingkatInput = isset($_GET['tingkat']) && is_string($_GET['tingkat']) ? trim($_GET['tingkat']) : '1';
$kelasIdPilih = isset($_GET['kelas_id']) && is_string($_GET['kelas_id']) ? trim($_GET['kelas_id']) : '';
$kataKunci    = isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '';

if (!in_array($tingkatInput, ['1', '2', '3', '4', '5', '6', 'semua', 'tanpa_kelas'], true)) {
    $tingkatInput = '1';
}

$queryBalik = ['halaman' => 'guru_kelas', 'tingkat' => $tingkatInput];
if ($kelasIdPilih !== '') {
    $queryBalik['kelas_id'] = $kelasIdPilih;
}
if ($kataKunci !== '') {
    $queryBalik['cari'] = $kataKunci;
}
$urlKembaliGuru = 'index.php?' . http_build_query($queryBalik);

$pesanAksi = null;
$tipePesan = 'info';

$kolGuru   = $adaTabel($pdo, 'guru') ? $ambilKolom($pdo, 'guru') : [];
$kolPkGuru = $pilihKolom($kolGuru, ['id', 'id_guru']);
$kolIdGuru = $pilihKolom($kolGuru, ['nip', 'id_guru', 'nip_guru', 'kode_guru']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && in_array((string) ($_POST['aksi'] ?? ''), ['tambah_guru', 'edit_guru', 'hapus_guru'], true)) {
    $tokenValid = true;
    if (function_exists('validasiTokenKeamanan')) {
        $tokenPost  = isset($_POST['token_keamanan_form']) && is_string($_POST['token_keamanan_form'])
            ? $_POST['token_keamanan_form']
            : null;
        $tokenValid = (bool) validasiTokenKeamanan($tokenPost);
    }

    if (!$tokenValid) {
        $pesanAksi = 'Token keamanan tidak valid. Silakan muat ulang halaman dan coba lagi.';
        $tipePesan = 'danger';
    } elseif ($kolGuru === []) {
        $pesanAksi = 'Tabel guru belum tersedia di database.';
        $tipePesan = 'danger';
    } elseif ($kolPkGuru === null) {
        $pesanAksi = 'Kolom primary key pada tabel guru tidak ditemukan.';
        $tipePesan = 'danger';
    } else {
        $aksiPost = (string) ($_POST['aksi'] ?? '');
        $idTarget = trim((string) ($_POST['id'] ?? ''));

        if ($aksiPost === 'tambah_guru') {
            $idGuruBaru   = trim((string) ($_POST['id_guru'] ?? ''));
            $namaGuruBaru = trim((string) ($_POST['nama_guru'] ?? ''));
            $mapelBaru    = trim((string) ($_POST['mata_pelajaran'] ?? ''));
            $jkBaru       = strtoupper(trim((string) ($_POST['jenis_kelamin'] ?? '')));
            $noHpBaru     = trim((string) ($_POST['no_hp'] ?? ''));
            $alamatBaru   = trim((string) ($_POST['alamat'] ?? ''));
            $kelasBaru    = trim((string) ($_POST['kelas_id'] ?? ''));

            if ($idGuruBaru === '' || $namaGuruBaru === '' || !in_array($jkBaru, ['L', 'P'], true)) {
                $pesanAksi = 'ID Guru (NIP), nama guru, dan jenis kelamin (L/P) wajib diisi.';
                $tipePesan = 'danger';
            } else {
                try {
                    $insertCols = [];
                    $insertVals = [];
                    $paramsIns  = [];

                    if ($kolIdGuru !== null) {
                        $insertCols[]          = "`{$kolIdGuru}`";
                        $insertVals[]          = ':nip_val';
                        $paramsIns[':nip_val'] = $idGuruBaru;
                    }

                    if (in_array('nama_guru', $kolGuru, true)) {
                        $insertCols[]            = '`nama_guru`';
                        $insertVals[]            = ':nama_guru';
                        $paramsIns[':nama_guru'] = $namaGuruBaru;
                    }

                    if (in_array('jenis_kelamin', $kolGuru, true)) {
                        $insertCols[]                = '`jenis_kelamin`';
                        $insertVals[]                = ':jenis_kelamin';
                        $paramsIns[':jenis_kelamin'] = $jkBaru;
                    }

                    if (in_array('mata_pelajaran', $kolGuru, true)) {
                        $insertCols[]                   = '`mata_pelajaran`';
                        $insertVals[]                   = ':mata_pelajaran';
                        $paramsIns[':mata_pelajaran'] = $mapelBaru !== '' ? $mapelBaru : null;
                    }

                    if (in_array('no_hp', $kolGuru, true)) {
                        $insertCols[]        = '`no_hp`';
                        $insertVals[]        = ':no_hp';
                        $paramsIns[':no_hp'] = $noHpBaru !== '' ? $noHpBaru : null;
                    }

                    if (in_array('alamat', $kolGuru, true)) {
                        $insertCols[]         = '`alamat`';
                        $insertVals[]         = ':alamat';
                        $paramsIns[':alamat'] = $alamatBaru !== '' ? $alamatBaru : null;
                    }

                    if (in_array('kelas_id', $kolGuru, true)) {
                        $insertCols[]           = '`kelas_id`';
                        $insertVals[]           = ':kelas_id';
                        $paramsIns[':kelas_id'] = ($kelasBaru !== '' && ctype_digit($kelasBaru) && (int) $kelasBaru > 0) ? (int) $kelasBaru : null;
                    }

                    if (in_array('status_aktif', $kolGuru, true)) {
                        $insertCols[]                = '`status_aktif`';
                        $insertVals[]                = ':status_aktif';
                        $paramsIns[':status_aktif'] = 1;
                    }

                    if ($insertCols === []) {
                        throw new RuntimeException('Struktur kolom tabel guru tidak dikenali.');
                    }

                    $sqlIns  = 'INSERT INTO `guru` (' . implode(', ', $insertCols) . ') VALUES (' . implode(', ', $insertVals) . ')';
                    $stmtIns = $pdo->prepare($sqlIns);
                    $stmtIns->execute($paramsIns);

                    $pesanAksi = 'Data guru berhasil ditambahkan.';
                    $tipePesan = 'success';
                } catch (Throwable $e) {
                    $pesanAksi = $formatPesanErrorGuru($e, 'menambah data guru');
                    $tipePesan = 'danger';
                }
            }
        } elseif ($idTarget === '') {
            $pesanAksi = 'ID data guru tidak valid.';
            $tipePesan = 'danger';
        } elseif ($aksiPost === 'hapus_guru') {
            try {
                $pdo->beginTransaction();

                if ($adaTabel($pdo, 'wali_kelas')) {
                    $kolWk     = $ambilKolom($pdo, 'wali_kelas');
                    $kolGuruWk = $pilihKolom($kolWk, ['guru_id', 'id_guru']);
                    if ($kolGuruWk !== null) {
                        $stmtInfoWk = $pdo->query("SHOW COLUMNS FROM `wali_kelas` LIKE " . $pdo->quote($kolGuruWk));
                        $infoWk     = $stmtInfoWk ? $stmtInfoWk->fetch(PDO::FETCH_ASSOC) : null;
                        if (is_array($infoWk) && strtoupper((string) ($infoWk['Null'] ?? '')) === 'YES') {
                            $stmtLepasWk = $pdo->prepare("UPDATE `wali_kelas` SET `{$kolGuruWk}` = NULL WHERE `{$kolGuruWk}` = :id");
                            $stmtLepasWk->execute([':id' => $idTarget]);
                        }
                    }
                }

                if ($adaTabel($pdo, 'nilai')) {
                    $kolNilai   = $ambilKolom($pdo, 'nilai');
                    $kolGuruNil = $pilihKolom($kolNilai, ['guru_id', 'id_guru']);
                    if ($kolGuruNil !== null) {
                        $stmtDelNilai = $pdo->prepare("DELETE FROM `nilai` WHERE `{$kolGuruNil}` = :id");
                        $stmtDelNilai->execute([':id' => $idTarget]);
                    }
                }

                $stmtDel = $pdo->prepare("DELETE FROM `guru` WHERE `{$kolPkGuru}` = :id");
                $stmtDel->execute([':id' => $idTarget]);

                $pdo->commit();
                $pesanAksi = 'Data guru beserta data nilai terkait berhasil dihapus.';
                $tipePesan = 'success';
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $pesanAksi = $formatPesanErrorGuru($e, 'menghapus data guru');
                $tipePesan = 'danger';
            }
        } elseif ($aksiPost === 'edit_guru') {
            $idGuruEdit   = trim((string) ($_POST['id_guru'] ?? ''));
            $namaGuruEdit = trim((string) ($_POST['nama_guru'] ?? ''));
            $mapelEdit    = trim((string) ($_POST['mata_pelajaran'] ?? ''));
            $jkEdit       = strtoupper(trim((string) ($_POST['jenis_kelamin'] ?? '')));
            $noHpEdit     = trim((string) ($_POST['no_hp'] ?? ''));
            $alamatEdit   = trim((string) ($_POST['alamat'] ?? ''));
            $kelasEdit    = trim((string) ($_POST['kelas_id'] ?? ''));

            if ($idGuruEdit === '' || $namaGuruEdit === '' || !in_array($jkEdit, ['L', 'P'], true)) {
                $pesanAksi = 'ID Guru (NIP), nama guru, dan jenis kelamin (L/P) wajib diisi.';
                $tipePesan = 'danger';
            } else {
                try {
                    $setParts = [];
                    $params   = [':id' => $idTarget];

                    if ($kolIdGuru !== null) {
                        $setParts[]          = "`{$kolIdGuru}` = :nip_val";
                        $params[':nip_val'] = $idGuruEdit;
                    }

                    if (in_array('nama_guru', $kolGuru, true)) {
                        $setParts[]            = '`nama_guru` = :nama_guru';
                        $params[':nama_guru'] = $namaGuruEdit;
                    }

                    if (in_array('jenis_kelamin', $kolGuru, true)) {
                        $setParts[]                  = '`jenis_kelamin` = :jenis_kelamin';
                        $params[':jenis_kelamin'] = $jkEdit;
                    }

                    if (in_array('mata_pelajaran', $kolGuru, true)) {
                        $setParts[]                    = '`mata_pelajaran` = :mata_pelajaran';
                        $params[':mata_pelajaran'] = $mapelEdit !== '' ? $mapelEdit : null;
                    }

                    if (in_array('no_hp', $kolGuru, true)) {
                        $setParts[]         = '`no_hp` = :no_hp';
                        $params[':no_hp'] = $noHpEdit !== '' ? $noHpEdit : null;
                    }

                    if (in_array('alamat', $kolGuru, true)) {
                        $setParts[]          = '`alamat` = :alamat';
                        $params[':alamat'] = $alamatEdit !== '' ? $alamatEdit : null;
                    }

                    if (in_array('kelas_id', $kolGuru, true)) {
                        $setParts[]            = '`kelas_id` = :kelas_id';
                        $params[':kelas_id'] = ($kelasEdit !== '' && ctype_digit($kelasEdit) && (int) $kelasEdit > 0) ? (int) $kelasEdit : null;
                    }

                    if ($setParts === []) {
                        throw new RuntimeException('Struktur kolom tabel guru tidak dikenali.');
                    }

                    $sqlUpd  = 'UPDATE `guru` SET ' . implode(', ', $setParts) . " WHERE `{$kolPkGuru}` = :id";
                    $stmtUpd = $pdo->prepare($sqlUpd);
                    $stmtUpd->execute($params);

                    $pesanAksi = 'Data guru berhasil diperbarui.';
                    $tipePesan = 'success';
                } catch (Throwable $e) {
                    $pesanAksi = $formatPesanErrorGuru($e, 'memperbarui data guru');
                    $tipePesan = 'danger';
                }
            }
        }
    }
}

$mapelById   = [];
$daftarMapel = [];
$daftarKelas = [];
$daftarGuru  = [];
$pesanError  = null;

try {
    if ($adaTabel($pdo, 'mata_pelajaran')) {
        $kolMp     = $ambilKolom($pdo, 'mata_pelajaran');
        $kolPkMp   = $pilihKolom($kolMp, ['id_mapel', 'id']);
        $kolKodeMp = $pilihKolom($kolMp, ['kode_mapel', 'kode_mata_pelajaran', 'kode']);
        $kolNamaMp = $pilihKolom($kolMp, ['nama_mapel', 'nama_mata_pelajaran', 'nama', 'mapel']);

        if ($kolNamaMp !== null) {
            $selectCols   = ["`{$kolNamaMp}` AS `nama_mapel`"];
            $selectCols[] = $kolPkMp !== null ? "`{$kolPkMp}` AS `id_mapel`" : "'' AS `id_mapel`";
            $selectCols[] = $kolKodeMp !== null ? "`{$kolKodeMp}` AS `kode_mapel`" : "'' AS `kode_mapel`";

            $orderMp = $kolKodeMp !== null ? "ORDER BY `{$kolKodeMp}` ASC, `{$kolNamaMp}` ASC" : "ORDER BY `{$kolNamaMp}` ASC";
            $stmtMp  = $pdo->query('SELECT ' . implode(', ', $selectCols) . " FROM `mata_pelajaran` {$orderMp}");
            if ($stmtMp) {
                foreach ($stmtMp->fetchAll(PDO::FETCH_ASSOC) as $rm) {
                    $idMp = trim((string) ($rm['id_mapel'] ?? ''));
                    $kdMp = trim((string) ($rm['kode_mapel'] ?? ''));
                    $nmMp = trim((string) ($rm['nama_mapel'] ?? ''));
                    if ($nmMp !== '') {
                        if ($idMp !== '') {
                            $mapelById[$idMp] = $nmMp;
                        }
                        if ($kdMp !== '') {
                            $mapelById[$kdMp] = $nmMp;
                        }
                        $daftarMapel[] = [
                            'id'         => $idMp,
                            'kode_mapel' => $kdMp,
                            'nama_mapel' => $nmMp,
                        ];
                    }
                }
            }
        }
    }

    if ($adaTabel($pdo, 'kelas')) {
        $kolomKelas = $ambilKolom($pdo, 'kelas');
        $kolPkKelas = $pilihKolom($kolomKelas, ['id_kelas', 'id']);
        $kolNamaKls = $pilihKolom($kolomKelas, ['nama_kelas', 'nama', 'kelas']) ?? 'nama_kelas';
        $hasTingkat = in_array('tingkat', $kolomKelas, true);

        if ($kolPkKelas !== null) {
            $sqlKls = $hasTingkat
                ? "SELECT `{$kolPkKelas}` AS `id`, `{$kolNamaKls}` AS nama_kelas, `tingkat` FROM `kelas` ORDER BY `{$kolNamaKls}` ASC"
                : "SELECT `{$kolPkKelas}` AS `id`, `{$kolNamaKls}` AS nama_kelas FROM `kelas` ORDER BY `{$kolNamaKls}` ASC";
            $stmtKls = $pdo->query($sqlKls);
            if ($stmtKls) {
                $daftarKelas = $stmtKls->fetchAll(PDO::FETCH_ASSOC) ?: [];
            }
        }
    }

    usort($daftarKelas, static fn(array $a, array $b): int => strnatcasecmp(
        (string) ($a['nama_kelas'] ?? ''),
        (string) ($b['nama_kelas'] ?? '')
    ));

    $petaKelas = [];
    foreach ($daftarKelas as &$klsItem) {
        $kid = (string) ($klsItem['id'] ?? '');
        $knm = trim((string) ($klsItem['nama_kelas'] ?? ''));
        $tgk = trim((string) ($klsItem['tingkat'] ?? ''));

        if ($tgk === '' && preg_match('/^([1-6])\s*([A-Za-z0-9]+)?$/', $knm, $m)) {
            $tgk = $m[1];
        }
        $rombel = '';
        if (preg_match('/^[1-6]\s*([A-Za-z0-9]+)$/', $knm, $mR)) {
            $rombel = strtoupper($mR[1]);
        } elseif ($tgk !== '' && preg_match('/^' . preg_quote($tgk, '/') . '\s*([A-Za-z0-9]+)$/i', $knm, $mR2)) {
            $rombel = strtoupper($mR2[1]);
        }

        $klsItem['tingkat_parsed'] = $tgk;
        $klsItem['rombel_parsed']  = $rombel;
        $petaKelas[$kid] = $knm !== '' ? $knm : '-';
    }
    unset($klsItem);

    if ($kolGuru !== []) {
        $hasUsers  = $adaTabel($pdo, 'users');
        $kolUsers  = $hasUsers ? $ambilKolom($pdo, 'users') : [];
        $kolPkUser = $pilihKolom($kolUsers, ['id', 'id_user']);

        $selectParts   = ["g.`{$kolPkGuru}` AS `pk_guru`"];
        $selectParts[] = in_array('user_id', $kolGuru, true) ? 'g.`user_id`' : 'NULL AS `user_id`';
        $selectParts[] = $kolIdGuru !== null ? "g.`{$kolIdGuru}` AS `kode_tampil_guru`" : "'' AS `kode_tampil_guru`";

        if ($hasUsers && $kolPkUser !== null && in_array('username', $kolUsers, true) && in_array('user_id', $kolGuru, true)) {
            $selectParts[] = 'u.`username`';
        } else {
            $selectParts[] = "'' AS `username`";
        }

        $selectParts[] = in_array('nama_guru', $kolGuru, true) ? 'g.`nama_guru`' : "'' AS `nama_guru`";
        $selectParts[] = in_array('mata_pelajaran', $kolGuru, true) ? 'g.`mata_pelajaran`' : "'' AS `mata_pelajaran`";
        $selectParts[] = in_array('jenis_kelamin', $kolGuru, true) ? 'g.`jenis_kelamin`' : "'' AS `jenis_kelamin`";
        $selectParts[] = in_array('no_hp', $kolGuru, true) ? 'g.`no_hp`' : "'' AS `no_hp`";
        $selectParts[] = in_array('alamat', $kolGuru, true) ? 'g.`alamat`' : "'' AS `alamat`";
        $selectParts[] = in_array('kelas_id', $kolGuru, true) ? 'g.`kelas_id`' : "'' AS `kelas_id`";

        $sql = 'SELECT ' . implode(', ', $selectParts) . ' FROM `guru` g';
        if ($hasUsers && $kolPkUser !== null && in_array('user_id', $kolGuru, true)) {
            $sql .= " LEFT JOIN `users` u ON u.`{$kolPkUser}` = g.`user_id`";
        }
        $sql .= " ORDER BY g.`{$kolPkGuru}` ASC";

        $stmt    = $pdo->query($sql);
        $rawGuru = $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];

        foreach ($rawGuru as $row) {
            $pkVal     = trim((string) ($row['pk_guru'] ?? ''));
            $identitas = trim((string) ($row['kode_tampil_guru'] ?? ''));
            if ($identitas === '') {
                $identitas = trim((string) ($row['username'] ?? ''));
            }
            if ($identitas === '') {
                $identitas = $pkVal !== '' ? $pkVal : '-';
            }

            $namaGuru = trim((string) ($row['nama_guru'] ?? ''));
            if ($namaGuru === '') {
                $namaGuru = '-';
            }

            $mapelTampil = trim((string) ($row['mata_pelajaran'] ?? ''));
            if ($mapelTampil !== '' && isset($mapelById[$mapelTampil]) && $mapelById[$mapelTampil] !== '') {
                $mapelTampil = $mapelById[$mapelTampil];
            }
            if ($mapelTampil === '') {
                $mapelTampil = '-';
            }

            $kId      = (string) ($row['kelas_id'] ?? '');
            $klsLabel = $kId !== '' && $kId !== '0'
                ? ($petaKelas[$kId] ?? ('Kelas #' . $kId))
                : 'Belum Ada Kelas';

            $daftarGuru[] = [
                'id'             => $pkVal,
                'id_guru'        => $identitas,
                'nama_guru'      => $namaGuru,
                'mata_pelajaran' => $mapelTampil,
                'jenis_kelamin'  => trim((string) ($row['jenis_kelamin'] ?? '')),
                'no_hp'          => trim((string) ($row['no_hp'] ?? '')),
                'alamat'         => trim((string) ($row['alamat'] ?? '')),
                'kelas_id'       => $kId,
                'nama_kelas'     => $klsLabel,
            ];
        }
    } else {
        $pesanError = 'Tabel guru belum ditemukan di database.';
    }
} catch (Throwable $e) {
    $pesanError = $e->getMessage();
}

$rombelKelasIni = [];
$idKelasTingkat = [];
if (preg_match('/^[1-6]$/', $tingkatInput)) {
    foreach ($daftarKelas as $kls) {
        if ((string) ($kls['tingkat_parsed'] ?? '') === $tingkatInput) {
            $rombelKelasIni[] = $kls;
            $idKelasTingkat[] = (string) ($kls['id'] ?? '');
        }
    }
}

$guruTersaring = array_values(array_filter(
    $daftarGuru,
    static function (array $g) use ($tingkatInput, $kelasIdPilih, $idKelasTingkat, $kataKunci): bool {
        if ($kelasIdPilih !== '') {
            if ($g['kelas_id'] !== $kelasIdPilih) {
                return false;
            }
        } elseif ($tingkatInput === 'tanpa_kelas') {
            if ($g['kelas_id'] !== '' && $g['kelas_id'] !== '0') {
                return false;
            }
        } elseif (preg_match('/^[1-6]$/', $tingkatInput)) {
            if (!in_array($g['kelas_id'], $idKelasTingkat, true)) {
                return false;
            }
        }

        if ($kataKunci !== '') {
            $haystack = strtolower($g['id_guru'] . ' ' . $g['nama_guru'] . ' ' . $g['mata_pelajaran'] . ' ' . $g['nama_kelas']);
            if (!str_contains($haystack, strtolower($kataKunci))) {
                return false;
            }
        }

        return true;
    }
));

$judulHalaman = match ($tingkatInput) {
    'tanpa_kelas' => 'Data Guru - Belum Ada Kelas',
    'semua'       => 'Data Guru - Semua Kelas',
    default       => 'Data Guru Kelas ' . $tingkatInput,
};

$tokenForm = function_exists('inputTokenKeamanan') ? inputTokenKeamanan() : '';
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2 ak-reveal">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1"><?= $escape($judulHalaman); ?></h1>
    <p class="text-muted small mb-0">Kelola guru per rombel (A, B, C) serta edit atau hapus data guru.</p>
  </div>
  <a href="index.php?halaman=guru" class="btn btn-outline-tosca btn-sm">
    <i class="bi bi-arrow-left me-1"></i> Kembali ke Pilih Kelas
  </a>
</div>

<?php if ($pesanAksi !== null && $pesanAksi !== ''): ?>
  <div class="alert alert-<?= $escape($tipePesan); ?> rounded-3 mb-4 ak-reveal" role="alert">
    <?= $escape($pesanAksi); ?>
  </div>
<?php endif; ?>

<?php if ($pesanError !== null): ?>
  <div class="alert alert-warning rounded-3 ak-reveal" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    Kendala memuat data: <?= $escape($pesanError); ?>
  </div>
<?php endif; ?>

<div class="card akademika-card mb-4 ak-reveal">
  <div class="card-body p-3 p-md-4">
    <div class="d-flex flex-wrap gap-1 mb-3">
      <?php foreach (['1', '2', '3', '4', '5', '6'] as $tgk): ?>
        <a href="index.php?halaman=guru_kelas&amp;tingkat=<?= $tgk; ?>"
           class="btn btn-sm <?= $tingkatInput === $tgk ? 'btn-tosca fw-semibold' : 'btn-light border'; ?>">
          Kelas <?= $tgk; ?>
        </a>
      <?php endforeach; ?>
    </div>

    <?php if ($rombelKelasIni !== []): ?>
      <div class="pt-2 border-top d-flex flex-wrap align-items-center gap-1">
        <span class="small fw-semibold text-tosca-dark me-1">Rombel Kelas <?= $escape($tingkatInput); ?>:</span>
        <a href="index.php?halaman=guru_kelas&amp;tingkat=<?= $escape($tingkatInput); ?>"
           class="btn btn-sm <?= $kelasIdPilih === '' ? 'btn-tosca fw-semibold' : 'btn-outline-secondary'; ?>">
          Semua Rombel
        </a>
        <?php foreach ($rombelKelasIni as $rk): ?>
          <?php
          $rkid   = (string) ($rk['id'] ?? '');
          $rnama  = (string) ($rk['nama_kelas'] ?? '');
          $rlabel = (string) ($rk['rombel_parsed'] ?? '');
          $teks   = $rlabel !== '' ? 'Kelas ' . $rlabel . ' (' . $rnama . ')' : $rnama;
          ?>
          <a href="index.php?halaman=guru_kelas&amp;tingkat=<?= $escape($tingkatInput); ?>&amp;kelas_id=<?= $escape($rkid); ?>"
             class="btn btn-sm <?= $kelasIdPilih === $rkid ? 'btn-tosca fw-semibold' : 'btn-light border'; ?>">
            <?= $escape($teks); ?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form action="index.php" method="GET" class="row g-2 mt-3 pt-2 border-top align-items-end">
      <input type="hidden" name="halaman" value="guru_kelas">
      <input type="hidden" name="tingkat" value="<?= $escape($tingkatInput); ?>">
      <?php if ($kelasIdPilih !== ''): ?>
        <input type="hidden" name="kelas_id" value="<?= $escape($kelasIdPilih); ?>">
      <?php endif; ?>
      <div class="col-12 col-md-9">
        <input type="text" name="cari" class="form-control form-control-sm" value="<?= $escape($kataKunci); ?>" placeholder="Cari ID Guru, nama guru, atau mata pelajaran...">
      </div>
      <div class="col-12 col-md-3 d-flex gap-1">
        <button type="submit" class="btn btn-sm btn-tosca w-100"><i class="bi bi-search me-1"></i> Cari</button>
        <a href="index.php?halaman=guru_kelas&amp;tingkat=<?= $escape($tingkatInput); ?>" class="btn btn-sm btn-light border">Reset</a>
      </div>
    </form>
  </div>
</div>

<section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden ak-reveal">
  <div class="card-header bg-tosca-gradient text-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
    <h2 class="h6 fw-bold mb-0">
      <i class="bi bi-person-badge me-2"></i>Data Guru Terdaftar
    </h2>
    <span class="badge rounded-pill bg-light text-tosca-dark px-3 py-2 fw-semibold">
      <?= count($guruTersaring); ?> Guru
    </span>
  </div>

  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th class="ps-4" style="width: 60px;">No</th>
            <th>ID Guru</th>
            <th>Nama Guru</th>
            <th>Mata Pelajaran</th>
            <th>Kelas</th>
            <th>Jenis Kelamin</th>
            <th>No. HP</th>
            <th>Alamat</th>
            <th class="pe-4" style="width: 170px;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($guruTersaring === []): ?>
            <tr>
              <td colspan="9" class="text-center text-muted py-4">Belum ada data guru pada pilihan ini.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($guruTersaring as $i => $g): ?>
              <tr>
                <td class="ps-4"><?= $i + 1; ?></td>
                <td class="fw-bold"><?= $escape((string) $g['id_guru']); ?></td>
                <td class="fw-semibold text-tosca-dark"><?= $escape((string) $g['nama_guru']); ?></td>
                <td><?= $escape((string) $g['mata_pelajaran']); ?></td>
                <td><?= $escape((string) $g['nama_kelas']); ?></td>
                <td><?= $escape($g['jenis_kelamin'] !== '' ? (string) $g['jenis_kelamin'] : '-'); ?></td>
                <td><?= $escape($g['no_hp'] !== '' ? (string) $g['no_hp'] : '-'); ?></td>
                <td><?= $escape($g['alamat'] !== '' ? (string) $g['alamat'] : '-'); ?></td>
                <td class="pe-4">
                  <div class="d-flex gap-1">
                    <button
                      type="button"
                      class="btn btn-sm btn-outline-tosca"
                      data-bs-toggle="modal"
                      data-bs-target="#modalEditGuru"
                      data-id="<?= $escape((string) $g['id']); ?>"
                      data-id-guru="<?= $escape((string) ($g['id_guru'] !== '-' ? $g['id_guru'] : '')); ?>"
                      data-nama="<?= $escape((string) ($g['nama_guru'] !== '-' ? $g['nama_guru'] : '')); ?>"
                      data-mapel="<?= $escape((string) ($g['mata_pelajaran'] !== '-' ? $g['mata_pelajaran'] : '')); ?>"
                      data-kelas="<?= $escape((string) $g['kelas_id']); ?>"
                      data-jk="<?= $escape((string) $g['jenis_kelamin']); ?>"
                      data-hp="<?= $escape((string) $g['no_hp']); ?>"
                      data-alamat="<?= $escape((string) $g['alamat']); ?>"
                    >
                      <i class="bi bi-pencil-square me-1"></i>Edit
                    </button>

                    <form action="<?= $escape($urlKembaliGuru); ?>" method="POST" onsubmit="return confirm('Hapus data guru ini?');">
                      <?= $tokenForm; ?>
                      <input type="hidden" name="aksi" value="hapus_guru">
                      <input type="hidden" name="id" value="<?= $escape((string) $g['id']); ?>">
                      <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                        <i class="bi bi-trash"></i>
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

<div class="modal fade" id="modalEditGuru" tabindex="-1" aria-labelledby="modalEditGuruLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-tosca-gradient text-white">
        <h5 class="modal-title fw-bold" id="modalEditGuruLabel">
          <i class="bi bi-pencil-square me-2"></i>Edit Data Guru
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>

      <form action="<?= $escape($urlKembaliGuru); ?>" method="POST">
        <div class="modal-body row g-3 p-4">
          <?= $tokenForm; ?>
          <input type="hidden" name="aksi" value="edit_guru">
          <input type="hidden" name="id" id="editIdDataGuru">

          <div class="col-12 col-md-4">
            <label for="editIdGuruInput" class="form-label small fw-semibold">ID Guru <span class="text-danger">*</span></label>
            <input type="text" id="editIdGuruInput" name="id_guru" class="form-control" placeholder="Contoh: G001" required>
          </div>

          <div class="col-12 col-md-5">
            <label for="editNamaGuru" class="form-label small fw-semibold">Nama Guru <span class="text-danger">*</span></label>
            <input type="text" id="editNamaGuru" name="nama_guru" class="form-control" required>
          </div>

          <div class="col-12 col-md-3">
            <label for="editJkGuru" class="form-label small fw-semibold">Jenis Kelamin <span class="text-danger">*</span></label>
            <select id="editJkGuru" name="jenis_kelamin" class="form-select" required>
              <option value="L">L</option>
              <option value="P">P</option>
            </select>
          </div>

          <div class="col-12 col-md-6">
            <label for="editMapelGuru" class="form-label small fw-semibold">Mata Pelajaran</label>
            <select id="editMapelGuru" name="mata_pelajaran" class="form-select">
              <option value="">-- Pilih Mata Pelajaran --</option>
              <?php foreach ($daftarMapel as $mp): ?>
                <?php
                $namaMpOpt = trim((string) ($mp['nama_mapel'] ?? ''));
                $kodeMpOpt = trim((string) ($mp['kode_mapel'] ?? ''));
                $idMpOpt   = trim((string) ($mp['id'] ?? ''));
                if ($namaMpOpt === '') {
                    continue;
                }
                $labelMpOpt = $kodeMpOpt !== '' ? "{$kodeMpOpt} - {$namaMpOpt}" : $namaMpOpt;
                ?>
                <option
                  value="<?= $escape($namaMpOpt); ?>"
                  data-id="<?= $escape($idMpOpt); ?>"
                  data-kode="<?= $escape($kodeMpOpt); ?>"
                >
                  <?= $escape($labelMpOpt); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-12 col-md-6">
            <label for="editKelasGuru" class="form-label small fw-semibold">Kelas / Rombel</label>
            <select id="editKelasGuru" name="kelas_id" class="form-select">
              <option value="">-- Belum Ditentukan --</option>
              <?php foreach ($daftarKelas as $kls): ?>
                <option value="<?= $escape((string) ($kls['id'] ?? '')); ?>">
                  <?= $escape((string) ($kls['nama_kelas'] ?? '')); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-12 col-md-6">
            <label for="editNoHpGuru" class="form-label small fw-semibold">No. HP</label>
            <input type="text" id="editNoHpGuru" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx">
          </div>

          <div class="col-12 col-md-6">
            <label for="editAlamatGuru" class="form-label small fw-semibold">Alamat</label>
            <input type="text" id="editAlamatGuru" name="alamat" class="form-control" placeholder="Masukkan alamat">
          </div>
        </div>

        <div class="modal-footer bg-light">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-tosca fw-semibold">
            <i class="bi bi-check2-circle me-1"></i>Simpan Perubahan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const modalEdit = document.getElementById('modalEditGuru');
  if (!modalEdit) return;

  modalEdit.addEventListener('show.bs.modal', function (event) {
    const tombol = event.relatedTarget;
    if (!tombol) return;

    document.getElementById('editIdDataGuru').value = tombol.getAttribute('data-id') || '';
    document.getElementById('editIdGuruInput').value = tombol.getAttribute('data-id-guru') || '';
    document.getElementById('editNamaGuru').value = tombol.getAttribute('data-nama') || '';

    const selectMapel = document.getElementById('editMapelGuru');
    const nilaiMapel = (tombol.getAttribute('data-mapel') || '').trim().toLowerCase();
    if (selectMapel) {
      selectMapel.value = '';
      for (const opt of selectMapel.options) {
        const valOpt = (opt.value || '').trim().toLowerCase();
        const idOpt = (opt.getAttribute('data-id') || '').trim().toLowerCase();
        const kodeOpt = (opt.getAttribute('data-kode') || '').trim().toLowerCase();
        if (
          nilaiMapel !== '' &&
          (valOpt === nilaiMapel || (idOpt !== '' && idOpt === nilaiMapel) || (kodeOpt !== '' && kodeOpt === nilaiMapel))
        ) {
          selectMapel.value = opt.value;
          break;
        }
      }
    }

    document.getElementById('editKelasGuru').value = tombol.getAttribute('data-kelas') || '';
    document.getElementById('editJkGuru').value = tombol.getAttribute('data-jk') || 'L';
    document.getElementById('editNoHpGuru').value = tombol.getAttribute('data-hp') || '';
    document.getElementById('editAlamatGuru').value = tombol.getAttribute('data-alamat') || '';
  });
});
</script>