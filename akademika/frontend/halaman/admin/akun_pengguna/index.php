<?php

declare(strict_types=1);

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

$formatIdGuru = static function (string $idBaris, int $urutanFallback): string {
    $bersih = trim($idBaris);
    if ($bersih !== '') {
        if (preg_match('/^G[-_]?(\d+)$/i', $bersih, $m)) {
            return 'G' . str_pad((string) (int) $m[1], 3, '0', STR_PAD_LEFT);
        }
        if (!ctype_digit($bersih)) {
            return strtoupper($bersih);
        }
    }
    return 'G' . str_pad((string) max(1, $urutanFallback), 3, '0', STR_PAD_LEFT);
};

$formatKodeWali = static function (string $idBaris): string {
    $bersih = trim($idBaris);
    if ($bersih === '') {
        return '';
    }
    if (preg_match('/^WM[-_]?(\d+)$/i', $bersih, $m)) {
        $num = (int) $m[1];
        if ($num < 1001) {
            $num = 1000 + $num;
        }
        return 'WM-' . $num;
    }
    if (ctype_digit($bersih)) {
        $num = (int) $bersih;
        if ($num < 1001) {
            $num = 1000 + $num;
        }
        return 'WM-' . $num;
    }
    return strtoupper($bersih);
};

$normalisasiRole = static function (mixed $rawRole): string {
    if (is_array($rawRole)) {
        $rawRole = implode(',', array_map('strval', $rawRole));
    }
    $teks = trim((string) $rawRole);
    if ($teks === '') {
        return '';
    }

    if (str_starts_with($teks, '[')) {
        $decoded = json_decode($teks, true);
        if (is_array($decoded) && $decoded !== []) {
            $teks = (string) ($decoded[0] ?? '');
        }
    }

    if (str_contains($teks, ',')) {
        $parts = array_map('trim', explode(',', $teks));
        $teks  = (string) ($parts[0] ?? '');
    }

    $bersih = strtolower(trim($teks, " \t\n\r\0\x0B\"'"));
    $bersih = str_replace(['-', ' '], '_', $bersih);

    return match ($bersih) {
        'guru', 'teacher'                                => 'guru',
        'wali_murid', 'walimurid', 'wali', 'orang_tua'   => 'wali_murid',
        'kepala_sekolah', 'kepsek', 'headmaster'         => 'kepala_sekolah',
        'admin', 'administrator'                         => 'admin',
        default                                          => $bersih,
    };
};

$formatLabelPeran = static function (string $role) use ($normalisasiRole): string {
    $norm = $normalisasiRole($role);
    return match ($norm) {
        'guru'           => 'Guru',
        'wali_murid'     => 'Wali Murid',
        'kepala_sekolah' => 'Kepala Sekolah',
        'admin'          => 'Admin',
        default          => $norm !== '' ? ucwords(str_replace('_', ' ', $norm)) : '-',
    };
};

// Deteksi struktur tabel guru
$guruMeta = [
    'tersedia' => false,
    'tabel'    => 'guru',
    'pk'       => null,
    'kode'     => null,
    'nama'     => null,
    'user_id'  => null,
    'items'    => [],
    'by_id'    => [],
];

if ($adaTabel($pdo, 'guru')) {
    $kolG  = $ambilKolom($pdo, 'guru');
    $pkG   = $pilihKolom($kolG, ['id', 'id_guru']);
    $kodeG = $pilihKolom($kolG, ['id_guru', 'kode_guru', 'username']);
    $namaG = $pilihKolom($kolG, ['nama_guru', 'nama_lengkap', 'nama']);
    $uidG  = in_array('user_id', $kolG, true) ? 'user_id' : null;

    if ($pkG !== null && $namaG !== null) {
        try {
            $sqlG = "SELECT `{$pkG}` AS `id`, "
                . ($kodeG !== null ? "`{$kodeG}` AS `kode`" : "'' AS `kode`") . ", "
                . "`{$namaG}` AS `nama`, "
                . ($uidG !== null ? "`{$uidG}` AS `user_id`" : "NULL AS `user_id`")
                . " FROM `guru` ORDER BY `{$namaG}` ASC, `{$pkG}` ASC";
            $rowsG  = $pdo->query($sqlG)?->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $itemsG = [];
            $byIdG  = [];
            foreach ($rowsG as $idxG => $r) {
                $idStr = trim((string) ($r['id'] ?? ''));
                $nmStr = trim((string) ($r['nama'] ?? ''));
                if ($idStr !== '' && $nmStr !== '') {
                    $kdRaw = trim((string) ($r['kode'] ?? ''));
                    $kdStr = $formatIdGuru($kdRaw !== '' ? $kdRaw : $idStr, $idxG + 1);
                    $item = [
                        'id'   => $idStr,
                        'kode' => $kdStr,
                        'nama' => $nmStr,
                    ];
                    $itemsG[]      = $item;
                    $byIdG[$idStr] = $item;
                }
            }
            $guruMeta = [
                'tersedia' => true,
                'tabel'    => 'guru',
                'pk'       => $pkG,
                'kode'     => $kodeG,
                'nama'     => $namaG,
                'user_id'  => $uidG,
                'items'    => $itemsG,
                'by_id'    => $byIdG,
            ];
        } catch (Throwable) {
            // Biarkan kosong bila gagal
        }
    }
}

// Peta data siswa untuk mengambil Nama Anak & ID Anak (NIS)
$siswaInfoById = [];
if ($adaTabel($pdo, 'siswa')) {
    try {
        $kolS  = $ambilKolom($pdo, 'siswa');
        $pkS   = $pilihKolom($kolS, ['id', 'id_siswa']);
        $namaS = $pilihKolom($kolS, ['nama_siswa', 'nama_lengkap', 'nama']);
        $nisS  = $pilihKolom($kolS, ['nis', 'nisn', 'kode_siswa']);

        if ($pkS !== null) {
            $selS = ["`{$pkS}` AS `id`"];
            $selS[] = $namaS !== null ? "`{$namaS}` AS `nama_siswa`" : "'' AS `nama_siswa`";
            $selS[] = $nisS !== null ? "`{$nisS}` AS `nis`" : "'' AS `nis`";

            $rowsS = $pdo->query('SELECT ' . implode(', ', $selS) . ' FROM `siswa`')?->fetchAll(PDO::FETCH_ASSOC) ?: [];
            foreach ($rowsS as $rs) {
                $sidStr = trim((string) ($rs['id'] ?? ''));
                if ($sidStr !== '') {
                    $nisVal = trim((string) ($rs['nis'] ?? ''));
                    $siswaInfoById[$sidStr] = [
                        'nama'    => trim((string) ($rs['nama_siswa'] ?? '')),
                        'id_anak' => $nisVal !== '' ? $nisVal : $sidStr,
                    ];
                }
            }
        }
    } catch (Throwable) {
        $siswaInfoById = [];
    }
}

// Relasi tambahan wali_murid_siswa jika tersedia
$siswaIdsByWali = [];
if ($adaTabel($pdo, 'wali_murid_siswa')) {
    try {
        $kolWms  = $ambilKolom($pdo, 'wali_murid_siswa');
        $kolWmsW = $pilihKolom($kolWms, ['wali_murid_id', 'id_wali_murid', 'id_wali']);
        $kolWmsS = $pilihKolom($kolWms, ['siswa_id', 'id_siswa']);
        if ($kolWmsW !== null && $kolWmsS !== null) {
            $rowsWms = $pdo->query("SELECT `{$kolWmsW}` AS `wid`, `{$kolWmsS}` AS `sid` FROM `wali_murid_siswa`")?->fetchAll(PDO::FETCH_ASSOC) ?: [];
            foreach ($rowsWms as $rwms) {
                $widK = trim((string) ($rwms['wid'] ?? ''));
                $sidK = trim((string) ($rwms['sid'] ?? ''));
                if ($widK !== '' && $sidK !== '') {
                    $siswaIdsByWali[$widK][] = $sidK;
                }
            }
        }
    } catch (Throwable) {
        $siswaIdsByWali = [];
    }
}

// Deteksi struktur tabel wali_murid (fallback ke siswa bila wali_murid belum ada)
$waliMeta = [
    'tersedia' => false,
    'tabel'    => null,
    'pk'       => null,
    'kode'     => null,
    'nama'     => null,
    'user_id'  => null,
    'items'    => [],
    'by_id'    => [],
];

foreach (['wali_murid', 'wali', 'orang_tua', 'siswa'] as $tblW) {
    if (!$adaTabel($pdo, $tblW)) {
        continue;
    }
    $kolW     = $ambilKolom($pdo, $tblW);
    $pkW      = $pilihKolom($kolW, ['id', 'id_wali_murid', 'id_wali', 'id_siswa']);
    $kodeW    = $pilihKolom($kolW, ['kode_wali', 'id_wali', 'id_wali_murid', 'kode_wali_murid', 'nik', 'nis', 'nisn', 'no_hp', 'telepon', 'username']);
    $namaW    = $pilihKolom($kolW, ['nama_wali', 'nama_wali_murid', 'nama_lengkap', 'nama', 'nama_siswa']);
    $uidW     = in_array('user_id', $kolW, true) ? 'user_id' : null;
    $siswaIdW = $pilihKolom($kolW, ['siswa_id', 'id_siswa', 'anak_id']);
    $anakNmW  = $pilihKolom($kolW, ['nama_siswa', 'nama_anak', 'siswa', 'anak']);
    $anakIdW  = $pilihKolom($kolW, ['nis_siswa', 'nis', 'kode_siswa']);

    if ($pkW !== null && $namaW !== null) {
        try {
            $selW = [
                "`{$pkW}` AS `id`",
                $kodeW !== null ? "`{$kodeW}` AS `kode`" : "'' AS `kode`",
                "`{$namaW}` AS `nama`",
                $uidW !== null ? "`{$uidW}` AS `user_id`" : "NULL AS `user_id`",
                $siswaIdW !== null ? "`{$siswaIdW}` AS `siswa_id`" : "'' AS `siswa_id`",
                $anakNmW !== null ? "`{$anakNmW}` AS `anak_nama_db`" : "'' AS `anak_nama_db`",
                $anakIdW !== null ? "`{$anakIdW}` AS `anak_id_db`" : "'' AS `anak_id_db`",
            ];

            $sqlW   = 'SELECT ' . implode(', ', $selW) . " FROM `{$tblW}` ORDER BY `{$namaW}` ASC, `{$pkW}` ASC";
            $rowsW  = $pdo->query($sqlW)?->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $itemsW = [];
            $byIdW  = [];

            foreach ($rowsW as $r) {
                $idStr = trim((string) ($r['id'] ?? ''));
                $nmStr = trim((string) ($r['nama'] ?? ''));
                if ($idStr !== '' && $nmStr !== '') {
                    $kdRaw = trim((string) ($r['kode'] ?? ''));
                    $kdStr = ($tblW === 'wali_murid')
                        ? $formatKodeWali($kdRaw !== '' ? $kdRaw : $idStr)
                        : ($kdRaw !== '' ? $kdRaw : $idStr);

                    $kandidatSid = [];
                    $directSid   = trim((string) ($r['siswa_id'] ?? ''));
                    if ($directSid !== '' && $directSid !== '0') {
                        $kandidatSid[] = $directSid;
                    }
                    foreach ($siswaIdsByWali[$idStr] ?? [] as $sidRel) {
                        if (!in_array($sidRel, $kandidatSid, true)) {
                            $kandidatSid[] = $sidRel;
                        }
                    }

                    $infoAnakParts = [];
                    foreach ($kandidatSid as $sidItem) {
                        if (isset($siswaInfoById[$sidItem])) {
                            $nmA = $siswaInfoById[$sidItem]['nama'];
                            $idA = $siswaInfoById[$sidItem]['id_anak'];
                            $labelSatuan = trim(($nmA !== '' ? $nmA : 'Siswa') . ($idA !== '' ? ' (ID: ' . $idA . ')' : ''));
                            if ($labelSatuan !== '' && !in_array($labelSatuan, $infoAnakParts, true)) {
                                $infoAnakParts[] = $labelSatuan;
                            }
                        }
                    }

                    $anakDbNama = trim((string) ($r['anak_nama_db'] ?? ''));
                    $anakDbId   = trim((string) ($r['anak_id_db'] ?? ''));
                    if ($infoAnakParts === [] && ($anakDbNama !== '' || $anakDbId !== '')) {
                        $infoAnakParts[] = trim(($anakDbNama !== '' ? $anakDbNama : 'Anak') . ($anakDbId !== '' ? ' (ID: ' . $anakDbId . ')' : ''));
                    }

                    $infoAnakTeks = $infoAnakParts !== [] ? implode(', ', $infoAnakParts) : '-';

                    $item = [
                        'id'        => $idStr,
                        'kode'      => $kdStr,
                        'nama'      => $nmStr,
                        'info_anak' => $infoAnakTeks,
                    ];
                    $itemsW[]      = $item;
                    $byIdW[$idStr] = $item;
                }
            }
            $waliMeta = [
                'tersedia' => true,
                'tabel'    => $tblW,
                'pk'       => $pkW,
                'kode'     => $kodeW,
                'nama'     => $namaW,
                'user_id'  => $uidW,
                'items'    => $itemsW,
                'by_id'    => $byIdW,
            ];
            break;
        } catch (Throwable) {
            // Coba kandidat berikutnya
        }
    }
}

$pesanBuatAkun = null;
$tipeAlert     = 'info';

$roleDipilih     = $normalisasiRole($_POST['role'] ?? 'guru');
$idGuruDipilih   = trim((string) ($_POST['referensi_guru_id'] ?? ''));
$idWaliDipilih   = trim((string) ($_POST['referensi_wali_id'] ?? ''));
$infoAnakInput   = trim((string) ($_POST['info_anak_wali'] ?? ''));
$namaManualInput = trim((string) ($_POST['nama_lengkap'] ?? ''));
$usernameInput   = trim((string) ($_POST['username'] ?? ''));
$passwordInput   = (string) ($_POST['password'] ?? '');

if ($roleDipilih === 'wali_murid' && $idWaliDipilih !== '' && isset($waliMeta['by_id'][$idWaliDipilih]) && $infoAnakInput === '') {
    $infoAnakInput = (string) ($waliMeta['by_id'][$idWaliDipilih]['info_anak'] ?? '');
}

$lihatPeran = isset($_GET['lihat_peran']) && is_string($_GET['lihat_peran'])
    ? $normalisasiRole($_GET['lihat_peran'])
    : '';
if (!in_array($lihatPeran, ['guru', 'wali_murid', 'kepala_sekolah', 'admin'], true)) {
    $lihatPeran = '';
}

if (!in_array($roleDipilih, ['guru', 'wali_murid', 'kepala_sekolah', 'admin'], true)) {
    $roleDipilih = 'guru';
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $tokenValid = true;
    if (function_exists('validasiTokenKeamanan')) {
        $tokenPost  = isset($_POST['token_keamanan_form']) && is_string($_POST['token_keamanan_form'])
            ? $_POST['token_keamanan_form']
            : null;
        $tokenValid = (bool) validasiTokenKeamanan($tokenPost);
    }

    $aksiPost = trim((string) ($_POST['aksi'] ?? ''));

    if (!$tokenValid) {
        $pesanBuatAkun = 'Token keamanan tidak valid. Silakan muat ulang halaman dan coba lagi.';
        $tipeAlert     = 'danger';
    } elseif ($aksiPost === 'edit_akun' && $adaTabel($pdo, 'users')) {
        $idAkunEdit   = trim((string) ($_POST['user_id'] ?? ''));
        $unameEdit    = trim((string) ($_POST['username'] ?? ''));
        $namaEdit     = trim((string) ($_POST['nama_lengkap'] ?? ''));
        $passBaruEdit = (string) ($_POST['password_baru'] ?? '');

        if ($idAkunEdit === '' || !ctype_digit($idAkunEdit) || $unameEdit === '' || $namaEdit === '') {
            $pesanBuatAkun = 'ID akun, Username / ID, dan Nama Lengkap wajib diisi.';
            $tipeAlert     = 'danger';
        } elseif ($passBaruEdit !== '' && strlen($passBaruEdit) < 4) {
            $pesanBuatAkun = 'Password baru minimal 4 karakter.';
            $tipeAlert     = 'danger';
        } else {
            try {
                $kolUsers  = $ambilKolom($pdo, 'users');
                $kolPkUser = $pilihKolom($kolUsers, ['id', 'id_user']);
                if ($kolPkUser === null) {
                    throw new RuntimeException('Primary key tabel users tidak ditemukan.');
                }

                $setParts = [];
                $params   = [':uid' => (int) $idAkunEdit];

                if (in_array('username', $kolUsers, true)) {
                    $setParts[]   = '`username` = :u';
                    $params[':u'] = $unameEdit;
                }
                if (in_array('nama_lengkap', $kolUsers, true)) {
                    $setParts[]   = '`nama_lengkap` = :n';
                    $params[':n'] = $namaEdit;
                } elseif (in_array('nama', $kolUsers, true)) {
                    $setParts[]   = '`nama` = :n';
                    $params[':n'] = $namaEdit;
                }
                if ($passBaruEdit !== '' && in_array('password', $kolUsers, true)) {
                    $setParts[]   = '`password` = :p';
                    $params[':p'] = password_hash($passBaruEdit, PASSWORD_DEFAULT);
                }

                if ($setParts === []) {
                    throw new RuntimeException('Struktur kolom tabel users tidak dikenali.');
                }

                $stmtUpd = $pdo->prepare('UPDATE `users` SET ' . implode(', ', $setParts) . " WHERE `{$kolPkUser}` = :uid");
                $stmtUpd->execute($params);

                $pesanBuatAkun = 'Data akun berhasil diperbarui.';
                $tipeAlert     = 'success';
            } catch (Throwable $e) {
                $pesanBuatAkun = 'Gagal memperbarui akun: ' . $e->getMessage();
                $tipeAlert     = 'danger';
            }
        }
    } elseif ($aksiPost === 'hapus_akun' && $adaTabel($pdo, 'users')) {
        $idAkunHapus = trim((string) ($_POST['user_id'] ?? ''));
        if ($idAkunHapus === '' || !ctype_digit($idAkunHapus)) {
            $pesanBuatAkun = 'ID akun tidak valid.';
            $tipeAlert     = 'danger';
        } else {
            try {
                $kolUsers  = $ambilKolom($pdo, 'users');
                $kolPkUser = $pilihKolom($kolUsers, ['id', 'id_user']);
                if ($kolPkUser === null) {
                    throw new RuntimeException('Primary key tabel users tidak ditemukan.');
                }

                $pdo->beginTransaction();

                if ($guruMeta['tersedia'] && !empty($guruMeta['user_id'])) {
                    $stmtLepasG = $pdo->prepare("UPDATE `guru` SET `{$guruMeta['user_id']}` = NULL WHERE `{$guruMeta['user_id']}` = :uid");
                    $stmtLepasG->execute([':uid' => (int) $idAkunHapus]);
                }

                if ($waliMeta['tersedia'] && !empty($waliMeta['tabel']) && !empty($waliMeta['user_id'])) {
                    $stmtLepasW = $pdo->prepare("UPDATE `{$waliMeta['tabel']}` SET `{$waliMeta['user_id']}` = NULL WHERE `{$waliMeta['user_id']}` = :uid");
                    $stmtLepasW->execute([':uid' => (int) $idAkunHapus]);
                }

                if ($adaTabel($pdo, 'user_roles')) {
                    $kolUrH = $ambilKolom($pdo, 'user_roles');
                    if (in_array('user_id', $kolUrH, true)) {
                        $stmtDelUr = $pdo->prepare('DELETE FROM `user_roles` WHERE `user_id` = :uid');
                        $stmtDelUr->execute([':uid' => (int) $idAkunHapus]);
                    }
                }

                $stmtDelU = $pdo->prepare("DELETE FROM `users` WHERE `{$kolPkUser}` = :uid");
                $stmtDelU->execute([':uid' => (int) $idAkunHapus]);

                $pdo->commit();
                $pesanBuatAkun = 'Akun pengguna berhasil dihapus.';
                $tipeAlert     = 'success';
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $pesanBuatAkun = 'Gagal menghapus akun: ' . $e->getMessage();
                $tipeAlert     = 'danger';
            }
        }
    } elseif ($aksiPost === 'buat_akun') {
        if (!$adaTabel($pdo, 'users')) {
            $pesanBuatAkun = 'Tabel users belum tersedia di database.';
            $tipeAlert     = 'danger';
        } else {
            $dataReferensi = null;
            $metaAktif     = null;
            $idReferensi   = '';

            if ($roleDipilih === 'guru') {
                $metaAktif   = $guruMeta;
                $idReferensi = $idGuruDipilih;

                if ($idReferensi === '' || strtolower($idReferensi) === 'tidak_ada' || !isset($guruMeta['by_id'][$idReferensi])) {
                    $pesanBuatAkun = 'Akun guru hanya dapat dibuat untuk data guru yang sudah terdaftar.';
                    $tipeAlert     = 'danger';
                } else {
                    $dataReferensi = $guruMeta['by_id'][$idReferensi];
                }
            } elseif ($roleDipilih === 'wali_murid') {
                $metaAktif   = $waliMeta;
                $idReferensi = $idWaliDipilih;

                if ($idReferensi === '' || strtolower($idReferensi) === 'tidak_ada' || !isset($waliMeta['by_id'][$idReferensi])) {
                    $pesanBuatAkun = 'Akun wali murid hanya dapat dibuat untuk data wali murid yang sudah terdaftar.';
                    $tipeAlert     = 'danger';
                } else {
                    $dataReferensi = $waliMeta['by_id'][$idReferensi];
                }
            } else {
                $namaFallbackPeran = $formatLabelPeran($roleDipilih);
                $namaFinalOtomatis = $namaManualInput !== ''
                    ? $namaManualInput
                    : ($usernameInput !== '' ? $usernameInput : $namaFallbackPeran);

                $dataReferensi = [
                    'id'   => '',
                    'kode' => '',
                    'nama' => $namaFinalOtomatis,
                ];
            }

            if ($pesanBuatAkun === null && $dataReferensi !== null) {
                $namaFinal     = $dataReferensi['nama'];
                $kodeFinal     = preg_replace('/\s+/', '', (string) ($dataReferensi['kode'] ?? '')) ?? '';
                $usernameFinal = $usernameInput !== ''
                    ? $usernameInput
                    : ($kodeFinal !== '' ? $kodeFinal : strtolower(preg_replace('/[^a-zA-Z0-9._]/', '', $roleDipilih !== '' ? $roleDipilih : $namaFinal) ?? 'user'));
                $passwordFinal = $passwordInput !== '' ? $passwordInput : $usernameFinal;

                if ($usernameFinal === '') {
                    $pesanBuatAkun = 'Username / ID tidak boleh kosong.';
                    $tipeAlert     = 'danger';
                } elseif (strlen($passwordFinal) < 4) {
                    $pesanBuatAkun = 'Password minimal 4 karakter.';
                    $tipeAlert     = 'danger';
                } else {
                    try {
                        $kolUsers = $ambilKolom($pdo, 'users');
                        $pdo->beginTransaction();

                        if (in_array('username', $kolUsers, true)) {
                            $stmtCek = $pdo->prepare('SELECT 1 FROM `users` WHERE `username` = :u LIMIT 1');
                            $stmtCek->execute([':u' => $usernameFinal]);
                            if ($stmtCek->fetchColumn()) {
                                throw new RuntimeException("Username / ID '{$usernameFinal}' sudah digunakan.");
                            }
                        }

                        $insertCols = [];
                        $insertVals = [];
                        $paramsU    = [];

                        if (in_array('username', $kolUsers, true)) {
                            $insertCols[]         = '`username`';
                            $insertVals[]         = ':username';
                            $paramsU[':username'] = $usernameFinal;
                        }
                        if (in_array('password', $kolUsers, true)) {
                            $insertCols[]         = '`password`';
                            $insertVals[]         = ':password';
                            $paramsU[':password'] = password_hash($passwordFinal, PASSWORD_DEFAULT);
                        }
                        if (in_array('nama_lengkap', $kolUsers, true)) {
                            $insertCols[]             = '`nama_lengkap`';
                            $insertVals[]             = ':nama_lengkap';
                            $paramsU[':nama_lengkap'] = $namaFinal;
                        } elseif (in_array('nama', $kolUsers, true)) {
                            $insertCols[]     = '`nama`';
                            $insertVals[]     = ':nama';
                            $paramsU[':nama'] = $namaFinal;
                        }

                        foreach (['role', 'role_aktif', 'daftar_role', 'level', 'hak_akses'] as $kolRoleCek) {
                            if (in_array($kolRoleCek, $kolUsers, true)) {
                                $paramKey           = ':' . $kolRoleCek;
                                $insertCols[]       = "`{$kolRoleCek}`";
                                $insertVals[]       = $paramKey;
                                $paramsU[$paramKey] = $roleDipilih;
                            }
                        }

                        if (in_array('status_akun', $kolUsers, true)) {
                            $insertCols[]              = '`status_akun`';
                            $insertVals[]              = ':status_akun';
                            $paramsU[':status_akun'] = 'aktif';
                        }

                        if (in_array('status_aktif', $kolUsers, true)) {
                            $insertCols[]               = '`status_aktif`';
                            $insertVals[]               = ':status_aktif';
                            $paramsU[':status_aktif'] = 1;
                        }

                        if ($insertCols === []) {
                            throw new RuntimeException('Struktur kolom tabel users tidak dikenali.');
                        }

                        $sqlInsU  = 'INSERT INTO `users` (' . implode(', ', $insertCols) . ') VALUES (' . implode(', ', $insertVals) . ')';
                        $stmtInsU = $pdo->prepare($sqlInsU);
                        $stmtInsU->execute($paramsU);
                        $newUserId = (int) $pdo->lastInsertId();

                        // Sinkronkan relasi ke tabel roles & user_roles bila tersedia
                        if ($newUserId > 0 && $adaTabel($pdo, 'roles') && $adaTabel($pdo, 'user_roles')) {
                            $kolRoles = $ambilKolom($pdo, 'roles');
                            $pkRole   = $pilihKolom($kolRoles, ['id', 'id_role']);
                            $namaRole = $pilihKolom($kolRoles, ['nama_role', 'role', 'nama']);

                            if ($pkRole !== null && $namaRole !== null) {
                                $stmtCariRole = $pdo->prepare(
                                    "SELECT `{$pkRole}` FROM `roles` WHERE LOWER(REPLACE(TRIM(`{$namaRole}`), ' ', '_')) = :r LIMIT 1"
                                );
                                $stmtCariRole->execute([':r' => $roleDipilih]);
                                $roleIdKetemu = $stmtCariRole->fetchColumn();

                                if ($roleIdKetemu !== false && $roleIdKetemu !== null) {
                                    $kolUr = $ambilKolom($pdo, 'user_roles');
                                    if (in_array('user_id', $kolUr, true) && in_array('role_id', $kolUr, true)) {
                                        $stmtCekUr = $pdo->prepare(
                                            'SELECT 1 FROM `user_roles` WHERE `user_id` = :uid AND `role_id` = :rid LIMIT 1'
                                        );
                                        $stmtCekUr->execute([
                                            ':uid' => $newUserId,
                                            ':rid' => (int) $roleIdKetemu,
                                        ]);
                                        if (!$stmtCekUr->fetchColumn()) {
                                            $stmtInsUr = $pdo->prepare(
                                                'INSERT INTO `user_roles` (`user_id`, `role_id`) VALUES (:uid, :rid)'
                                            );
                                            $stmtInsUr->execute([
                                                ':uid' => $newUserId,
                                                ':rid' => (int) $roleIdKetemu,
                                            ]);
                                        }
                                    }
                                }
                            }
                        }

                        if (
                            in_array($roleDipilih, ['guru', 'wali_murid'], true)
                            && is_array($metaAktif)
                            && !empty($metaAktif['tabel'])
                            && !empty($metaAktif['pk'])
                            && !empty($metaAktif['user_id'])
                            && $newUserId > 0
                        ) {
                            $tblRef   = (string) $metaAktif['tabel'];
                            $pkRef    = (string) $metaAktif['pk'];
                            $uidRef   = (string) $metaAktif['user_id'];
                            $stmtLink = $pdo->prepare("UPDATE `{$tblRef}` SET `{$uidRef}` = :uid WHERE `{$pkRef}` = :rid");
                            $stmtLink->execute([
                                ':uid' => $newUserId,
                                ':rid' => $idReferensi,
                            ]);

                            if ($stmtLink->rowCount() === 0 && !empty($metaAktif['kode']) && $kodeFinal !== '') {
                                $kodeCol      = (string) $metaAktif['kode'];
                                $stmtLinkKode = $pdo->prepare("UPDATE `{$tblRef}` SET `{$uidRef}` = :uid WHERE `{$kodeCol}` = :kd");
                                $stmtLinkKode->execute([
                                    ':uid' => $newUserId,
                                    ':kd'  => $kodeFinal,
                                ]);
                            }
                        }

                        $pdo->commit();
                        $pesanBuatAkun = 'Akun ' . $formatLabelPeran($roleDipilih) . " untuk '{$namaFinal}' (Username / ID: {$usernameFinal}) berhasil dibuat.";
                        $tipeAlert     = 'success';

                        $idGuruDipilih   = '';
                        $idWaliDipilih   = '';
                        $infoAnakInput   = '';
                        $namaManualInput = '';
                        $usernameInput   = '';
                        $passwordInput   = '';
                    } catch (Throwable $e) {
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }
                        $pesanBuatAkun = 'Gagal membuat akun: ' . $e->getMessage();
                        $tipeAlert     = 'danger';
                    }
                }
            }
        }
    }
}

// Ambil daftar akun & hitung per peran
$daftarAkunTerbuat = [];
$hitungPerPeran    = [
    'guru'           => 0,
    'wali_murid'     => 0,
    'kepala_sekolah' => 0,
    'admin'          => 0,
];

if ($adaTabel($pdo, 'users')) {
    try {
        $kolUsers  = $ambilKolom($pdo, 'users');
        $kolPkUser = $pilihKolom($kolUsers, ['id', 'id_user']);
        $kolNamaU  = $pilihKolom($kolUsers, ['nama_lengkap', 'nama']);
        $kolRoleU  = $pilihKolom($kolUsers, ['role', 'role_aktif', 'daftar_role', 'level', 'hak_akses']);
        $kolStatU  = $pilihKolom($kolUsers, ['status_akun', 'status']);

        if ($kolPkUser !== null && in_array('username', $kolUsers, true)) {
            $sqlListU = 'SELECT '
                . "`{$kolPkUser}` AS `id`, "
                . '`username`, '
                . ($kolNamaU !== null ? "`{$kolNamaU}` AS `nama_lengkap`, " : "'' AS `nama_lengkap`, ")
                . ($kolRoleU !== null ? "`{$kolRoleU}` AS `role_raw`, " : "'' AS `role_raw`, ")
                . ($kolStatU !== null ? "`{$kolStatU}` AS `status_akun`" : "'aktif' AS `status_akun`")
                . " FROM `users` ORDER BY `{$kolPkUser}` DESC";
            $rawUsers = $pdo->query($sqlListU)?->fetchAll(PDO::FETCH_ASSOC) ?: [];

            foreach ($rawUsers as $rowAkun) {
                $uname   = trim((string) ($rowAkun['username'] ?? ''));
                $roleKey = $normalisasiRole($rowAkun['role_raw'] ?? '');

                if ($roleKey === '' && $uname !== '') {
                    $uLower = strtolower($uname);
                    if ($uLower === 'admin') {
                        $roleKey = 'admin';
                    } elseif (str_contains($uLower, 'kepala')) {
                        $roleKey = 'kepala_sekolah';
                    } elseif (preg_match('/^g\d+/i', $uname)) {
                        $roleKey = 'guru';
                    } elseif (preg_match('/^(nis[-_]?|wm[-_]?)/i', $uname)) {
                        $roleKey = 'wali_murid';
                    }
                }

                $rowAkun['role_norm'] = $roleKey;
                $daftarAkunTerbuat[]  = $rowAkun;

                if (isset($hitungPerPeran[$roleKey])) {
                    $hitungPerPeran[$roleKey]++;
                }
            }
        }
    } catch (Throwable) {
        $daftarAkunTerbuat = [];
    }
}

$akunPeranDipilih = $lihatPeran !== ''
    ? array_values(array_filter(
        $daftarAkunTerbuat,
        static fn(array $ak): bool => (string) ($ak['role_norm'] ?? '') === $lihatPeran
    ))
    : [];

$tokenForm = function_exists('inputTokenKeamanan') ? inputTokenKeamanan() : '';
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div>
      <h1 class="h3 fw-bold text-tosca-dark mb-1">
        <?= $lihatPeran !== '' ? 'Data Akun ' . $escape($formatLabelPeran($lihatPeran)) : 'Buat Akun Pengguna'; ?>
      </h1>
      <p class="text-muted small mb-0">
        <?= $lihatPeran !== ''
            ? 'Daftar akun yang tersimpan untuk peran ' . $escape($formatLabelPeran($lihatPeran)) . '.'
            : 'Pembuatan akun guru dan wali murid hanya berlaku untuk data yang sudah terdaftar.'; ?>
      </p>
    </div>
    <div class="d-flex gap-2">
      <?php if ($lihatPeran !== ''): ?>
        <a href="index.php?halaman=akun_pengguna" class="btn btn-outline-tosca btn-sm fw-semibold rounded-3 px-3 py-2">
          &larr; Kembali ke Buat Akun
        </a>
      <?php else: ?>
        <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm fw-semibold rounded-3 px-3 py-2">
          &larr; Kembali ke Beranda
        </a>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($pesanBuatAkun !== null): ?>
    <div class="alert alert-<?= $escape($tipeAlert); ?> rounded-3 mb-0" role="alert">
      <?= $escape($pesanBuatAkun); ?>
    </div>
  <?php endif; ?>

  <?php if ($lihatPeran === ''): ?>
    <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
      <div class="card-header bg-tosca-gradient text-white py-3 px-4">
        <h2 class="h6 fw-bold mb-0"><i class="bi bi-person-plus me-2"></i>Form Buat Akun</h2>
      </div>

      <div class="card-body p-4">
        <form method="POST" class="row g-3" id="formBuatAkun">
          <?= $tokenForm; ?>
          <input type="hidden" name="aksi" value="buat_akun">

          <!-- 1. Peran Akun -->
          <div class="col-12 col-md-4">
            <label for="roleSelect" class="form-label small fw-semibold">Peran Akun <span class="text-danger">*</span></label>
            <select id="roleSelect" name="role" class="form-select" required>
              <option value="guru" <?= $roleDipilih === 'guru' ? 'selected' : ''; ?>>Guru</option>
              <option value="wali_murid" <?= $roleDipilih === 'wali_murid' ? 'selected' : ''; ?>>Wali Murid</option>
              <option value="kepala_sekolah" <?= $roleDipilih === 'kepala_sekolah' ? 'selected' : ''; ?>>Kepala Sekolah</option>
              <option value="admin" <?= $roleDipilih === 'admin' ? 'selected' : ''; ?>>Admin</option>
            </select>
          </div>

          <div class="col-12 col-md-8 <?= $roleDipilih === 'guru' ? '' : 'd-none'; ?>" id="blokPilihGuru">
            <label for="referensiGuruSelect" class="form-label small fw-semibold">Pilih Data Guru Terdaftar <span class="text-danger">*</span></label>
            <select id="referensiGuruSelect" name="referensi_guru_id" class="form-select">
              <option value="">-- Pilih Guru --</option>
              <option value="tidak_ada" <?= strtolower($idGuruDipilih) === 'tidak_ada' ? 'selected' : ''; ?>>Tidak Ada</option>
              <?php foreach ($guruMeta['items'] as $gItem): ?>
                <?php
                $gid   = (string) $gItem['id'];
                $kdG   = (string) $gItem['kode'];
                $label = (string) $gItem['nama'] . ($kdG !== '' ? ' (' . $kdG . ')' : '');
                ?>
                <option
                  value="<?= $escape($gid); ?>"
                  data-nama="<?= $escape((string) $gItem['nama']); ?>"
                  data-kode="<?= $escape($kdG); ?>"
                  <?= $idGuruDipilih === $gid ? 'selected' : ''; ?>
                >
                  <?= $escape($label); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-12 col-md-4 <?= $roleDipilih === 'wali_murid' ? '' : 'd-none'; ?>" id="blokPilihWali">
            <label for="referensiWaliSelect" class="form-label small fw-semibold">Pilih Data Wali Murid Terdaftar <span class="text-danger">*</span></label>
            <select id="referensiWaliSelect" name="referensi_wali_id" class="form-select">
              <option value="">-- Pilih Wali Murid --</option>
              <option value="tidak_ada" <?= strtolower($idWaliDipilih) === 'tidak_ada' ? 'selected' : ''; ?>>Tidak Ada</option>
              <?php foreach ($waliMeta['items'] as $wItem): ?>
                <?php
                $wid      = (string) $wItem['id'];
                $kdW      = (string) $wItem['kode'];
                $infoAnak = (string) ($wItem['info_anak'] ?? '-');
                $label    = (string) $wItem['nama'] . ($kdW !== '' ? ' (' . $kdW . ')' : '');
                ?>
                <option
                  value="<?= $escape($wid); ?>"
                  data-nama="<?= $escape((string) $wItem['nama']); ?>"
                  data-kode="<?= $escape($kdW); ?>"
                  data-info-anak="<?= $escape($infoAnak); ?>"
                  <?= $idWaliDipilih === $wid ? 'selected' : ''; ?>
                >
                  <?= $escape($label); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-12 col-md-4 <?= $roleDipilih === 'wali_murid' ? '' : 'd-none'; ?>" id="blokInfoAnakKotak">
            <label for="infoAnakKotakInput" class="form-label small fw-semibold">Anak (Nama &amp; ID Anak)</label>
            <input
              type="text"
              id="infoAnakKotakInput"
              name="info_anak_wali"
              class="form-control bg-light"
              value="<?= $escape($infoAnakInput); ?>"
              placeholder="Otomatis terisi saat pilih wali murid"
              readonly
            >
          </div>

          <!-- 2. Username / ID di samping Peran Akun untuk Kepala Sekolah & Admin -->
          <div class="col-12 col-md-8 <?= in_array($roleDipilih, ['kepala_sekolah', 'admin'], true) ? '' : 'd-none'; ?>" id="blokUsernameSamping">
            <label for="usernameSampingInput" class="form-label small fw-semibold">Username / ID</label>
            <input
              type="text"
              id="usernameSampingInput"
              class="form-control"
              value="<?= $escape($usernameInput); ?>"
              placeholder="Masukkan username / ID"
            >
          </div>

          <!-- 3. Nama Lengkap & 4. Password Awal untuk Kepala Sekolah & Admin -->
          <div class="col-12 <?= in_array($roleDipilih, ['kepala_sekolah', 'admin'], true) ? '' : 'd-none'; ?>" id="blokNamaPasswordSamping">
            <div class="row g-3">
              <div class="col-12 col-md-6">
                <label for="namaSampingInput" class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                <input
                  type="text"
                  id="namaSampingInput"
                  class="form-control"
                  value="<?= $escape($namaManualInput); ?>"
                  placeholder="Masukkan nama lengkap"
                >
              </div>

              <div class="col-12 col-md-6">
                <label for="passwordSampingInput" class="form-label small fw-semibold">Password Awal <span class="text-danger">*</span></label>
                <input
                  type="password"
                  id="passwordSampingInput"
                  class="form-control"
                  placeholder="Minimal 4 karakter (atau samakan dengan username / ID)"
                >
              </div>
            </div>
          </div>

          <!-- Kolom Username / ID & Password Awal untuk Guru dan Wali Murid -->
          <div class="col-12 <?= in_array($roleDipilih, ['guru', 'wali_murid'], true) ? '' : 'd-none'; ?>" id="blokUsernamePasswordReferensi">
            <div class="row g-3">
              <div class="col-12 col-md-6">
                <label for="usernameInput" class="form-label small fw-semibold">Username / ID</label>
                <input
                  type="text"
                  id="usernameInput"
                  name="username"
                  class="form-control"
                  value="<?= $escape($usernameInput); ?>"
                  placeholder="Masukkan username / ID"
                >
              </div>

              <div class="col-12 col-md-6">
                <label for="passwordInput" class="form-label small fw-semibold">Password Awal <span class="text-danger">*</span></label>
                <input
                  type="password"
                  id="passwordInput"
                  name="password"
                  class="form-control"
                  placeholder="Minimal 4 karakter (atau samakan dengan username / ID)"
                >
              </div>
            </div>
          </div>

          <input type="hidden" id="namaLengkapHidden" name="nama_lengkap" value="<?= $escape($namaManualInput); ?>">

          <div class="col-12 d-flex justify-content-end pt-2">
            <button type="submit" class="btn btn-tosca fw-semibold px-4" id="btnSubmitBuatAkun">
              <i class="bi bi-check2-circle me-1"></i> Buat Akun
            </button>
          </div>
        </form>
      </div>
    </section>

    <section class="card akademika-card border-0 shadow-sm rounded-4 p-4">
      <div class="mb-3">
        <h2 class="h6 fw-bold text-tosca-dark mb-1">Data Akun Berdasarkan Peran</h2>
        <p class="text-muted small mb-0">Klik salah satu kotak di bawah untuk membuka halaman data akun sesuai peran.</p>
      </div>

      <div class="row g-3">
        <?php
        $kartuPeran = [
            'guru'           => ['judul' => 'Akun Guru', 'ikon' => 'bi-person-video3', 'jumlah' => $hitungPerPeran['guru']],
            'wali_murid'     => ['judul' => 'Akun Wali Murid', 'ikon' => 'bi-people-fill', 'jumlah' => $hitungPerPeran['wali_murid']],
            'kepala_sekolah' => ['judul' => 'Akun Kepala Sekolah', 'ikon' => 'bi-award', 'jumlah' => $hitungPerPeran['kepala_sekolah']],
            'admin'          => ['judul' => 'Akun Admin', 'ikon' => 'bi-shield-lock', 'jumlah' => $hitungPerPeran['admin']],
        ];
        ?>
        <?php foreach ($kartuPeran as $rKey => $kp): ?>
          <div class="col-12 col-sm-6 col-lg-3">
            <a
              href="index.php?halaman=akun_pengguna&amp;lihat_peran=<?= $escape($rKey); ?>"
              class="d-block text-decoration-none p-3 rounded-4 border bg-white h-100"
            >
              <div class="fw-bold text-tosca-dark d-flex align-items-center justify-content-center gap-2 mb-1">
                <i class="bi <?= $escape($kp['ikon']); ?>"></i>
                <span><?= $escape($kp['judul']); ?></span>
              </div>
              <div class="text-muted small text-center">
                <?= (int) $kp['jumlah']; ?> Akun Terdaftar &middot; Username / ID
              </div>
            </a>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php else: ?>
    <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
      <div class="card-header bg-tosca-gradient text-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h2 class="h6 fw-bold mb-0">
          <i class="bi bi-people me-2"></i>Daftar Akun <?= $escape($formatLabelPeran($lihatPeran)); ?>
        </h2>
        <span class="badge rounded-pill bg-light text-tosca-dark px-3 py-2 fw-semibold">
          <?= count($akunPeranDipilih); ?> Akun
        </span>
      </div>

      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th class="ps-4" style="width: 60px;">No</th>
                <th>Username / ID</th>
                <th>Nama Lengkap</th>
                <th>Peran</th>
                <th>Status</th>
                <th class="pe-4" style="width: 150px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($akunPeranDipilih === []): ?>
                <tr>
                  <td colspan="6" class="text-center text-muted py-4">
                    Belum ada akun untuk peran <?= $escape($formatLabelPeran($lihatPeran)); ?>.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($akunPeranDipilih as $idx => $ak): ?>
                  <?php
                  $uidRow   = (string) ($ak['id'] ?? '');
                  $uname    = trim((string) ($ak['username'] ?? ''));
                  $nlengkap = trim((string) ($ak['nama_lengkap'] ?? ''));
                  $roleRow  = (string) ($ak['role_norm'] ?? $lihatPeran);
                  $statRow  = trim((string) ($ak['status_akun'] ?? 'aktif'));
                  ?>
                  <tr>
                    <td class="ps-4"><?= $idx + 1; ?></td>
                    <td class="fw-bold"><?= $escape($uname !== '' ? $uname : '-'); ?></td>
                    <td class="fw-semibold text-tosca-dark"><?= $escape($nlengkap !== '' ? $nlengkap : '-'); ?></td>
                    <td><?= $escape($formatLabelPeran($roleRow)); ?></td>
                    <td><?= $escape($statRow !== '' ? ucfirst($statRow) : '-'); ?></td>
                    <td class="pe-4">
                      <div class="d-flex gap-1">
                        <button
                          type="button"
                          class="btn btn-sm btn-outline-tosca"
                          data-bs-toggle="modal"
                          data-bs-target="#modalEditAkun"
                          data-id="<?= $escape($uidRow); ?>"
                          data-username="<?= $escape($uname); ?>"
                          data-nama="<?= $escape($nlengkap); ?>"
                        >
                          <i class="bi bi-pencil-square"></i>
                        </button>
                        <form method="POST" class="m-0" onsubmit="return confirm('Hapus akun ini?');">
                          <?= $tokenForm; ?>
                          <input type="hidden" name="aksi" value="hapus_akun">
                          <input type="hidden" name="user_id" value="<?= $escape($uidRow); ?>">
                          <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Akun">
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
  <?php endif; ?>
</div>

<div class="modal fade" id="modalEditAkun" tabindex="-1" aria-labelledby="modalEditAkunLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-tosca-gradient text-white">
        <h5 class="modal-title fw-bold" id="modalEditAkunLabel">Edit Data Akun</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="POST">
        <div class="modal-body row g-3 p-4">
          <?= $tokenForm; ?>
          <input type="hidden" name="aksi" value="edit_akun">
          <input type="hidden" name="user_id" id="editUserId">

          <div class="col-12">
            <label for="editUsernameInput" class="form-label small fw-semibold">Username / ID <span class="text-danger">*</span></label>
            <input type="text" id="editUsernameInput" name="username" class="form-control" required>
          </div>

          <div class="col-12">
            <label for="editNamaLengkapInput" class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
            <input type="text" id="editNamaLengkapInput" name="nama_lengkap" class="form-control" required>
          </div>

          <div class="col-12">
            <label for="editPasswordBaruInput" class="form-label small fw-semibold">Password Baru (Opsional)</label>
            <input type="password" id="editPasswordBaruInput" name="password_baru" class="form-control" placeholder="Kosongkan jika tidak ingin mengganti password">
          </div>
        </div>
        <div class="modal-footer bg-light">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-tosca fw-semibold">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const formBuatAkun = document.getElementById('formBuatAkun');
  const roleSelect = document.getElementById('roleSelect');
  const blokGuru = document.getElementById('blokPilihGuru');
  const blokWali = document.getElementById('blokPilihWali');
  const blokAnakKotak = document.getElementById('blokInfoAnakKotak');
  const blokUsernameSamping = document.getElementById('blokUsernameSamping');
  const blokNamaPasswordSamping = document.getElementById('blokNamaPasswordSamping');
  const blokUsernamePasswordReferensi = document.getElementById('blokUsernamePasswordReferensi');
  const selectGuru = document.getElementById('referensiGuruSelect');
  const selectWali = document.getElementById('referensiWaliSelect');
  const inputAnakKotak = document.getElementById('infoAnakKotakInput');

  const inputUsername = document.getElementById('usernameInput');
  const inputPassword = document.getElementById('passwordInput');
  const inputUsernameSamping = document.getElementById('usernameSampingInput');
  const inputNamaSamping = document.getElementById('namaSampingInput');
  const inputPasswordSamping = document.getElementById('passwordSampingInput');
  const namaLengkapHidden = document.getElementById('namaLengkapHidden');

  function bersihkanNilaiFormSaatGantiPeran() {
    if (selectGuru) selectGuru.value = '';
    if (selectWali) selectWali.value = '';
    if (inputAnakKotak) inputAnakKotak.value = '';
    if (inputUsername) inputUsername.value = '';
    if (inputPassword) inputPassword.value = '';
    if (inputUsernameSamping) inputUsernameSamping.value = '';
    if (inputNamaSamping) inputNamaSamping.value = '';
    if (inputPasswordSamping) inputPasswordSamping.value = '';
    if (namaLengkapHidden) namaLengkapHidden.value = '';
  }

  function sinkronFieldKeForm() {
    const peran = roleSelect ? roleSelect.value : 'guru';
    const isKepsekOrAdmin = (peran === 'kepala_sekolah' || peran === 'admin');
    if (isKepsekOrAdmin) {
      if (inputUsername && inputUsernameSamping) inputUsername.value = inputUsernameSamping.value;
      if (namaLengkapHidden && inputNamaSamping) namaLengkapHidden.value = inputNamaSamping.value;
      if (inputPassword && inputPasswordSamping) inputPassword.value = inputPasswordSamping.value;
    } else if (namaLengkapHidden) {
      namaLengkapHidden.value = '';
    }
  }

  function perbaruiTampilanPeran(resetNilai) {
    if (resetNilai) {
      bersihkanNilaiFormSaatGantiPeran();
    }

    const peran = roleSelect ? roleSelect.value : 'guru';
    const isKepsekOrAdmin = (peran === 'kepala_sekolah' || peran === 'admin');
    const isWali = (peran === 'wali_murid');

    if (blokGuru) blokGuru.classList.toggle('d-none', peran !== 'guru');
    if (blokWali) blokWali.classList.toggle('d-none', !isWali);
    if (blokAnakKotak) blokAnakKotak.classList.toggle('d-none', !isWali);

    if (blokUsernameSamping) blokUsernameSamping.classList.toggle('d-none', !isKepsekOrAdmin);
    if (blokNamaPasswordSamping) blokNamaPasswordSamping.classList.toggle('d-none', !isKepsekOrAdmin);
    if (blokUsernamePasswordReferensi) blokUsernamePasswordReferensi.classList.toggle('d-none', isKepsekOrAdmin);

    if (inputNamaSamping) inputNamaSamping.required = isKepsekOrAdmin;
    if (inputPasswordSamping) inputPasswordSamping.required = isKepsekOrAdmin;
    if (inputPassword) inputPassword.required = !isKepsekOrAdmin;
  }

  function isiOtomatisDariWali() {
    if (!selectWali) return;
    const opt = selectWali.options[selectWali.selectedIndex];
    if (!opt || !opt.value || opt.value === 'tidak_ada') {
      if (inputAnakKotak) inputAnakKotak.value = '';
      if (inputUsername) inputUsername.value = '';
      return;
    }

    if (inputAnakKotak) {
      inputAnakKotak.value = opt.getAttribute('data-info-anak') || '-';
    }

    if (inputUsername) {
      const kode = (opt.getAttribute('data-kode') || opt.value || '').replace(/\s+/g, '');
      inputUsername.value = kode;
    }
  }

  function isiOtomatisDariGuru() {
    if (!selectGuru || !inputUsername) return;
    const opt = selectGuru.options[selectGuru.selectedIndex];
    if (!opt || !opt.value || opt.value === 'tidak_ada') {
      inputUsername.value = '';
      return;
    }
    const kode = (opt.getAttribute('data-kode') || opt.value || '').replace(/\s+/g, '');
    inputUsername.value = kode;
  }

  if (roleSelect) {
    roleSelect.addEventListener('change', function () {
      perbaruiTampilanPeran(true);
    });
  }
  if (selectGuru) {
    selectGuru.addEventListener('change', isiOtomatisDariGuru);
  }
  if (selectWali) {
    selectWali.addEventListener('change', isiOtomatisDariWali);
  }

  [inputUsernameSamping, inputNamaSamping, inputPasswordSamping].forEach(function (el) {
    if (el) {
      el.addEventListener('input', sinkronFieldKeForm);
    }
  });

  if (formBuatAkun) {
    formBuatAkun.addEventListener('submit', sinkronFieldKeForm);
  }

  perbaruiTampilanPeran(false);

  const modalEditAkun = document.getElementById('modalEditAkun');
  if (modalEditAkun) {
    modalEditAkun.addEventListener('show.bs.modal', function (event) {
      const tombol = event.relatedTarget;
      if (!tombol) return;
      document.getElementById('editUserId').value = tombol.getAttribute('data-id') || '';
      document.getElementById('editUsernameInput').value = tombol.getAttribute('data-username') || '';
      document.getElementById('editNamaLengkapInput').value = tombol.getAttribute('data-nama') || '';
      document.getElementById('editPasswordBaruInput').value = '';
    });
  }
});
</script>