<?php

declare(strict_types=1);

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if (!in_array($roleCek, ['wali_murid', 'admin'], true)) {
    echo '<div class="alert alert-danger rounded-3">Akses ditolak. Halaman ini khusus Wali Murid.</div>';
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
$pesanAksi = null;

$userIdLogin = 0;
foreach (['user_id', 'id_user', 'id', 'id_pengguna', 'akun_id'] as $kId) {
    if (!empty($_SESSION[$kId]) && is_numeric($_SESSION[$kId]) && (int) $_SESSION[$kId] > 0) {
        $userIdLogin = (int) $_SESSION[$kId];
        break;
    }
}

$usernameLogin = trim((string) ($_SESSION['username'] ?? ''));
$namaLogin     = trim((string) ($_SESSION['nama_lengkap'] ?? ($_SESSION['nama'] ?? '')));

$hasUsers     = $adaTabel($pdo, 'users');
$kolUsers     = $hasUsers ? $ambilKolom($pdo, 'users') : [];
$hasWaliMurid = $adaTabel($pdo, 'wali_murid');
$kolWali      = $hasWaliMurid ? $ambilKolom($pdo, 'wali_murid') : [];
$hasSiswa     = $adaTabel($pdo, 'siswa');
$kolSiswa     = $hasSiswa ? $ambilKolom($pdo, 'siswa') : [];
$hasRelasiWms = $adaTabel($pdo, 'wali_murid_siswa');

$muatKonteksWali = static function () use (
    $pdo,
    $hasUsers,
    $kolUsers,
    $hasWaliMurid,
    $kolWali,
    $hasSiswa,
    $kolSiswa,
    $hasRelasiWms,
    $userIdLogin,
    $usernameLogin,
    $namaLogin
): array {
    $resolvedUserId = $userIdLogin;
    $kodeWali       = $usernameLogin;
    $namaAkun       = $namaLogin;

    if ($hasUsers) {
        $kolPkU = in_array('id', $kolUsers, true) ? 'id' : (in_array('id_user', $kolUsers, true) ? 'id_user' : null);
        if ($kolPkU !== null) {
            $selU = ["`{$kolPkU}` AS `uid`"];
            if (in_array('username', $kolUsers, true)) {
                $selU[] = '`username`';
            }
            if (in_array('nama_lengkap', $kolUsers, true)) {
                $selU[] = '`nama_lengkap` AS `nama_u`';
            } elseif (in_array('nama', $kolUsers, true)) {
                $selU[] = '`nama` AS `nama_u`';
            }

            $rowU = null;
            if ($resolvedUserId > 0) {
                $stmtU = $pdo->prepare('SELECT ' . implode(', ', $selU) . " FROM `users` WHERE `{$kolPkU}` = :uid LIMIT 1");
                $stmtU->execute([':uid' => $resolvedUserId]);
                $rowU = $stmtU->fetch(PDO::FETCH_ASSOC) ?: null;
            } elseif ($kodeWali !== '' && in_array('username', $kolUsers, true)) {
                $stmtU = $pdo->prepare('SELECT ' . implode(', ', $selU) . ' FROM `users` WHERE LOWER(TRIM(`username`)) = LOWER(:usr) LIMIT 1');
                $stmtU->execute([':usr' => $kodeWali]);
                $rowU = $stmtU->fetch(PDO::FETCH_ASSOC) ?: null;
            }

            if ($rowU) {
                $resolvedUserId = (int) ($rowU['uid'] ?? $resolvedUserId);
                if (!empty($rowU['username'])) {
                    $kodeWali = trim((string) $rowU['username']);
                }
                if (!empty($rowU['nama_u'])) {
                    $namaAkun = trim((string) $rowU['nama_u']);
                }
            }
        }
    }

    $profilWali = [
        'id'        => 0,
        'user_id'   => $resolvedUserId,
        'kode_wali' => $kodeWali !== '' ? $kodeWali : '-',
        'nama_wali' => $namaAkun !== '' ? $namaAkun : 'Wali Murid',
        'hubungan'  => 'Wali',
        'no_hp'     => '',
        'pekerjaan' => '',
        'alamat'    => '',
    ];

    $wmIds = [];
    if ($hasWaliMurid) {
        $kolPkW   = in_array('id', $kolWali, true) ? 'id' : (in_array('wali_murid_id', $kolWali, true) ? 'wali_murid_id' : null);
        $kolNamaW = in_array('nama_wali', $kolWali, true)
            ? 'nama_wali'
            : (in_array('nama_wali_murid', $kolWali, true) ? 'nama_wali_murid' : (in_array('nama_lengkap', $kolWali, true) ? 'nama_lengkap' : null));

        if ($kolPkW !== null) {
            $rowW = null;
            if ($resolvedUserId > 0 && in_array('user_id', $kolWali, true)) {
                $stmtW = $pdo->prepare("SELECT * FROM `wali_murid` WHERE `user_id` = :uid ORDER BY `{$kolPkW}` ASC LIMIT 1");
                $stmtW->execute([':uid' => $resolvedUserId]);
                $rowW = $stmtW->fetch(PDO::FETCH_ASSOC) ?: null;
            }
            if ($rowW === null && $kolNamaW !== null && $profilWali['nama_wali'] !== '') {
                $stmtWn = $pdo->prepare("SELECT * FROM `wali_murid` WHERE LOWER(TRIM(`{$kolNamaW}`)) = LOWER(:nama) ORDER BY `{$kolPkW}` ASC LIMIT 1");
                $stmtWn->execute([':nama' => $profilWali['nama_wali']]);
                $rowW = $stmtWn->fetch(PDO::FETCH_ASSOC) ?: null;
            }

            if ($rowW) {
                $widUtama = (int) ($rowW[$kolPkW] ?? 0);
                if ($widUtama > 0) {
                    $wmIds[] = $widUtama;
                    $profilWali['id'] = $widUtama;
                }
                if ($kolNamaW !== null && trim((string) ($rowW[$kolNamaW] ?? '')) !== '') {
                    $profilWali['nama_wali'] = trim((string) $rowW[$kolNamaW]);
                }
                if (in_array('hubungan', $kolWali, true) && trim((string) ($rowW['hubungan'] ?? '')) !== '') {
                    $profilWali['hubungan'] = trim((string) $rowW['hubungan']);
                }
                if (in_array('no_hp', $kolWali, true)) {
                    $profilWali['no_hp'] = trim((string) ($rowW['no_hp'] ?? ''));
                }
                if (in_array('pekerjaan', $kolWali, true)) {
                    $profilWali['pekerjaan'] = trim((string) ($rowW['pekerjaan'] ?? ''));
                }
                if (in_array('alamat', $kolWali, true)) {
                    $profilWali['alamat'] = trim((string) ($rowW['alamat'] ?? ''));
                }
            }
        }
    }

    $wmIds = array_values(array_unique(array_filter($wmIds, static fn(int $id): bool => $id > 0)));
    $anakList = [];

    if ($hasSiswa) {
        if ($wmIds !== [] && $hasRelasiWms) {
            $placeholders = implode(',', array_fill(0, count($wmIds), '?'));
            $sqlWms = "SELECT DISTINCT s.*
                       FROM `wali_murid_siswa` wms
                       INNER JOIN `siswa` s ON s.`id` = wms.`siswa_id`
                       WHERE wms.`wali_murid_id` IN ({$placeholders})
                       ORDER BY s.`id` ASC";
            $stmtWms = $pdo->prepare($sqlWms);
            $stmtWms->execute($wmIds);
            $anakList = $stmtWms->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        if ($anakList === [] && $wmIds !== [] && in_array('wali_murid_id', $kolSw, true)) {
            $placeholders = implode(',', array_fill(0, count($wmIds), '?'));
            $stmtAnak = $pdo->prepare("SELECT * FROM `siswa` WHERE `wali_murid_id` IN ({$placeholders}) ORDER BY `id` ASC");
            $stmtAnak->execute($wmIds);
            $anakList = $stmtAnak->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        if ($anakList === [] && $kodeWali !== '' && in_array('nis', $kolSw, true)) {
            $stmtAnakNis = $pdo->prepare('SELECT * FROM `siswa` WHERE TRIM(`nis`) = :nis ORDER BY `id` ASC');
            $stmtAnakNis->execute([':nis' => $kodeWali]);
            $anakList = $stmtAnakNis->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
    }

    return [
        'profil' => $profilWali,
        'anak'   => $anakList,
    ];
};

$konteksAwal = $muatKonteksWali();
$profilWali  = $konteksAwal['profil'];
$daftarAnak  = $konteksAwal['anak'];
$allowedAnakIds = array_map(static fn(array $r): int => (int) ($r['id'] ?? 0), $daftarAnak);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksiPost = trim((string) ($_POST['aksi'] ?? ''));

    if ($aksiPost === 'edit_profil_wali') {
        $namaBaruW = trim((string) ($_POST['nama_wali'] ?? ''));
        $hubBaruW  = trim((string) ($_POST['hubungan'] ?? 'Wali'));
        $hpBaruW   = trim((string) ($_POST['no_hp'] ?? ''));
        $pekBaruW  = trim((string) ($_POST['pekerjaan'] ?? ''));
        $almtBaruW = trim((string) ($_POST['alamat'] ?? ''));

        if ($namaBaruW === '') {
            $pesanAksi = ['tipe' => 'warning', 'teks' => 'Nama lengkap wali murid wajib diisi.'];
        } else {
            try {
                $pdo->beginTransaction();

                if ($hasWaliMurid && (int) $profilWali['id'] > 0) {
                    $kolPkW   = in_array('id', $kolWali, true) ? 'id' : 'wali_murid_id';
                    $kolNamaW = in_array('nama_wali', $kolWali, true)
                        ? 'nama_wali'
                        : (in_array('nama_wali_murid', $kolWali, true) ? 'nama_wali_murid' : (in_array('nama_lengkap', $kolWali, true) ? 'nama_lengkap' : null));

                    $setW = [];
                    $prmW = [':wid' => (int) $profilWali['id']];

                    if ($kolNamaW !== null) {
                        $setW[]            = "`{$kolNamaW}` = :nama_wali";
                        $prmW[':nama_wali'] = $namaBaruW;
                    }
                    if ($hubBaruW !== '' && in_array('hubungan', $kolWali, true)) {
                        $setW[]            = '`hubungan` = :hubungan';
                        $prmW[':hubungan'] = $hubBaruW;
                    }
                    if (in_array('no_hp', $kolWali, true)) {
                        $setW[]         = '`no_hp` = :no_hp';
                        $prmW[':no_hp'] = $hpBaruW !== '' ? $hpBaruW : null;
                    }
                    if (in_array('pekerjaan', $kolWali, true)) {
                        $setW[]             = '`pekerjaan` = :pekerjaan';
                        $prmW[':pekerjaan'] = $pekBaruW !== '' ? $pekBaruW : null;
                    }
                    if (in_array('alamat', $kolWali, true)) {
                        $setW[]          = '`alamat` = :alamat';
                        $prmW[':alamat'] = $almtBaruW !== '' ? $almtBaruW : null;
                    }

                    if ($setW !== []) {
                        $pdo->prepare('UPDATE `wali_murid` SET ' . implode(', ', $setW) . " WHERE `{$kolPkW}` = :wid")
                            ->execute($prmW);
                    }
                }

                if ($hasUsers && (int) $profilWali['user_id'] > 0) {
                    $kolPkU   = in_array('id', $kolUsers, true) ? 'id' : 'id_user';
                    $kolNamaU = in_array('nama_lengkap', $kolUsers, true)
                        ? 'nama_lengkap'
                        : (in_array('nama', $kolUsers, true) ? 'nama' : null);
                    if ($kolNamaU !== null) {
                        $pdo->prepare("UPDATE `users` SET `{$kolNamaU}` = :nama WHERE `{$kolPkU}` = :uid")
                            ->execute([':nama' => $namaBaruW, ':uid' => (int) $profilWali['user_id']]);
                    }
                }

                $pdo->commit();
                $_SESSION['nama_lengkap'] = $namaBaruW;
                $pesanAksi = ['tipe' => 'success', 'teks' => 'Profil wali murid berhasil diperbarui. ID Wali Murid tetap tidak berubah.'];
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $pesanAksi = ['tipe' => 'danger', 'teks' => 'Gagal menyimpan profil wali murid: ' . $e->getMessage()];
            }
        }
    } elseif ($aksiPost === 'edit_data_anak') {
        $idAnakPost   = (int) ($_POST['siswa_id'] ?? 0);
        $namaAnakBaru = trim((string) ($_POST['nama_siswa'] ?? ''));
        $nisnAnakBaru = trim((string) ($_POST['nisn'] ?? ''));
        $jkAnakBaru   = trim((string) ($_POST['jenis_kelamin'] ?? ''));

        if ($idAnakPost <= 0 || !in_array($idAnakPost, $allowedAnakIds, true)) {
            $pesanAksi = ['tipe' => 'danger', 'teks' => 'Data anak tidak valid atau tidak terhubung dengan akun ini.'];
        } elseif ($namaAnakBaru === '') {
            $pesanAksi = ['tipe' => 'warning', 'teks' => 'Nama anak wajib diisi.'];
        } else {
            try {
                $kolNamaS = in_array('nama_siswa', $kolSiswa, true)
                    ? 'nama_siswa'
                    : (in_array('nama_lengkap', $kolSiswa, true) ? 'nama_lengkap' : (in_array('nama', $kolSiswa, true) ? 'nama' : null));

                $setS = [];
                $prmS = [':sid' => $idAnakPost];

                if ($kolNamaS !== null) {
                    $setS[]              = "`{$kolNamaS}` = :nama_siswa";
                    $prmS[':nama_siswa'] = $namaAnakBaru;
                }
                if (in_array('nisn', $kolSiswa, true)) {
                    $setS[]        = '`nisn` = :nisn';
                    $prmS[':nisn'] = $nisnAnakBaru !== '' ? $nisnAnakBaru : null;
                }
                if (in_array('jenis_kelamin', $kolSiswa, true)) {
                    $setS[]       = '`jenis_kelamin` = :jk';
                    $prmS[':jk'] = $jkAnakBaru !== '' ? $jkAnakBaru : null;
                }

                if ($setS !== []) {
                    $pdo->prepare('UPDATE `siswa` SET ' . implode(', ', $setS) . ' WHERE `id` = :sid')
                        ->execute($prmS);
                }

                $pesanAksi = ['tipe' => 'success', 'teks' => 'Data anak berhasil diperbarui. NIS anak tetap tidak berubah.'];
            } catch (Throwable $e) {
                $pesanAksi = ['tipe' => 'danger', 'teks' => 'Gagal menyimpan data anak: ' . $e->getMessage()];
            }
        }
    }

    $konteksUlang = $muatKonteksWali();
    $profilWali   = $konteksUlang['profil'];
    $daftarAnak   = $konteksUlang['anak'];
}

$kelasById = [];
if ($adaTabel($pdo, 'kelas')) {
    try {
        $kolK     = $ambilKolom($pdo, 'kelas');
        $kolNamaK = in_array('nama_kelas', $kolK, true)
            ? '`nama_kelas`'
            : (in_array('kelas', $kolK, true) ? '`kelas`' : "CONCAT('Kelas #', `id`)");
        $stmtK = $pdo->query("SELECT `id`, {$kolNamaK} AS `nama_kelas` FROM `kelas`");
        foreach ($stmtK ? ($stmtK->fetchAll(PDO::FETCH_ASSOC) ?: []) : [] as $rk) {
            $kelasById[(int) ($rk['id'] ?? 0)] = (string) ($rk['nama_kelas'] ?? '-');
        }
    } catch (Throwable) {
        $kelasById = [];
    }
}
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div>
      <h1 class="h3 fw-bold text-tosca-dark mb-1">Profil Wali Murid &amp; Data Anak</h1>
      <p class="text-muted small mb-0">Perbarui informasi profil wali murid dan data anak (ID Wali Murid dan NIS Anak dikunci).</p>
    </div>
    <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm fw-semibold rounded-3 px-3 py-2">
      &larr; Kembali ke Beranda
    </a>
  </div>

  <?php if ($pesanAksi !== null): ?>
    <div class="alert alert-<?= $escape($pesanAksi['tipe']); ?> alert-dismissible fade show rounded-3 shadow-sm mb-0" role="alert">
      <i class="bi bi-info-circle-fill me-2"></i>
      <?= $escape($pesanAksi['teks']); ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
  <?php endif; ?>

  <!-- Kartu Profil Wali Murid -->
  <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div>
        <h2 class="h6 fw-bold mb-0"><i class="bi bi-person-badge me-2"></i>Profil Wali Murid</h2>
        <small class="text-white-50">ID Wali Murid tidak dapat diubah</small>
      </div>
      <button
        type="button"
        class="btn btn-light btn-sm fw-semibold text-tosca-dark rounded-3 px-3"
        data-bs-toggle="modal"
        data-bs-target="#modalEditProfilWali"
      >
        <i class="bi bi-pencil-square me-1"></i> Edit Profil Wali Murid
      </button>
    </div>

    <div class="card-body p-4">
      <div class="row g-3">
        <div class="col-12 col-md-4">
          <div class="text-muted small">ID Wali Murid</div>
          <span class="badge rounded-pill bg-light text-tosca-dark border px-3 py-1.5 mt-1">
            <?= $escape($profilWali['kode_wali']); ?>
          </span>
        </div>
        <div class="col-12 col-md-4">
          <div class="text-muted small">Nama Lengkap Wali Murid</div>
          <div class="fw-bold text-tosca-dark"><?= $escape($profilWali['nama_wali']); ?></div>
        </div>
        <div class="col-12 col-md-4">
          <div class="text-muted small">Hubungan</div>
          <div class="fw-semibold text-tosca-dark"><?= $escape($profilWali['hubungan'] !== '' ? $profilWali['hubungan'] : '-'); ?></div>
        </div>
        <div class="col-12 col-md-4">
          <div class="text-muted small">No. HP</div>
          <div class="fw-semibold text-tosca-dark"><?= $escape($profilWali['no_hp'] !== '' ? $profilWali['no_hp'] : '-'); ?></div>
        </div>
        <div class="col-12 col-md-4">
          <div class="text-muted small">Pekerjaan</div>
          <div class="fw-semibold text-tosca-dark"><?= $escape($profilWali['pekerjaan'] !== '' ? $profilWali['pekerjaan'] : '-'); ?></div>
        </div>
        <div class="col-12 col-md-4">
          <div class="text-muted small">Alamat</div>
          <div class="fw-semibold text-tosca-dark"><?= $escape($profilWali['alamat'] !== '' ? $profilWali['alamat'] : '-'); ?></div>
        </div>
      </div>
    </div>
  </section>

  <!-- Kartu Data Anak Terhubung (Disamakan dengan Profil Wali Murid) -->
  <?php if ($daftarAnak === []): ?>
    <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
      <div class="card-header bg-tosca-gradient text-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
          <h2 class="h6 fw-bold mb-0"><i class="bi bi-person-lines-fill me-2"></i>Profil &amp; Data Anak</h2>
          <small class="text-white-50">NIS anak tidak dapat diubah</small>
        </div>
        <span class="badge rounded-pill bg-light text-tosca-dark px-3 py-1.5 fw-semibold">
          0 Anak
        </span>
      </div>
      <div class="card-body p-4">
        <div class="alert alert-info mb-0 rounded-3">
          Data anak yang terhubung dengan akun wali murid ini belum ditemukan.
        </div>
      </div>
    </section>
  <?php else: ?>
    <?php foreach ($daftarAnak as $idxAnak => $anak): ?>
      <?php
      $idAnakRow   = (int) ($anak['id'] ?? 0);
      $kid         = (int) ($anak['kelas_id'] ?? 0);
      $nisAnakRow  = trim((string) ($anak['nis'] ?? ''));
      $nisnAnakRow = trim((string) ($anak['nisn'] ?? ''));
      $namaAnakRow = trim((string) ($anak['nama_siswa'] ?? ''));
      $jkAnakRow   = trim((string) ($anak['jenis_kelamin'] ?? ''));
      $judulAnak   = count($daftarAnak) > 1
          ? 'Profil & Data Anak #' . ($idxAnak + 1)
          : 'Profil & Data Anak';
      ?>
      <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-tosca-gradient text-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
          <div>
            <h2 class="h6 fw-bold mb-0"><i class="bi bi-person-lines-fill me-2"></i><?= $escape($judulAnak); ?></h2>
            <small class="text-white-50">NIS anak tidak dapat diubah</small>
          </div>
          <button
            type="button"
            class="btn btn-light btn-sm fw-semibold text-tosca-dark rounded-3 px-3 btn-edit-anak"
            data-bs-toggle="modal"
            data-bs-target="#modalEditDataAnak"
            data-id="<?= $idAnakRow; ?>"
            data-nis="<?= $escape($nisAnakRow); ?>"
            data-nisn="<?= $escape($nisnAnakRow); ?>"
            data-nama="<?= $escape($namaAnakRow); ?>"
            data-jk="<?= $escape($jkAnakRow); ?>"
          >
            <i class="bi bi-pencil-square me-1"></i> Edit Data Anak
          </button>
        </div>

        <div class="card-body p-4">
          <div class="row g-3">
            <div class="col-12 col-md-4">
              <div class="text-muted small">NIS Anak</div>
              <span class="badge rounded-pill bg-light text-tosca-dark border px-3 py-1.5 mt-1">
                <?= $escape($nisAnakRow !== '' ? $nisAnakRow : '-'); ?>
              </span>
            </div>
            <div class="col-12 col-md-4">
              <div class="text-muted small">Nama Lengkap Anak</div>
              <div class="fw-bold text-tosca-dark"><?= $escape($namaAnakRow !== '' ? $namaAnakRow : '-'); ?></div>
            </div>
            <div class="col-12 col-md-4">
              <div class="text-muted small">Kelas</div>
              <div class="fw-semibold text-tosca-dark"><?= $escape($kelasById[$kid] ?? '-'); ?></div>
            </div>
            <div class="col-12 col-md-4">
              <div class="text-muted small">NISN</div>
              <div class="fw-semibold text-tosca-dark"><?= $escape($nisnAnakRow !== '' ? $nisnAnakRow : '-'); ?></div>
            </div>
            <div class="col-12 col-md-4">
              <div class="text-muted small">Jenis Kelamin</div>
              <div class="fw-semibold text-tosca-dark"><?= $escape($jkAnakRow !== '' ? $jkAnakRow : '-'); ?></div>
            </div>
          </div>
        </div>
      </section>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<!-- Modal Edit Profil Wali Murid -->
<div class="modal fade" id="modalEditProfilWali" tabindex="-1" aria-labelledby="modalEditProfilWaliLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 rounded-4">
      <form method="POST">
        <?= $tokenCsrf; ?>
        <input type="hidden" name="aksi" value="edit_profil_wali">

        <div class="modal-header bg-tosca-gradient text-white rounded-top-4">
          <h5 class="modal-title fw-bold" id="modalEditProfilWaliLabel">
            <i class="bi bi-pencil-square me-2"></i>Edit Profil Wali Murid
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>

        <div class="modal-body p-4 d-flex flex-column gap-3">
          <div>
            <label for="wmKodeWaliLock" class="form-label small fw-semibold text-tosca-dark">ID Wali Murid</label>
            <input type="text" class="form-control rounded-3 bg-light" id="wmKodeWaliLock" value="<?= $escape($profilWali['kode_wali']); ?>" readonly tabindex="-1">
            <div class="form-text" style="font-size: 0.72rem;">ID Wali Murid dikunci dan tidak dapat diubah.</div>
          </div>

          <div>
            <label for="wmNamaWaliInput" class="form-label small fw-semibold text-tosca-dark">
              Nama Lengkap Wali Murid <span class="text-danger">*</span>
            </label>
            <input type="text" class="form-control rounded-3" id="wmNamaWaliInput" name="nama_wali" value="<?= $escape($profilWali['nama_wali']); ?>" required>
          </div>

          <div class="row g-3">
            <div class="col-sm-6">
              <label for="wmHubunganInput" class="form-label small fw-semibold text-tosca-dark">Hubungan</label>
              <select class="form-select rounded-3" id="wmHubunganInput" name="hubungan">
                <?php foreach (['Ayah', 'Ibu', 'Wali'] as $hubOpt): ?>
                  <option value="<?= $escape($hubOpt); ?>" <?= strcasecmp($profilWali['hubungan'], $hubOpt) === 0 ? 'selected' : ''; ?>>
                    <?= $escape($hubOpt); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-sm-6">
              <label for="wmNoHpInput" class="form-label small fw-semibold text-tosca-dark">No. HP</label>
              <input type="text" class="form-control rounded-3" id="wmNoHpInput" name="no_hp" value="<?= $escape($profilWali['no_hp']); ?>" placeholder="Contoh: 081234567890">
            </div>
          </div>

          <div>
            <label for="wmPekerjaanInput" class="form-label small fw-semibold text-tosca-dark">Pekerjaan</label>
            <input type="text" class="form-control rounded-3" id="wmPekerjaanInput" name="pekerjaan" value="<?= $escape($profilWali['pekerjaan']); ?>" placeholder="Opsional">
          </div>

          <div>
            <label for="wmAlamatInput" class="form-label small fw-semibold text-tosca-dark">Alamat</label>
            <textarea class="form-control rounded-3" id="wmAlamatInput" name="alamat" rows="2" placeholder="Alamat wali murid (opsional)"><?= $escape($profilWali['alamat']); ?></textarea>
          </div>
        </div>

        <div class="modal-footer border-top-0 px-4 pb-4">
          <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-tosca fw-semibold px-4 rounded-3">
            <i class="bi bi-check-circle me-1"></i> Simpan Profil
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Edit Data Anak -->
<div class="modal fade" id="modalEditDataAnak" tabindex="-1" aria-labelledby="modalEditDataAnakLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 rounded-4">
      <form method="POST">
        <?= $tokenCsrf; ?>
        <input type="hidden" name="aksi" value="edit_data_anak">
        <input type="hidden" name="siswa_id" id="editAnakId" value="">

        <div class="modal-header bg-tosca-gradient text-white rounded-top-4">
          <h5 class="modal-title fw-bold" id="modalEditDataAnakLabel">
            <i class="bi bi-pencil-square me-2"></i>Edit Data Anak
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>

        <div class="modal-body p-4 d-flex flex-column gap-3">
          <div>
            <label for="editAnakNisLock" class="form-label small fw-semibold text-tosca-dark">NIS Anak</label>
            <input type="text" class="form-control rounded-3 bg-light" id="editAnakNisLock" readonly tabindex="-1">
            <div class="form-text" style="font-size: 0.72rem;">NIS Anak dikunci dan tidak dapat diubah.</div>
          </div>

          <div>
            <label for="editAnakNamaInput" class="form-label small fw-semibold text-tosca-dark">
              Nama Lengkap Anak <span class="text-danger">*</span>
            </label>
            <input type="text" class="form-control rounded-3" id="editAnakNamaInput" name="nama_siswa" required>
          </div>

          <div class="row g-3">
            <div class="col-sm-6">
              <label for="editAnakNisnInput" class="form-label small fw-semibold text-tosca-dark">NISN</label>
              <input type="text" class="form-control rounded-3" id="editAnakNisnInput" name="nisn" placeholder="Opsional">
            </div>

            <div class="col-sm-6">
              <label for="editAnakJkInput" class="form-label small fw-semibold text-tosca-dark">Jenis Kelamin</label>
              <select class="form-select rounded-3" id="editAnakJkInput" name="jenis_kelamin">
                <option value="">-- Pilih --</option>
                <option value="L">Laki-laki (L)</option>
                <option value="P">Perempuan (P)</option>
              </select>
            </div>
          </div>
        </div>

        <div class="modal-footer border-top-0 px-4 pb-4">
          <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-tosca fw-semibold px-4 rounded-3">
            <i class="bi bi-check-circle me-1"></i> Simpan Data Anak
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.btn-edit-anak').forEach(function (btn) {
      btn.addEventListener('click', function () {
        document.getElementById('editAnakId').value = btn.getAttribute('data-id') || '';
        document.getElementById('editAnakNisLock').value = btn.getAttribute('data-nis') || '';
        document.getElementById('editAnakNamaInput').value = btn.getAttribute('data-nama') || '';
        document.getElementById('editAnakNisnInput').value = btn.getAttribute('data-nisn') || '';
        document.getElementById('editAnakJkInput').value = btn.getAttribute('data-jk') || '';
      });
    });
  });
</script>
