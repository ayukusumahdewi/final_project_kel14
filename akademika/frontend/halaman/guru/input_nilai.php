<?php

declare(strict_types=1);

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if (!in_array($roleCek, ['guru', 'admin'], true)) {
    echo '<div class="alert alert-danger rounded-3">Akses ditolak. Halaman ini khusus Guru.</div>';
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

$tokenCsrf = function_exists('inputTokenKeamanan') ? inputTokenKeamanan() : '';

$userIdLogin   = (int) ($_SESSION['user_id'] ?? 0);
$usernameLogin = trim((string) ($_SESSION['username'] ?? ''));

$guruIdLogin   = 0;
$namaGuruLogin = (string) ($namaLengkap ?? ($usernameLogin !== '' ? $usernameLogin : 'Guru'));

try {
    if ($adaTabel($pdo, 'guru')) {
        $kolGuru = $ambilKolom($pdo, 'guru');
        $kondisi = [];
        $params  = [];

        if ($userIdLogin > 0 && in_array('user_id', $kolGuru, true)) {
            $kondisi[]       = '`user_id` = :uid';
            $params[':uid'] = $userIdLogin;
        }
        if ($usernameLogin !== '' && in_array('nip', $kolGuru, true)) {
            $kondisi[]       = '`nip` = :nip';
            $params[':nip'] = $usernameLogin;
        }

        if ($kondisi !== []) {
            $stmtG = $pdo->prepare('SELECT * FROM `guru` WHERE ' . implode(' OR ', $kondisi) . ' LIMIT 1');
            $stmtG->execute($params);
            $rowG = $stmtG->fetch(PDO::FETCH_ASSOC);
            if (is_array($rowG)) {
                $guruIdLogin = (int) ($rowG['id'] ?? 0);
                if (!empty($rowG['nama_guru'])) {
                    $namaGuruLogin = (string) $rowG['nama_guru'];
                }
            }
        }
    }
} catch (Throwable) {
    // Abaikan jika gagal membaca profil guru
}

// Ambil mata pelajaran (dan opsional kelas_id) yang diajar guru
$mapelDiajar = [];
$kelasTerikatByMapel = [];

try {
    $hasMapel = $adaTabel($pdo, 'mata_pelajaran');
    $kolMapel = $hasMapel ? $ambilKolom($pdo, 'mata_pelajaran') : [];
    $kolNamaMp = $hasMapel
        ? (in_array('nama_mapel', $kolMapel, true)
            ? 'nama_mapel'
            : (in_array('nama_mata_pelajaran', $kolMapel, true) ? 'nama_mata_pelajaran' : (in_array('nama', $kolMapel, true) ? 'nama' : null)))
        : null;
    $kolKodeMp = $hasMapel
        ? (in_array('kode_mapel', $kolMapel, true) ? 'kode_mapel' : (in_array('kode', $kolMapel, true) ? 'kode' : null))
        : null;

    $mapelMaster = [];
    if ($hasMapel && $kolNamaMp !== null) {
        $selMp = ['`id`', "`{$kolNamaMp}` AS `nama_mp`"];
        $selMp[] = $kolKodeMp !== null ? "`{$kolKodeMp}` AS `kode_mp`" : "'' AS `kode_mp`";
        $stmtAllMp = $pdo->query('SELECT ' . implode(', ', $selMp) . ' FROM `mata_pelajaran` ORDER BY `id` ASC');
        if ($stmtAllMp) {
            foreach ($stmtAllMp->fetchAll(PDO::FETCH_ASSOC) as $mRow) {
                $mid = (int) ($mRow['id'] ?? 0);
                if ($mid > 0) {
                    $mapelMaster[$mid] = [
                        'id'   => $mid,
                        'nama' => (string) ($mRow['nama_mp'] ?? 'Mapel'),
                        'kode' => (string) ($mRow['kode_mp'] ?? ''),
                    ];
                }
            }
        }
    }

    if ($roleCek === 'admin') {
        $mapelDiajar = array_values($mapelMaster);
    } elseif ($guruIdLogin > 0) {
        $foundIds = [];

        foreach (['penugasan_guru', 'penugasan_mengajar', 'guru_mapel', 'pengampu_mapel', 'penugasan'] as $tblPen) {
            if (!$adaTabel($pdo, $tblPen)) {
                continue;
            }
            $kolPen = $ambilKolom($pdo, $tblPen);
            $kolMp  = in_array('mata_pelajaran_id', $kolPen, true)
                ? 'mata_pelajaran_id'
                : (in_array('mapel_id', $kolPen, true) ? 'mapel_id' : null);
            $kolKls = in_array('kelas_id', $kolPen, true) ? 'kelas_id' : null;

            if ($kolMp !== null && in_array('guru_id', $kolPen, true)) {
                $selP = ["`{$kolMp}` AS `mp_id`"];
                if ($kolKls !== null) {
                    $selP[] = "`{$kolKls}` AS `kls_id`";
                }
                $stmtP = $pdo->prepare('SELECT ' . implode(', ', $selP) . " FROM `{$tblPen}` WHERE `guru_id` = :gid");
                $stmtP->execute([':gid' => $guruIdLogin]);
                foreach ($stmtP->fetchAll(PDO::FETCH_ASSOC) as $pRow) {
                    $mid = (int) ($pRow['mp_id'] ?? 0);
                    if ($mid > 0 && isset($mapelMaster[$mid])) {
                        $foundIds[$mid] = $mapelMaster[$mid];
                        $kid = (int) ($pRow['kls_id'] ?? 0);
                        if ($kid > 0) {
                            $kelasTerikatByMapel[$mid][$kid] = $kid;
                        }
                    }
                }
            }
        }

        if ($hasMapel && in_array('guru_id', $kolMapel, true)) {
            $stmtDm = $pdo->prepare('SELECT `id` FROM `mata_pelajaran` WHERE `guru_id` = :gid');
            $stmtDm->execute([':gid' => $guruIdLogin]);
            foreach ($stmtDm->fetchAll(PDO::FETCH_COLUMN) as $dmId) {
                $mid = (int) $dmId;
                if ($mid > 0 && isset($mapelMaster[$mid])) {
                    $foundIds[$mid] = $mapelMaster[$mid];
                }
            }
        }

        $mapelDiajar = array_values($foundIds);
    }
} catch (Throwable $e) {
    echo '<div class="alert alert-warning rounded-3 small">Info mapel: ' . $escape($e->getMessage()) . '</div>';
}

$mapelAktifId = isset($_GET['mapel_id']) ? (int) $_GET['mapel_id'] : 0;
$idsMapelSah  = array_column($mapelDiajar, 'id');
if ($mapelAktifId <= 0 || !in_array($mapelAktifId, $idsMapelSah, true)) {
    $mapelAktifId = $idsMapelSah !== [] ? (int) $idsMapelSah[0] : 0;
}

$mapelAktif = null;
foreach ($mapelDiajar as $md) {
    if ((int) $md['id'] === $mapelAktifId) {
        $mapelAktif = $md;
        break;
    }
}

$pesanAksi = null;

// Proses simpan / update nilai siswa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['aksi'] ?? '') === 'simpan_nilai_mapel') {
    $tokenValid = true;
    if (function_exists('validasiTokenKeamanan')) {
        $tokenPost  = isset($_POST['token_keamanan_form']) && is_string($_POST['token_keamanan_form'])
            ? $_POST['token_keamanan_form']
            : null;
        $tokenValid = (bool) validasiTokenKeamanan($tokenPost);
    }

    $mapelPostId = (int) ($_POST['mapel_id'] ?? 0);
    $siswaPostId = (int) ($_POST['siswa_id'] ?? 0);
    $kelasPostId = (int) ($_POST['kelas_id'] ?? 0);
    $tugasRaw    = trim((string) ($_POST['nilai_tugas'] ?? ''));
    $utsRaw      = trim((string) ($_POST['nilai_uts'] ?? ''));
    $uasRaw      = trim((string) ($_POST['nilai_uas'] ?? ''));

    $bolehAksesMapel = ($roleCek === 'admin') || ($mapelPostId > 0 && in_array($mapelPostId, $idsMapelSah, true));

    if (!$tokenValid) {
        $pesanAksi = ['tipe' => 'danger', 'teks' => 'Token keamanan form tidak valid. Silakan muat ulang halaman.'];
    } elseif (!$bolehAksesMapel) {
        $pesanAksi = ['tipe' => 'danger', 'teks' => 'Anda tidak mengampu mata pelajaran ini.'];
    } elseif ($siswaPostId <= 0) {
        $pesanAksi = ['tipe' => 'warning', 'teks' => 'Data siswa tidak valid.'];
    } elseif (!$adaTabel($pdo, 'nilai')) {
        $pesanAksi = ['tipe' => 'warning', 'teks' => 'Tabel nilai belum tersedia di database.'];
    } else {
        $tugasVal = is_numeric($tugasRaw) ? (float) $tugasRaw : 0.0;
        $utsVal   = is_numeric($utsRaw) ? (float) $utsRaw : 0.0;
        $uasVal   = is_numeric($uasRaw) ? (float) $uasRaw : 0.0;
        $akhirVal = round(($tugasVal + $utsVal + $uasVal) / 3, 2);

        try {
            $kolNilai = $ambilKolom($pdo, 'nilai');
            $kolMpN   = in_array('mata_pelajaran_id', $kolNilai, true)
                ? 'mata_pelajaran_id'
                : (in_array('mapel_id', $kolNilai, true) ? 'mapel_id' : null);

            $kolTugas = in_array('nilai_tugas', $kolNilai, true) ? 'nilai_tugas' : (in_array('tugas', $kolNilai, true) ? 'tugas' : null);
            $kolUts   = in_array('nilai_uts', $kolNilai, true) ? 'nilai_uts' : (in_array('uts', $kolNilai, true) ? 'uts' : null);
            $kolUas   = in_array('nilai_uas', $kolNilai, true) ? 'nilai_uas' : (in_array('uas', $kolNilai, true) ? 'uas' : null);

            $existingNilaiId = 0;
            if (in_array('siswa_id', $kolNilai, true)) {
                $sqlCek = 'SELECT `id` FROM `nilai` WHERE `siswa_id` = :sid';
                $parCek = [':sid' => $siswaPostId];
                if ($kolMpN !== null && $mapelPostId > 0) {
                    $sqlCek .= " AND `{$kolMpN}` = :mid";
                    $parCek[':mid'] = $mapelPostId;
                }
                $sqlCek .= ' ORDER BY `id` DESC LIMIT 1';
                $stmtCek = $pdo->prepare($sqlCek);
                $stmtCek->execute($parCek);
                $existingNilaiId = (int) ($stmtCek->fetchColumn() ?: 0);
            }

            if ($existingNilaiId > 0) {
                $setUpd = [];
                $parUpd = [':id' => $existingNilaiId];
                if ($kolTugas !== null) {
                    $setUpd[]         = "`{$kolTugas}` = :tugas";
                    $parUpd[':tugas'] = $tugasVal;
                }
                if ($kolUts !== null) {
                    $setUpd[]       = "`{$kolUts}` = :uts";
                    $parUpd[':uts'] = $utsVal;
                }
                if ($kolUas !== null) {
                    $setUpd[]       = "`{$kolUas}` = :uas";
                    $parUpd[':uas'] = $uasVal;
                }
                if (in_array('nilai_akhir', $kolNilai, true)) {
                    $setUpd[]         = '`nilai_akhir` = :akhir';
                    $parUpd[':akhir'] = $akhirVal;
                }
                if ($setUpd !== []) {
                    $pdo->prepare('UPDATE `nilai` SET ' . implode(', ', $setUpd) . ' WHERE `id` = :id')
                        ->execute($parUpd);
                }
            } else {
                $colsIns = [];
                $valsIns = [];

                if (in_array('siswa_id', $kolNilai, true)) {
                    $colsIns[]            = 'siswa_id';
                    $valsIns[':siswa_id'] = $siswaPostId;
                }
                if ($kelasPostId > 0 && in_array('kelas_id', $kolNilai, true)) {
                    $colsIns[]            = 'kelas_id';
                    $valsIns[':kelas_id'] = $kelasPostId;
                }
                if ($kolMpN !== null && $mapelPostId > 0) {
                    $colsIns[]             = $kolMpN;
                    $valsIns[':' . $kolMpN] = $mapelPostId;
                }
                if ($kolTugas !== null) {
                    $colsIns[]               = $kolTugas;
                    $valsIns[':' . $kolTugas] = $tugasVal;
                }
                if ($kolUts !== null) {
                    $colsIns[]             = $kolUts;
                    $valsIns[':' . $kolUts] = $utsVal;
                }
                if ($kolUas !== null) {
                    $colsIns[]             = $kolUas;
                    $valsIns[':' . $kolUas] = $uasVal;
                }
                if (in_array('nilai_akhir', $kolNilai, true)) {
                    $colsIns[]               = 'nilai_akhir';
                    $valsIns[':nilai_akhir'] = $akhirVal;
                }

                if ($colsIns === []) {
                    throw new RuntimeException('Struktur kolom pada tabel nilai tidak dikenali.');
                }

                $placeholders = array_map(static fn(string $c): string => ':' . $c, $colsIns);
                $sqlIns       = sprintf(
                    'INSERT INTO `nilai` (%s) VALUES (%s)',
                    implode(', ', array_map(static fn(string $c): string => "`{$c}`", $colsIns)),
                    implode(', ', $placeholders)
                );
                $pdo->prepare($sqlIns)->execute($valsIns);
            }

            $mapelAktifId = $mapelPostId;
            $pesanAksi    = ['tipe' => 'success', 'teks' => 'Nilai siswa berhasil disimpan (Nilai Akhir: ' . $akhirVal . ').'];
        } catch (Throwable $e) {
            $pesanAksi = ['tipe' => 'danger', 'teks' => 'Gagal menyimpan nilai: ' . $e->getMessage()];
        }
    }
}

// Ambil daftar siswa untuk mata pelajaran aktif
$daftarSiswaMapel = [];

try {
    if ($mapelAktif !== null && $adaTabel($pdo, 'siswa')) {
        $kolSiswa = $ambilKolom($pdo, 'siswa');
        $hasKelas = $adaTabel($pdo, 'kelas');
        $kolKelas = $hasKelas ? $ambilKolom($pdo, 'kelas') : [];

        $selectSiswa = ['s.*'];
        $joinKelas   = '';
        if ($hasKelas && in_array('kelas_id', $kolSiswa, true)) {
            $kolNamaKls    = in_array('nama_kelas', $kolKelas, true)
                ? 'k.`nama_kelas`'
                : (in_array('nama', $kolKelas, true) ? 'k.`nama`' : "''");
            $selectSiswa[] = "{$kolNamaKls} AS `nama_kelas_tampil`";
            $joinKelas     = ' LEFT JOIN `kelas` k ON k.`id` = s.`kelas_id` ';
        }

        $whereSiswa  = [];
        $paramsSiswa = [];

        $kelasTerikat = array_values($kelasTerikatByMapel[$mapelAktifId] ?? []);
        if ($kelasTerikat !== [] && in_array('kelas_id', $kolSiswa, true)) {
            $placeholdersK = [];
            foreach ($kelasTerikat as $idxK => $kidVal) {
                $ph = ':kid_' . $idxK;
                $placeholdersK[] = $ph;
                $paramsSiswa[$ph] = (int) $kidVal;
            }
            $whereSiswa[] = 's.`kelas_id` IN (' . implode(', ', $placeholdersK) . ')';
        } elseif ($adaTabel($pdo, 'siswa_mapel')) {
            $kolSm = $ambilKolom($pdo, 'siswa_mapel');
            $kolMpSm = in_array('mata_pelajaran_id', $kolSm, true)
                ? 'mata_pelajaran_id'
                : (in_array('mapel_id', $kolSm, true) ? 'mapel_id' : null);
            if ($kolMpSm !== null && in_array('siswa_id', $kolSm, true)) {
                $joinKelas    .= " INNER JOIN `siswa_mapel` sm ON sm.`siswa_id` = s.`id` ";
                $whereSiswa[]  = "sm.`{$kolMpSm}` = :mid_sm";
                $paramsSiswa[':mid_sm'] = $mapelAktifId;
            }
        }

        $sqlS = 'SELECT DISTINCT ' . implode(', ', $selectSiswa) . ' FROM `siswa` s ' . $joinKelas;
        if ($whereSiswa !== []) {
            $sqlS .= ' WHERE ' . implode(' AND ', $whereSiswa);
        }
        $sqlS .= ' ORDER BY s.`id` ASC';

        $stmtS = $pdo->prepare($sqlS);
        $stmtS->execute($paramsSiswa);
        $rowsSiswa = $stmtS->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // Ambil nilai yang sudah ada jika tabel nilai tersedia
        $nilaiBySiswa = [];
        if ($adaTabel($pdo, 'nilai') && $rowsSiswa !== []) {
            $kolNilai = $ambilKolom($pdo, 'nilai');
            if (in_array('siswa_id', $kolNilai, true)) {
                $kolMpN = in_array('mata_pelajaran_id', $kolNilai, true)
                    ? 'mata_pelajaran_id'
                    : (in_array('mapel_id', $kolNilai, true) ? 'mapel_id' : null);
                $sqlN = 'SELECT * FROM `nilai`';
                $parN = [];
                if ($kolMpN !== null) {
                    $sqlN .= " WHERE `{$kolMpN}` = :mid";
                    $parN[':mid'] = $mapelAktifId;
                }
                $sqlN .= ' ORDER BY `id` ASC';
                $stmtN = $pdo->prepare($sqlN);
                $stmtN->execute($parN);
                foreach ($stmtN->fetchAll(PDO::FETCH_ASSOC) as $nRow) {
                    $sidN = (int) ($nRow['siswa_id'] ?? 0);
                    if ($sidN > 0) {
                        $nilaiBySiswa[$sidN] = $nRow;
                    }
                }
            }
        }

        foreach ($rowsSiswa as $rs) {
            $sid = (int) ($rs['id'] ?? 0);
            $nr  = $nilaiBySiswa[$sid] ?? [];
            $daftarSiswaMapel[] = [
                'id'          => $sid,
                'nis'         => (string) ($rs['nis'] ?? '-'),
                'nama_siswa'  => (string) ($rs['nama_siswa'] ?? ($rs['nama'] ?? '-')),
                'kelas_id'    => (int) ($rs['kelas_id'] ?? 0),
                'nama_kelas'  => (string) ($rs['nama_kelas_tampil'] ?? ($rs['kelas'] ?? '-')),
                'nilai_tugas' => (string) ($nr['nilai_tugas'] ?? ($nr['tugas'] ?? '')),
                'nilai_uts'   => (string) ($nr['nilai_uts'] ?? ($nr['uts'] ?? '')),
                'nilai_uas'   => (string) ($nr['nilai_uas'] ?? ($nr['uas'] ?? '')),
                'nilai_akhir' => (string) ($nr['nilai_akhir'] ?? '-'),
            ];
        }
    }
} catch (Throwable $e) {
    echo '<div class="alert alert-warning rounded-3 small">Info data siswa: ' . $escape($e->getMessage()) . '</div>';
}
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <?php if ($pesanAksi !== null): ?>
    <div class="alert alert-<?= $escape($pesanAksi['tipe']); ?> alert-dismissible fade show rounded-3 shadow-sm" role="alert">
      <i class="bi bi-info-circle-fill me-2"></i>
      <?= $escape($pesanAksi['teks']); ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
  <?php endif; ?>

  <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div>
        <h1 class="h5 fw-bold mb-0">
          <i class="bi bi-pencil-square me-2"></i>Siswa Mata Pelajaran &amp; Input Nilai
        </h1>
        <small class="text-white-50">Guru: <?= $escape($namaGuruLogin); ?></small>
      </div>

      <div class="d-flex flex-wrap align-items-center gap-2">
        <?php if ($mapelDiajar !== []): ?>
          <form method="GET" class="d-flex align-items-center gap-1 m-0">
            <input type="hidden" name="halaman" value="input_nilai">
            <select name="mapel_id" class="form-select form-select-sm" onchange="this.form.submit()">
              <?php foreach ($mapelDiajar as $mdOpt): ?>
                <?php $optMid = (int) $mdOpt['id']; ?>
                <option value="<?= $optMid; ?>" <?= $optMid === $mapelAktifId ? 'selected' : ''; ?>>
                  <?= $escape((string) $mdOpt['nama']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </form>
        <?php endif; ?>

        <span class="badge rounded-pill bg-light text-tosca-dark px-3 py-2 fw-semibold">
          <?= count($daftarSiswaMapel); ?> Siswa
        </span>

        <a href="index.php?halaman=beranda" class="btn btn-light btn-sm fw-semibold text-tosca-dark rounded-3">
          &larr; Kembali ke Beranda
        </a>
      </div>
    </div>

    <div class="card-body p-4">
      <?php if ($mapelAktif === null): ?>
        <div class="alert alert-info mb-0 rounded-3">
          Belum ada mata pelajaran yang terhubung dengan akun guru <strong><?= $escape($namaGuruLogin); ?></strong>.
        </div>
      <?php elseif ($daftarSiswaMapel === []): ?>
        <div class="alert alert-info mb-0 rounded-3">
          Belum ada data siswa yang tampil untuk mata pelajaran <strong><?= $escape((string) $mapelAktif['nama']); ?></strong>.
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th style="width: 60px;">No</th>
                <th>NIS</th>
                <th>Nama Siswa</th>
                <th>Kelas</th>
                <th>Tugas</th>
                <th>UTS</th>
                <th>UAS</th>
                <th>Nilai Akhir</th>
                <th class="text-end">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($daftarSiswaMapel as $idx => $sw): ?>
                <tr>
                  <td><?= $idx + 1; ?></td>
                  <td class="fw-semibold"><?= $escape($sw['nis']); ?></td>
                  <td class="fw-semibold text-tosca-dark"><?= $escape($sw['nama_siswa']); ?></td>
                  <td><?= $escape($sw['nama_kelas'] !== '' ? $sw['nama_kelas'] : '-'); ?></td>
                  <td><?= $escape($sw['nilai_tugas'] !== '' ? $sw['nilai_tugas'] : '-'); ?></td>
                  <td><?= $escape($sw['nilai_uts'] !== '' ? $sw['nilai_uts'] : '-'); ?></td>
                  <td><?= $escape($sw['nilai_uas'] !== '' ? $sw['nilai_uas'] : '-'); ?></td>
                  <td class="fw-bold text-tosca-dark"><?= $escape($sw['nilai_akhir'] !== '' ? $sw['nilai_akhir'] : '-'); ?></td>
                  <td class="text-end">
                    <button
                      type="button"
                      class="btn btn-sm btn-tosca fw-semibold rounded-3 btn-input-nilai-mapel"
                      data-bs-toggle="modal"
                      data-bs-target="#modalInputNilaiMapel"
                      data-siswa-id="<?= (int) $sw['id']; ?>"
                      data-kelas-id="<?= (int) $sw['kelas_id']; ?>"
                      data-siswa-nama="<?= $escape($sw['nama_siswa']); ?>"
                      data-siswa-nis="<?= $escape($sw['nis']); ?>"
                      data-tugas="<?= $escape($sw['nilai_tugas']); ?>"
                      data-uts="<?= $escape($sw['nilai_uts']); ?>"
                      data-uas="<?= $escape($sw['nilai_uas']); ?>"
                    >
                      <i class="bi bi-pencil-square me-1"></i> Input Nilai
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </section>
</div>

<!-- Modal Input Nilai Siswa -->
<div class="modal fade" id="modalInputNilaiMapel" tabindex="-1" aria-labelledby="modalInputNilaiMapelLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 rounded-4">
      <form method="POST">
        <?= $tokenCsrf; ?>
        <input type="hidden" name="aksi" value="simpan_nilai_mapel">
        <input type="hidden" name="mapel_id" value="<?= (int) $mapelAktifId; ?>">
        <input type="hidden" name="siswa_id" id="modalSiswaId" value="">
        <input type="hidden" name="kelas_id" id="modalKelasId" value="">

        <div class="modal-header bg-tosca-gradient text-white rounded-top-4">
          <h5 class="modal-title fw-bold" id="modalInputNilaiMapelLabel">
            <i class="bi bi-pencil-square me-2"></i>Input Nilai &mdash; <?= $escape((string) ($mapelAktif['nama'] ?? 'Mata Pelajaran')); ?>
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>

        <div class="modal-body p-4 d-flex flex-column gap-3">
          <div class="p-3 border rounded-3 bg-light">
            <div class="small text-muted">Siswa Terpilih</div>
            <div class="fw-bold text-tosca-dark" id="modalInfoSiswa">-</div>
          </div>

          <div class="row g-3">
            <div class="col-sm-4">
              <label for="modalNilaiTugas" class="form-label small fw-semibold text-tosca-dark">Nilai Tugas</label>
              <input type="number" step="0.01" min="0" max="100" name="nilai_tugas" id="modalNilaiTugas" class="form-control" value="0" required>
            </div>
            <div class="col-sm-4">
              <label for="modalNilaiUts" class="form-label small fw-semibold text-tosca-dark">Nilai UTS</label>
              <input type="number" step="0.01" min="0" max="100" name="nilai_uts" id="modalNilaiUts" class="form-control" value="0" required>
            </div>
            <div class="col-sm-4">
              <label for="modalNilaiUas" class="form-label small fw-semibold text-tosca-dark">Nilai UAS</label>
              <input type="number" step="0.01" min="0" max="100" name="nilai_uas" id="modalNilaiUas" class="form-control" value="0" required>
            </div>
          </div>
        </div>

        <div class="modal-footer border-top-0 px-4 pb-4">
          <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-tosca fw-semibold px-4 rounded-3">
            <i class="bi bi-check-circle me-1"></i> Simpan Nilai
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.btn-input-nilai-mapel').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const sid   = btn.getAttribute('data-siswa-id') || '';
        const kid   = btn.getAttribute('data-kelas-id') || '';
        const nama  = btn.getAttribute('data-siswa-nama') || '';
        const nis   = btn.getAttribute('data-siswa-nis') || '';
        const tugas = btn.getAttribute('data-tugas') || '0';
        const uts   = btn.getAttribute('data-uts') || '0';
        const uas   = btn.getAttribute('data-uas') || '0';

        document.getElementById('modalSiswaId').value = sid;
        document.getElementById('modalKelasId').value = kid;
        document.getElementById('modalInfoSiswa').textContent = nama + (nis ? ' (NIS: ' + nis + ')' : '');
        document.getElementById('modalNilaiTugas').value = tugas !== '' ? tugas : '0';
        document.getElementById('modalNilaiUts').value = uts !== '' ? uts : '0';
        document.getElementById('modalNilaiUas').value = uas !== '' ? uas : '0';
      });
    });
  });
</script>