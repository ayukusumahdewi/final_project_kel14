<?php

declare(strict_types=1);

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if ($roleCek !== 'admin') {
    echo '<div class="alert alert-danger rounded-3 ak-reveal ak-visible">Akses ditolak. Halaman ini khusus Admin.</div>';
    return;
}

if (!isset($pdo) || !($pdo instanceof PDO)) {
    echo '<div class="alert alert-danger rounded-3 ak-reveal ak-visible">Koneksi database tidak tersedia.</div>';
    return;
}

$escape = static function (?string $teks): string {
    return function_exists('escapeHtml')
        ? escapeHtml($teks)
        : htmlspecialchars((string) $teks, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$formatIdWali = static function (string $nilai, int $idFallback = 0): string {
    $bersih = trim($nilai);
    if ($bersih === '') {
        $num = $idFallback > 0 ? $idFallback : 1;
        if ($num < 1001) {
            $num = 1000 + $num;
        }
        return 'WM-' . $num;
    }

    if (str_starts_with($bersih, '#')) {
        $angka = ltrim($bersih, '#');
        $num   = ($angka !== '' && ctype_digit($angka)) ? (int) $angka : ($idFallback > 0 ? $idFallback : 1);
        if ($num < 1001) {
            $num = 1000 + $num;
        }
        return 'WM-' . $num;
    }

    $alnum = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $bersih));
    if (str_starts_with($alnum, 'WM')) {
        $angkaRaw = ltrim(substr($alnum, 2), '0');
        $num      = ($angkaRaw !== '' && ctype_digit($angkaRaw)) ? (int) $angkaRaw : 1001;
        if ($num < 1001) {
            $num = 1000 + $num;
        }
        return 'WM-' . $num;
    }
    if (ctype_digit($alnum)) {
        $num = (int) ltrim($alnum, '0');
        if ($num <= 0) {
            $num = 1001;
        } elseif ($num < 1001) {
            $num = 1000 + $num;
        }
        return 'WM-' . $num;
    }

    return str_starts_with(strtoupper($bersih), 'WM-') ? strtoupper($bersih) : strtoupper($bersih);
};

$normalisasiKodeSimpan = static function (string $inputKode, int $idFallback = 0) use ($formatIdWali): string {
    $bersih = trim($inputKode);
    if ($bersih === '') {
        return $formatIdWali('', $idFallback);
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

$halamanRute = isset($_GET['halaman']) && is_string($_GET['halaman']) && trim($_GET['halaman']) !== ''
    ? trim($_GET['halaman'])
    : 'wali_murid_kelas';

$tingkatInput = isset($_GET['tingkat']) && is_string($_GET['tingkat']) ? trim($_GET['tingkat']) : '1';
$kelasIdPilih = isset($_GET['kelas_id']) && is_string($_GET['kelas_id']) ? trim($_GET['kelas_id']) : '';
$kataKunci    = isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '';
$filterJk     = isset($_GET['jk']) && is_string($_GET['jk']) ? strtoupper(trim($_GET['jk'])) : '';

if (!in_array($tingkatInput, ['1', '2', '3', '4', '5', '6', 'semua', 'tanpa_kelas'], true)) {
    $tingkatInput = '1';
}
if (!in_array($filterJk, ['L', 'P'], true)) {
    $filterJk = '';
}

$buatUrlPerKelas = static function (string $tgk, string $klsId = '', string $cari = '', string $jk = '') use ($halamanRute): string {
    $params = ['halaman' => $halamanRute, 'tingkat' => $tgk];
    if ($klsId !== '') {
        $params['kelas_id'] = $klsId;
    }
    if ($cari !== '') {
        $params['cari'] = $cari;
    }
    if ($jk !== '') {
        $params['jk'] = $jk;
    }
    return 'index.php?' . http_build_query($params);
};

$urlKembaliKelas = $buatUrlPerKelas($tingkatInput, $kelasIdPilih, $kataKunci, $filterJk);

$tokenCsrf = function_exists('inputTokenKeamanan') ? inputTokenKeamanan() : '';
$pesanAksi = null;

$hasSiswa     = $adaTabel($pdo, 'siswa');
$kolSiswa     = $hasSiswa ? $ambilKolom($pdo, 'siswa') : [];
$hasKelas     = $adaTabel($pdo, 'kelas');
$kolKelas     = $hasKelas ? $ambilKolom($pdo, 'kelas') : [];
$hasRelasiWms = $adaTabel($pdo, 'wali_murid_siswa');
$kolRelasiWms = $hasRelasiWms ? $ambilKolom($pdo, 'wali_murid_siswa') : [];
$hasUsers     = $adaTabel($pdo, 'users');
$kolUsers     = $hasUsers ? $ambilKolom($pdo, 'users') : [];

$daftarKelas      = [];
$petaKelasNama    = [];
$petaKelasTingkat = [];
$kelasIdByNama    = [];
$kelasIdsByTgk    = ['1' => [], '2' => [], '3' => [], '4' => [], '5' => [], '6' => []];

try {
    if ($hasKelas && $kolKelas !== []) {
        $kolPkKls   = $pilihKolom($kolKelas, ['id', 'id_kelas']) ?? $kolKelas[0];
        $kolNamaKls = $pilihKolom($kolKelas, ['nama_kelas', 'nama', 'kelas']) ?? $kolPkKls;
        $hasTgkKls  = in_array('tingkat', $kolKelas, true);

        $sqlKls = $hasTgkKls
            ? "SELECT `{$kolPkKls}` AS `id`, `{$kolNamaKls}` AS `nama_kelas`, `tingkat` FROM `kelas` ORDER BY `{$kolNamaKls}` ASC"
            : "SELECT `{$kolPkKls}` AS `id`, `{$kolNamaKls}` AS `nama_kelas` FROM `kelas` ORDER BY `{$kolNamaKls}` ASC";
        $stmtKls = $pdo->query($sqlKls);
        if ($stmtKls) {
            $daftarKelas = $stmtKls->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
    }

    usort($daftarKelas, static fn(array $a, array $b): int => strnatcasecmp(
        (string) ($a['nama_kelas'] ?? ''),
        (string) ($b['nama_kelas'] ?? '')
    ));

    foreach ($daftarKelas as &$klsItem) {
        $kid = trim((string) ($klsItem['id'] ?? ''));
        $knm = trim((string) ($klsItem['nama_kelas'] ?? ''));
        $tgk = trim((string) ($klsItem['tingkat'] ?? ''));
        if ($tgk === '') {
            $tgk = $ekstrakTingkat($knm);
        }
        $rombel = '';
        if (preg_match('/^(?:kelas\s*)?[1-6]\s*[- ]?\s*([A-Za-z0-9]+)$/i', $knm, $mR)) {
            $rombel = strtoupper($mR[1]);
        }
        $klsItem['tingkat_parsed'] = $tgk;
        $klsItem['rombel_parsed']  = $rombel;
        if ($kid !== '') {
            $petaKelasNama[$kid]    = $knm !== '' ? $knm : 'Kelas #' . $kid;
            $petaKelasTingkat[$kid] = $tgk;
            if (isset($kelasIdsByTgk[$tgk])) {
                $kelasIdsByTgk[$tgk][] = $kid;
            }
        }
        if ($knm !== '') {
            $kelasIdByNama[strtolower($knm)] = $kid;
        }
    }
    unset($klsItem);
} catch (Throwable) {
    $daftarKelas = [];
}

$daftarSiswaOpsi  = [];
$siswaNamaById    = [];
$siswaKelasIdById = [];
$siswaKelasById   = [];
$siswaTingkatById = [];
$siswaIdByNama    = [];
$siswaIdByNis     = [];
$relasiByWali     = [];

$kolWaliRelRel = $pilihKolom($kolRelasiWms, ['wali_murid_id', 'id_wali_murid', 'id_wali']);
$kolSiswaRelRel = $pilihKolom($kolRelasiWms, ['siswa_id', 'id_siswa']);

try {
    if ($hasSiswa && $kolSiswa !== []) {
        $kolPkS   = $pilihKolom($kolSiswa, ['id', 'id_siswa']) ?? $kolSiswa[0];
        $kolNamaS = $pilihKolom($kolSiswa, ['nama_siswa', 'nama_lengkap', 'nama']);
        $kolNisS  = $pilihKolom($kolSiswa, ['nis', 'username']);
        $kolKlsS  = $pilihKolom($kolSiswa, ['kelas_id', 'id_kelas', 'kelas']);
        $kolTgkS  = $pilihKolom($kolSiswa, ['tingkat']);
        $kolWaliS = $pilihKolom($kolSiswa, ['wali_murid_id', 'id_wali_murid', 'id_wali']);

        if ($kolNamaS !== null) {
            $selS = ["`{$kolPkS}` AS `id`", "`{$kolNamaS}` AS `nama_siswa`"];
            if ($kolNisS !== null) {
                $selS[] = "`{$kolNisS}` AS `nis`";
            }
            if ($kolKlsS !== null) {
                $selS[] = "`{$kolKlsS}` AS `kelas_id`";
            }
            if ($kolTgkS !== null) {
                $selS[] = "`{$kolTgkS}` AS `tingkat_siswa`";
            }
            if ($kolWaliS !== null) {
                $selS[] = "`{$kolWaliS}` AS `wali_murid_id`";
            }
            $stmtS = $pdo->query('SELECT ' . implode(', ', $selS) . " FROM `siswa` ORDER BY `{$kolPkS}` ASC");
            if ($stmtS) {
                $daftarSiswaOpsi = $stmtS->fetchAll(PDO::FETCH_ASSOC) ?: [];
                foreach ($daftarSiswaOpsi as $swItem) {
                    $sidInt  = (int) ($swItem['id'] ?? 0);
                    $nmSw    = trim((string) ($swItem['nama_siswa'] ?? ''));
                    $nisSw   = trim((string) ($swItem['nis'] ?? ''));
                    $kidSw   = trim((string) ($swItem['kelas_id'] ?? ''));
                    $tgkSwDb = trim((string) ($swItem['tingkat_siswa'] ?? ''));

                    $resolvedKid = '';
                    $labelKls    = '';
                    $tgkSw       = $ekstrakTingkat($tgkSwDb);

                    if ($kidSw !== '' && $kidSw !== '0') {
                        if (isset($petaKelasNama[$kidSw])) {
                            $resolvedKid = $kidSw;
                            $labelKls    = $petaKelasNama[$kidSw];
                            if ($tgkSw === '') {
                                $tgkSw = $petaKelasTingkat[$kidSw] ?? $ekstrakTingkat($labelKls);
                            }
                        } elseif (isset($kelasIdByNama[strtolower($kidSw)])) {
                            $resolvedKid = $kelasIdByNama[strtolower($kidSw)];
                            $labelKls    = $petaKelasNama[$resolvedKid] ?? $kidSw;
                            if ($tgkSw === '') {
                                $tgkSw = $petaKelasTingkat[$resolvedKid] ?? $ekstrakTingkat($labelKls);
                            }
                        } else {
                            $resolvedKid = $kidSw;
                            $labelKls    = $kidSw;
                            if ($tgkSw === '') {
                                $tgkSw = $ekstrakTingkat($kidSw);
                            }
                        }
                    } elseif ($tgkSw !== '') {
                        $labelKls = 'Kelas ' . $tgkSw;
                    }

                    if ($sidInt > 0) {
                        $siswaNamaById[$sidInt]    = $nmSw;
                        $siswaKelasIdById[$sidInt] = $resolvedKid;
                        $siswaKelasById[$sidInt]   = $labelKls;
                        $siswaTingkatById[$sidInt] = $tgkSw;

                        if ($nmSw !== '') {
                            $siswaIdByNama[strtolower($nmSw)] = $sidInt;
                        }
                        if ($nisSw !== '') {
                            $siswaIdByNis[strtolower($nisSw)] = $sidInt;
                        }

                        $widDirect = (int) ($swItem['wali_murid_id'] ?? 0);
                        if ($widDirect > 0) {
                            $relasiByWali[$widDirect][] = $sidInt;
                        }
                    }
                }
            }
        }
    }
} catch (Throwable) {
    $daftarSiswaOpsi = [];
}

$kolWaliAll = $adaTabel($pdo, 'wali_murid') ? $ambilKolom($pdo, 'wali_murid') : [];
$kolPkWAll  = $pilihKolom($kolWaliAll, ['id', 'wali_murid_id']) ?? ($kolWaliAll[0] ?? 'id');
$kolKodeWAll = $pilihKolom($kolWaliAll, ['kode_wali', 'kode_wali_murid', 'id_wali_murid', 'id_wali']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $adaTabel($pdo, 'wali_murid')) {
    $tokenValid = function_exists('validasiTokenKeamanan')
        ? validasiTokenKeamanan(isset($_POST['token_keamanan_form']) && is_string($_POST['token_keamanan_form']) ? $_POST['token_keamanan_form'] : null)
        : true;

    $aksiPost = trim((string) ($_POST['aksi'] ?? ''));

    if (!$tokenValid) {
        $pesanAksi = ['tipe' => 'danger', 'teks' => 'Token keamanan form tidak valid. Silakan muat ulang dan coba lagi.'];
    } elseif ($aksiPost === 'edit_wali_murid') {
        $idWali     = (int) ($_POST['id'] ?? 0);
        $kodeBaru   = trim((string) ($_POST['kode_wali'] ?? ''));
        $namaBaru   = trim((string) ($_POST['nama_wali'] ?? ''));
        $noHpBaru   = trim((string) ($_POST['no_hp'] ?? ''));
        $pekBaru    = trim((string) ($_POST['pekerjaan'] ?? ''));
        $alamatBaru = trim((string) ($_POST['alamat'] ?? ''));
        $siswaIdBr  = (int) ($_POST['siswa_id'] ?? 0);

        if ($idWali <= 0) {
            $pesanAksi = ['tipe' => 'warning', 'teks' => 'ID wali murid tidak valid.'];
        } elseif ($namaBaru === '') {
            $pesanAksi = ['tipe' => 'warning', 'teks' => 'Nama Wali Murid wajib diisi.'];
        } else {
            try {
                $pdo->beginTransaction();

                $kolNamaW = $pilihKolom($kolWaliAll, ['nama_wali', 'nama_wali_murid', 'nama_lengkap', 'nama']);
                $kolHpW   = $pilihKolom($kolWaliAll, ['no_hp', 'telepon', 'hp']);
                $kolUserW = $pilihKolom($kolWaliAll, ['user_id', 'id_user']);

                $kodeTersimpan = $normalisasiKodeSimpan($kodeBaru, $idWali);
                $setSql        = [];
                $paramsUpd     = [':pk_id' => $idWali];

                if ($kolKodeWAll !== null && $kolKodeWAll !== $kolPkWAll) {
                    $setSql[]                = "`{$kolKodeWAll}` = :kode_wali";
                    $paramsUpd[':kode_wali'] = $kodeTersimpan;
                }
                if ($kolNamaW !== null) {
                    $setSql[]                = "`{$kolNamaW}` = :nama_wali";
                    $paramsUpd[':nama_wali'] = $namaBaru;
                }
                if ($kolHpW !== null) {
                    $setSql[]            = "`{$kolHpW}` = :no_hp";
                    $paramsUpd[':no_hp'] = $noHpBaru !== '' ? $noHpBaru : null;
                }
                if (in_array('pekerjaan', $kolWaliAll, true)) {
                    $setSql[]                = '`pekerjaan` = :pekerjaan';
                    $paramsUpd[':pekerjaan'] = $pekBaru !== '' ? $pekBaru : null;
                }
                if (in_array('alamat', $kolWaliAll, true)) {
                    $setSql[]              = '`alamat` = :alamat';
                    $paramsUpd[':alamat'] = $alamatBaru !== '' ? $alamatBaru : null;
                }

                if ($setSql !== []) {
                    $pdo->prepare('UPDATE `wali_murid` SET ' . implode(', ', $setSql) . " WHERE `{$kolPkWAll}` = :pk_id")
                        ->execute($paramsUpd);
                }

                // Sinkronkan nama & username akun wali di tabel users jika terhubung user_id
                if ($hasUsers && $kolUsers !== [] && $kolUserW !== null) {
                    $stmtGetUid = $pdo->prepare("SELECT `{$kolUserW}` FROM `wali_murid` WHERE `{$kolPkWAll}` = :pk_id LIMIT 1");
                    $stmtGetUid->execute([':pk_id' => $idWali]);
                    $uidWali = (int) ($stmtGetUid->fetchColumn() ?: 0);

                    if ($uidWali > 0) {
                        $kolPkU   = $pilihKolom($kolUsers, ['id', 'id_user']);
                        $kolNamaU = $pilihKolom($kolUsers, ['nama_lengkap', 'nama']);
                        if ($kolPkU !== null) {
                            $setU    = [];
                            $paramU  = [':uid' => $uidWali];
                            if ($kolNamaU !== null) {
                                $setU[]          = "`{$kolNamaU}` = :nama_u";
                                $paramU[':nama_u'] = $namaBaru;
                            }
                            if ($setU !== []) {
                                $pdo->prepare('UPDATE `users` SET ' . implode(', ', $setU) . " WHERE `{$kolPkU}` = :uid")
                                    ->execute($paramU);
                            }
                        }
                    }
                }

                if ($hasRelasiWms && $kolWaliRelRel !== null && $kolSiswaRelRel !== null) {
                    $pdo->prepare("DELETE FROM `wali_murid_siswa` WHERE `{$kolWaliRelRel}` = :wid")
                        ->execute([':wid' => $idWali]);
                    if ($siswaIdBr > 0) {
                        $pdo->prepare("INSERT INTO `wali_murid_siswa` (`{$kolWaliRelRel}`, `{$kolSiswaRelRel}`) VALUES (:wid, :sid)")
                            ->execute([':wid' => $idWali, ':sid' => $siswaIdBr]);
                    }
                }

                $pdo->commit();

                if ($kolKodeWAll === null) {
                    $pesanAksi = [
                        'tipe' => 'warning',
                        'teks' => "Data lain tersimpan, namun kolom `kode_wali` belum ada di tabel `wali_murid`. Jalankan ALTER TABLE `wali_murid` ADD COLUMN `kode_wali` VARCHAR(30) NULL DEFAULT NULL AFTER `user_id`; agar ID wali tersimpan permanen.",
                    ];
                } else {
                    $pesanAksi = [
                        'tipe' => 'success',
                        'teks' => "Data wali murid ({$kodeTersimpan}) berhasil diperbarui.",
                    ];
                }
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $pesanAksi = ['tipe' => 'danger', 'teks' => 'Gagal memperbarui data wali murid: ' . $e->getMessage()];
            }
        }
    } elseif ($aksiPost === 'hapus_wali_murid') {
        $idHapus = (int) ($_POST['id'] ?? 0);

        if ($idHapus <= 0) {
            $pesanAksi = ['tipe' => 'warning', 'teks' => 'ID wali murid tidak valid.'];
        } else {
            try {
                $pdo->beginTransaction();

                if ($hasRelasiWms && $kolWaliRelRel !== null) {
                    $pdo->prepare("DELETE FROM `wali_murid_siswa` WHERE `{$kolWaliRelRel}` = :wid")
                        ->execute([':wid' => $idHapus]);
                }

                $pdo->prepare("DELETE FROM `wali_murid` WHERE `{$kolPkWAll}` = :pk_id")
                    ->execute([':pk_id' => $idHapus]);

                $pdo->commit();
                $pesanAksi = ['tipe' => 'success', 'teks' => 'Data wali murid berhasil dihapus.'];
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $pesanAksi = ['tipe' => 'danger', 'teks' => 'Gagal menghapus data wali murid: ' . $e->getMessage()];
            }
        }
    }
}

if ($hasRelasiWms && $kolWaliRelRel !== null && $kolSiswaRelRel !== null) {
    try {
        $stmtRel = $pdo->query("SELECT `{$kolWaliRelRel}` AS `wid`, `{$kolSiswaRelRel}` AS `sid` FROM `wali_murid_siswa`");
        if ($stmtRel) {
            foreach ($stmtRel->fetchAll(PDO::FETCH_ASSOC) ?: [] as $relRow) {
                $widR = (int) ($relRow['wid'] ?? 0);
                $sidR = (int) ($relRow['sid'] ?? 0);
                if ($widR > 0 && $sidR > 0) {
                    $relasiByWali[$widR][] = $sidR;
                }
            }
        }
    } catch (Throwable) {
        // Pertahankan relasi langsung jika ada
    }
}

$daftarWali = [];
$pesanError = null;

try {
    if ($adaTabel($pdo, 'wali_murid') && $kolWaliAll !== []) {
        $kolPkW   = "w.`{$kolPkWAll}`";
        $kolNamaW = in_array('nama_wali', $kolWaliAll, true)
            ? 'w.`nama_wali`'
            : (in_array('nama_wali_murid', $kolWaliAll, true) ? 'w.`nama_wali_murid`' : (in_array('nama_lengkap', $kolWaliAll, true) ? 'w.`nama_lengkap`' : "CONCAT('Wali #', {$kolPkW})"));
        $kolHpW     = in_array('no_hp', $kolWaliAll, true) ? 'w.`no_hp`' : (in_array('telepon', $kolWaliAll, true) ? 'w.`telepon`' : "''");
        $kolPekW    = in_array('pekerjaan', $kolWaliAll, true) ? 'w.`pekerjaan`' : "''";
        $kolAlmtW   = in_array('alamat', $kolWaliAll, true) ? 'w.`alamat`' : "''";
        $kolJkW     = in_array('jenis_kelamin', $kolWaliAll, true) ? 'w.`jenis_kelamin`' : (in_array('jk', $kolWaliAll, true) ? 'w.`jk`' : "''");
        $kolSidW    = $pilihKolom($kolWaliAll, ['siswa_id', 'id_siswa']);
        $kolKlsW    = $pilihKolom($kolWaliAll, ['kelas_id', 'id_kelas', 'kelas', 'tingkat']);
        $kolAnakW   = $pilihKolom($kolWaliAll, ['nama_siswa', 'nama_anak', 'siswa', 'anak', 'nis_siswa', 'nis']);

        $extraSel   = [];
        $extraSel[] = $kolSidW !== null ? "w.`{$kolSidW}` AS `direct_siswa_id`" : "'' AS `direct_siswa_id`";
        $extraSel[] = $kolKlsW !== null ? "w.`{$kolKlsW}` AS `direct_kelas_val`" : "'' AS `direct_kelas_val`";
        $extraSel[] = $kolAnakW !== null ? "w.`{$kolAnakW}` AS `direct_anak_val`" : "'' AS `direct_anak_val`";

        $kolKodeWali = $kolKodeWAll !== null
            ? "COALESCE(NULLIF(TRIM(w.`{$kolKodeWAll}`), ''), CONCAT('WM-', {$kolPkW}))"
            : "CONCAT('WM-', {$kolPkW})";

        $sqlList = "SELECT
                        {$kolPkW} AS `id`,
                        {$kolKodeWali} AS `id_wali_kode`,
                        {$kolNamaW} AS `nama_wali`,
                        {$kolJkW} AS `jenis_kelamin`,
                        {$kolHpW} AS `no_hp`,
                        {$kolPekW} AS `pekerjaan`,
                        {$kolAlmtW} AS `alamat`,
                        " . implode(', ', $extraSel) . "
                    FROM `wali_murid` w
                    ORDER BY {$kolPkW} ASC";
        $stmtList = $pdo->query($sqlList);
        $rawWali  = $stmtList ? ($stmtList->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];

        foreach ($rawWali as $rw) {
            $widCurr    = (int) ($rw['id'] ?? 0);
            $sidsRelasi = $relasiByWali[$widCurr] ?? [];

            $directSid = (int) ($rw['direct_siswa_id'] ?? 0);
            if ($directSid > 0 && !in_array($directSid, $sidsRelasi, true)) {
                $sidsRelasi[] = $directSid;
            }

            $directAnak = trim((string) ($rw['direct_anak_val'] ?? ''));
            if ($directAnak !== '') {
                $keyAnak = strtolower($directAnak);
                if (isset($siswaIdByNama[$keyAnak]) && !in_array($siswaIdByNama[$keyAnak], $sidsRelasi, true)) {
                    $sidsRelasi[] = $siswaIdByNama[$keyAnak];
                } elseif (isset($siswaIdByNis[$keyAnak]) && !in_array($siswaIdByNis[$keyAnak], $sidsRelasi, true)) {
                    $sidsRelasi[] = $siswaIdByNis[$keyAnak];
                }
            }

            $sidPertama   = $sidsRelasi !== [] ? (int) $sidsRelasi[0] : 0;
            $namaAnakArr  = [];
            $kelasAnakArr = [];
            $kelasIdSet   = [];
            $tingkatSet   = [];

            foreach ($sidsRelasi as $sidItem) {
                if (!empty($siswaNamaById[$sidItem])) {
                    $namaAnakArr[] = $siswaNamaById[$sidItem];
                }
                if (!empty($siswaKelasById[$sidItem])) {
                    $kelasAnakArr[] = $siswaKelasById[$sidItem];
                }
                if (!empty($siswaKelasIdById[$sidItem]) && $siswaKelasIdById[$sidItem] !== '0') {
                    $kelasIdSet[$siswaKelasIdById[$sidItem]] = true;
                }
                if (!empty($siswaTingkatById[$sidItem])) {
                    $tingkatSet[$siswaTingkatById[$sidItem]] = true;
                }
            }

            if ($namaAnakArr === [] && $directAnak !== '') {
                $namaAnakArr[] = $directAnak;
            }

            $directKls = trim((string) ($rw['direct_kelas_val'] ?? ''));
            if ($directKls !== '' && $directKls !== '0') {
                if (isset($petaKelasNama[$directKls])) {
                    $kelasIdSet[$directKls] = true;
                    $kelasAnakArr[]         = $petaKelasNama[$directKls];
                    $tgkD = $petaKelasTingkat[$directKls] ?? $ekstrakTingkat($petaKelasNama[$directKls]);
                    if ($tgkD !== '') {
                        $tingkatSet[$tgkD] = true;
                    }
                } elseif (isset($kelasIdByNama[strtolower($directKls)])) {
                    $kidFound = $kelasIdByNama[strtolower($directKls)];
                    $kelasIdSet[$kidFound] = true;
                    $kelasAnakArr[]        = $petaKelasNama[$kidFound] ?? $directKls;
                    $tgkD = $petaKelasTingkat[$kidFound] ?? $ekstrakTingkat($directKls);
                    if ($tgkD !== '') {
                        $tingkatSet[$tgkD] = true;
                    }
                } else {
                    $kelasAnakArr[] = $directKls;
                    $tgkD = $ekstrakTingkat($directKls);
                    if ($tgkD !== '') {
                        $tingkatSet[$tgkD] = true;
                    }
                }
            }

            foreach ($kelasAnakArr as $kLabelItem) {
                $tgkEkstrak = $ekstrakTingkat($kLabelItem);
                if ($tgkEkstrak !== '') {
                    $tingkatSet[$tgkEkstrak] = true;
                }
            }

            $jkStr       = strtoupper(trim((string) ($rw['jenis_kelamin'] ?? '')));
            $kodeWaliFmt = $formatIdWali((string) ($rw['id_wali_kode'] ?? ''), $widCurr);

            $daftarWali[] = [
                'id'            => $widCurr,
                'id_wali_kode'  => $kodeWaliFmt,
                'nama_wali'     => (string) ($rw['nama_wali'] ?? '-'),
                'jenis_kelamin' => in_array($jkStr, ['L', 'P'], true) ? $jkStr : '-',
                'no_hp'         => trim((string) ($rw['no_hp'] ?? '')),
                'pekerjaan'     => trim((string) ($rw['pekerjaan'] ?? '')),
                'alamat'        => trim((string) ($rw['alamat'] ?? '')),
                'siswa_id'      => $sidPertama,
                'nama_siswa'    => implode(', ', array_unique($namaAnakArr)),
                'kelas_anak'    => implode(', ', array_unique($kelasAnakArr)),
                'kelas_ids'     => array_keys($kelasIdSet),
                'tingkats'      => array_keys($tingkatSet),
            ];
        }
    } else {
        $pesanError = 'Tabel wali_murid belum ditemukan di database.';
    }
} catch (Throwable $e) {
    $pesanError = $e->getMessage();
}

$jumlahTanpaKelas = 0;
foreach ($daftarWali as $cekW) {
    if (($cekW['tingkats'] ?? []) === [] && ($cekW['kelas_ids'] ?? []) === []) {
        $jumlahTanpaKelas++;
    }
}

$rombelKelasIni = [];
if (preg_match('/^[1-6]$/', $tingkatInput)) {
    foreach ($daftarKelas as $kls) {
        if ((string) ($kls['tingkat_parsed'] ?? '') === $tingkatInput) {
            $rombelKelasIni[] = $kls;
        }
    }
}

$waliTersaring = array_values(array_filter(
    $daftarWali,
    static function (array $w) use ($tingkatInput, $kelasIdPilih, $kelasIdsByTgk, $kataKunci, $filterJk): bool {
        if ($kelasIdPilih !== '') {
            $cocokKid = in_array($kelasIdPilih, $w['kelas_ids'] ?? [], true);
            if (!$cocokKid && preg_match('/^[1-6]$/', $tingkatInput)) {
                $cocokKid = in_array($tingkatInput, $w['tingkats'] ?? [], true);
            }
            if (!$cocokKid) {
                return false;
            }
        } elseif ($tingkatInput === 'tanpa_kelas') {
            if (($w['tingkats'] ?? []) !== [] || ($w['kelas_ids'] ?? []) !== []) {
                return false;
            }
        } elseif (preg_match('/^[1-6]$/', $tingkatInput)) {
            $cocokTgk = in_array($tingkatInput, $w['tingkats'] ?? [], true);
            if (!$cocokTgk && !empty($kelasIdsByTgk[$tingkatInput])) {
                $cocokTgk = array_intersect($w['kelas_ids'] ?? [], $kelasIdsByTgk[$tingkatInput]) !== [];
            }
            if (!$cocokTgk) {
                return false;
            }
        }

        if ($filterJk !== '' && $w['jenis_kelamin'] !== $filterJk) {
            return false;
        }

        if ($kataKunci !== '') {
            $haystack = strtolower(
                $w['id_wali_kode'] . ' ' . $w['nama_wali'] . ' ' . $w['nama_siswa'] . ' ' . $w['kelas_anak'] . ' ' . $w['pekerjaan'] . ' ' . $w['no_hp']
            );
            if (!str_contains($haystack, strtolower($kataKunci))) {
                return false;
            }
        }

        return true;
    }
));

$judulHalaman = match ($tingkatInput) {
    'tanpa_kelas' => 'Data Wali Murid - Belum Ada Kelas Anak',
    'semua'       => 'Data Wali Murid - Semua Kelas',
    default       => 'Data Wali Murid Kelas ' . $tingkatInput,
};
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2 ak-reveal ak-visible">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1"><?= $escape($judulHalaman); ?></h1>
    <p class="text-muted small mb-0">Daftar orang tua / wali murid berdasarkan kelas anak (termasuk rombel A – C).</p>
  </div>
  <a href="index.php?halaman=wali_murid" class="btn btn-outline-tosca btn-sm">
    <i class="bi bi-arrow-left me-1"></i> Kembali ke Pilih Kelas
  </a>
</div>

<?php if ($pesanAksi !== null): ?>
  <div class="alert alert-<?= $escape($pesanAksi['tipe']); ?> alert-dismissible fade show rounded-3 shadow-sm mb-3 ak-reveal ak-visible" role="alert">
    <i class="bi bi-info-circle-fill me-2"></i>
    <?= $escape($pesanAksi['teks']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
  </div>
<?php endif; ?>

<?php if ($pesanError !== null): ?>
  <div class="alert alert-warning rounded-3 ak-reveal ak-visible" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    Kendala memuat data: <?= $escape($pesanError); ?>
  </div>
<?php endif; ?>

<!-- Navigasi Cepat Kelas 1-6 dan Rombel A-C -->
<div class="card akademika-card mb-4 ak-reveal ak-visible">
  <div class="card-body p-3 p-md-4">
    <div class="d-flex flex-wrap gap-1 mb-3">
      <?php foreach (['1', '2', '3', '4', '5', '6'] as $tgk): ?>
        <a href="<?= $escape($buatUrlPerKelas($tgk)); ?>"
           class="btn btn-sm <?= $tingkatInput === $tgk ? 'btn-tosca fw-semibold' : 'btn-light border'; ?>">
          Kelas <?= $tgk; ?>
        </a>
      <?php endforeach; ?>
      <a href="<?= $escape($buatUrlPerKelas('tanpa_kelas')); ?>"
         class="btn btn-sm <?= $tingkatInput === 'tanpa_kelas' ? 'btn-tosca fw-semibold' : 'btn-light border'; ?>">
        Belum Ada Kelas (<?= $jumlahTanpaKelas; ?>)
      </a>
      <a href="<?= $escape($buatUrlPerKelas('semua')); ?>"
         class="btn btn-sm <?= $tingkatInput === 'semua' ? 'btn-tosca fw-semibold' : 'btn-light border'; ?>">
        Semua (<?= count($daftarWali); ?>)
      </a>
    </div>

    <?php if ($rombelKelasIni !== []): ?>
      <div class="pt-2 border-top d-flex flex-wrap align-items-center gap-1 mb-3">
        <span class="small fw-semibold text-tosca-dark me-1">Rombel Kelas <?= $escape($tingkatInput); ?>:</span>
        <a href="<?= $escape($buatUrlPerKelas($tingkatInput)); ?>"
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
          <a href="<?= $escape($buatUrlPerKelas($tingkatInput, $rkid)); ?>"
             class="btn btn-sm <?= $kelasIdPilih === $rkid ? 'btn-tosca fw-semibold' : 'btn-light border'; ?>">
            <?= $escape($teks); ?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form action="index.php" method="GET" class="row g-2 pt-2 border-top align-items-end">
      <input type="hidden" name="halaman" value="<?= $escape($halamanRute); ?>">
      <input type="hidden" name="tingkat" value="<?= $escape($tingkatInput); ?>">
      <?php if ($kelasIdPilih !== ''): ?>
        <input type="hidden" name="kelas_id" value="<?= $escape($kelasIdPilih); ?>">
      <?php endif; ?>

      <div class="col-12 col-md-6">
        <label for="cariWaliKelas" class="form-label small fw-semibold mb-1">Cari Nama Wali / Anak / Kelas / No. HP</label>
        <input type="text" id="cariWaliKelas" name="cari" class="form-control form-control-sm" value="<?= $escape($kataKunci); ?>" placeholder="Ketik kata kunci...">
      </div>

      <div class="col-12 col-md-3">
        <label for="filterJkWaliKelas" class="form-label small fw-semibold mb-1">Jenis Kelamin</label>
        <select id="filterJkWaliKelas" name="jk" class="form-select form-select-sm">
          <option value="">Semua</option>
          <option value="L" <?= $filterJk === 'L' ? 'selected' : ''; ?>>Laki-laki (L)</option>
          <option value="P" <?= $filterJk === 'P' ? 'selected' : ''; ?>>Perempuan (P)</option>
        </select>
      </div>

      <div class="col-12 col-md-3 d-flex gap-1">
        <button type="submit" class="btn btn-sm btn-tosca w-100"><i class="bi bi-search me-1"></i> Cari</button>
        <a href="<?= $escape($buatUrlPerKelas($tingkatInput)); ?>" class="btn btn-sm btn-light border">Reset</a>
      </div>
    </form>
  </div>
</div>

<!-- Tabel Data Wali Murid -->
<div class="card akademika-card ak-reveal ak-visible">
  <div class="card-body p-4">
    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
      <h2 class="h6 fw-bold text-tosca-dark mb-0">Daftar Wali Murid</h2>
      <span class="badge rounded-pill bg-tosca-gradient"><?= count($waliTersaring); ?> wali murid</span>
    </div>

    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th style="width: 55px;">No</th>
            <th style="width: 130px;">ID Wali</th>
            <th>Nama Wali Murid</th>
            <th>Siswa (Anak)</th>
            <th>Kelas Anak</th>
            <th>No. HP</th>
            <th>Pekerjaan</th>
            <th class="text-end" style="width: 170px;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($waliTersaring === []): ?>
            <tr>
              <td colspan="8" class="text-center text-muted py-4">Belum ada data wali murid pada pilihan ini.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($waliTersaring as $idx => $w): ?>
              <?php
              $idWaliRow    = (int) ($w['id'] ?? 0);
              $kodeWaliRow  = $formatIdWali((string) ($w['id_wali_kode'] ?? ''), $idWaliRow);
              $siswaIdRow   = (int) ($w['siswa_id'] ?? 0);
              $namaWaliRow  = (string) ($w['nama_wali'] ?? '-');
              $namaAnakRow  = trim((string) ($w['nama_siswa'] ?? ''));
              $kelasAnakRow = trim((string) ($w['kelas_anak'] ?? ''));
              $noHpRow      = trim((string) ($w['no_hp'] ?? ''));
              $pekRow       = trim((string) ($w['pekerjaan'] ?? ''));
              $alamatRow    = trim((string) ($w['alamat'] ?? ''));
              ?>
              <tr>
                <td><?= $idx + 1; ?></td>
                <td>
                  <span class="badge text-bg-light border text-tosca-primary"><?= $escape($kodeWaliRow); ?></span>
                </td>
                <td class="fw-semibold text-tosca-dark"><?= $escape($namaWaliRow); ?></td>
                <td><?= $escape($namaAnakRow !== '' ? $namaAnakRow : '-'); ?></td>
                <td>
                  <?php if ($kelasAnakRow !== ''): ?>
                    <span class="badge text-bg-light border text-tosca-primary"><?= $escape($kelasAnakRow); ?></span>
                  <?php else: ?>
                    <span class="text-muted">-</span>
                  <?php endif; ?>
                </td>
                <td><?= $escape($noHpRow !== '' ? $noHpRow : '-'); ?></td>
                <td><?= $escape($pekRow !== '' ? $pekRow : '-'); ?></td>
                <td class="text-end text-nowrap">
                  <button
                    type="button"
                    class="btn btn-sm btn-outline-tosca fw-semibold rounded-3 btn-edit-wali-kelas"
                    data-bs-toggle="modal"
                    data-bs-target="#modalEditWaliKelas"
                    data-id="<?= $idWaliRow; ?>"
                    data-kode-wali="<?= $escape($kodeWaliRow); ?>"
                    data-siswa-id="<?= $siswaIdRow > 0 ? $siswaIdRow : '0'; ?>"
                    data-nama="<?= $escape($namaWaliRow !== '-' ? $namaWaliRow : ''); ?>"
                    data-hp="<?= $escape($noHpRow); ?>"
                    data-pekerjaan="<?= $escape($pekRow); ?>"
                    data-alamat="<?= $escape($alamatRow); ?>"
                  >
                    <i class="bi bi-pencil-square me-1"></i>Edit
                  </button>

                  <form action="<?= $escape($urlKembaliKelas); ?>" method="POST" class="d-inline" onsubmit="return confirm('Hapus data wali murid ini?');">
                    <?= $tokenCsrf; ?>
                    <input type="hidden" name="aksi" value="hapus_wali_murid">
                    <input type="hidden" name="id" value="<?= $idWaliRow; ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-3" title="Hapus">
                      <i class="bi bi-trash"></i>
                    </button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal Edit Data Wali Murid -->
<div class="modal fade" id="modalEditWaliKelas" tabindex="-1" aria-labelledby="modalEditWaliKelasLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 rounded-4">
      <form action="<?= $escape($urlKembaliKelas); ?>" method="POST">
        <?= $tokenCsrf; ?>
        <input type="hidden" name="aksi" value="edit_wali_murid">
        <input type="hidden" name="id" id="editWaliKelasId" value="">

        <div class="modal-header bg-tosca-gradient text-white rounded-top-4">
          <h5 class="modal-title fw-bold" id="modalEditWaliKelasLabel">
            <i class="bi bi-pencil-square me-2"></i>Edit Data Wali Murid
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>

        <div class="modal-body p-4 d-flex flex-column gap-3">
          <div>
            <label for="editKodeWaliKelas" class="form-label small fw-semibold text-tosca-dark">ID Wali Murid</label>
            <input type="text" class="form-control rounded-3" id="editKodeWaliKelas" name="kode_wali" placeholder="WM-1001">
          </div>

          <div>
            <label for="editNamaWaliKelas" class="form-label small fw-semibold text-tosca-dark">
              Nama Lengkap Wali Murid <span class="text-danger">*</span>
            </label>
            <input type="text" class="form-control rounded-3" id="editNamaWaliKelas" name="nama_wali" required>
          </div>

          <div class="row g-3">
            <div class="col-sm-6">
              <label for="editNoHpWaliKelas" class="form-label small fw-semibold text-tosca-dark">No. HP</label>
              <input type="text" class="form-control rounded-3" id="editNoHpWaliKelas" name="no_hp">
            </div>

            <div class="col-sm-6">
              <label for="editPekerjaanWaliKelas" class="form-label small fw-semibold text-tosca-dark">Pekerjaan</label>
              <input type="text" class="form-control rounded-3" id="editPekerjaanWaliKelas" name="pekerjaan">
            </div>
          </div>

          <div>
            <label for="editSiswaWaliKelas" class="form-label small fw-semibold text-tosca-dark">Siswa (Anak)</label>
            <select class="form-select rounded-3" id="editSiswaWaliKelas" name="siswa_id">
              <option value="0">-- Tidak Ditentukan --</option>
              <?php foreach ($daftarSiswaOpsi as $swOpsi): ?>
                <?php
                $sidOpt  = (int) ($swOpsi['id'] ?? 0);
                $namaOpt = (string) ($swOpsi['nama_siswa'] ?? '-');
                $nisOpt  = trim((string) ($swOpsi['nis'] ?? ''));
                $kidOpt  = trim((string) ($swOpsi['kelas_id'] ?? ''));
                $klsOpt  = ($kidOpt !== '' && $kidOpt !== '0') ? ($petaKelasNama[$kidOpt] ?? $kidOpt) : '';
                $infoOpt = [];
                if ($nisOpt !== '') {
                    $infoOpt[] = $nisOpt;
                }
                if ($klsOpt !== '') {
                    $infoOpt[] = 'Kelas ' . $klsOpt;
                }
                ?>
                <option value="<?= $sidOpt; ?>">
                  <?= $escape($namaOpt . ($infoOpt !== [] ? ' (' . implode(' • ', $infoOpt) . ')' : '')); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="editAlamatWaliKelas" class="form-label small fw-semibold text-tosca-dark">Alamat</label>
            <textarea class="form-control rounded-3" id="editAlamatWaliKelas" name="alamat" rows="2"></textarea>
          </div>
        </div>

        <div class="modal-footer border-top-0 px-4 pb-4">
          <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-tosca fw-semibold px-4 rounded-3">
            <i class="bi bi-check-circle me-1"></i> Simpan Perubahan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.btn-edit-wali-kelas').forEach(function (btn) {
      btn.addEventListener('click', function () {
        document.getElementById('editWaliKelasId').value = btn.getAttribute('data-id') || '';
        document.getElementById('editKodeWaliKelas').value = btn.getAttribute('data-kode-wali') || '';
        document.getElementById('editNamaWaliKelas').value = btn.getAttribute('data-nama') || '';
        document.getElementById('editNoHpWaliKelas').value = btn.getAttribute('data-hp') || '';
        document.getElementById('editPekerjaanWaliKelas').value = btn.getAttribute('data-pekerjaan') || '';
        document.getElementById('editSiswaWaliKelas').value = btn.getAttribute('data-siswa-id') || '0';
        document.getElementById('editAlamatWaliKelas').value = btn.getAttribute('data-alamat') || '';
      });
    });
  });
</script>