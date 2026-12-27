<?php

declare(strict_types=1);

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if (!in_array($roleCek, ['guru', 'admin'], true)) {
    echo '<div class="alert alert-danger rounded-3">Akses ditolak. Halaman ini khusus Guru.</div>';
    return;
}

$isGuru  = ($roleCek === 'guru');
$isAdmin = ($roleCek === 'admin');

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

$kolomAdalahAngka = static function (array $infoKolom, ?string $kol): bool {
    if ($kol === null || !isset($infoKolom[$kol])) {
        return false;
    }
    $tipe = strtolower((string) ($infoKolom[$kol]['Type'] ?? ''));
    return (bool) preg_match('/\b(tiny|small|medium|big)?int\b/', $tipe);
};

$formatKkm = static function (mixed $nilai): string {
    if ($nilai === null) {
        return '';
    }
    $teks = trim((string) $nilai);
    if ($teks === '' || $teks === '-') {
        return '';
    }
    if (is_numeric($teks)) {
        $angka = (float) $teks;
        return (floor($angka) === $angka)
            ? (string) (int) $angka
            : rtrim(rtrim(number_format($angka, 2, '.', ''), '0'), '.');
    }
    return $teks;
};

$normalisasiKunci = static function (string $teks): string {
    return preg_replace('/\s+/', ' ', mb_strtolower(trim($teks), 'UTF-8')) ?? '';
};

$userIdLogin   = (int) ($_SESSION['user_id'] ?? 0);
$usernameLogin = trim((string) ($_SESSION['username'] ?? ''));
$kataCari      = trim((string) ($_GET['cari'] ?? $_POST['cari'] ?? ''));

$guruIdLogin    = '';
$guruKodeLogin  = '';
$namaGuruLogin  = (string) ($namaLengkap ?? ($usernameLogin !== '' ? $usernameLogin : 'Guru'));
$daftarMapel    = [];
$daftarGuruOpsi = [];
$pesanAksi      = null;

try {
    $hasGuru    = $adaTabel($pdo, 'guru');
    $infoGuru   = $hasGuru ? $ambilInfoKolom($pdo, 'guru') : [];
    $kolGuru    = array_keys($infoGuru);
    $hasMapel   = $adaTabel($pdo, 'mata_pelajaran');
    $infoMapel  = $hasMapel ? $ambilInfoKolom($pdo, 'mata_pelajaran') : [];
    $kolMapel   = array_keys($infoMapel);

    $kolPkGuru    = $pilihKolom($kolGuru, ['id', 'id_guru']);
    $kolNamaGuru  = $pilihKolom($kolGuru, ['nama_guru', 'nama_lengkap', 'nama']);
    $kolKodeGuru  = $pilihKolom($kolGuru, ['nip', 'id_guru', 'nip_guru', 'kode_guru']);
    $kolMapelGuru = $pilihKolom($kolGuru, ['mata_pelajaran', 'mapel', 'id_mapel', 'kode_mapel']);
    $kolUidGuru   = $pilihKolom($kolGuru, ['user_id', 'id_user']);

    $dataGuruTerdaftar = [];
    if ($hasGuru && $kolPkGuru !== null) {
        $orderGuru = $kolKodeGuru !== null
            ? "ORDER BY `{$kolKodeGuru}` ASC, `{$kolPkGuru}` ASC"
            : "ORDER BY `{$kolPkGuru}` ASC";
        $stmtAllG = $pdo->query("SELECT * FROM `guru` {$orderGuru}");
        if ($stmtAllG) {
            foreach ($stmtAllG->fetchAll(PDO::FETCH_ASSOC) as $idxG => $gRow) {
                $pkG   = trim((string) ($gRow[$kolPkGuru] ?? ''));
                $nmG   = $kolNamaGuru !== null ? trim((string) ($gRow[$kolNamaGuru] ?? '')) : '';
                $kdRaw = $kolKodeGuru !== null ? trim((string) ($gRow[$kolKodeGuru] ?? '')) : '';
                $kdG   = $kdRaw !== '' ? $kdRaw : ($pkG !== '' ? 'G' . str_pad((string) ($idxG + 1), 3, '0', STR_PAD_LEFT) : '');
                $mpG   = $kolMapelGuru !== null ? trim((string) ($gRow[$kolMapelGuru] ?? '')) : '';
                $uidG  = $kolUidGuru !== null ? trim((string) ($gRow[$kolUidGuru] ?? '')) : '';

                if ($pkG === '' && $nmG === '') {
                    continue;
                }

                $namaTampil = $nmG !== '' ? $nmG : ('Guru ' . $pkG);
                $labelGuru  = $kdG !== '' ? "{$namaTampil} ({$kdG})" : $namaTampil;

                $cocokLogin = false;
                if ($userIdLogin > 0 && $uidG !== '' && $uidG === (string) $userIdLogin) {
                    $cocokLogin = true;
                }
                if (!$cocokLogin && $usernameLogin !== '') {
                    $uNorm = strtolower($usernameLogin);
                    if (
                        ($kdRaw !== '' && strtolower($kdRaw) === $uNorm)
                        || ($kdG !== '' && strtolower($kdG) === $uNorm)
                        || ($pkG !== '' && strtolower($pkG) === $uNorm)
                    ) {
                        $cocokLogin = true;
                    }
                }

                if ($cocokLogin) {
                    $guruIdLogin   = $pkG;
                    $guruKodeLogin = $kdG;
                    $namaGuruLogin = $namaTampil;
                }

                $recordGuru = [
                    'pk'       => $pkG,
                    'kode'     => $kdG,
                    'nama'     => $namaTampil,
                    'label'    => $labelGuru,
                    'mapel'    => $mpG,
                    'user_id'  => $uidG,
                    'is_login' => $cocokLogin,
                ];
                $dataGuruTerdaftar[] = $recordGuru;

                if ($isAdmin && $pkG !== '') {
                    $daftarGuruOpsi[] = [
                        'id'    => $pkG,
                        'nama'  => $namaTampil,
                        'label' => $labelGuru,
                    ];
                }
            }
        }
    }

    $defaultKelasId = null;
    if ($adaTabel($pdo, 'kelas')) {
        $kolKelas   = $ambilKolom($pdo, 'kelas');
        $kolPkKelas = $pilihKolom($kolKelas, ['id_kelas', 'id']);
        if ($kolPkKelas !== null) {
            $valKls = $pdo->query("SELECT `{$kolPkKelas}` FROM `kelas` ORDER BY `{$kolPkKelas}` ASC LIMIT 1")->fetchColumn();
            if ($valKls !== false && $valKls !== null && (string) $valKls !== '') {
                $defaultKelasId = $valKls;
            }
        }
    }

    $defaultTaId = null;
    if ($adaTabel($pdo, 'tahun_ajaran')) {
        $kolTa   = $ambilKolom($pdo, 'tahun_ajaran');
        $kolPkTa = $pilihKolom($kolTa, ['id_tahun_ajaran', 'id_ta', 'id']) ?? ($kolTa[0] ?? null);
        if ($kolPkTa !== null) {
            $valTa = $pdo->query("SELECT `{$kolPkTa}` FROM `tahun_ajaran` ORDER BY `{$kolPkTa}` DESC LIMIT 1")->fetchColumn();
            if ($valTa !== false && $valTa !== null && (string) $valTa !== '') {
                $defaultTaId = $valTa;
            }
        }
    }

    $defaultSemId = null;
    if ($adaTabel($pdo, 'semester')) {
        $kolSem   = $ambilKolom($pdo, 'semester');
        $kolPkSem = $pilihKolom($kolSem, ['id_semester', 'id']) ?? ($kolSem[0] ?? null);
        if ($kolPkSem !== null) {
            $valSem = $pdo->query("SELECT `{$kolPkSem}` FROM `semester` ORDER BY `{$kolPkSem}` DESC LIMIT 1")->fetchColumn();
            if ($valSem !== false && $valSem !== null && (string) $valSem !== '') {
                $defaultSemId = $valSem;
            }
        }
    }

    $kolPkMapel   = $pilihKolom($kolMapel, ['id_mapel', 'id']);
    $kolNamaMp    = $pilihKolom($kolMapel, ['nama_mapel', 'nama_mata_pelajaran', 'nama', 'mapel']);
    $kolKodeMp    = $pilihKolom($kolMapel, ['kode_mapel', 'kode_mata_pelajaran', 'kode']);
    $kolKkmMp     = $pilihKolom($kolMapel, [
        'kkm',
        'nilai_kkm',
        'kkm_mapel',
        'batas_kkm',
        'kkm_minimum',
        'kkm_pengetahuan',
        'kkm_keterampilan',
        'standar_kkm',
    ]);
    $kolPengampuT = $pilihKolom($kolMapel, ['guru_pengampu', 'nama_guru', 'pengampu']);
    $kolGuruDir   = $pilihKolom($kolMapel, ['guru_id', 'id_guru', 'nip_guru', 'guru_pengampu_id']);

    // Kumpulkan nilai KKM dari tabel lain bila tersedia
    $kkmEksternalByRef = [];
    $kkmGlobalDefault  = '';

    foreach (['kkm_mapel', 'pengaturan_kkm', 'kkm', 'bobot_kkm', 'mapel_kkm', 'pengaturan_bobot'] as $tblKkm) {
        if (!$adaTabel($pdo, $tblKkm)) {
            continue;
        }
        $kolK = $ambilKolom($pdo, $tblKkm);
        $kmMp = $pilihKolom($kolK, ['mata_pelajaran_id', 'mapel_id', 'id_mapel', 'kode_mapel']);
        $kmNl = $pilihKolom($kolK, ['kkm', 'nilai_kkm', 'kkm_mapel', 'batas_kkm', 'kkm_minimum', 'nilai']);

        if ($kmNl !== null) {
            if ($kmMp !== null) {
                $stmtKkm = $pdo->query("SELECT `{$kmMp}` AS `mref`, `{$kmNl}` AS `nl` FROM `{$tblKkm}`");
                if ($stmtKkm) {
                    foreach ($stmtKkm->fetchAll(PDO::FETCH_ASSOC) as $kr) {
                        $refK = trim((string) ($kr['mref'] ?? ''));
                        $valK = $formatKkm($kr['nl'] ?? '');
                        if ($valK !== '') {
                            if ($refK !== '' && !isset($kkmEksternalByRef[$refK])) {
                                $kkmEksternalByRef[$refK] = $valK;
                            }
                            if ($kkmGlobalDefault === '') {
                                $kkmGlobalDefault = $valK;
                            }
                        }
                    }
                }
            } else {
                $valSingle = $pdo->query("SELECT `{$kmNl}` FROM `{$tblKkm}` LIMIT 1")->fetchColumn();
                $fmtSingle = $formatKkm($valSingle);
                if ($fmtSingle !== '' && $kkmGlobalDefault === '') {
                    $kkmGlobalDefault = $fmtSingle;
                }
            }
        }
    }

    $mapelByPk   = [];
    $mapelByKode = [];
    $mapelByNama = [];

    $muatDaftarMapel = static function () use (
        $pdo,
        $hasMapel,
        $kolPkMapel,
        $kolNamaMp,
        $kolKodeMp,
        $kolKkmMp,
        $kolPengampuT,
        $formatKkm,
        $kkmEksternalByRef,
        $kkmGlobalDefault,
        $normalisasiKunci,
        &$daftarMapel,
        &$mapelByPk,
        &$mapelByKode,
        &$mapelByNama
    ): void {
        $daftarMapel = [];
        $mapelByPk   = [];
        $mapelByKode = [];
        $mapelByNama = [];

        if (!$hasMapel) {
            return;
        }

        $selectCols   = [];
        $selectCols[] = $kolPkMapel !== null ? "`{$kolPkMapel}` AS `pk_mapel`" : "'' AS `pk_mapel`";
        $selectCols[] = $kolNamaMp !== null ? "`{$kolNamaMp}` AS `nama_mapel`" : "'-' AS `nama_mapel`";
        $selectCols[] = $kolKodeMp !== null ? "`{$kolKodeMp}` AS `kode_mapel`" : "'' AS `kode_mapel`";
        $selectCols[] = $kolKkmMp !== null ? "`{$kolKkmMp}` AS `kkm`" : "'' AS `kkm`";
        $selectCols[] = $kolPengampuT !== null ? "`{$kolPengampuT}` AS `pengampu_teks`" : "'' AS `pengampu_teks`";

        $kolUrut = $kolKodeMp ?? $kolPkMapel;
        $orderBy = $kolUrut !== null ? "ORDER BY `{$kolUrut}` ASC" : 'ORDER BY 1 ASC';

        $stmtMp = $pdo->query('SELECT ' . implode(', ', $selectCols) . " FROM `mata_pelajaran` {$orderBy}");
        if ($stmtMp) {
            foreach ($stmtMp->fetchAll(PDO::FETCH_ASSOC) as $mpRow) {
                $pkMp   = trim((string) ($mpRow['pk_mapel'] ?? ''));
                $kodeMp = trim((string) ($mpRow['kode_mapel'] ?? ''));
                $namaMp = trim((string) ($mpRow['nama_mapel'] ?? '-'));
                $refKey = $pkMp !== '' ? $pkMp : $kodeMp;
                if ($refKey === '' && $namaMp === '') {
                    continue;
                }

                $kkmLangsung = $formatKkm($mpRow['kkm'] ?? '');
                $kkmCadangan = ($pkMp !== '' && isset($kkmEksternalByRef[$pkMp]))
                    ? $kkmEksternalByRef[$pkMp]
                    : (($kodeMp !== '' && isset($kkmEksternalByRef[$kodeMp])) ? $kkmEksternalByRef[$kodeMp] : $kkmGlobalDefault);
                $kkmFinal = $kkmLangsung !== '' ? $kkmLangsung : $kkmCadangan;

                $item = [
                    'id'            => $refKey !== '' ? $refKey : $namaMp,
                    'pk_mapel'      => $pkMp,
                    'kode_mapel'    => $kodeMp !== '' ? $kodeMp : $pkMp,
                    'nama_mapel'    => $namaMp !== '' ? $namaMp : '-',
                    'kkm'           => $kkmFinal,
                    'pengampu_teks' => trim((string) ($mpRow['pengampu_teks'] ?? '')),
                    'guru_pengampu' => '-',
                    'guru_id_ref'   => '',
                    'diampu_saya'   => false,
                ];
                $idxBaru       = count($daftarMapel);
                $daftarMapel[] = $item;

                if ($pkMp !== '') {
                    $mapelByPk[$pkMp] = $idxBaru;
                }
                if ($kodeMp !== '') {
                    $mapelByKode[strtolower($kodeMp)] = $idxBaru;
                }
                $namaKey = $normalisasiKunci($namaMp);
                if ($namaKey !== '' && $namaKey !== '-') {
                    $mapelByNama[$namaKey] = $idxBaru;
                }
            }
        }
    };

    $muatDaftarMapel();

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && trim((string) ($_POST['aksi'] ?? '')) === 'simpan_pengampu') {
        if (!$isAdmin) {
            $pesanAksi = ['tipe' => 'warning', 'teks' => 'Pengaturan guru pengampu dikelola oleh Admin.'];
        } else {
            $mapelRefInput  = trim((string) ($_POST['mapel_ref'] ?? ''));
            $guruRefInput   = trim((string) ($_POST['guru_ref'] ?? ''));
            $pengampuManual = trim((string) ($_POST['pengampu_manual'] ?? ''));

            if ($hasMapel && $mapelRefInput !== '') {
                $idxTarget = $mapelByPk[$mapelRefInput]
                    ?? ($mapelByKode[strtolower($mapelRefInput)] ?? ($mapelByNama[$normalisasiKunci($mapelRefInput)] ?? null));
                $targetPk   = $idxTarget !== null ? (string) ($daftarMapel[$idxTarget]['pk_mapel'] ?? '') : '';
                $targetKd   = $idxTarget !== null ? (string) ($daftarMapel[$idxTarget]['kode_mapel'] ?? '') : '';
                $targetNama = $idxTarget !== null ? (string) ($daftarMapel[$idxTarget]['nama_mapel'] ?? '') : '';

                $namaTerpilih = '';
                foreach ($daftarGuruOpsi as $gOpsi) {
                    if ($gOpsi['id'] === $guruRefInput) {
                        $namaTerpilih = $gOpsi['label'];
                        break;
                    }
                }
                if ($pengampuManual !== '') {
                    $namaTerpilih = $pengampuManual;
                }

                // Sinkronkan kolom mata_pelajaran pada tabel guru agar sesuai dengan pengaturan admin
                if ($hasGuru && $kolPkGuru !== null && $kolMapelGuru !== null && $guruRefInput !== '') {
                    $nilaiMapelGuru = $targetNama !== '' ? $targetNama : $mapelRefInput;
                    $stmtUpGuru     = $pdo->prepare("UPDATE `guru` SET `{$kolMapelGuru}` = :mp WHERE `{$kolPkGuru}` = :gid");
                    $stmtUpGuru->execute([
                        ':mp'  => $nilaiMapelGuru,
                        ':gid' => $kolomAdalahAngka($infoGuru, $kolPkGuru) && ctype_digit($guruRefInput) ? (int) $guruRefInput : $guruRefInput,
                    ]);
                }

                $whereParts = [];
                $paramsUp   = [];
                if ($targetPk !== '' && $kolPkMapel !== null) {
                    $whereParts[]     = "`{$kolPkMapel}` = :tpk";
                    $paramsUp[':tpk'] = $kolomAdalahAngka($infoMapel, $kolPkMapel) ? (int) $targetPk : $targetPk;
                }
                if ($targetKd !== '' && $kolKodeMp !== null) {
                    $whereParts[]     = "`{$kolKodeMp}` = :tkd";
                    $paramsUp[':tkd'] = $targetKd;
                }
                if ($whereParts === []) {
                    if ($kolPkMapel !== null && (!$kolomAdalahAngka($infoMapel, $kolPkMapel) || ctype_digit($mapelRefInput))) {
                        $whereParts[]        = "`{$kolPkMapel}` = :mref_pk";
                        $paramsUp[':mref_pk'] = $kolomAdalahAngka($infoMapel, $kolPkMapel) ? (int) $mapelRefInput : $mapelRefInput;
                    }
                    if ($kolKodeMp !== null) {
                        $whereParts[]        = "`{$kolKodeMp}` = :mref_kd";
                        $paramsUp[':mref_kd'] = $mapelRefInput;
                    }
                }

                $updatedCount = 0;
                if ($whereParts !== []) {
                    $setParts = [];
                    if ($kolGuruDir !== null) {
                        $setParts[]      = "`{$kolGuruDir}` = :gdir";
                        $paramsUp[':gdir'] = $guruRefInput !== ''
                            ? ($kolomAdalahAngka($infoMapel, $kolGuruDir) && ctype_digit($guruRefInput) ? (int) $guruRefInput : $guruRefInput)
                            : null;
                    }
                    if ($kolPengampuT !== null) {
                        $setParts[]        = "`{$kolPengampuT}` = :pteks";
                        $paramsUp[':pteks'] = $namaTerpilih !== '' ? $namaTerpilih : null;
                    }

                    if ($setParts !== []) {
                        $sqlUp  = 'UPDATE `mata_pelajaran` SET ' . implode(', ', $setParts) . ' WHERE (' . implode(' OR ', $whereParts) . ')';
                        $stmtUp = $pdo->prepare($sqlUp);
                        $stmtUp->execute($paramsUp);
                        $updatedCount += $stmtUp->rowCount();
                    }
                }

                if ($hasGuru && $kolPkGuru !== null && $guruRefInput !== '') {
                    foreach (['penugasan_guru', 'penugasan_mengajar', 'guru_mapel', 'pengampu_mapel', 'penugasan'] as $tblRel) {
                        if (!$adaTabel($pdo, $tblRel)) {
                            continue;
                        }
                        $infoRel = $ambilInfoKolom($pdo, $tblRel);
                        $kolRel  = array_keys($infoRel);
                        $kolMpR  = $pilihKolom($kolRel, ['mata_pelajaran_id', 'mapel_id', 'id_mapel', 'kode_mapel']);
                        $kolGrR  = $pilihKolom($kolRel, ['guru_id', 'id_guru', 'nip_guru', 'nip']);

                        if ($kolMpR === null || $kolGrR === null) {
                            continue;
                        }

                        $relMapelIsInt = $kolomAdalahAngka($infoRel, $kolMpR);
                        $relMapelVal   = null;
                        if ($relMapelIsInt) {
                            if ($targetPk !== '' && ctype_digit($targetPk)) {
                                $relMapelVal = (int) $targetPk;
                            } elseif (ctype_digit($mapelRefInput)) {
                                $relMapelVal = (int) $mapelRefInput;
                            }
                        } else {
                            $relMapelVal = $targetKd !== '' ? $targetKd : ($targetPk !== '' ? $targetPk : $mapelRefInput);
                        }

                        if ($relMapelVal === null || $relMapelVal === '') {
                            continue;
                        }

                        $relGuruVal = ($kolomAdalahAngka($infoRel, $kolGrR) && ctype_digit($guruRefInput))
                            ? (int) $guruRefInput
                            : $guruRefInput;

                        $stmtDel = $pdo->prepare("DELETE FROM `{$tblRel}` WHERE `{$kolMpR}` = :mref");
                        $stmtDel->execute([':mref' => $relMapelVal]);

                        $insCols   = [$kolMpR, $kolGrR];
                        $insParams = [
                            ':mref' => $relMapelVal,
                            ':gref' => $relGuruVal,
                        ];

                        foreach ($infoRel as $colName => $colMeta) {
                            if (in_array($colName, $insCols, true)) {
                                continue;
                            }
                            $extra      = strtolower((string) ($colMeta['Extra'] ?? ''));
                            $isNull     = strtoupper((string) ($colMeta['Null'] ?? '')) === 'YES';
                            $hasDefault = array_key_exists('Default', $colMeta) && $colMeta['Default'] !== null;
                            if (str_contains($extra, 'auto_increment') || str_contains($extra, 'generated') || $isNull || $hasDefault) {
                                continue;
                            }

                            $tipe = strtolower((string) ($colMeta['Type'] ?? ''));
                            $ph   = ':extra_' . $colName;
                            $insCols[] = $colName;

                            if (in_array($colName, ['kelas_id', 'id_kelas'], true) && $defaultKelasId !== null) {
                                $insParams[$ph] = $defaultKelasId;
                            } elseif (in_array($colName, ['tahun_ajaran_id', 'id_tahun_ajaran', 'tahun_ajaran'], true) && $defaultTaId !== null) {
                                $insParams[$ph] = $defaultTaId;
                            } elseif (in_array($colName, ['semester_id', 'id_semester', 'semester'], true) && $defaultSemId !== null) {
                                $insParams[$ph] = $defaultSemId;
                            } elseif (preg_match('/\b(tiny|small|medium|big)?int\b|\b(decimal|float|double)\b/', $tipe)) {
                                $insParams[$ph] = 0;
                            } else {
                                $insParams[$ph] = '';
                            }
                        }

                        $sqlInsR = sprintf(
                            'INSERT INTO `%s` (%s) VALUES (%s)',
                            $tblRel,
                            implode(', ', array_map(static fn(string $c): string => "`{$c}`", $insCols)),
                            implode(', ', array_keys($insParams))
                        );
                        $stmtInsR = $pdo->prepare($sqlInsR);
                        $stmtInsR->execute($insParams);
                        $updatedCount++;
                    }
                }

                $pesanAksi = ['tipe' => 'success', 'teks' => 'Guru pengampu mata pelajaran berhasil diperbarui.'];
                $muatDaftarMapel();

                // Muat ulang data guru agar mapel terbaru ikut terbaca
                if ($hasGuru && $kolPkGuru !== null) {
                    $dataGuruTerdaftar = [];
                    $orderGuru = $kolKodeGuru !== null
                        ? "ORDER BY `{$kolKodeGuru}` ASC, `{$kolPkGuru}` ASC"
                        : "ORDER BY `{$kolPkGuru}` ASC";
                    $stmtReloadG = $pdo->query("SELECT * FROM `guru` {$orderGuru}");
                    if ($stmtReloadG) {
                        foreach ($stmtReloadG->fetchAll(PDO::FETCH_ASSOC) as $idxG => $gRow) {
                            $pkG   = trim((string) ($gRow[$kolPkGuru] ?? ''));
                            $nmG   = $kolNamaGuru !== null ? trim((string) ($gRow[$kolNamaGuru] ?? '')) : '';
                            $kdRaw = $kolKodeGuru !== null ? trim((string) ($gRow[$kolKodeGuru] ?? '')) : '';
                            $kdG   = $kdRaw !== '' ? $kdRaw : ($pkG !== '' ? 'G' . str_pad((string) ($idxG + 1), 3, '0', STR_PAD_LEFT) : '');
                            $mpG   = $kolMapelGuru !== null ? trim((string) ($gRow[$kolMapelGuru] ?? '')) : '';
                            $uidG  = $kolUidGuru !== null ? trim((string) ($gRow[$kolUidGuru] ?? '')) : '';

                            if ($pkG === '' && $nmG === '') {
                                continue;
                            }

                            $namaTampil = $nmG !== '' ? $nmG : ('Guru ' . $pkG);
                            $labelGuru  = $kdG !== '' ? "{$namaTampil} ({$kdG})" : $namaTampil;

                            $cocokLogin = ($guruIdLogin !== '' && $pkG === $guruIdLogin)
                                || ($userIdLogin > 0 && $uidG !== '' && $uidG === (string) $userIdLogin);

                            $dataGuruTerdaftar[] = [
                                'pk'       => $pkG,
                                'kode'     => $kdG,
                                'nama'     => $namaTampil,
                                'label'    => $labelGuru,
                                'mapel'    => $mpG,
                                'user_id'  => $uidG,
                                'is_login' => $cocokLogin,
                            ];
                        }
                    }
                }
            }
        }
    }

    // Petakan guru pengampu berdasarkan mata pelajaran yang ditetapkan di tabel `guru`
    $pengampuDariGuruByIdx = [];
    foreach ($dataGuruTerdaftar as $gInfo) {
        $mpRaw = trim((string) ($gInfo['mapel'] ?? ''));
        if ($mpRaw === '' || $mpRaw === '-') {
            continue;
        }

        $idxCocok = $mapelByPk[$mpRaw]
            ?? ($mapelByKode[strtolower($mpRaw)] ?? ($mapelByNama[$normalisasiKunci($mpRaw)] ?? null));

        if ($idxCocok === null) {
            // Fallback pencocokan substring bila nama mapel mengandung/dikandung teks mapel di tabel guru
            $mpNorm = $normalisasiKunci($mpRaw);
            foreach ($daftarMapel as $idxCandidate => $mpCand) {
                $candNorm = $normalisasiKunci((string) ($mpCand['nama_mapel'] ?? ''));
                if ($candNorm !== '' && (str_contains($candNorm, $mpNorm) || str_contains($mpNorm, $candNorm))) {
                    $idxCocok = $idxCandidate;
                    break;
                }
            }
        }

        if ($idxCocok !== null) {
            $gKey = $gInfo['pk'] !== '' ? $gInfo['pk'] : $gInfo['label'];
            $pengampuDariGuruByIdx[$idxCocok]['guru'][$gKey] = $gInfo['label'];
            if (!isset($pengampuDariGuruByIdx[$idxCocok]['first_guru_id'])) {
                $pengampuDariGuruByIdx[$idxCocok]['first_guru_id'] = $gInfo['pk'];
            }
            if ((bool) $gInfo['is_login']) {
                $pengampuDariGuruByIdx[$idxCocok]['diampu_saya'] = true;
            }
        }
    }

    foreach ($daftarMapel as $idxItem => $mpItem) {
        $listGuru = array_values($pengampuDariGuruByIdx[$idxItem]['guru'] ?? []);
        if ($listGuru === []) {
            $pengampuTks = trim((string) ($mpItem['pengampu_teks'] ?? ''));
            if ($pengampuTks !== '' && $pengampuTks !== '-') {
                $listGuru[] = $pengampuTks;
            }
        }

        $diampuSaya = (bool) ($pengampuDariGuruByIdx[$idxItem]['diampu_saya'] ?? false);
        if (!$diampuSaya && $listGuru !== []) {
            $identitasSaya = array_filter([
                $normalisasiKunci($namaGuruLogin),
                $normalisasiKunci($guruKodeLogin),
                $normalisasiKunci($usernameLogin),
            ]);
            foreach ($listGuru as $labelG) {
                $labelNorm = $normalisasiKunci($labelG);
                foreach ($identitasSaya as $idn) {
                    if ($idn !== '' && str_contains($labelNorm, $idn)) {
                        $diampuSaya = true;
                        break 2;
                    }
                }
            }
        }

        $daftarMapel[$idxItem]['guru_pengampu'] = $listGuru !== [] ? implode(', ', $listGuru) : '-';
        $daftarMapel[$idxItem]['guru_id_ref']   = (string) ($pengampuDariGuruByIdx[$idxItem]['first_guru_id'] ?? '');
        $daftarMapel[$idxItem]['diampu_saya']   = $diampuSaya;
    }

    if ($isGuru && $kataCari !== '') {
        $needle = mb_strtolower($kataCari, 'UTF-8');
        $daftarMapel = array_values(array_filter(
            $daftarMapel,
            static function (array $mp) use ($needle): bool {
                $gabungan = mb_strtolower(
                    trim(
                        (string) ($mp['kode_mapel'] ?? '') . ' '
                        . (string) ($mp['nama_mapel'] ?? '') . ' '
                        . (string) ($mp['guru_pengampu'] ?? '') . ' '
                        . (string) ($mp['kkm'] ?? '')
                    ),
                    'UTF-8'
                );
                return str_contains($gabungan, $needle);
            }
        ));
    }
} catch (Throwable $e) {
    echo '<div class="alert alert-warning rounded-3 small">Info data: ' . $escape($e->getMessage()) . '</div>';
}
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div>
        <h1 class="h5 fw-bold mb-0">
          <i class="bi bi-book-half me-2"></i>Mata Pelajaran
        </h1>
        <small class="text-white-50">
          <?= $isGuru ? 'Pencarian data mata pelajaran dan guru pengampu' : 'Daftar mata pelajaran dan pengaturan guru pengampu'; ?>
        </small>
      </div>
      <div class="d-flex align-items-center gap-2">
        <span class="badge rounded-pill bg-light text-tosca-dark px-3 py-2 fw-semibold">
          <?= count($daftarMapel); ?> Mata Pelajaran
        </span>
        <a href="index.php?halaman=beranda" class="btn btn-light btn-sm fw-semibold text-tosca-dark rounded-3">
          &larr; Kembali ke Beranda
        </a>
      </div>
    </div>

    <div class="card-body p-4 d-flex flex-column gap-4">
      <?php if ($pesanAksi !== null): ?>
        <div class="alert alert-<?= $escape($pesanAksi['tipe']); ?> rounded-3 mb-0">
          <?= $escape($pesanAksi['teks']); ?>
        </div>
      <?php endif; ?>

      <?php if ($isGuru): ?>
        <form method="GET" class="p-3 border rounded-3 bg-light">
          <input type="hidden" name="halaman" value="mata_pelajaran">
          <div class="row g-2 align-items-end">
            <div class="col-12 col-md-9">
              <label for="cariMapelGuru" class="form-label small fw-semibold text-tosca-dark mb-1">Cari Mata Pelajaran</label>
              <input
                type="text"
                id="cariMapelGuru"
                name="cari"
                class="form-control form-control-sm"
                value="<?= $escape($kataCari); ?>"
                placeholder="Ketik kode, nama mata pelajaran, atau nama guru pengampu..."
              >
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
              <button type="submit" class="btn btn-tosca btn-sm fw-semibold w-100 rounded-3">
                <i class="bi bi-search me-1"></i> Cari
              </button>
              <?php if ($kataCari !== ''): ?>
                <a href="index.php?halaman=mata_pelajaran" class="btn btn-outline-secondary btn-sm rounded-3">
                  Reset
                </a>
              <?php endif; ?>
            </div>
          </div>
        </form>
      <?php elseif ($isAdmin && $daftarMapel !== []): ?>
        <form method="POST" class="p-3 border rounded-3 bg-light">
          <input type="hidden" name="aksi" value="simpan_pengampu">
          <div class="row g-2 align-items-end">
            <div class="col-md-4">
              <label class="form-label small fw-semibold text-tosca-dark mb-1">Mata Pelajaran</label>
              <select name="mapel_ref" class="form-select form-select-sm" required>
                <?php foreach ($daftarMapel as $mpOpt): ?>
                  <option value="<?= $escape((string) $mpOpt['id']); ?>">
                    <?= $escape((string) $mpOpt['kode_mapel']); ?> &mdash; <?= $escape((string) $mpOpt['nama_mapel']); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-semibold text-tosca-dark mb-1">Pilih Guru Pengampu</label>
              <select name="guru_ref" class="form-select form-select-sm">
                <option value="">-- Pilih Guru --</option>
                <?php foreach ($daftarGuruOpsi as $gOpt): ?>
                  <option value="<?= $escape((string) $gOpt['id']); ?>">
                    <?= $escape((string) $gOpt['label']); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-2">
              <label class="form-label small fw-semibold text-tosca-dark mb-1">Atau Nama Guru</label>
              <input type="text" name="pengampu_manual" class="form-control form-control-sm" placeholder="Opsional">
            </div>
            <div class="col-md-2">
              <button type="submit" class="btn btn-tosca btn-sm fw-semibold w-100 rounded-3">
                Simpan Pengampu
              </button>
            </div>
          </div>
        </form>
      <?php endif; ?>

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th style="width: 60px;">No</th>
              <th>Kode</th>
              <th>Nama Mata Pelajaran</th>
              <th>KKM</th>
              <th>Guru Pengampu</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($daftarMapel === []): ?>
              <tr>
                <td colspan="5" class="text-center text-muted py-4">
                  <?= ($isGuru && $kataCari !== '') ? 'Tidak ada mata pelajaran yang cocok dengan pencarian.' : 'Belum ada data mata pelajaran.'; ?>
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($daftarMapel as $idx => $mp): ?>
                <?php
                $kodeMp     = trim((string) ($mp['kode_mapel'] ?? ''));
                $namaMp     = trim((string) ($mp['nama_mapel'] ?? '-'));
                $kkmMp      = trim((string) ($mp['kkm'] ?? ''));
                $guruAmpu   = trim((string) ($mp['guru_pengampu'] ?? '-'));
                $diampuSaya = (bool) ($mp['diampu_saya'] ?? false);
                ?>
                <tr>
                  <td><?= $idx + 1; ?></td>
                  <td><?= $escape($kodeMp !== '' ? $kodeMp : '-'); ?></td>
                  <td class="fw-bold text-tosca-dark">
                    <?= $escape($namaMp !== '' ? $namaMp : '-'); ?>
                    <?php if ($diampuSaya): ?>
                      <span class="badge rounded-pill text-bg-success ms-1">Diampu Anda</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if ($kkmMp !== ''): ?>
                      <span class="badge rounded-pill bg-light text-tosca-dark border px-3 py-1 fw-bold">
                        <?= $escape($kkmMp); ?>
                      </span>
                    <?php else: ?>
                      <span class="text-muted">-</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if ($guruAmpu !== '' && $guruAmpu !== '-'): ?>
                      <span class="fw-semibold"><?= $escape($guruAmpu); ?></span>
                    <?php else: ?>
                      <span class="text-muted fst-italic">Belum ditetapkan</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</div>