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

$halamanIndexWali   = 'wali_murid';
$halamanDetailKelas = 'wali_murid_per_kelas';

$hasSiswa     = $adaTabel($pdo, 'siswa');
$kolSiswa     = $hasSiswa ? $ambilKolom($pdo, 'siswa') : [];
$hasKelas     = $adaTabel($pdo, 'kelas');
$kolKelas     = $hasKelas ? $ambilKolom($pdo, 'kelas') : [];
$hasRelasiWms = $adaTabel($pdo, 'wali_murid_siswa');
$kolRelasiWms = $hasRelasiWms ? $ambilKolom($pdo, 'wali_murid_siswa') : [];
$kolWaliAll   = $adaTabel($pdo, 'wali_murid') ? $ambilKolom($pdo, 'wali_murid') : [];
$kolPkWAll    = $pilihKolom($kolWaliAll, ['id', 'wali_murid_id']) ?? ($kolWaliAll[0] ?? 'id');
$kolKodeWAll  = $pilihKolom($kolWaliAll, ['kode_wali', 'kode_wali_murid', 'id_wali_murid', 'id_wali']);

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

    foreach ($daftarKelas as $klsItem) {
        $kid = trim((string) ($klsItem['id'] ?? ''));
        $knm = trim((string) ($klsItem['nama_kelas'] ?? ''));
        $tgk = trim((string) ($klsItem['tingkat'] ?? ''));
        if ($tgk === '') {
            $tgk = $ekstrakTingkat($knm);
        }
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
} catch (Throwable) {
    $daftarKelas = [];
}

$daftarSiswaOpsi  = [];
$siswaKelasIdById = [];
$siswaTingkatById = [];
$siswaIdByNama    = [];
$siswaIdByNis     = [];
$relasiByWali     = [];

$kolWaliRelRel  = $pilihKolom($kolRelasiWms, ['wali_murid_id', 'id_wali_murid', 'id_wali']);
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
                    $tgkSw       = $ekstrakTingkat($tgkSwDb);

                    if ($kidSw !== '' && $kidSw !== '0') {
                        if (isset($petaKelasNama[$kidSw])) {
                            $resolvedKid = $kidSw;
                            if ($tgkSw === '') {
                                $tgkSw = $petaKelasTingkat[$kidSw] ?? $ekstrakTingkat($petaKelasNama[$kidSw]);
                            }
                        } elseif (isset($kelasIdByNama[strtolower($kidSw)])) {
                            $resolvedKid = $kelasIdByNama[strtolower($kidSw)];
                            if ($tgkSw === '') {
                                $tgkSw = $petaKelasTingkat[$resolvedKid] ?? $ekstrakTingkat($kidSw);
                            }
                        } else {
                            $resolvedKid = $kidSw;
                            if ($tgkSw === '') {
                                $tgkSw = $ekstrakTingkat($kidSw);
                            }
                        }
                    }

                    if ($sidInt > 0) {
                        $siswaKelasIdById[$sidInt] = $resolvedKid;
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

    if ($hasRelasiWms && $kolWaliRelRel !== null && $kolSiswaRelRel !== null) {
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
    }
} catch (Throwable) {
    $daftarSiswaOpsi = [];
}

$nextWaliNum = 1;
if ($adaTabel($pdo, 'wali_murid') && $kolWaliAll !== []) {
    try {
        $stmtMax     = $pdo->query("SELECT COALESCE(MAX(`{$kolPkWAll}`), 0) + 1 FROM `wali_murid`");
        $nextWaliNum = max(1, (int) ($stmtMax ? $stmtMax->fetchColumn() : 1));
    } catch (Throwable) {
        $nextWaliNum = 1;
    }
}

$tokenCsrf = function_exists('inputTokenKeamanan') ? inputTokenKeamanan() : '';
$pesanAksi = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $adaTabel($pdo, 'wali_murid')) {
    $tokenValid = function_exists('validasiTokenKeamanan')
        ? validasiTokenKeamanan(isset($_POST['token_keamanan_form']) && is_string($_POST['token_keamanan_form']) ? $_POST['token_keamanan_form'] : null)
        : true;

    $aksiPost = trim((string) ($_POST['aksi'] ?? ''));

    if (!$tokenValid) {
        $pesanAksi = ['tipe' => 'danger', 'teks' => 'Token keamanan form tidak valid. Silakan muat ulang dan coba lagi.'];
    } elseif ($aksiPost === 'tambah_wali_murid') {
        $kodeInput     = trim((string) ($_POST['kode_wali'] ?? ''));
        $namaInput     = trim((string) ($_POST['nama_wali'] ?? ''));
        $jkInput       = strtoupper(trim((string) ($_POST['jenis_kelamin'] ?? '')));
        $siswaIdIn     = (int) ($_POST['siswa_id'] ?? 0);
        $kelasRombelIn = trim((string) ($_POST['kelas_rombel'] ?? ''));
        $noHpInput     = trim((string) ($_POST['no_hp'] ?? ''));
        $alamatInput   = trim((string) ($_POST['alamat'] ?? ''));

        if (!in_array($jkInput, ['L', 'P'], true)) {
            $jkInput = '';
        }

        if ($namaInput === '') {
            $pesanAksi = ['tipe' => 'warning', 'teks' => 'Nama Wali Murid wajib diisi.'];
        } elseif ($jkInput === '') {
            $pesanAksi = ['tipe' => 'warning', 'teks' => 'Jenis Kelamin wajib dipilih.'];
        } else {
            try {
                $pdo->beginTransaction();

                $kodeSimpan = $formatIdWali($kodeInput, $nextWaliNum);
                $kolNamaW   = $pilihKolom($kolWaliAll, ['nama_wali', 'nama_wali_murid', 'nama_lengkap', 'nama']);
                $kolJkW     = $pilihKolom($kolWaliAll, ['jenis_kelamin', 'jk']);
                $kolHpW     = $pilihKolom($kolWaliAll, ['no_hp', 'telepon', 'hp']);
                $kolSidW    = $pilihKolom($kolWaliAll, ['siswa_id', 'id_siswa']);
                $kolKlsW    = $pilihKolom($kolWaliAll, ['kelas_id', 'id_kelas', 'kelas']);
                $kolTgkW    = in_array('tingkat', $kolWaliAll, true) ? 'tingkat' : null;

                $insertCols = [];
                $insertVals = [];
                $insertPrm  = [];

                if ($kolKodeWAll !== null && $kolKodeWAll !== $kolPkWAll) {
                    $insertCols[]          = "`{$kolKodeWAll}`";
                    $insertVals[]          = ':kode_wali';
                    $insertPrm[':kode_wali'] = $kodeSimpan;
                }
                if ($kolNamaW !== null) {
                    $insertCols[]          = "`{$kolNamaW}`";
                    $insertVals[]          = ':nama_wali';
                    $insertPrm[':nama_wali'] = $namaInput;
                }
                if ($kolJkW !== null) {
                    $insertCols[]                = "`{$kolJkW}`";
                    $insertVals[]                = ':jenis_kelamin';
                    $insertPrm[':jenis_kelamin'] = $jkInput;
                }
                if ($kolHpW !== null) {
                    $insertCols[]      = "`{$kolHpW}`";
                    $insertVals[]      = ':no_hp';
                    $insertPrm[':no_hp'] = $noHpInput !== '' ? $noHpInput : null;
                }
                if (in_array('alamat', $kolWaliAll, true)) {
                    $insertCols[]         = '`alamat`';
                    $insertVals[]         = ':alamat';
                    $insertPrm[':alamat'] = $alamatInput !== '' ? $alamatInput : null;
                }
                if ($siswaIdIn > 0 && $kolSidW !== null) {
                    $insertCols[]           = "`{$kolSidW}`";
                    $insertVals[]           = ':siswa_id';
                    $insertPrm[':siswa_id'] = $siswaIdIn;
                }

                $kidPilihan = $kelasRombelIn !== ''
                    ? $kelasRombelIn
                    : ($siswaIdIn > 0 ? ($siswaKelasIdById[$siswaIdIn] ?? '') : '');
                $tgkPilihan = $kidPilihan !== ''
                    ? ($petaKelasTingkat[$kidPilihan] ?? $ekstrakTingkat($petaKelasNama[$kidPilihan] ?? $kidPilihan))
                    : ($siswaIdIn > 0 ? ($siswaTingkatById[$siswaIdIn] ?? '') : '');

                if ($kidPilihan !== '' && $kolKlsW !== null) {
                    $insertCols[]           = "`{$kolKlsW}`";
                    $insertVals[]           = ':kelas_id';
                    $insertPrm[':kelas_id'] = ctype_digit($kidPilihan) ? (int) $kidPilihan : $kidPilihan;
                }
                if ($tgkPilihan !== '' && $kolTgkW !== null) {
                    $insertCols[]          = "`{$kolTgkW}`";
                    $insertVals[]          = ':tingkat';
                    $insertPrm[':tingkat'] = $tgkPilihan;
                }

                if ($insertCols === []) {
                    throw new RuntimeException('Struktur kolom tabel wali_murid tidak sesuai.');
                }

                // Hanya simpan ke tabel wali_murid, tidak membuat akun di tabel pengguna
                $sqlIns = 'INSERT INTO `wali_murid` (' . implode(', ', $insertCols) . ') VALUES (' . implode(', ', $insertVals) . ')';
                $pdo->prepare($sqlIns)->execute($insertPrm);
                $newWaliId = (int) $pdo->lastInsertId();

                if ($newWaliId > 0 && $siswaIdIn > 0 && $hasRelasiWms && $kolWaliRelRel !== null && $kolSiswaRelRel !== null) {
                    $pdo->prepare("INSERT INTO `wali_murid_siswa` (`{$kolWaliRelRel}`, `{$kolSiswaRelRel}`) VALUES (:wid, :sid)")
                        ->execute([':wid' => $newWaliId, ':sid' => $siswaIdIn]);
                }

                $pdo->commit();
                $pesanAksi = [
                    'tipe' => 'success',
                    'teks' => "Data wali murid ({$kodeSimpan}) berhasil disimpan.",
                ];
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $pesanAksi = ['tipe' => 'danger', 'teks' => 'Gagal menyimpan data wali murid: ' . $e->getMessage()];
            }
        }
    }
}

$totalWaliMurid   = 0;
$jumlahTanpaKelas = 0;

try {
    if ($adaTabel($pdo, 'wali_murid') && $kolWaliAll !== []) {
        $kolSidW  = $pilihKolom($kolWaliAll, ['siswa_id', 'id_siswa']);
        $kolKlsW  = $pilihKolom($kolWaliAll, ['kelas_id', 'id_kelas', 'kelas', 'tingkat']);
        $kolAnakW = $pilihKolom($kolWaliAll, ['nama_siswa', 'nama_anak', 'siswa', 'anak', 'nis_siswa', 'nis']);

        $selW = ["`{$kolPkWAll}` AS `id`"];
        if ($kolSidW !== null) {
            $selW[] = "`{$kolSidW}` AS `direct_siswa_id`";
        }
        if ($kolKlsW !== null) {
            $selW[] = "`{$kolKlsW}` AS `direct_kelas_val`";
        }
        if ($kolAnakW !== null) {
            $selW[] = "`{$kolAnakW}` AS `direct_anak_val`";
        }

        $stmtW = $pdo->query('SELECT ' . implode(', ', $selW) . ' FROM `wali_murid`');
        $rawW  = $stmtW ? ($stmtW->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        $totalWaliMurid = count($rawW);

        foreach ($rawW as $rw) {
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

            $hasKelasInfo = false;
            foreach ($sidsRelasi as $sidItem) {
                if (!empty($siswaTingkatById[$sidItem]) || (!empty($siswaKelasIdById[$sidItem]) && $siswaKelasIdById[$sidItem] !== '0')) {
                    $hasKelasInfo = true;
                    break;
                }
            }

            if (!$hasKelasInfo) {
                $directKls = trim((string) ($rw['direct_kelas_val'] ?? ''));
                if ($directKls !== '' && $directKls !== '0') {
                    $hasKelasInfo = true;
                }
            }

            if (!$hasKelasInfo) {
                $jumlahTanpaKelas++;
            }
        }
    }
} catch (Throwable) {
    $totalWaliMurid   = 0;
    $jumlahTanpaKelas = 0;
}

$buatUrlDetailWali = static function (string $tingkat) use ($escape, $halamanDetailKelas): string {
    return $escape('index.php?' . http_build_query([
        'halaman' => $halamanDetailKelas,
        'tingkat' => $tingkat,
    ]));
};
?>

<style>
  .wm-form-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 6px 24px rgba(15, 23, 42, 0.04);
  }
  .wm-form-header {
    background: linear-gradient(90deg, #5b6ef5 0%, #6366f1 55%, #7c6cf6 100%);
    color: #ffffff;
    padding: 14px 22px;
    font-weight: 700;
    font-size: 1rem;
    display: flex;
    align-items: center;
    gap: 10px;
  }
  .wm-submit-btn {
    background: linear-gradient(90deg, #5b6ef5 0%, #7c6cf6 100%);
    color: #ffffff;
    border: none;
    border-radius: 10px;
    padding: 10px 20px;
    font-weight: 600;
    font-size: 0.9rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 6px 16px rgba(99, 102, 241, 0.28);
    transition: transform 0.15s ease, opacity 0.15s ease;
  }
  .wm-submit-btn:hover {
    color: #ffffff;
    transform: translateY(-1px);
    opacity: 0.96;
  }
  .wm-kelas-box {
    display: block;
    text-decoration: none;
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 14px;
    padding: 18px 14px;
    text-align: center;
    color: inherit;
    transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
  }
  .wm-kelas-box:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
    border-color: #c7d2fe;
  }
  .wm-kelas-title {
    font-size: 1rem;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 4px;
  }
  .wm-kelas-sub {
    font-size: 0.8125rem;
    color: #64748b;
    margin-bottom: 0;
  }
  .wm-wide-btn {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 11px 16px;
    font-size: 0.875rem;
    font-weight: 600;
    color: #1e293b;
    text-decoration: none;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: background-color 0.15s ease, border-color 0.15s ease;
  }
  .wm-wide-btn:hover {
    background: #f8fafc;
    border-color: #cbd5e1;
    color: #0f172a;
  }
</style>

<?php if ($pesanAksi !== null): ?>
  <div class="alert alert-<?= $escape($pesanAksi['tipe']); ?> alert-dismissible fade show rounded-3 shadow-sm mb-3 ak-reveal ak-visible" role="alert">
    <i class="bi bi-info-circle-fill me-2"></i>
    <?= $escape($pesanAksi['teks']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
  </div>
<?php endif; ?>

<!-- Card Tambah Data Wali Murid -->
<div class="wm-form-card mb-4 ak-reveal ak-visible" id="tambahDataWaliMurid">
  <div class="wm-form-header">
    <i class="bi bi-person-plus"></i>
    <span>Tambah Data Wali Murid</span>
  </div>

  <form action="index.php?halaman=<?= $escape($halamanIndexWali); ?>" method="POST" class="p-4">
    <?= $tokenCsrf; ?>
    <input type="hidden" name="aksi" value="tambah_wali_murid">

    <div class="row g-3 mb-3">
      <div class="col-12 col-md-4">
        <label for="wmKodeWali" class="form-label small fw-semibold text-dark">
          ID Wali <span class="text-danger">*</span>
        </label>
        <input
          type="text"
          id="wmKodeWali"
          name="kode_wali"
          class="form-control rounded-3"
          value=""
          placeholder="Contoh: WM-1001"
        >
        <div class="form-text small text-muted">Dipakai juga sebagai identitas data wali murid.</div>
      </div>

      <div class="col-12 col-md-4">
        <label for="wmNamaWali" class="form-label small fw-semibold text-dark">
          Nama Wali Murid <span class="text-danger">*</span>
        </label>
        <input type="text" id="wmNamaWali" name="nama_wali" class="form-control rounded-3" placeholder="Masukkan nama lengkap wali murid" required>
      </div>

      <div class="col-12 col-md-4">
        <label for="wmJenisKelamin" class="form-label small fw-semibold text-dark">
          Jenis Kelamin <span class="text-danger">*</span>
        </label>
        <select id="wmJenisKelamin" name="jenis_kelamin" class="form-select rounded-3" required>
          <option value="">-- Pilih --</option>
          <option value="L">Laki-laki (L)</option>
          <option value="P">Perempuan (P)</option>
        </select>
      </div>
    </div>

    <div class="row g-3 mb-3">
      <div class="col-12 col-md-4">
        <label for="wmSiswaAnak" class="form-label small fw-semibold text-dark">Siswa (Anak)</label>
        <select id="wmSiswaAnak" name="siswa_id" class="form-select rounded-3">
          <option value="0">-- Belum Ditentukan --</option>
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

      <div class="col-12 col-md-4">
        <label for="wmKelasRombel" class="form-label small fw-semibold text-dark">Kelas / Rombel</label>
        <select id="wmKelasRombel" name="kelas_rombel" class="form-select rounded-3">
          <option value="">-- Belum Ditentukan --</option>
          <?php foreach ($daftarKelas as $klsOpsi): ?>
            <?php
            $kidK = (string) ($klsOpsi['id'] ?? '');
            $knmK = (string) ($klsOpsi['nama_kelas'] ?? '');
            ?>
            <option value="<?= $escape($kidK); ?>"><?= $escape($knmK); ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-12 col-md-4">
        <label for="wmNoHp" class="form-label small fw-semibold text-dark">No. HP</label>
        <input type="text" id="wmNoHp" name="no_hp" class="form-control rounded-3" placeholder="08xxxxxxxxxx">
      </div>
    </div>

    <div class="mb-4">
      <label for="wmAlamat" class="form-label small fw-semibold text-dark">Alamat</label>
      <input type="text" id="wmAlamat" name="alamat" class="form-control rounded-3" placeholder="Masukkan alamat">
    </div>

    <div class="d-flex justify-content-end">
      <button type="submit" class="wm-submit-btn">Simpan Data Wali Murid</button>
    </div>
  </form>
</div>

<!-- Card Data Wali Murid Per Kelas -->
<div class="card akademika-card ak-reveal ak-visible" id="dataWaliMuridPerKelas">
  <div class="card-body p-4">
    <div class="pb-3 mb-4 border-bottom">
      <h2 class="h5 fw-bold text-tosca-dark mb-1">Data Wali Murid Per Kelas</h2>
      <p class="text-muted small mb-0">Klik salah satu kotak kelas untuk membuka halaman data wali murid kelas tersebut beserta rombel A, B, C</p>
    </div>

    <div class="row g-3 mb-3">
      <?php foreach (['1', '2', '3', '4', '5', '6'] as $tgk): ?>
        <div class="col-6 col-sm-4 col-lg-2">
          <a href="<?= $buatUrlDetailWali($tgk); ?>" class="wm-kelas-box">
            <div class="wm-kelas-title">Kelas <?= $escape($tgk); ?></div>
            <p class="wm-kelas-sub">Rombel A &ndash; C</p>
          </a>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="row g-3">
      <div class="col-12 col-md-6">
        <a href="<?= $buatUrlDetailWali('tanpa_kelas'); ?>" class="wm-wide-btn">
          <i class="bi bi-folder-x text-secondary"></i>
          <span>Lihat Wali Murid Belum Ada Kelas (<?= (int) $jumlahTanpaKelas; ?>)</span>
        </a>
      </div>
      <div class="col-12 col-md-6">
        <a href="<?= $buatUrlDetailWali('semua'); ?>" class="wm-wide-btn">
          <i class="bi bi-phone text-dark"></i>
          <span>Lihat Semua Data Wali Murid (<?= (int) $totalWaliMurid; ?>)</span>
        </a>
      </div>
    </div>
  </div>
</div>