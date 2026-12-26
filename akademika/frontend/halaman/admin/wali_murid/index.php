<?php

declare(strict_types=1);

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if ($roleCek !== 'admin') {
    echo '<div class="alert alert-danger rounded-3">Akses ditolak. Halaman ini khusus Admin.</div>';
    return;
}

$escape = static function (string $teks): string {
    return function_exists('escapeHtml') ? escapeHtml($teks) : htmlspecialchars($teks, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$formatKodeWmTampil = static function (string $nilai, string $fallbackId = ''): string {
    $sumber = trim($nilai) !== '' ? trim($nilai) : trim($fallbackId);
    if ($sumber === '') {
        return '-';
    }
    $bersih = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $sumber));
    if (str_starts_with($bersih, 'WM')) {
        $angka = ltrim(substr($bersih, 2), '0');
        return 'WM' . str_pad($angka !== '' ? $angka : '1', 3, '0', STR_PAD_LEFT);
    }
    if (ctype_digit($bersih)) {
        $angka = ltrim($bersih, '0');
        return 'WM' . str_pad($angka !== '' ? $angka : '1', 3, '0', STR_PAD_LEFT);
    }
    return $sumber;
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

$ambilInfoKolom = static function (?PDO $dbConn, string $tabel): array {
    if (!($dbConn instanceof PDO) || !preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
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

$pilihKolom = static function (array $kolom, array $kandidat): ?string {
    foreach ($kandidat as $k) {
        if (in_array($k, $kolom, true)) {
            return $k;
        }
    }
    return null;
};

$ekstrakTingkat = static function (string $teks): string {
    $teks = trim($teks);
    if ($teks === '') {
        return '';
    }
    if (preg_match('/^(?:kelas\s*)?([1-6])(?:\b|[^0-9a-zA-Z]|$)/i', $teks, $m)) {
        return $m[1];
    }
    if (preg_match('/\b([1-6])[A-Za-z0-9]*\b/', $teks, $m2)) {
        return $m2[1];
    }
    return '';
};

$userSudahDipakaiWali = static function (
    PDO $dbConn,
    string $kolPkW,
    string $kolUserW,
    int $userId,
    ?string $kecualiIdWali = null
): bool {
    if ($userId <= 0) {
        return false;
    }
    $sql = "SELECT COUNT(*) FROM `wali_murid` WHERE `{$kolUserW}` = :uid";
    $params = [':uid' => $userId];
    if ($kecualiIdWali !== null && $kecualiIdWali !== '') {
        $sql .= " AND `{$kolPkW}` <> :id_kecuali";
        $params[':id_kecuali'] = $kecualiIdWali;
    }
    $stmt = $dbConn->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn() > 0;
};

$pastikanUserWaliId = static function (
    PDO $dbConn,
    bool $hasUsers,
    array $infoUsers,
    string $namaWali,
    string $kandidatUsername,
    ?string $kolPkW,
    ?string $kolUserW,
    ?string $kecualiIdWali = null,
    ?int $fallbackUserId = null
) use ($pilihKolom, $userSudahDipakaiWali): ?int {
    if (!$hasUsers || $infoUsers === []) {
        return $fallbackUserId;
    }

    $kolUsers = array_keys($infoUsers);
    $kolPkU   = $pilihKolom($kolUsers, ['id', 'id_user']);
    $kolUserU = $pilihKolom($kolUsers, ['username', 'email', 'nip', 'kode_user']);
    if ($kolPkU === null || $kolUserU === null) {
        return $fallbackUserId;
    }

    $kolPassU = $pilihKolom($kolUsers, ['password', 'password_hash', 'kata_sandi']);
    if ($kolPassU === null) {
        return $fallbackUserId;
    }

    $kolNamaU = $pilihKolom($kolUsers, ['nama_lengkap', 'nama', 'full_name']);
    $kolRoleU = $pilihKolom($kolUsers, ['role', 'peran', 'level']);
    $kolStatU = $pilihKolom($kolUsers, ['status_akun', 'status', 'aktif']);

    $baseSlug = preg_replace('/[^a-z0-9]+/i', '', strtolower(trim($namaWali)));
    $baseSlug = $baseSlug !== '' ? substr($baseSlug, 0, 10) : 'murid';

    $kandidatList = [];
    if (trim($kandidatUsername) !== '') {
        $kandidatList[] = trim($kandidatUsername);
    }
    for ($i = 0; $i < 6; $i++) {
        $kandidatList[] = 'wali_' . $baseSlug . '_' . random_int(100, 9999);
    }

    foreach ($kandidatList as $uname) {
        $stmtCari = $dbConn->prepare("SELECT `{$kolPkU}` FROM `users` WHERE LOWER(`{$kolUserU}`) = LOWER(:uname) LIMIT 1");
        $stmtCari->execute([':uname' => $uname]);
        $existingId = (int) ($stmtCari->fetchColumn() ?: 0);

        if ($existingId > 0) {
            if ($kolPkW === null || $kolUserW === null || !$userSudahDipakaiWali($dbConn, $kolPkW, $kolUserW, $existingId, $kecualiIdWali)) {
                return $existingId;
            }
            continue;
        }

        $payloadU = [
            $kolUserU => $uname,
            $kolPassU => password_hash('123456', PASSWORD_DEFAULT),
        ];

        if ($kolNamaU !== null) {
            $payloadU[$kolNamaU] = trim($namaWali) !== '' ? trim($namaWali) : 'Wali Murid';
        }

        if ($kolRoleU !== null) {
            $roleInfo = $infoUsers[$kolRoleU] ?? [];
            $roleType = strtolower((string) ($roleInfo['Type'] ?? ''));
            if (str_starts_with($roleType, 'enum(')) {
                preg_match_all("/'([^']+)'/", $roleType, $matchesEnum);
                $enumVals = $matchesEnum[1] ?? [];
                if (in_array('wali_murid', $enumVals, true)) {
                    $payloadU[$kolRoleU] = 'wali_murid';
                } elseif (in_array('wali', $enumVals, true)) {
                    $payloadU[$kolRoleU] = 'wali';
                } elseif ($enumVals !== []) {
                    $payloadU[$kolRoleU] = $enumVals[0];
                }
            } else {
                $payloadU[$kolRoleU] = 'wali_murid';
            }
        }

        if ($kolStatU !== null) {
            $statInfo = $infoUsers[$kolStatU] ?? [];
            $statType = strtolower((string) ($statInfo['Type'] ?? ''));
            if (preg_match('/\b(tiny)?int\b/', $statType)) {
                $payloadU[$kolStatU] = 1;
            } elseif (str_starts_with($statType, 'enum(')) {
                preg_match_all("/'([^']+)'/", $statType, $matchesStat);
                $statEnum = $matchesStat[1] ?? [];
                $payloadU[$kolStatU] = in_array('aktif', $statEnum, true) ? 'aktif' : ($statEnum[0] ?? 'aktif');
            } else {
                $payloadU[$kolStatU] = 'aktif';
            }
        }

        foreach ($kolUsers as $kolCek) {
            if ($kolCek === $kolPkU || array_key_exists($kolCek, $payloadU)) {
                continue;
            }
            $colMeta = $infoUsers[$kolCek] ?? [];
            $isNull  = strtoupper((string) ($colMeta['Null'] ?? 'YES')) === 'YES';
            $hasDef  = array_key_exists('Default', $colMeta) && $colMeta['Default'] !== null;
            $extraC  = strtolower((string) ($colMeta['Extra'] ?? ''));
            if (!$isNull && !$hasDef && !str_contains($extraC, 'auto_increment') && !str_contains($extraC, 'generated')) {
                $typeC = strtolower((string) ($colMeta['Type'] ?? ''));
                if (preg_match('/\b(tiny|small|medium|big)?int\b|\bdecimal\b|\bfloat\b|\bdouble\b/', $typeC)) {
                    $payloadU[$kolCek] = 0;
                } elseif (str_contains($typeC, 'date') && !str_contains($typeC, 'time')) {
                    $payloadU[$kolCek] = date('Y-m-d');
                } elseif (str_contains($typeC, 'time')) {
                    $payloadU[$kolCek] = date('Y-m-d H:i:s');
                } else {
                    $payloadU[$kolCek] = '';
                }
            }
        }

        $colsU = array_keys($payloadU);
        $phsU  = array_map(static fn(string $c): string => ':' . $c, $colsU);
        $execU = [];
        foreach ($payloadU as $c => $v) {
            $execU[':' . $c] = $v;
        }

        $sqlU = 'INSERT INTO `users` (' . implode(', ', array_map(static fn(string $c): string => "`{$c}`", $colsU)) . ') VALUES (' . implode(', ', $phsU) . ')';
        $dbConn->prepare($sqlU)->execute($execU);

        $newId = (int) $dbConn->lastInsertId();
        if ($newId > 0) {
            return $newId;
        }
    }

    return $fallbackUserId;
};

$simpanRelasiWaliSiswa = static function (
    PDO $dbConn,
    bool $hasWms,
    ?string $kolWaliRel,
    ?string $kolSiswaRel,
    string $waliId,
    string $siswaId
): void {
    if (!$hasWms || $kolWaliRel === null || $kolSiswaRel === null || trim($waliId) === '') {
        return;
    }

    $stmtDel = $dbConn->prepare("DELETE FROM `wali_murid_siswa` WHERE `{$kolWaliRel}` = :wid");
    $stmtDel->execute([':wid' => $waliId]);

    if (trim($siswaId) !== '') {
        $stmtInsRel = $dbConn->prepare("INSERT INTO `wali_murid_siswa` (`{$kolWaliRel}`, `{$kolSiswaRel}`) VALUES (:wid, :sid)");
        $stmtInsRel->execute([
            ':wid' => $waliId,
            ':sid' => $siswaId,
        ]);
    }
};

$pdoKoneksi       = (isset($pdo) && $pdo instanceof PDO) ? $pdo : null;
$filterWali       = isset($_GET['filter']) && is_string($_GET['filter']) ? strtolower(trim($_GET['filter'])) : '';
$halamanSemuaWali = ($filterWali === 'semua');
$pesanError       = null;
$pesanSukses      = null;

$idWaliInput   = '';
$namaWaliInput = '';
$noHpInput     = '';
$siswaIdInput  = '';
$kelasIdInput  = '';

$daftarSiswa = [];
$petaSiswa   = [];
$daftarKelas = [];
$petaKelas   = [];
$semuaWali   = [];
$relasiWms   = [];

$countPerKelas   = ['1' => 0, '2' => 0, '3' => 0, '4' => 0, '5' => 0, '6' => 0];
$countTanpaKelas = 0;

if ($pdoKoneksi instanceof PDO) {
    $hasWali  = $adaTabel($pdoKoneksi, 'wali_murid');
    $infoWali = $hasWali ? $ambilInfoKolom($pdoKoneksi, 'wali_murid') : [];
    $kolWali  = array_keys($infoWali);

    $hasUsers  = $adaTabel($pdoKoneksi, 'users');
    $infoUsers = $hasUsers ? $ambilInfoKolom($pdoKoneksi, 'users') : [];

    $hasWms    = $adaTabel($pdoKoneksi, 'wali_murid_siswa');
    $infoWms   = $hasWms ? $ambilInfoKolom($pdoKoneksi, 'wali_murid_siswa') : [];
    $kolWms    = array_keys($infoWms);
    $kolWaliR  = $pilihKolom($kolWms, ['wali_murid_id', 'id_wali_murid', 'id_wali']);
    $kolSiswaR = $pilihKolom($kolWms, ['siswa_id', 'id_siswa']);

    $kolPkW    = $pilihKolom($kolWali, ['id_wali_murid', 'id_wali', 'id']);
    $kolKodeW  = $pilihKolom($kolWali, ['kode_wali_murid', 'kode_wali', 'nip', 'nik', 'id_wali_murid', 'id_wali']);
    $kolNamaW  = $pilihKolom($kolWali, ['nama_wali_murid', 'nama_wali', 'nama_lengkap', 'nama']);
    $kolHpW    = $pilihKolom($kolWali, ['no_hp', 'telepon', 'no_telp', 'hp', 'kontak']);
    $kolSiswaW = $pilihKolom($kolWali, ['siswa_id', 'id_siswa', 'anak_id']);
    $kolKelasW = $pilihKolom($kolWali, ['kelas_id', 'id_kelas', 'kelas']);
    $kolUserW  = $pilihKolom($kolWali, ['user_id', 'id_user']);

    $pkInfoW   = ($kolPkW !== null && isset($infoWali[$kolPkW])) ? $infoWali[$kolPkW] : [];
    $pkTipeW   = strtolower((string) ($pkInfoW['Type'] ?? ''));
    $pkExtraW  = strtolower((string) ($pkInfoW['Extra'] ?? ''));
    $pkIsIntW  = (bool) preg_match('/\b(tiny|small|medium|big)?int\b/', $pkTipeW);
    $pkIsAutoW = str_contains($pkExtraW, 'auto_increment');

    if ($adaTabel($pdoKoneksi, 'kelas')) {
        $infoKelas = $ambilInfoKolom($pdoKoneksi, 'kelas');
        $kolKelas  = array_keys($infoKelas);
        $kolPkK    = $pilihKolom($kolKelas, ['id_kelas', 'id']);
        $kolNamaK  = $pilihKolom($kolKelas, ['nama_kelas', 'kode_kelas', 'kelas']) ?? $kolPkK;
        if ($kolPkK !== null && $kolNamaK !== null) {
            try {
                $stmtK = $pdoKoneksi->query("SELECT `{$kolPkK}` AS `id`, `{$kolNamaK}` AS `nama_kelas` FROM `kelas` ORDER BY `{$kolNamaK}` ASC, `{$kolPkK}` ASC");
                foreach ($stmtK ? ($stmtK->fetchAll(PDO::FETCH_ASSOC) ?: []) : [] as $kRow) {
                    $kid = trim((string) ($kRow['id'] ?? ''));
                    if ($kid === '') {
                        continue;
                    }
                    $knama = trim((string) ($kRow['nama_kelas'] ?? 'Kelas ' . $kid));
                    $daftarKelas[] = ['id' => $kid, 'nama_kelas' => $knama];
                    $petaKelas[$kid] = $knama;
                }
            } catch (Throwable) {
                $daftarKelas = [];
            }
        }
    }

    if ($adaTabel($pdoKoneksi, 'siswa')) {
        $infoSiswa = $ambilInfoKolom($pdoKoneksi, 'siswa');
        $kolSiswa  = array_keys($infoSiswa);
        $kolPkS    = $pilihKolom($kolSiswa, ['id_siswa', 'id']);
        $kolNamaS  = $pilihKolom($kolSiswa, ['nama_siswa', 'nama_lengkap', 'nama']) ?? $kolPkS;
        $kolNisS   = $pilihKolom($kolSiswa, ['nis', 'nisn']);
        $kolKlsS   = $pilihKolom($kolSiswa, ['kelas_id', 'id_kelas', 'kelas']);

        if ($kolPkS !== null && $kolNamaS !== null) {
            try {
                $selS = ["`{$kolPkS}` AS `id`", "`{$kolNamaS}` AS `nama_siswa`"];
                $selS[] = $kolNisS !== null ? "`{$kolNisS}` AS `nis`" : "'' AS `nis`";
                $selS[] = $kolKlsS !== null ? "`{$kolKlsS}` AS `kelas_id`" : "'' AS `kelas_id`";

                $stmtS = $pdoKoneksi->query('SELECT ' . implode(', ', $selS) . " FROM `siswa` ORDER BY `{$kolNamaS}` ASC");
                foreach ($stmtS ? ($stmtS->fetchAll(PDO::FETCH_ASSOC) ?: []) : [] as $sRow) {
                    $sid = trim((string) ($sRow['id'] ?? ''));
                    if ($sid === '') {
                        continue;
                    }
                    $snama = trim((string) ($sRow['nama_siswa'] ?? 'Siswa #' . $sid));
                    $snis  = trim((string) ($sRow['nis'] ?? ''));
                    $skls  = trim((string) ($sRow['kelas_id'] ?? ''));
                    $labelS = $snis !== '' ? "{$snama} ({$snis})" : $snama;
                    $daftarSiswa[] = [
                        'id'         => $sid,
                        'nama_siswa' => $labelS,
                        'kelas_id'   => $skls,
                    ];
                    $petaSiswa[$sid] = [
                        'nama_siswa' => $snama,
                        'nis'        => $snis,
                        'kelas_id'   => $skls,
                    ];
                }
            } catch (Throwable) {
                $daftarSiswa = [];
            }
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_wali'])) {
        $tokenValid = function_exists('validasiTokenKeamanan')
            ? validasiTokenKeamanan(isset($_POST['token_keamanan_form']) && is_string($_POST['token_keamanan_form']) ? $_POST['token_keamanan_form'] : null)
            : true;

        $aksiWali = trim((string) ($_POST['aksi_wali'] ?? ''));

        if (!$tokenValid) {
            $pesanError = 'Token keamanan form tidak valid. Silakan coba lagi.';
        } elseif (!$hasWali || $kolPkW === null || $kolNamaW === null) {
            $pesanError = 'Tabel atau kolom wali_murid belum tersedia di database.';
        } else {
            try {
                if ($aksiWali === 'tambah') {
                    $idWaliInput   = trim((string) ($_POST['id_wali_murid'] ?? ''));
                    $namaWaliInput = trim((string) ($_POST['nama_wali'] ?? ''));
                    $noHpInput     = trim((string) ($_POST['no_hp'] ?? ''));
                    $siswaIdInput  = trim((string) ($_POST['siswa_id'] ?? ''));
                    $kelasIdInput  = trim((string) ($_POST['kelas_id'] ?? ''));

                    if ($namaWaliInput === '') {
                        throw new InvalidArgumentException('Nama Wali Murid wajib diisi.');
                    }

                    if ($kelasIdInput === '' && $siswaIdInput !== '' && isset($petaSiswa[$siswaIdInput]['kelas_id'])) {
                        $kelasIdInput = (string) $petaSiswa[$siswaIdInput]['kelas_id'];
                    }

                    $payload = [$kolNamaW => $namaWaliInput];

                    if ($idWaliInput !== '') {
                        if ($kolKodeW !== null && $kolKodeW !== $kolPkW) {
                            $payload[$kolKodeW] = $idWaliInput;
                        } elseif (!$pkIsIntW && !$pkIsAutoW) {
                            $payload[$kolPkW] = $idWaliInput;
                        } elseif ($pkIsIntW && ctype_digit($idWaliInput) && !$pkIsAutoW) {
                            $payload[$kolPkW] = (int) $idWaliInput;
                        }
                    }

                    if ($kolUserW !== null) {
                        $nisAnak = ($siswaIdInput !== '' && isset($petaSiswa[$siswaIdInput]['nis']))
                            ? trim((string) $petaSiswa[$siswaIdInput]['nis'])
                            : '';
                        $kandidatUser = $nisAnak !== '' ? $nisAnak : $idWaliInput;
                        $uidResolved = $pastikanUserWaliId(
                            $pdoKoneksi,
                            $hasUsers,
                            $infoUsers,
                            $namaWaliInput,
                            $kandidatUser,
                            $kolPkW,
                            $kolUserW,
                            null,
                            null
                        );
                        if ($uidResolved !== null && $uidResolved > 0) {
                            $payload[$kolUserW] = $uidResolved;
                        } else {
                            $userColMeta = $infoUsers[$kolUserW] ?? [];
                            $userIsNull  = strtoupper((string) ($userColMeta['Null'] ?? 'YES')) === 'YES';
                            if ($userIsNull) {
                                $payload[$kolUserW] = null;
                            } else {
                                throw new RuntimeException('Akun wali murid unik di tabel users tidak dapat dibuat atau ditemukan untuk memenuhi relasi user_id.');
                            }
                        }
                    }

                    if ($kolHpW !== null) {
                        $payload[$kolHpW] = $noHpInput !== '' ? $noHpInput : null;
                    }
                    if ($kolSiswaW !== null) {
                        $payload[$kolSiswaW] = $siswaIdInput !== '' ? $siswaIdInput : null;
                    }
                    if ($kolKelasW !== null) {
                        $payload[$kolKelasW] = $kelasIdInput !== '' ? $kelasIdInput : null;
                    }

                    $cols = array_keys($payload);
                    $phs  = array_map(static fn(string $c): string => ':' . $c, $cols);
                    $paramsIns = [];
                    foreach ($payload as $c => $v) {
                        $paramsIns[':' . $c] = $v;
                    }

                    $sqlIns = 'INSERT INTO `wali_murid` (' . implode(', ', array_map(static fn(string $c): string => "`{$c}`", $cols)) . ') VALUES (' . implode(', ', $phs) . ')';
                    $pdoKoneksi->prepare($sqlIns)->execute($paramsIns);

                    $idBaruWali = (string) $pdoKoneksi->lastInsertId();
                    if ($idBaruWali === '' || $idBaruWali === '0') {
                        $idBaruWali = $idWaliInput;
                    }
                    $simpanRelasiWaliSiswa($pdoKoneksi, $hasWms, $kolWaliR, $kolSiswaR, $idBaruWali, $siswaIdInput);

                    $pesanSukses = 'Data wali murid berhasil ditambahkan.';
                    $idWaliInput   = '';
                    $namaWaliInput = '';
                    $noHpInput     = '';
                    $siswaIdInput  = '';
                    $kelasIdInput  = '';
                } elseif ($aksiWali === 'edit') {
                    $idEdit     = trim((string) ($_POST['id_wali'] ?? ''));
                    $kodeEdit   = trim((string) ($_POST['id_wali_murid'] ?? ''));
                    $namaEdit   = trim((string) ($_POST['nama_wali'] ?? ''));
                    $noHpEdit   = trim((string) ($_POST['no_hp'] ?? ''));
                    $siswaIdEd  = trim((string) ($_POST['siswa_id'] ?? ''));
                    $kelasIdEd  = trim((string) ($_POST['kelas_id'] ?? ''));

                    if ($idEdit === '') {
                        throw new InvalidArgumentException('ID data wali murid tidak valid untuk diperbarui.');
                    }
                    if ($namaEdit === '') {
                        throw new InvalidArgumentException('Nama Wali Murid wajib diisi.');
                    }
                    if ($kelasIdEd === '' && $siswaIdEd !== '' && isset($petaSiswa[$siswaIdEd]['kelas_id'])) {
                        $kelasIdEd = (string) $petaSiswa[$siswaIdEd]['kelas_id'];
                    }

                    $setParts = ["`{$kolNamaW}` = :nama_wali"];
                    $paramsUpd = [
                        ':nama_wali' => $namaEdit,
                        ':id_pk'     => $idEdit,
                    ];

                    if ($kolUserW !== null) {
                        $stmtCekU = $pdoKoneksi->prepare("SELECT `{$kolUserW}` FROM `wali_murid` WHERE `{$kolPkW}` = :id_pk LIMIT 1");
                        $stmtCekU->execute([':id_pk' => $idEdit]);
                        $uidLama = (int) ($stmtCekU->fetchColumn() ?: 0);

                        $nisAnakEd = ($siswaIdEd !== '' && isset($petaSiswa[$siswaIdEd]['nis']))
                            ? trim((string) $petaSiswa[$siswaIdEd]['nis'])
                            : '';
                        $kandidatUserEd = $nisAnakEd !== '' ? $nisAnakEd : $kodeEdit;
                        $uidEd = $pastikanUserWaliId(
                            $pdoKoneksi,
                            $hasUsers,
                            $infoUsers,
                            $namaEdit,
                            $kandidatUserEd,
                            $kolPkW,
                            $kolUserW,
                            $idEdit,
                            $uidLama > 0 ? $uidLama : null
                        );
                        if ($uidEd !== null && $uidEd > 0) {
                            $setParts[]           = "`{$kolUserW}` = :user_id";
                            $paramsUpd[':user_id'] = $uidEd;
                        }
                    }

                    if ($kolKodeW !== null && $kolKodeW !== $kolPkW) {
                        $setParts[]          = "`{$kolKodeW}` = :kode_wali";
                        $paramsUpd[':kode_wali'] = $kodeEdit !== '' ? $kodeEdit : null;
                    }
                    if ($kolHpW !== null) {
                        $setParts[]        = "`{$kolHpW}` = :no_hp";
                        $paramsUpd[':no_hp'] = $noHpEdit !== '' ? $noHpEdit : null;
                    }
                    if ($kolSiswaW !== null) {
                        $setParts[]           = "`{$kolSiswaW}` = :siswa_id";
                        $paramsUpd[':siswa_id'] = $siswaIdEd !== '' ? $siswaIdEd : null;
                    }
                    if ($kolKelasW !== null) {
                        $setParts[]           = "`{$kolKelasW}` = :kelas_id";
                        $paramsUpd[':kelas_id'] = $kelasIdEd !== '' ? $kelasIdEd : null;
                    }

                    $sqlUpd = "UPDATE `wali_murid` SET " . implode(', ', $setParts) . " WHERE `{$kolPkW}` = :id_pk";
                    $pdoKoneksi->prepare($sqlUpd)->execute($paramsUpd);

                    $simpanRelasiWaliSiswa($pdoKoneksi, $hasWms, $kolWaliR, $kolSiswaR, $idEdit, $siswaIdEd);

                    $pesanSukses = 'Data wali murid berhasil diperbarui.';
                } elseif ($aksiWali === 'hapus') {
                    $idHapus = trim((string) ($_POST['id_wali'] ?? ''));
                    if ($idHapus !== '') {
                        if ($hasWms && $kolWaliR !== null) {
                            $pdoKoneksi->prepare("DELETE FROM `wali_murid_siswa` WHERE `{$kolWaliR}` = :wid")
                                ->execute([':wid' => $idHapus]);
                        }
                        $stmtDel = $pdoKoneksi->prepare("DELETE FROM `wali_murid` WHERE `{$kolPkW}` = :id");
                        $stmtDel->execute([':id' => $idHapus]);
                        $pesanSukses = 'Data wali murid berhasil dihapus.';
                    }
                }
            } catch (Throwable $e) {
                $pesanError = 'Gagal memproses data wali murid: ' . $e->getMessage();
            }
        }
    }

    if ($hasWms && $kolWaliR !== null && $kolSiswaR !== null) {
        try {
            $stmtRel = $pdoKoneksi->query("SELECT `{$kolWaliR}` AS `wid`, `{$kolSiswaR}` AS `sid` FROM `wali_murid_siswa` ORDER BY `id` ASC");
            foreach ($stmtRel ? ($stmtRel->fetchAll(PDO::FETCH_ASSOC) ?: []) : [] as $relRow) {
                $widR = trim((string) ($relRow['wid'] ?? ''));
                $sidR = trim((string) ($relRow['sid'] ?? ''));
                if ($widR !== '' && $sidR !== '') {
                    $relasiWms[$widR][] = $sidR;
                }
            }
        } catch (Throwable) {
            $relasiWms = [];
        }
    }

    if ($hasWali && $kolPkW !== null && $kolNamaW !== null) {
        try {
            $stmtW = $pdoKoneksi->query("SELECT * FROM `wali_murid` ORDER BY `{$kolPkW}` DESC");
            foreach ($stmtW ? ($stmtW->fetchAll(PDO::FETCH_ASSOC) ?: []) : [] as $wRow) {
                $wid = (string) ($wRow[$kolPkW] ?? '');
                $kodeRaw = ($kolKodeW !== null && isset($wRow[$kolKodeW]) && trim((string) $wRow[$kolKodeW]) !== '')
                    ? trim((string) $wRow[$kolKodeW])
                    : '';
                $wkode = $formatKodeWmTampil($kodeRaw, $wid);
                $wnama = (string) ($wRow[$kolNamaW] ?? '-');
                $whp   = ($kolHpW !== null && isset($wRow[$kolHpW])) ? trim((string) $wRow[$kolHpW]) : '';
                $wsid  = ($kolSiswaW !== null && isset($wRow[$kolSiswaW])) ? trim((string) $wRow[$kolSiswaW]) : '';
                $wkid  = ($kolKelasW !== null && isset($wRow[$kolKelasW])) ? trim((string) $wRow[$kolKelasW]) : '';

                $sidsAnak = $relasiWms[$wid] ?? [];
                if ($wsid !== '' && !in_array($wsid, $sidsAnak, true)) {
                    array_unshift($sidsAnak, $wsid);
                }
                if ($wsid === '' && $sidsAnak !== []) {
                    $wsid = (string) $sidsAnak[0];
                }

                if ($wkid === '' && $wsid !== '' && isset($petaSiswa[$wsid]['kelas_id'])) {
                    $wkid = (string) $petaSiswa[$wsid]['kelas_id'];
                }

                $namaKelasW = ($wkid !== '' && isset($petaKelas[$wkid])) ? $petaKelas[$wkid] : ($wkid !== '' ? 'Kelas ' . $wkid : '');
                $tgkAngka = $ekstrakTingkat($namaKelasW !== '' ? $namaKelasW : $wkid);

                if ($tgkAngka !== '' && isset($countPerKelas[$tgkAngka])) {
                    $countPerKelas[$tgkAngka]++;
                } else {
                    $countTanpaKelas++;
                }

                $labelAnakArr = [];
                foreach ($sidsAnak as $sidItem) {
                    if (isset($petaSiswa[$sidItem])) {
                        $sObj = $petaSiswa[$sidItem];
                        $labelAnakArr[] = $sObj['nama_siswa'] . ($sObj['nis'] !== '' ? ' (' . $sObj['nis'] . ')' : '');
                    } else {
                        $labelAnakArr[] = 'Siswa #' . $sidItem;
                    }
                }
                $infoAnak = $labelAnakArr !== [] ? implode(', ', array_unique($labelAnakArr)) : '-';

                $semuaWali[] = [
                    'id'            => $wid,
                    'id_wali_tampil'=> $wkode,
                    'kode_wali_raw' => $kodeRaw !== '' ? $kodeRaw : $wkode,
                    'nama_wali'     => $wnama,
                    'no_hp'         => $whp,
                    'siswa_id'      => $wsid,
                    'kelas_id'      => $wkid,
                    'info_anak'     => $infoAnak,
                    'kelas_label'   => $namaKelasW !== '' ? $namaKelasW : 'Belum Diatur',
                    'tingkat_angka' => $tgkAngka,
                ];
            }
        } catch (Throwable $e) {
            $pesanError = $e->getMessage();
        }
    }
}

$waliTampil = [];
if ($filterWali === 'semua') {
    $waliTampil = $semuaWali;
} elseif ($filterWali === 'tanpa_kelas') {
    $waliTampil = array_values(array_filter(
        $semuaWali,
        static fn(array $w): bool => $w['tingkat_angka'] === ''
    ));
} elseif (preg_match('/^[1-6]$/', $filterWali)) {
    $waliTampil = array_values(array_filter(
        $semuaWali,
        static fn(array $w): bool => $w['tingkat_angka'] === $filterWali
    ));
}

$tokenCsrf = function_exists('inputTokenKeamanan') ? inputTokenKeamanan() : '';
$rombelHint = [
    '1' => 'Rombel 1A - 1C',
    '2' => 'Rombel 2A - 2C',
    '3' => 'Rombel 3A - 3C',
    '4' => 'Rombel 4A - 4C',
    '5' => 'Rombel 5A - 5C',
    '6' => 'Rombel 6A - 6C',
];
?>

<div class="d-flex flex-column gap-4 ak-reveal ak-visible">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div>
      <h1 class="h4 fw-bold text-tosca-dark mb-1">
        <?= $halamanSemuaWali ? 'Semua Data Wali Murid' : 'Data Wali Murid'; ?>
      </h1>
      <p class="text-muted small mb-0">
        <?= $halamanSemuaWali
            ? 'Menampilkan seluruh data orang tua / wali murid yang terdaftar beserta informasi siswa dan kelas anak.'
            : 'Tambah data wali murid dan pilih kotak kelas (1-6 / rombel A-C) untuk melihat data orang tua / wali murid sesuai kelas anak.'; ?>
      </p>
    </div>
    <div class="d-flex gap-2">
      <?php if ($halamanSemuaWali): ?>
        <a href="index.php?halaman=wali_murid" class="btn btn-outline-tosca btn-sm bg-white rounded-3 px-3">
          &larr; Kembali ke Menu Wali Murid
        </a>
      <?php endif; ?>
      <a href="index.php?halaman=beranda" class="btn btn-outline-secondary btn-sm bg-white rounded-3 px-3">
        &larr; Kembali ke Beranda
      </a>
    </div>
  </div>

  <?php if ($pesanSukses !== null): ?>
    <div class="alert alert-success alert-dismissible fade show rounded-3 mb-0" role="alert">
      <i class="bi bi-check-circle-fill me-2"></i><?= $escape($pesanSukses); ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
  <?php endif; ?>

  <?php if ($pesanError !== null): ?>
    <div class="alert alert-warning alert-dismissible fade show rounded-3 mb-0" role="alert">
      <i class="bi bi-exclamation-triangle-fill me-2"></i><?= $escape($pesanError); ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
  <?php endif; ?>

  <?php if (!$halamanSemuaWali): ?>
    <section class="card akademika-card border-0 rounded-4">
      <div class="card-body p-4">
        <h2 class="h6 fw-bold text-tosca-dark mb-1">Tambah Data Wali Murid</h2>
        <p class="text-muted small mb-3">Isi ID dan nama wali murid lalu kaitkan dengan siswa / kelas anak kemudian klik Simpan.</p>

        <form method="POST" class="row g-3 align-items-end">
          <?= $tokenCsrf; ?>
          <input type="hidden" name="aksi_wali" value="tambah">

          <div class="col-12 col-md-2">
            <label for="idWaliMuridInput" class="form-label small fw-semibold text-tosca-dark">ID Wali Murid</label>
            <input type="text" id="idWaliMuridInput" name="id_wali_murid" class="form-control" value="<?= $escape($idWaliInput); ?>" placeholder="Contoh: WM001">
          </div>

          <div class="col-12 col-md-3">
            <label for="namaWaliInput" class="form-label small fw-semibold text-tosca-dark">Nama Wali Murid <span class="text-danger">*</span></label>
            <input type="text" id="namaWaliInput" name="nama_wali" class="form-control" value="<?= $escape($namaWaliInput); ?>" placeholder="Contoh: Budi Santoso" required>
          </div>

          <div class="col-12 col-md-2">
            <label for="noHpWaliInput" class="form-label small fw-semibold text-tosca-dark">No. HP / Kontak</label>
            <input type="text" id="noHpWaliInput" name="no_hp" class="form-control" value="<?= $escape($noHpInput); ?>" placeholder="Contoh: 081234567890">
          </div>

          <div class="col-12 col-md-3">
            <label for="siswaWaliSelect" class="form-label small fw-semibold text-tosca-dark">Siswa / Anak</label>
            <select id="siswaWaliSelect" name="siswa_id" class="form-select">
              <option value="">-- Pilih Siswa --</option>
              <?php foreach ($daftarSiswa as $swOpt): ?>
                <?php $swIdOpt = (string) $swOpt['id']; ?>
                <option value="<?= $escape($swIdOpt); ?>" data-kelas-id="<?= $escape((string) $swOpt['kelas_id']); ?>" <?= $siswaIdInput === $swIdOpt ? 'selected' : ''; ?>>
                  <?= $escape((string) $swOpt['nama_siswa']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-12 col-md-2">
            <label for="kelasWaliSelect" class="form-label small fw-semibold text-tosca-dark">Kelas Anak</label>
            <select id="kelasWaliSelect" name="kelas_id" class="form-select">
              <option value="">-- Pilih Kelas --</option>
              <?php foreach ($daftarKelas as $klOpt): ?>
                <?php $klIdOpt = (string) $klOpt['id']; ?>
                <option value="<?= $escape($klIdOpt); ?>" <?= $kelasIdInput === $klIdOpt ? 'selected' : ''; ?>>
                  <?= $escape((string) $klOpt['nama_kelas']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-12 d-flex justify-content-end">
            <button type="submit" class="btn btn-tosca fw-semibold px-4 rounded-3">
              <i class="bi bi-person-plus me-1"></i> Simpan Data Wali Murid
            </button>
          </div>
        </form>
      </div>
    </section>

    <section class="card akademika-card border-0 rounded-4">
      <div class="card-body p-4">
        <h2 class="h6 fw-bold text-tosca-dark mb-1">Data Wali Murid Per Kelas</h2>
        <p class="text-muted small mb-3">Klik salah satu kotak kelas untuk membuka daftar wali murid sesuai kelas anak (termasuk rombel A - C).</p>

        <div class="row g-3 mb-3">
          <?php foreach (['1', '2', '3', '4', '5', '6'] as $tgkBox): ?>
            <?php $jmlWaliBox = (int) $countPerKelas[$tgkBox]; ?>
            <div class="col-6 col-md-4 col-lg-2">
              <a href="index.php?halaman=wali_murid&filter=<?= $tgkBox; ?>"
                 class="d-block text-center text-decoration-none p-3 rounded-3 border bg-white h-100 <?= $filterWali === $tgkBox ? 'border-primary fw-bold text-tosca-dark' : 'text-tosca-dark'; ?>">
                <div class="fw-bold">Kelas <?= $tgkBox; ?></div>
                <div class="small text-muted mb-2"><?= $escape($rombelHint[$tgkBox]); ?></div>
                <span class="badge rounded-pill <?= $jmlWaliBox > 0 ? 'text-bg-primary' : 'text-bg-light border text-muted'; ?>">
                  <?= $jmlWaliBox; ?> Wali
                </span>
              </a>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="row g-2">
          <div class="col-12 col-md-6">
            <a href="index.php?halaman=wali_murid&filter=tanpa_kelas"
               class="btn btn-light border w-100 py-2 rounded-3 small fw-semibold <?= $filterWali === 'tanpa_kelas' ? 'border-primary' : ''; ?>">
              <i class="bi bi-folder2-open me-1"></i> Lihat Wali Murid Belum Ada Kelas Anak (<?= (int) $countTanpaKelas; ?>)
            </a>
          </div>
          <div class="col-12 col-md-6">
            <a href="index.php?halaman=wali_murid&filter=semua"
               class="btn btn-light border w-100 py-2 rounded-3 small fw-semibold">
              <i class="bi bi-people me-1"></i> Lihat Semua Data Wali Murid (<?= count($semuaWali); ?>)
            </a>
          </div>
        </div>

        <?php if ($filterWali !== ''): ?>
          <div class="mt-4 pt-3 border-top">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <h3 class="h6 fw-bold text-tosca-dark mb-0">
                Daftar Wali Murid (<?= count($waliTampil); ?>)
              </h3>
              <a href="index.php?halaman=wali_murid" class="btn btn-sm btn-outline-secondary">Tutup Daftar</a>
            </div>

            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    <th style="width: 50px;">No</th>
                    <th>ID Wali</th>
                    <th>Nama Wali Murid</th>
                    <th>No. HP / Kontak</th>
                    <th>Siswa / Anak</th>
                    <th>Kelas Anak</th>
                    <th class="text-end" style="width: 150px;">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if ($waliTampil === []): ?>
                    <tr>
                      <td colspan="7" class="text-center text-muted py-3">Belum ada data wali murid pada pilihan ini.</td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($waliTampil as $idxW => $wItem): ?>
                      <tr>
                        <td><?= $idxW + 1; ?></td>
                        <td class="fw-semibold"><?= $escape($wItem['id_wali_tampil']); ?></td>
                        <td class="fw-semibold text-tosca-dark"><?= $escape($wItem['nama_wali']); ?></td>
                        <td><?= $wItem['no_hp'] !== '' ? $escape($wItem['no_hp']) : '<span class="text-muted">-</span>'; ?></td>
                        <td><?= $escape($wItem['info_anak']); ?></td>
                        <td><?= $escape($wItem['kelas_label']); ?></td>
                        <td class="text-end">
                          <div class="d-inline-flex gap-1">
                            <button
                              type="button"
                              class="btn btn-sm btn-outline-tosca"
                              data-bs-toggle="modal"
                              data-bs-target="#modalEditWaliMurid"
                              data-id="<?= $escape($wItem['id']); ?>"
                              data-kode="<?= $escape($wItem['kode_wali_raw']); ?>"
                              data-nama="<?= $escape($wItem['nama_wali']); ?>"
                              data-hp="<?= $escape($wItem['no_hp']); ?>"
                              data-siswa-id="<?= $escape($wItem['siswa_id']); ?>"
                              data-kelas-id="<?= $escape($wItem['kelas_id']); ?>"
                              title="Edit"
                            >Edit</button>

                            <form method="POST" class="d-inline" onsubmit="return confirm('Hapus data wali murid ini?');">
                              <?= $tokenCsrf; ?>
                              <input type="hidden" name="aksi_wali" value="hapus">
                              <input type="hidden" name="id_wali" value="<?= $escape($wItem['id']); ?>">
                              <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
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
        <?php endif; ?>
      </div>
    </section>
  <?php else: ?>
    <section class="card akademika-card border-0 rounded-4">
      <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
          <div>
            <h2 class="h6 fw-bold text-tosca-dark mb-1">
              Daftar Semua Data Wali Murid (<?= count($waliTampil); ?>)
            </h2>
            <p class="text-muted small mb-0">Seluruh data wali murid dari semua tingkat dan rombel kelas.</p>
          </div>
          <a href="index.php?halaman=wali_murid" class="btn btn-sm btn-outline-secondary rounded-3">
            &larr; Kembali ke Menu Wali Murid
          </a>
        </div>

        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th style="width: 50px;">No</th>
                <th>ID Wali</th>
                <th>Nama Wali Murid</th>
                <th>No. HP / Kontak</th>
                <th>Siswa / Anak</th>
                <th>Kelas Anak</th>
                <th class="text-end" style="width: 150px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($waliTampil === []): ?>
                <tr>
                  <td colspan="7" class="text-center text-muted py-4">Belum ada data wali murid yang tersimpan.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($waliTampil as $idxW => $wItem): ?>
                  <tr>
                    <td><?= $idxW + 1; ?></td>
                    <td class="fw-semibold"><?= $escape($wItem['id_wali_tampil']); ?></td>
                    <td class="fw-semibold text-tosca-dark"><?= $escape($wItem['nama_wali']); ?></td>
                    <td><?= $wItem['no_hp'] !== '' ? $escape($wItem['no_hp']) : '<span class="text-muted">-</span>'; ?></td>
                    <td><?= $escape($wItem['info_anak']); ?></td>
                    <td><?= $escape($wItem['kelas_label']); ?></td>
                    <td class="text-end">
                      <div class="d-inline-flex gap-1">
                        <button
                          type="button"
                          class="btn btn-sm btn-outline-tosca"
                          data-bs-toggle="modal"
                          data-bs-target="#modalEditWaliMurid"
                          data-id="<?= $escape($wItem['id']); ?>"
                          data-kode="<?= $escape($wItem['kode_wali_raw']); ?>"
                          data-nama="<?= $escape($wItem['nama_wali']); ?>"
                          data-hp="<?= $escape($wItem['no_hp']); ?>"
                          data-siswa-id="<?= $escape($wItem['siswa_id']); ?>"
                          data-kelas-id="<?= $escape($wItem['kelas_id']); ?>"
                          title="Edit"
                        >Edit</button>

                        <form method="POST" class="d-inline" onsubmit="return confirm('Hapus data wali murid ini?');">
                          <?= $tokenCsrf; ?>
                          <input type="hidden" name="aksi_wali" value="hapus">
                          <input type="hidden" name="id_wali" value="<?= $escape($wItem['id']); ?>">
                          <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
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
  <?php endif; ?>
</div>

<!-- Modal Edit Wali Murid -->
<div class="modal fade" id="modalEditWaliMurid" tabindex="-1" aria-labelledby="modalEditWaliMuridLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-tosca-gradient text-tosca-dark">
        <h5 class="modal-title fw-bold" id="modalEditWaliMuridLabel">
          <i class="bi bi-pencil-square me-2"></i>Edit Data Wali Murid
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>

      <form method="POST">
        <div class="modal-body row g-3 p-4">
          <?= $tokenCsrf; ?>
          <input type="hidden" name="aksi_wali" value="edit">
          <input type="hidden" name="id_wali" id="editIdWaliPk">

          <div class="col-12 col-md-4">
            <label for="editKodeWaliInput" class="form-label small fw-semibold text-tosca-dark">ID Wali Murid</label>
            <input type="text" id="editKodeWaliInput" name="id_wali_murid" class="form-control" placeholder="Contoh: WM001">
          </div>

          <div class="col-12 col-md-4">
            <label for="editNamaWaliInput" class="form-label small fw-semibold text-tosca-dark">Nama Wali Murid <span class="text-danger">*</span></label>
            <input type="text" id="editNamaWaliInput" name="nama_wali" class="form-control" required>
          </div>

          <div class="col-12 col-md-4">
            <label for="editNoHpWaliInput" class="form-label small fw-semibold text-tosca-dark">No. HP / Kontak</label>
            <input type="text" id="editNoHpWaliInput" name="no_hp" class="form-control" placeholder="Contoh: 081234567890">
          </div>

          <div class="col-12 col-md-6">
            <label for="editSiswaWaliSelect" class="form-label small fw-semibold text-tosca-dark">Siswa / Anak</label>
            <select id="editSiswaWaliSelect" name="siswa_id" class="form-select">
              <option value="">-- Pilih Siswa --</option>
              <?php foreach ($daftarSiswa as $swOpt): ?>
                <?php $swIdOpt = (string) $swOpt['id']; ?>
                <option value="<?= $escape($swIdOpt); ?>" data-kelas-id="<?= $escape((string) $swOpt['kelas_id']); ?>">
                  <?= $escape((string) $swOpt['nama_siswa']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-12 col-md-6">
            <label for="editKelasWaliSelect" class="form-label small fw-semibold text-tosca-dark">Kelas Anak</label>
            <select id="editKelasWaliSelect" name="kelas_id" class="form-select">
              <option value="">-- Pilih Kelas --</option>
              <?php foreach ($daftarKelas as $klOpt): ?>
                <?php $klIdOpt = (string) $klOpt['id']; ?>
                <option value="<?= $escape($klIdOpt); ?>">
                  <?= $escape((string) $klOpt['nama_kelas']); ?>
                </option>
              <?php endforeach; ?>
            </select>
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
  const selectSiswa = document.getElementById('siswaWaliSelect');
  const selectKelas = document.getElementById('kelasWaliSelect');
  if (selectSiswa && selectKelas) {
    selectSiswa.addEventListener('change', function () {
      const opt = selectSiswa.options[selectSiswa.selectedIndex];
      const kId = opt ? (opt.getAttribute('data-kelas-id') || '') : '';
      if (kId !== '') {
        selectKelas.value = kId;
      }
    });
  }

  const modalEditWali = document.getElementById('modalEditWaliMurid');
  const editSiswaSelect = document.getElementById('editSiswaWaliSelect');
  const editKelasSelect = document.getElementById('editKelasWaliSelect');

  if (editSiswaSelect && editKelasSelect) {
    editSiswaSelect.addEventListener('change', function () {
      const opt = editSiswaSelect.options[editSiswaSelect.selectedIndex];
      const kId = opt ? (opt.getAttribute('data-kelas-id') || '') : '';
      if (kId !== '') {
        editKelasSelect.value = kId;
      }
    });
  }

  if (modalEditWali) {
    modalEditWali.addEventListener('show.bs.modal', function (event) {
      const tombol = event.relatedTarget;
      if (!tombol) return;

      document.getElementById('editIdWaliPk').value = tombol.getAttribute('data-id') || '';
      document.getElementById('editKodeWaliInput').value = tombol.getAttribute('data-kode') || '';
      document.getElementById('editNamaWaliInput').value = tombol.getAttribute('data-nama') || '';
      document.getElementById('editNoHpWaliInput').value = tombol.getAttribute('data-hp') || '';
      if (editSiswaSelect) editSiswaSelect.value = tombol.getAttribute('data-siswa-id') || '';
      if (editKelasSelect) editKelasSelect.value = tombol.getAttribute('data-kelas-id') || '';
    });
  }
});
</script>