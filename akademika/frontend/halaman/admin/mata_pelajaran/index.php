<?php

declare(strict_types=1);

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if ($roleCek !== 'admin') {
    echo '<div class="alert alert-danger rounded-3">Akses ditolak. Halaman ini khusus Admin.</div>';
    return;
}

$escape = static function (string $teks): string {
    return function_exists('escapeHtml') ? escapeHtml($teks) : htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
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
    if (preg_match('/^(?:kelas\s*)?([1-6])(?:\b|[^0-9]|$)/i', $teks, $m)) {
        return $m[1];
    }
    return '';
};

$pdoKoneksi   = (isset($pdo) && $pdo instanceof PDO) ? $pdo : null;
$tingkatInput = isset($_GET['tingkat']) && is_string($_GET['tingkat']) ? trim($_GET['tingkat']) : '';
$kataKunci    = isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '';
$pesanError   = null;
$pesanSukses  = null;

if ($tingkatInput !== '' && !in_array($tingkatInput, ['1', '2', '3', '4', '5', '6', 'semua', 'tanpa_kelas'], true)) {
    $tingkatInput = '';
}

$daftarMapel = [];

if ($pdoKoneksi instanceof PDO) {
    $infoKolomMapel = $ambilInfoKolom($pdoKoneksi, 'mata_pelajaran');
    $kolomMapel     = array_keys($infoKolomMapel);

    $kolPk         = $pilihKolom($kolomMapel, ['id_mapel', 'id']);
<<<<<<< Updated upstream
=======
    $kolKode       = $pilihKolom($kolomMapel, ['kode_mapel', 'kode_mata_pelajaran', 'kode']);
>>>>>>> Stashed changes
    $kolNama       = $pilihKolom($kolomMapel, ['nama_mapel', 'nama_mata_pelajaran', 'nama', 'mapel']);
    $kolTingkat    = $pilihKolom($kolomMapel, ['tingkat', 'kelas']);
    $kolKelasId    = $pilihKolom($kolomMapel, ['kelas_id', 'id_kelas']);
    $kolKeterangan = $pilihKolom($kolomMapel, ['deskripsi', 'keterangan', 'catatan']);
    $kolStatus     = $pilihKolom($kolomMapel, ['status_aktif', 'status']);

    $pkInfo   = ($kolPk !== null && isset($infoKolomMapel[$kolPk])) ? $infoKolomMapel[$kolPk] : [];
    $pkTipe   = strtolower((string) ($pkInfo['Type'] ?? ''));
    $pkExtra  = strtolower((string) ($pkInfo['Extra'] ?? ''));
    $pkIsInt  = (bool) preg_match('/\b(tiny|small|medium|big)?int\b/', $pkTipe);
    $pkIsAuto = str_contains($pkExtra, 'auto_increment');

    // Helper aman untuk mengisi kolom kelas_id jika memang ada di tabel mata_pelajaran
    $cariKelasIdAman = static function (string $tingkatVal) use ($pdoKoneksi, $adaTabel): ?int {
        if ($tingkatVal === '' || !ctype_digit($tingkatVal)) {
            return null;
        }
        $kandidatId = (int) $tingkatVal;
        if ($adaTabel($pdoKoneksi, 'kelas')) {
            try {
                $stmtK = $pdoKoneksi->prepare('SELECT `id` FROM `kelas` WHERE `id` = :kid LIMIT 1');
                $stmtK->execute([':kid' => $kandidatId]);
                return $stmtK->fetchColumn() !== false ? $kandidatId : null;
            } catch (Throwable) {
                return null;
            }
        }
        return $kandidatId;
    };

    // Proses Tambah / Edit / Hapus Mata Pelajaran
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_mapel'])) {
        $tokenValid = function_exists('validasiTokenKeamanan')
            ? validasiTokenKeamanan(isset($_POST['token_keamanan_form']) && is_string($_POST['token_keamanan_form']) ? $_POST['token_keamanan_form'] : null)
            : true;

        $aksiMapel    = is_string($_POST['aksi_mapel']) ? trim($_POST['aksi_mapel']) : '';
        $idMapelInput = '';

        if (!$tokenValid) {
            $pesanError = 'Token keamanan form tidak valid. Silakan coba lagi.';
        } elseif ($kolomMapel === []) {
            $pesanError = 'Tabel mata_pelajaran belum ditemukan di database.';
        } elseif ($kolPk === null) {
<<<<<<< Updated upstream
            $pesanError = 'Kolom id_mapel pada tabel mata_pelajaran tidak ditemukan.';
=======
            $pesanError = 'Kolom primary key (id / id_mapel) pada tabel mata_pelajaran tidak ditemukan.';
>>>>>>> Stashed changes
        } elseif ($kolNama === null && $aksiMapel !== 'hapus') {
            $pesanError = 'Kolom nama mata pelajaran pada tabel mata_pelajaran tidak dikenali.';
        } else {
            try {
                if ($aksiMapel === 'tambah') {
                    $idMapelInput = isset($_POST['id_mapel']) && is_string($_POST['id_mapel']) ? strtoupper(trim($_POST['id_mapel'])) : '';
                    $namaMapel    = isset($_POST['nama_mapel']) && is_string($_POST['nama_mapel']) ? trim($_POST['nama_mapel']) : '';
                    $tingkatVal   = isset($_POST['tingkat']) && is_string($_POST['tingkat']) ? trim($_POST['tingkat']) : '';
                    $ketMapel     = isset($_POST['keterangan']) && is_string($_POST['keterangan']) ? trim($_POST['keterangan']) : '';
<<<<<<< Updated upstream

                    if ($idMapelInput === '') {
                        throw new InvalidArgumentException('ID Mapel wajib diisi.');
=======

                    if ($idMapelInput === '') {
                        throw new InvalidArgumentException('ID Mapel wajib diisi.');
                    }
                    if ($namaMapel === '') {
                        throw new InvalidArgumentException('Nama mata pelajaran wajib diisi.');
                    }

                    $payload = [];

                    if ($kolKode !== null) {
                        // Cek duplikat di kolom kode_mapel (bukan kolom id integer)
                        $stmtCek = $pdoKoneksi->prepare("SELECT 1 FROM `mata_pelajaran` WHERE `{$kolKode}` = :kode LIMIT 1");
                        $stmtCek->execute([':kode' => $idMapelInput]);
                        if ($stmtCek->fetchColumn() !== false) {
                            throw new RuntimeException('ID Mapel "' . $idMapelInput . '" sudah digunakan. Silakan masukkan ID Mapel lain.');
                        }

                        $payload[$kolKode] = $idMapelInput;

                        // Hanya isi PK jika PK berbeda dari kode dan bukan INT (skema lama string)
                        if ($kolPk !== $kolKode && !$pkIsInt && !$pkIsAuto) {
                            $payload[$kolPk] = $idMapelInput;
                        }
                    } else {
                        // Fallback jika tabel tidak punya kolom kode_mapel
                        if ($pkIsInt && !ctype_digit($idMapelInput)) {
                            throw new InvalidArgumentException(
                                'Tabel mata_pelajaran tidak memiliki kolom kode_mapel, sementara kolom `' . $kolPk . '` bertipe angka (INT). Tambahkan kolom kode_mapel atau isi ID Mapel dengan angka.'
                            );
                        }

                        $nilaiPkBaru = $pkIsInt ? (int) $idMapelInput : $idMapelInput;
                        $stmtCek     = $pdoKoneksi->prepare("SELECT 1 FROM `mata_pelajaran` WHERE `{$kolPk}` = :pk LIMIT 1");
                        $stmtCek->execute([':pk' => $nilaiPkBaru]);
                        if ($stmtCek->fetchColumn() !== false) {
                            throw new RuntimeException('ID Mapel "' . $idMapelInput . '" sudah digunakan. Silakan masukkan ID Mapel lain.');
                        }

                        $payload[$kolPk] = $nilaiPkBaru;
                    }

                    $payload[$kolNama] = $namaMapel;

                    if ($kolTingkat !== null) {
                        $payload[$kolTingkat] = $tingkatVal !== '' ? $tingkatVal : null;
                    }
                    if ($kolKelasId !== null) {
                        $payload[$kolKelasId] = $cariKelasIdAman($tingkatVal);
                    }
                    if ($kolKeterangan !== null) {
                        $payload[$kolKeterangan] = $ketMapel !== '' ? $ketMapel : null;
                    }
                    if ($kolStatus !== null) {
                        $payload[$kolStatus] = 1;
                    }

                    $cols      = array_keys($payload);
                    $phs       = array_map(static fn(string $c): string => ':' . $c, $cols);
                    $paramsIns = [];
                    foreach ($payload as $col => $val) {
                        $paramsIns[':' . $col] = $val;
                    }

                    $sql = sprintf(
                        'INSERT INTO `mata_pelajaran` (%s) VALUES (%s)',
                        implode(', ', array_map(static fn(string $c): string => "`{$c}`", $cols)),
                        implode(', ', $phs)
                    );
                    $stmtIns = $pdoKoneksi->prepare($sql);
                    $stmtIns->execute($paramsIns);

                    $idInsert = ($kolKode !== null && $kolPk !== $kolKode && $pkIsAuto)
                        ? (string) $pdoKoneksi->lastInsertId()
                        : $idMapelInput;
                    if ($idInsert === '' || $idInsert === '0') {
                        $idInsert = $idMapelInput;
                    }

                    if (class_exists('LogAktivitas')) {
                        try {
                            $log = new LogAktivitas($pdoKoneksi);
                            $log->catat(
                                isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null,
                                (string) ($_SESSION['nama_lengkap'] ?? 'Admin'),
                                $roleCek,
                                'TAMBAH_MAPEL',
                                'Menambahkan mata pelajaran: ' . $namaMapel . ' (' . $idMapelInput . ')',
                                'mapel_id:' . $idInsert
                            );
                        } catch (Throwable) {
                            // Abaikan jika gagal catat log
                        }
                    }

                    $pesanSukses = 'Mata pelajaran berhasil ditambahkan (ID Mapel: ' . $idMapelInput . ').';
                } elseif ($aksiMapel === 'edit') {
                    $pkBarisMapel = isset($_POST['pk_id']) && is_string($_POST['pk_id']) ? trim($_POST['pk_id']) : '';
                    $kodeLabel    = isset($_POST['id_mapel']) && is_string($_POST['id_mapel']) ? trim($_POST['id_mapel']) : '';
                    if ($pkBarisMapel === '') {
                        $pkBarisMapel = $kodeLabel;
                    }

                    $namaMapel  = isset($_POST['nama_mapel']) && is_string($_POST['nama_mapel']) ? trim($_POST['nama_mapel']) : '';
                    $tingkatVal = isset($_POST['tingkat']) && is_string($_POST['tingkat']) ? trim($_POST['tingkat']) : '';
                    $ketMapel   = isset($_POST['keterangan']) && is_string($_POST['keterangan']) ? trim($_POST['keterangan']) : '';

                    if ($pkBarisMapel === '') {
                        throw new InvalidArgumentException('ID Mapel tidak valid.');
                    }
                    if ($pkIsInt && !ctype_digit($pkBarisMapel)) {
                        throw new InvalidArgumentException('ID baris mata pelajaran tidak valid. Muat ulang halaman lalu coba lagi.');
>>>>>>> Stashed changes
                    }
                    if ($namaMapel === '') {
                        throw new InvalidArgumentException('Nama mata pelajaran wajib diisi.');
                    }

<<<<<<< Updated upstream
                    // Cek duplikat ID Mapel terlebih dahulu agar notifikasi jelas
                    $stmtCek = $pdoKoneksi->prepare("SELECT 1 FROM `mata_pelajaran` WHERE `{$kolPk}` = :pk LIMIT 1");
                    $stmtCek->execute(['pk' => $idMapelInput]);
                    if ($stmtCek->fetchColumn() !== false) {
                        throw new RuntimeException('ID Mapel "' . $idMapelInput . '" sudah digunakan. Silakan masukkan ID Mapel lain.');
                    }
=======
                    $nilaiPk = $pkIsInt ? (int) $pkBarisMapel : $pkBarisMapel;
>>>>>>> Stashed changes

                    $payload = [
                        $kolPk   => $idMapelInput,
                        $kolNama => $namaMapel,
                    ];

                    if ($kolTingkat !== null) {
                        $payload[$kolTingkat] = $tingkatVal !== '' ? $tingkatVal : null;
                    }
                    if ($kolKelasId !== null) {
                        $payload[$kolKelasId] = $cariKelasIdAman($tingkatVal);
                    }
                    if ($kolKeterangan !== null) {
                        $payload[$kolKeterangan] = $ketMapel !== '' ? $ketMapel : null;
                    }
<<<<<<< Updated upstream
                    if ($kolStatus !== null) {
                        $payload[$kolStatus] = 1;
                    }

                    $cols = array_keys($payload);
                    $phs  = array_map(static fn(string $c): string => ':' . $c, $cols);
                    $sql  = sprintf(
                        'INSERT INTO `mata_pelajaran` (%s) VALUES (%s)',
                        implode(', ', array_map(static fn(string $c): string => "`{$c}`", $cols)),
                        implode(', ', $phs)
                    );
                    $stmtIns = $pdoKoneksi->prepare($sql);
                    $stmtIns->execute($payload);

=======

                    $setBagian = [];
                    $paramsUpd = [':pk' => $nilaiPk];
                    foreach ($payload as $col => $val) {
                        $setBagian[]           = "`{$col}` = :{$col}";
                        $paramsUpd[':' . $col] = $val;
                    }

                    $stmtUpd = $pdoKoneksi->prepare("UPDATE `mata_pelajaran` SET " . implode(', ', $setBagian) . " WHERE `{$kolPk}` = :pk");
                    $stmtUpd->execute($paramsUpd);

                    $labelLog = $kodeLabel !== '' ? $kodeLabel : (string) $nilaiPk;
>>>>>>> Stashed changes
                    if (class_exists('LogAktivitas')) {
                        try {
                            $log = new LogAktivitas($pdoKoneksi);
                            $log->catat(
                                isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null,
                                (string) ($_SESSION['nama_lengkap'] ?? 'Admin'),
                                $roleCek,
<<<<<<< Updated upstream
                                'TAMBAH_MAPEL',
                                'Menambahkan mata pelajaran: ' . $namaMapel . ' (' . $idMapelInput . ')',
                                'mapel_id:' . $idMapelInput
=======
                                'EDIT_MAPEL',
                                'Memperbarui mata pelajaran: ' . $namaMapel . ' (' . $labelLog . ')',
                                'mapel_id:' . $nilaiPk
>>>>>>> Stashed changes
                            );
                        } catch (Throwable) {
                            // Abaikan jika gagal catat log
                        }
                    }

<<<<<<< Updated upstream
                    $pesanSukses = 'Mata pelajaran berhasil ditambahkan (ID Mapel: ' . $idMapelInput . ').';
                } elseif ($aksiMapel === 'edit') {
                    $idBarisMapel = isset($_POST['id_mapel']) && is_string($_POST['id_mapel']) ? trim($_POST['id_mapel']) : '';
                    $namaMapel    = isset($_POST['nama_mapel']) && is_string($_POST['nama_mapel']) ? trim($_POST['nama_mapel']) : '';
                    $tingkatVal   = isset($_POST['tingkat']) && is_string($_POST['tingkat']) ? trim($_POST['tingkat']) : '';
                    $ketMapel     = isset($_POST['keterangan']) && is_string($_POST['keterangan']) ? trim($_POST['keterangan']) : '';

                    if ($idBarisMapel === '') {
                        throw new InvalidArgumentException('ID Mapel tidak valid.');
                    }
                    if ($namaMapel === '') {
                        throw new InvalidArgumentException('Nama mata pelajaran wajib diisi.');
                    }

                    $payload = [
                        $kolNama => $namaMapel,
                    ];

                    if ($kolTingkat !== null) {
                        $payload[$kolTingkat] = $tingkatVal !== '' ? $tingkatVal : null;
                    }
                    if ($kolKelasId !== null) {
                        $payload[$kolKelasId] = ($tingkatVal !== '' && ctype_digit($tingkatVal)) ? (int) $tingkatVal : null;
                    }
                    if ($kolKeterangan !== null) {
                        $payload[$kolKeterangan] = $ketMapel !== '' ? $ketMapel : null;
                    }

                    $setBagian = [];
                    $paramsUpd = ['pk' => $idBarisMapel];
                    foreach ($payload as $col => $val) {
                        $setBagian[]     = "`{$col}` = :{$col}";
                        $paramsUpd[$col] = $val;
                    }

                    $stmtUpd = $pdoKoneksi->prepare("UPDATE `mata_pelajaran` SET " . implode(', ', $setBagian) . " WHERE `{$kolPk}` = :pk");
                    $stmtUpd->execute($paramsUpd);

                    if (class_exists('LogAktivitas')) {
                        try {
                            $log = new LogAktivitas($pdoKoneksi);
                            $log->catat(
                                isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null,
                                (string) ($_SESSION['nama_lengkap'] ?? 'Admin'),
                                $roleCek,
                                'EDIT_MAPEL',
                                'Memperbarui mata pelajaran: ' . $namaMapel . ' (' . $idBarisMapel . ')',
                                'mapel_id:' . $idBarisMapel
                            );
                        } catch (Throwable) {
                            // Abaikan jika gagal catat log
                        }
                    }

                    $pesanSukses = 'Mata pelajaran berhasil diperbarui.';
                } elseif ($aksiMapel === 'hapus') {
                    $idBarisMapel = isset($_POST['id_mapel']) && is_string($_POST['id_mapel']) ? trim($_POST['id_mapel']) : '';
                    if ($idBarisMapel === '') {
                        throw new InvalidArgumentException('ID Mapel tidak valid.');
                    }

                    $namaLama = 'ID ' . $idBarisMapel;
                    if ($kolNama !== null) {
                        $stmtNama = $pdoKoneksi->prepare("SELECT `{$kolNama}` FROM `mata_pelajaran` WHERE `{$kolPk}` = :pk LIMIT 1");
                        $stmtNama->execute(['pk' => $idBarisMapel]);
=======
                    $pesanSukses = 'Mata pelajaran berhasil diperbarui.';
                } elseif ($aksiMapel === 'hapus') {
                    $pkBarisMapel = isset($_POST['pk_id']) && is_string($_POST['pk_id']) ? trim($_POST['pk_id']) : '';
                    if ($pkBarisMapel === '') {
                        $pkBarisMapel = isset($_POST['id_mapel']) && is_string($_POST['id_mapel']) ? trim($_POST['id_mapel']) : '';
                    }

                    if ($pkBarisMapel === '') {
                        throw new InvalidArgumentException('ID Mapel tidak valid.');
                    }
                    if ($pkIsInt && !ctype_digit($pkBarisMapel)) {
                        throw new InvalidArgumentException('ID baris mata pelajaran tidak valid. Muat ulang halaman lalu coba lagi.');
                    }

                    $nilaiPk  = $pkIsInt ? (int) $pkBarisMapel : $pkBarisMapel;
                    $namaLama = 'ID ' . $pkBarisMapel;
                    if ($kolNama !== null) {
                        $stmtNama = $pdoKoneksi->prepare("SELECT `{$kolNama}` FROM `mata_pelajaran` WHERE `{$kolPk}` = :pk LIMIT 1");
                        $stmtNama->execute([':pk' => $nilaiPk]);
>>>>>>> Stashed changes
                        $hasilNama = $stmtNama->fetchColumn();
                        if ($hasilNama !== false && (string) $hasilNama !== '') {
                            $namaLama = (string) $hasilNama;
                        }
                    }

                    $stmtDel = $pdoKoneksi->prepare("DELETE FROM `mata_pelajaran` WHERE `{$kolPk}` = :pk");
<<<<<<< Updated upstream
                    $stmtDel->execute(['pk' => $idBarisMapel]);
=======
                    $stmtDel->execute([':pk' => $nilaiPk]);
>>>>>>> Stashed changes

                    if (class_exists('LogAktivitas')) {
                        try {
                            $log = new LogAktivitas($pdoKoneksi);
                            $log->catat(
                                isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null,
                                (string) ($_SESSION['nama_lengkap'] ?? 'Admin'),
                                $roleCek,
                                'HAPUS_MAPEL',
                                'Menghapus mata pelajaran: ' . $namaLama,
<<<<<<< Updated upstream
                                'mapel_id:' . $idBarisMapel
=======
                                'mapel_id:' . $nilaiPk
>>>>>>> Stashed changes
                            );
                        } catch (Throwable) {
                            // Abaikan jika gagal catat log
                        }
                    }

                    $pesanSukses = 'Mata pelajaran berhasil dihapus.';
                } else {
                    throw new InvalidArgumentException('Aksi mata pelajaran tidak dikenali.');
                }
            } catch (PDOException $e) {
<<<<<<< Updated upstream
                $sqlState = (string) $e->getCode();
                $errCode  = (string) ($e->errorInfo[1] ?? '');
                if ($sqlState === '23000' || $errCode === '1062') {
                    $idDuplikat = isset($idMapelInput) && $idMapelInput !== '' ? ' "' . $idMapelInput . '"' : '';
                    $pesanError = 'ID Mapel' . $idDuplikat . ' sudah terdaftar. Silakan gunakan ID Mapel yang berbeda.';
=======
                $errCode = (string) ($e->errorInfo[1] ?? '');
                if ($errCode === '1062') {
                    $idDuplikat = $idMapelInput !== '' ? ' "' . $idMapelInput . '"' : '';
                    $pesanError = 'ID Mapel' . $idDuplikat . ' sudah terdaftar. Silakan gunakan ID Mapel yang berbeda.';
                } elseif ($errCode === '1451') {
                    $pesanError = 'Mata pelajaran tidak dapat dihapus karena masih digunakan pada data nilai atau penugasan guru.';
                } elseif ($errCode === '1452') {
                    $pesanError = 'Gagal menyimpan karena referensi kelas tidak ditemukan di tabel kelas.';
>>>>>>> Stashed changes
                } else {
                    $pesanError = 'Gagal memproses mata pelajaran: ' . $e->getMessage();
                }
            } catch (Throwable $e) {
                $pesanError = $e->getMessage();
            }
        }
    }

    // Ambil daftar mata pelajaran
    if ($adaTabel($pdoKoneksi, 'mata_pelajaran')) {
        try {
<<<<<<< Updated upstream
            $orderMp = $kolPk !== null ? "ORDER BY `{$kolPk}` ASC" : 'ORDER BY 1 ASC';
=======
            $kolUrut = $kolKode ?? $kolPk;
            $orderMp = $kolUrut !== null ? "ORDER BY `{$kolUrut}` ASC" : 'ORDER BY 1 ASC';
>>>>>>> Stashed changes
            $stmtMp  = $pdoKoneksi->query("SELECT * FROM `mata_pelajaran` {$orderMp}");
            $rawMp   = $stmtMp ? ($stmtMp->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];

            foreach ($rawMp as $rm) {
<<<<<<< Updated upstream
                $idMp     = ($kolPk !== null && isset($rm[$kolPk])) ? (string) $rm[$kolPk] : (string) ($rm['id_mapel'] ?? '');
=======
                $pkVal    = ($kolPk !== null && isset($rm[$kolPk])) ? (string) $rm[$kolPk] : '';
                $kodeVal  = ($kolKode !== null && isset($rm[$kolKode]) && trim((string) $rm[$kolKode]) !== '')
                    ? (string) $rm[$kolKode]
                    : $pkVal;
>>>>>>> Stashed changes
                $namaVal  = ($kolNama !== null && isset($rm[$kolNama])) ? (string) $rm[$kolNama] : (string) ($rm['nama_mapel'] ?? ($rm['nama'] ?? '-'));
                $tgkRaw   = ($kolTingkat !== null && isset($rm[$kolTingkat])) ? trim((string) $rm[$kolTingkat]) : '';
                $klsIdRaw = ($kolKelasId !== null && isset($rm[$kolKelasId])) ? trim((string) $rm[$kolKelasId]) : '';
                $ketVal   = ($kolKeterangan !== null && isset($rm[$kolKeterangan])) ? (string) $rm[$kolKeterangan] : '';

                $tingkatAngka = $ekstrakTingkat($tgkRaw);
                if ($tingkatAngka === '' && preg_match('/^[1-6]$/', $klsIdRaw)) {
                    $tingkatAngka = $klsIdRaw;
                }

                $kelasLabel = $tingkatAngka !== ''
                    ? 'Kelas ' . $tingkatAngka
                    : ($tgkRaw !== '' ? $tgkRaw : 'Belum Diatur');

                $daftarMapel[] = [
<<<<<<< Updated upstream
                    'id_mapel'      => $idMp,
=======
                    'pk_id'         => $pkVal,
                    'id_mapel'      => $kodeVal,
>>>>>>> Stashed changes
                    'nama_mapel'    => $namaVal,
                    'tingkat_angka' => $tingkatAngka,
                    'kelas_label'   => $kelasLabel,
                    'keterangan'    => $ketVal,
                ];
            }
        } catch (Throwable $e) {
            $pesanError = $e->getMessage();
        }
    } else {
        $pesanError = 'Tabel mata_pelajaran belum ditemukan di database.';
    }
}

$modePilihKelas = ($tingkatInput === '');

$adaMapelPunyaTingkat = false;
foreach ($daftarMapel as $cekM) {
    if ($cekM['tingkat_angka'] !== '') {
        $adaMapelPunyaTingkat = true;
        break;
    }
}

$mapelTersaring = [];
if (!$modePilihKelas) {
    $mapelTersaring = array_values(array_filter(
        $daftarMapel,
        static function (array $m) use ($tingkatInput, $kataKunci, $adaMapelPunyaTingkat): bool {
            if ($adaMapelPunyaTingkat) {
                if ($tingkatInput === 'tanpa_kelas') {
                    if ($m['tingkat_angka'] !== '') {
                        return false;
                    }
                } elseif (preg_match('/^[1-6]$/', $tingkatInput)) {
                    if ($m['tingkat_angka'] !== $tingkatInput) {
                        return false;
                    }
                }
            }

            if ($kataKunci !== '') {
                $haystack = strtolower($m['id_mapel'] . ' ' . $m['nama_mapel'] . ' ' . $m['kelas_label'] . ' ' . $m['keterangan']);
                if (!str_contains($haystack, strtolower($kataKunci))) {
                    return false;
                }
            }

            return true;
        }
    ));
}

$judulHalaman = match ($tingkatInput) {
    ''            => 'Mata Pelajaran',
    'tanpa_kelas' => 'Mata Pelajaran - Belum Diatur Kelas',
    'semua'       => 'Mata Pelajaran - Semua Kelas',
    default       => 'Mata Pelajaran Kelas ' . $tingkatInput,
};

$tokenCsrf = function_exists('inputTokenKeamanan') ? inputTokenKeamanan() : '';
$actionUrl = 'index.php?halaman=mata_pelajaran' . ($tingkatInput !== '' ? '&tingkat=' . urlencode($tingkatInput) : '');
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2 ak-reveal">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1"><?= $escape($judulHalaman); ?></h1>
    <p class="text-muted small mb-0">
      <?= $modePilihKelas
          ? 'Tambah mata pelajaran baru dan pilih kotak kelas 1 s.d. 6.'
          : 'Kelola daftar mata pelajaran pada pilihan ini.'; ?>
    </p>
  </div>
  <?php if ($modePilihKelas): ?>
    <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm">
      <i class="bi bi-arrow-left me-1"></i> Kembali ke Beranda
    </a>
  <?php else: ?>
    <a href="index.php?halaman=mata_pelajaran" class="btn btn-outline-tosca btn-sm">
      <i class="bi bi-arrow-left me-1"></i> Kembali ke Pilih Kelas
    </a>
  <?php endif; ?>
</div>

<?php if ($pesanSukses !== null): ?>
  <div class="alert alert-success rounded-3 ak-reveal" role="alert">
    <i class="bi bi-check-circle-fill me-2"></i>
    <?= $escape($pesanSukses); ?>
  </div>
<?php endif; ?>

<?php if ($pesanError !== null): ?>
  <div class="alert alert-warning rounded-3 ak-reveal" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    <?= $escape($pesanError); ?>
  </div>
<?php endif; ?>

<?php if ($modePilihKelas): ?>
  <!-- Form Tambah Mata Pelajaran -->
  <div class="card akademika-card mb-4 ak-reveal">
    <div class="card-body p-4">
      <div class="mb-3 pb-2 border-bottom">
        <h2 class="h5 fw-bold text-tosca-dark mb-0">Tambah Mata Pelajaran</h2>
        <small class="text-muted">Isi ID dan nama mata pelajaran lalu klik Simpan</small>
      </div>

      <form action="index.php?halaman=mata_pelajaran" method="POST" class="row g-3">
        <?= $tokenCsrf; ?>
        <input type="hidden" name="aksi_mapel" value="tambah">

        <div class="col-12 col-md-4 col-lg-2">
          <label for="idMapelInput" class="form-label small fw-semibold">ID Mapel <span class="text-danger">*</span></label>
          <input type="text" maxlength="20" id="idMapelInput" name="id_mapel" class="form-control" placeholder="Contoh: MT1001" required>
          <div class="form-text" style="font-size: 0.72rem;">
            M ..1 = Mapel Info, 1 = kelas 1
          </div>
        </div>

        <div class="col-12 col-md-8 col-lg-4">
          <label for="namaMapel" class="form-label small fw-semibold">Nama Mata Pelajaran <span class="text-danger">*</span></label>
          <input type="text" id="namaMapel" name="nama_mapel" class="form-control" placeholder="Contoh: Matematika" required>
        </div>

        <div class="col-12 col-md-4 col-lg-2">
          <label for="tingkatMapel" class="form-label small fw-semibold">Kelas (1–6)</label>
          <select id="tingkatMapel" name="tingkat" class="form-select">
            <option value="">-- Pilih Kelas --</option>
            <?php foreach (['1', '2', '3', '4', '5', '6'] as $tgkOpt): ?>
              <option value="<?= $tgkOpt; ?>">Kelas <?= $tgkOpt; ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-12 col-md-8 col-lg-2">
          <label for="ketMapel" class="form-label small fw-semibold">Keterangan</label>
          <input type="text" id="ketMapel" name="keterangan" class="form-control" placeholder="Opsional">
        </div>

        <div class="col-12 col-lg-2 d-flex align-items-end">
          <button type="submit" class="btn btn-tosca w-100 fw-semibold">
            <i class="bi bi-plus-circle me-1"></i> Simpan
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Kotak Pilihan Mata Pelajaran Per Kelas (1-6) -->
  <div class="card akademika-card ak-reveal">
    <div class="card-body p-4">
      <div class="mb-3 pb-2 border-bottom">
        <h2 class="h5 fw-bold text-tosca-dark mb-0">Mata Pelajaran Per Kelas</h2>
        <small class="text-muted">Klik salah satu kotak kelas untuk membuka daftar mata pelajaran kelas tersebut</small>
      </div>

      <div class="row g-3">
        <?php foreach (['1', '2', '3', '4', '5', '6'] as $tgkAngka): ?>
          <div class="col-6 col-md-4 col-lg-2">
            <a href="index.php?halaman=mata_pelajaran&amp;tingkat=<?= $tgkAngka; ?>"
               class="card akademika-card akademika-card-hover text-decoration-none h-100 border">
              <div class="card-body p-3 text-center">
                <div class="fw-bold text-tosca-dark fs-5 mb-1">Kelas <?= $tgkAngka; ?></div>
                <div class="small text-muted">Mata Pelajaran</div>
              </div>
            </a>
          </div>
        <?php endforeach; ?>

        <div class="col-12 col-md-6">
          <a href="index.php?halaman=mata_pelajaran&amp;tingkat=tanpa_kelas"
             class="btn btn-outline-secondary w-100 py-2">
            <i class="bi bi-folder-x me-1"></i> Belum Diatur Kelas
          </a>
        </div>

        <div class="col-12 col-md-6">
          <a href="index.php?halaman=mata_pelajaran&amp;tingkat=semua"
             class="btn btn-outline-tosca w-100 py-2">
            <i class="bi bi-journal-bookmark me-1"></i> Lihat Semua Mata Pelajaran (<?= count($daftarMapel); ?>)
          </a>
        </div>
      </div>
    </div>
  </div>
<?php else: ?>
  <!-- Navigasi Cepat Kelas 1-6 & Pencarian -->
  <div class="card akademika-card mb-4 ak-reveal">
    <div class="card-body p-3 p-md-4">
      <div class="d-flex flex-wrap gap-1 mb-3">
        <?php foreach (['1', '2', '3', '4', '5', '6'] as $tgk): ?>
          <a href="index.php?halaman=mata_pelajaran&amp;tingkat=<?= $tgk; ?>"
             class="btn btn-sm <?= $tingkatInput === $tgk ? 'btn-tosca fw-semibold' : 'btn-light border'; ?>">
            Kelas <?= $tgk; ?>
          </a>
        <?php endforeach; ?>
        <a href="index.php?halaman=mata_pelajaran&amp;tingkat=tanpa_kelas"
           class="btn btn-sm <?= $tingkatInput === 'tanpa_kelas' ? 'btn-tosca fw-semibold' : 'btn-light border'; ?>">
          Belum Diatur
        </a>
        <a href="index.php?halaman=mata_pelajaran&amp;tingkat=semua"
           class="btn btn-sm <?= $tingkatInput === 'semua' ? 'btn-tosca fw-semibold' : 'btn-light border'; ?>">
          Semua (<?= count($daftarMapel); ?>)
        </a>
      </div>

      <form action="index.php" method="GET" class="row g-2 pt-2 border-top align-items-end">
        <input type="hidden" name="halaman" value="mata_pelajaran">
        <input type="hidden" name="tingkat" value="<?= $escape($tingkatInput); ?>">

        <div class="col-12 col-md-8">
          <label for="cariMapel" class="form-label small fw-semibold mb-1">Cari ID / Nama Mata Pelajaran</label>
          <input type="text" id="cariMapel" name="cari" class="form-control form-control-sm" value="<?= $escape($kataKunci); ?>" placeholder="Ketik kata kunci...">
        </div>

        <div class="col-12 col-md-4 d-flex gap-1">
          <button type="submit" class="btn btn-sm btn-tosca w-100"><i class="bi bi-search me-1"></i> Cari</button>
          <a href="index.php?halaman=mata_pelajaran&amp;tingkat=<?= $escape($tingkatInput); ?>" class="btn btn-sm btn-light border">Reset</a>
        </div>
      </form>
    </div>
  </div>

  <!-- Tabel Daftar Mata Pelajaran -->
  <div class="card akademika-card ak-reveal">
    <div class="card-body p-4">
      <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
        <h2 class="h6 fw-bold text-tosca-dark mb-0">Daftar Mata Pelajaran</h2>
        <span class="badge rounded-pill bg-tosca-gradient"><?= count($mapelTersaring); ?> mapel</span>
      </div>

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th style="width: 55px;">No</th>
              <th>ID Mapel</th>
              <th>Nama Mata Pelajaran</th>
              <th>Kelas</th>
              <th>Keterangan</th>
              <th style="width: 165px;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($mapelTersaring === []): ?>
              <tr>
                <td colspan="6" class="text-center text-muted py-4">Belum ada data mata pelajaran pada pilihan ini.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($mapelTersaring as $idx => $m): ?>
                <tr>
                  <td><?= $idx + 1; ?></td>
                  <td class="fw-bold"><?= $escape($m['id_mapel']); ?></td>
                  <td class="fw-semibold"><?= $escape($m['nama_mapel']); ?></td>
                  <td><?= $escape($m['kelas_label']); ?></td>
                  <td><?= $m['keterangan'] !== '' ? $escape($m['keterangan']) : '<span class="text-muted">-</span>'; ?></td>
                  <td>
                    <div class="d-flex gap-1">
                      <button
                        type="button"
                        class="btn btn-sm btn-outline-tosca"
                        data-bs-toggle="modal"
                        data-bs-target="#modalEditMapel"
<<<<<<< Updated upstream
=======
                        data-pk-id="<?= $escape($m['pk_id']); ?>"
>>>>>>> Stashed changes
                        data-id-mapel="<?= $escape($m['id_mapel']); ?>"
                        data-nama="<?= $escape($m['nama_mapel']); ?>"
                        data-tingkat="<?= $escape($m['tingkat_angka']); ?>"
                        data-keterangan="<?= $escape($m['keterangan']); ?>"
                      >
                        <i class="bi bi-pencil-square me-1"></i>Edit
                      </button>

                      <form action="<?= $escape($actionUrl); ?>" method="POST" onsubmit="return confirm('Hapus mata pelajaran ini?');">
                        <?= $tokenCsrf; ?>
                        <input type="hidden" name="aksi_mapel" value="hapus">
<<<<<<< Updated upstream
=======
                        <input type="hidden" name="pk_id" value="<?= $escape($m['pk_id']); ?>">
>>>>>>> Stashed changes
                        <input type="hidden" name="id_mapel" value="<?= $escape($m['id_mapel']); ?>">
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
  </div>
<?php endif; ?>

<!-- Modal Edit Mata Pelajaran -->
<div class="modal fade" id="modalEditMapel" tabindex="-1" aria-labelledby="modalEditMapelLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-tosca-gradient text-white">
        <h5 class="modal-title fw-bold" id="modalEditMapelLabel">
          <i class="bi bi-pencil-square me-2"></i>Edit Mata Pelajaran
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>

      <form action="<?= $escape($actionUrl); ?>" method="POST">
        <div class="modal-body row g-3 p-4">
          <?= $tokenCsrf; ?>
          <input type="hidden" name="aksi_mapel" value="edit">
<<<<<<< Updated upstream
=======
          <input type="hidden" id="editPkIdInput" name="pk_id" value="">
>>>>>>> Stashed changes

          <div class="col-12 col-md-4">
            <label for="editIdMapelInput" class="form-label small fw-semibold">ID Mapel <span class="text-muted">(Terkunci)</span></label>
            <input type="text" id="editIdMapelInput" name="id_mapel" class="form-control bg-light" readonly tabindex="-1">
          </div>

          <div class="col-12 col-md-8">
            <label for="editNamaMapel" class="form-label small fw-semibold">Nama Mata Pelajaran <span class="text-danger">*</span></label>
            <input type="text" id="editNamaMapel" name="nama_mapel" class="form-control" required>
          </div>

          <div class="col-12 col-md-5">
            <label for="editTingkatMapel" class="form-label small fw-semibold">Kelas (1–6)</label>
            <select id="editTingkatMapel" name="tingkat" class="form-select">
              <option value="">-- Pilih Kelas --</option>
              <?php foreach (['1', '2', '3', '4', '5', '6'] as $tgkEdit): ?>
                <option value="<?= $tgkEdit; ?>">Kelas <?= $tgkEdit; ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-12 col-md-7">
            <label for="editKetMapel" class="form-label small fw-semibold">Keterangan</label>
            <input type="text" id="editKetMapel" name="keterangan" class="form-control">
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
  const modalEditMapel = document.getElementById('modalEditMapel');
  if (!modalEditMapel) return;

  modalEditMapel.addEventListener('show.bs.modal', function (event) {
    const tombol = event.relatedTarget;
    if (!tombol) return;

<<<<<<< Updated upstream
=======
    document.getElementById('editPkIdInput').value = tombol.getAttribute('data-pk-id') || '';
>>>>>>> Stashed changes
    document.getElementById('editIdMapelInput').value = tombol.getAttribute('data-id-mapel') || '';
    document.getElementById('editNamaMapel').value = tombol.getAttribute('data-nama') || '';
    document.getElementById('editTingkatMapel').value = tombol.getAttribute('data-tingkat') || '';
    document.getElementById('editKetMapel').value = tombol.getAttribute('data-keterangan') || '';
  });
});
</script>