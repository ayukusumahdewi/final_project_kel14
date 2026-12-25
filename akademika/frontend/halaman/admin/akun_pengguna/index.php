<?php

declare(strict_types=1);

$escape = static function (?string $teks): string {
    if (function_exists('escapeHtml')) {
        return (string) escapeHtml($teks);
    }
    return htmlspecialchars((string) ($teks ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$renderTokenInput = static function () use ($escape): string {
    if (function_exists('inputTokenKeamanan')) {
        $html = (string) inputTokenKeamanan();
        if (str_contains($html, 'name="token_keamanan_form"')) {
            return $html;
        }
    }

    $tokenNilai = '';
    if (function_exists('buatTokenKeamanan')) {
        $tokenNilai = (string) buatTokenKeamanan();
    } elseif (!empty($_SESSION['token_keamanan_form']) && is_string($_SESSION['token_keamanan_form'])) {
        $tokenNilai = $_SESSION['token_keamanan_form'];
    }

    return '<input type="hidden" name="token_keamanan_form" value="' . $escape($tokenNilai) . '">';
};

$renderBadgeStatus = static function (string $status) use ($escape): string {
    $s = strtolower(trim($status));
    if (in_array($s, ['aktif', 'active', '1'], true)) {
        return '<span class="badge rounded-pill text-bg-success">Aktif</span>';
    }
    if (in_array($s, ['menunggu', 'menunggu_persetujuan', 'pending'], true)) {
        return '<span class="badge rounded-pill text-bg-warning text-dark">Menunggu</span>';
    }
    if ($s !== '') {
        return '<span class="badge rounded-pill text-bg-secondary">' . $escape(ucfirst($status)) . '</span>';
    }
    return '<span class="badge rounded-pill text-bg-secondary">-</span>';
};

$daftarAkunGuru         = isset($daftarAkunGuru) && is_array($daftarAkunGuru) ? $daftarAkunGuru : [];
$daftarAkunWaliMurid    = isset($daftarAkunWaliMurid) && is_array($daftarAkunWaliMurid) ? $daftarAkunWaliMurid : [];
$daftarAkunKepalaSekolah = isset($daftarAkunKepalaSekolah) && is_array($daftarAkunKepalaSekolah) ? $daftarAkunKepalaSekolah : [];

if (
    $daftarAkunGuru === []
    && $daftarAkunWaliMurid === []
    && $daftarAkunKepalaSekolah === []
    && isset($daftarAkun)
    && is_array($daftarAkun)
) {
    foreach ($daftarAkun as $akun) {
        $peranStr = strtolower((string) ($akun['peran'] ?? $akun['nama_role'] ?? $akun['role'] ?? ''));
        if (str_contains($peranStr, 'guru')) {
            $daftarAkunGuru[] = $akun;
        } elseif (str_contains($peranStr, 'wali')) {
            $daftarAkunWaliMurid[] = $akun;
        } elseif (str_contains($peranStr, 'kepala')) {
            $daftarAkunKepalaSekolah[] = $akun;
        }
    }
}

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

$pesanErrorDb = '';

if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $hasUsers     = $adaTabel($pdo, 'users');
        $kolomUsers   = $hasUsers ? $ambilKolom($pdo, 'users') : [];
        $hasUserRoles = $adaTabel($pdo, 'user_roles');
        $hasRoles     = $adaTabel($pdo, 'roles');
        $hasWaliMurid = $adaTabel($pdo, 'wali_murid');
        $kolomWali    = $hasWaliMurid ? $ambilKolom($pdo, 'wali_murid') : [];
        $hasWms       = $adaTabel($pdo, 'wali_murid_siswa');
        $hasSiswa     = $adaTabel($pdo, 'siswa');
        $kolomSiswa   = $hasSiswa ? $ambilKolom($pdo, 'siswa') : [];

        if ($daftarAkunGuru === [] && $hasUsers) {
            $kolStatusGuru = in_array('status_akun', $kolomUsers, true) ? 'u.`status_akun`' : "'aktif'";
            $sqlGuru = "SELECT DISTINCT u.`id`, u.`username`, u.`nama_lengkap`, {$kolStatusGuru} AS `status_akun`
                          FROM `users` u ";
            if ($hasUserRoles && $hasRoles) {
                $sqlGuru .= "LEFT JOIN `user_roles` ur ON ur.`user_id` = u.`id`
                             LEFT JOIN `roles` r ON r.`id` = ur.`role_id`
                             WHERE LOWER(TRIM(COALESCE(r.`nama_role`, ''))) IN ('guru')";
            } elseif (in_array('role', $kolomUsers, true)) {
                $sqlGuru .= "WHERE LOWER(TRIM(COALESCE(u.`role`, ''))) IN ('guru')";
            } else {
                $sqlGuru .= 'WHERE 1 = 0';
            }
            $sqlGuru .= ' ORDER BY u.`id` DESC';

            $stmtGuru = $pdo->query($sqlGuru);
            if ($stmtGuru) {
                $daftarAkunGuru = $stmtGuru->fetchAll(PDO::FETCH_ASSOC) ?: [];
            }
        }

        if ($daftarAkunWaliMurid === []) {
            $nisByWaliId   = [];
            $nisByUserId   = [];
            $siswaInfoById = [];

            if ($hasSiswa) {
                $kolNamaS = in_array('nama_siswa', $kolomSiswa, true)
                    ? 'nama_siswa'
                    : (in_array('nama_lengkap', $kolomSiswa, true) ? 'nama_lengkap' : (in_array('nama', $kolomSiswa, true) ? 'nama' : null));
                $selS = ['`id`'];
                if (in_array('nis', $kolomSiswa, true)) {
                    $selS[] = '`nis`';
                }
                if ($kolNamaS !== null) {
                    $selS[] = "`{$kolNamaS}` AS `nama_siswa`";
                }
                $stmtS = $pdo->query('SELECT ' . implode(', ', $selS) . ' FROM `siswa`');
                if ($stmtS) {
                    foreach ($stmtS->fetchAll(PDO::FETCH_ASSOC) as $sRow) {
                        $sid = (int) ($sRow['id'] ?? 0);
                        if ($sid > 0) {
                            $siswaInfoById[$sid] = [
                                'nis'  => trim((string) ($sRow['nis'] ?? '')),
                                'nama' => trim((string) ($sRow['nama_siswa'] ?? '')),
                            ];
                        }
                    }
                }
            }

            $widToUid = [];
            if ($hasWaliMurid && in_array('id', $kolomWali, true) && in_array('user_id', $kolomWali, true)) {
                $stmtMapWm = $pdo->query('SELECT `id`, `user_id` FROM `wali_murid`');
                if ($stmtMapWm) {
                    foreach ($stmtMapWm->fetchAll(PDO::FETCH_ASSOC) as $mRow) {
                        $widMap = (int) ($mRow['id'] ?? 0);
                        $uidMap = (int) ($mRow['user_id'] ?? 0);
                        if ($widMap > 0) {
                            $widToUid[$widMap] = $uidMap;
                        }
                    }
                }
            }

            if ($hasWms && $siswaInfoById !== []) {
                $stmtWms = $pdo->query('SELECT `wali_murid_id`, `siswa_id` FROM `wali_murid_siswa` ORDER BY `id` ASC');
                if ($stmtWms) {
                    foreach ($stmtWms->fetchAll(PDO::FETCH_ASSOC) as $relRow) {
                        $widRel = (int) ($relRow['wali_murid_id'] ?? 0);
                        $sidRel = (int) ($relRow['siswa_id'] ?? 0);
                        if ($widRel > 0 && isset($siswaInfoById[$sidRel])) {
                            $nisStr = $siswaInfoById[$sidRel]['nis'];
                            if ($nisStr !== '') {
                                $nisByWaliId[$widRel][] = $nisStr;
                                $uidRel = $widToUid[$widRel] ?? 0;
                                if ($uidRel > 0) {
                                    $nisByUserId[$uidRel][] = $nisStr;
                                }
                            }
                        }
                    }
                }
            }

            $waliByKey = [];

            if ($hasUsers) {
                $kolStatusWali = in_array('status_akun', $kolomUsers, true) ? 'u.`status_akun`' : "'aktif'";
                $sqlUsersWali  = "SELECT DISTINCT u.`id`, u.`username`, u.`nama_lengkap`, {$kolStatusWali} AS `status_akun`
                                  FROM `users` u ";
                $kondisiRoleWali = [];
                if ($hasUserRoles && $hasRoles) {
                    $sqlUsersWali .= 'LEFT JOIN `user_roles` ur ON ur.`user_id` = u.`id`
                                      LEFT JOIN `roles` r ON r.`id` = ur.`role_id` ';
                    $kondisiRoleWali[] = "LOWER(TRIM(COALESCE(r.`nama_role`, ''))) IN ('wali_murid', 'wali murid', 'wali')";
                }
                if (in_array('role', $kolomUsers, true)) {
                    $kondisiRoleWali[] = "LOWER(TRIM(COALESCE(u.`role`, ''))) IN ('wali_murid', 'wali murid', 'wali')";
                }

                if ($kondisiRoleWali !== []) {
                    $sqlUsersWali .= 'WHERE ' . implode(' OR ', $kondisiRoleWali) . ' ORDER BY u.`id` DESC';
                    $stmtWali = $pdo->query($sqlUsersWali);
                    if ($stmtWali) {
                        foreach ($stmtWali->fetchAll(PDO::FETCH_ASSOC) as $uRow) {
                            $uid    = (int) ($uRow['id'] ?? 0);
                            $key    = $uid > 0 ? 'uid_' . $uid : 'usr_' . (string) ($uRow['username'] ?? '');
                            $nisArr = $uid > 0 ? array_values(array_unique($nisByUserId[$uid] ?? [])) : [];
                            $waliByKey[$key] = [
                                'id'           => $uid,
                                'username'     => (string) ($uRow['username'] ?? '-'),
                                'nama_lengkap' => (string) ($uRow['nama_lengkap'] ?? '-'),
                                'nis_anak'     => implode(', ', $nisArr),
                                'status_akun'  => (string) ($uRow['status_akun'] ?? 'aktif'),
                            ];
                        }
                    }
                }
            }

            if ($hasWaliMurid) {
                $kolNamaWm = in_array('nama_wali', $kolomWali, true) ? 'wm.`nama_wali`' : "''";
                $kolHpWm   = in_array('no_hp', $kolomWali, true) ? 'wm.`no_hp`' : "''";
                $kolUidWm  = in_array('user_id', $kolomWali, true) ? 'wm.`user_id`' : '0';

                if ($hasUsers) {
                    $sqlWm = "SELECT
                                wm.`id` AS `wali_id`,
                                {$kolUidWm} AS `user_id`,
                                {$kolNamaWm} AS `nama_wali`,
                                {$kolHpWm} AS `no_hp`,
                                u.`id` AS `u_id`,
                                u.`username`,
                                u.`nama_lengkap`
                              FROM `wali_murid` wm
                              LEFT JOIN `users` u ON u.`id` = wm.`user_id`
                              ORDER BY wm.`id` DESC";
                } else {
                    $sqlWm = "SELECT
                                wm.`id` AS `wali_id`,
                                {$kolUidWm} AS `user_id`,
                                {$kolNamaWm} AS `nama_wali`,
                                {$kolHpWm} AS `no_hp`,
                                0 AS `u_id`,
                                '' AS `username`,
                                '' AS `nama_lengkap`
                              FROM `wali_murid` wm
                              ORDER BY wm.`id` DESC";
                }

                $stmtWm = $pdo->query($sqlWm);
                if ($stmtWm) {
                    foreach ($stmtWm->fetchAll(PDO::FETCH_ASSOC) as $wRow) {
                        $uid      = (int) ($wRow['u_id'] ?? ($wRow['user_id'] ?? 0));
                        $wid      = (int) ($wRow['wali_id'] ?? 0);
                        $username = trim((string) ($wRow['username'] ?? ''));
                        if ($username === '') {
                            $username = trim((string) ($wRow['no_hp'] ?? ''));
                        }
                        if ($username === '') {
                            $username = '-';
                        }

                        $nama = trim((string) ($wRow['nama_wali'] ?? ''));
                        if ($nama === '') {
                            $nama = trim((string) ($wRow['nama_lengkap'] ?? '-'));
                        }

                        $nisArr = array_values(array_unique(array_merge(
                            $wid > 0 ? ($nisByWaliId[$wid] ?? []) : [],
                            $uid > 0 ? ($nisByUserId[$uid] ?? []) : []
                        )));
                        $nisGabung = implode(', ', $nisArr);

                        $key = $uid > 0 ? 'uid_' . $uid : 'wid_' . $wid;
                        if (!isset($waliByKey[$key])) {
                            $waliByKey[$key] = [
                                'id'           => $uid > 0 ? $uid : $wid,
                                'username'     => $username,
                                'nama_lengkap' => $nama,
                                'nis_anak'     => $nisGabung,
                                'status_akun'  => 'aktif',
                            ];
                        } else {
                            if (($waliByKey[$key]['nama_lengkap'] === '' || $waliByKey[$key]['nama_lengkap'] === '-') && $nama !== '') {
                                $waliByKey[$key]['nama_lengkap'] = $nama;
                            }
                            if (($waliByKey[$key]['username'] === '' || $waliByKey[$key]['username'] === '-') && $username !== '-') {
                                $waliByKey[$key]['username'] = $username;
                            }
                            if (($waliByKey[$key]['nis_anak'] ?? '') === '' && $nisGabung !== '') {
                                $waliByKey[$key]['nis_anak'] = $nisGabung;
                            }
                        }
                    }
                }
            }

            $daftarAkunWaliMurid = array_values($waliByKey);
        }

        if ($daftarAkunKepalaSekolah === [] && $hasUsers) {
            $kolStatusKepsek = in_array('status_akun', $kolomUsers, true) ? 'u.`status_akun`' : "'aktif'";
            $sqlKepsek = "SELECT DISTINCT u.`id`, u.`username`, u.`nama_lengkap`, {$kolStatusKepsek} AS `status_akun`
                            FROM `users` u ";
            if ($hasUserRoles && $hasRoles) {
                $sqlKepsek .= "LEFT JOIN `user_roles` ur ON ur.`user_id` = u.`id`
                               LEFT JOIN `roles` r ON r.`id` = ur.`role_id`
                               WHERE LOWER(TRIM(COALESCE(r.`nama_role`, ''))) IN ('kepala_sekolah', 'kepala sekolah')";
            } elseif (in_array('role', $kolomUsers, true)) {
                $sqlKepsek .= "WHERE LOWER(TRIM(COALESCE(u.`role`, ''))) IN ('kepala_sekolah', 'kepala sekolah')";
            } else {
                $sqlKepsek .= 'WHERE 1 = 0';
            }
            $sqlKepsek .= ' ORDER BY u.`id` DESC';

            $stmtKepsek = $pdo->query($sqlKepsek);
            if ($stmtKepsek) {
                $daftarAkunKepalaSekolah = $stmtKepsek->fetchAll(PDO::FETCH_ASSOC) ?: [];
            }
        }
    } catch (Throwable $e) {
        $pesanErrorDb = 'Error memuat data akun: ' . $e->getMessage();
    }
}

$pesanFlash = null;
if (function_exists('ambilFlashPesan')) {
    $pesanFlash = ambilFlashPesan();
}
if ($pesanFlash === null && !empty($_SESSION['flash_pesan']) && is_array($_SESSION['flash_pesan'])) {
    $pesanFlash = $_SESSION['flash_pesan'];
    unset($_SESSION['flash_pesan']);
}
if ($pesanFlash === null && !empty($_SESSION['flash']) && is_array($_SESSION['flash'])) {
    $pesanFlash = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

$lihatTipe = isset($_GET['lihat']) && in_array($_GET['lihat'], ['guru', 'wali_murid', 'kepala_sekolah'], true)
    ? (string) $_GET['lihat']
    : '';

$sedangLihatDetail = ($lihatTipe !== '');
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <?php if ($pesanErrorDb !== ''): ?>
    <div class="alert alert-danger rounded-3 small mb-0" role="alert">
      <?= $escape($pesanErrorDb); ?>
    </div>
  <?php endif; ?>

  <?php if (!empty($pesanFlash) && is_array($pesanFlash)): ?>
    <?php
      $tipeFlash = strtolower((string) ($pesanFlash['tipe'] ?? $pesanFlash['type'] ?? 'success'));
      $teksFlash = (string) ($pesanFlash['pesan'] ?? $pesanFlash['message'] ?? '');
      $alertClass = match ($tipeFlash) {
          'error', 'danger', 'gagal' => 'alert-danger',
          'warning', 'peringatan'    => 'alert-warning',
          'info'                     => 'alert-info',
          default                    => 'alert-success',
      };
    ?>
    <?php if ($teksFlash !== ''): ?>
      <div class="alert <?= $alertClass; ?> alert-dismissible fade show rounded-3 small mb-0" role="alert">
        <?= $escape($teksFlash); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
      </div>
    <?php endif; ?>
  <?php endif; ?>

  <?php if (!$sedangLihatDetail): ?>
    <section class="card akademika-card border-0 shadow-sm rounded-4">
      <div class="card-header bg-tosca-gradient text-white py-3 px-4 rounded-top-4">
        <h1 class="h5 fw-bold mb-0">
          <i class="bi bi-person-plus-fill me-2"></i>Buat Akun Pengguna
        </h1>
      </div>
      <div class="card-body p-4">
        <form action="index.php?halaman=akun_pengguna" method="post" autocomplete="off">
          <?= $renderTokenInput(); ?>
          <input type="hidden" name="aksi" value="buat_akun">

          <div class="row g-3 align-items-end">
            <div class="col-md-4">
              <label for="peran_akun" class="form-label small fw-semibold">Peran Akun</label>
              <select id="peran_akun" name="peran" class="form-select rounded-3" required>
                <option value="guru">Guru (ID Guru)</option>
                <option value="wali_murid">Wali Murid (ID Wali Murid)</option>
                <option value="kepala_sekolah">Kepala Sekolah (ID Guru)</option>
              </select>
            </div>
            <div class="col-md-4">
              <label for="username_akun" class="form-label small fw-semibold">ID Guru / NIS (Username)</label>
              <input type="text" id="username_akun" name="username" class="form-control rounded-3" placeholder="Masukkan ID Guru / NIS" required>
            </div>
            <div class="col-md-4">
              <label for="nama_lengkap_akun" class="form-label small fw-semibold">Nama Lengkap</label>
              <input type="text" id="nama_lengkap_akun" name="nama_lengkap" class="form-control rounded-3" placeholder="Masukkan nama lengkap" required>
            </div>

            <div class="col-md-6">
              <label for="password_akun" class="form-label small fw-semibold">Password</label>
              <input type="password" id="password_akun" name="password" class="form-control rounded-3" placeholder="Masukkan password awal" required>
            </div>
            <div class="col-md-6">
              <button type="submit" class="btn btn-tosca w-100 fw-semibold rounded-3 py-2">
                <i class="bi bi-check-circle me-1"></i> Simpan Akun
              </button>
            </div>
          </div>
        </form>
      </div>
    </section>

    <section class="card akademika-card border-0 shadow-sm rounded-4">
      <div class="card-body p-4">
        <h2 class="h5 fw-bold mb-1">Data Akun Berdasarkan Peran</h2>
        <p class="text-muted small mb-4">
          Klik salah satu kotak di bawah untuk menampilkan data akun guru, wali murid, atau kepala sekolah.
        </p>

        <div class="row g-3">
          <div class="col-md-4">
            <a href="index.php?halaman=akun_pengguna&lihat=guru" class="text-decoration-none text-dark">
              <div class="border rounded-4 p-4 h-100 text-center shadow-sm">
                <div class="h5 fw-bold mb-2">
                  <i class="bi bi-person-video3 me-1"></i> Akun Guru
                </div>
                <div class="small text-muted">
                  <?= count($daftarAkunGuru); ?> Akun Terdaftar &middot; Identitas ID Guru
                </div>
              </div>
            </a>
          </div>

          <div class="col-md-4">
            <a href="index.php?halaman=akun_pengguna&lihat=wali_murid" class="text-decoration-none text-dark">
              <div class="border rounded-4 p-4 h-100 text-center shadow-sm">
                <div class="h5 fw-bold mb-2">
                  <i class="bi bi-people-fill me-1"></i> Akun Wali Murid
                </div>
                <div class="small text-muted">
                  <?= count($daftarAkunWaliMurid); ?> Akun Terdaftar &middot; Login ID Wali Murid
                </div>
              </div>
            </a>
          </div>

          <div class="col-md-4">
            <a href="index.php?halaman=akun_pengguna&lihat=kepala_sekolah" class="text-decoration-none text-dark">
              <div class="border rounded-4 p-4 h-100 text-center shadow-sm">
                <div class="h5 fw-bold mb-2">
                  <i class="bi bi-award me-1"></i> Akun Kepala Sekolah
                </div>
                <div class="small text-muted">
                  <?= count($daftarAkunKepalaSekolah); ?> Akun Terdaftar &middot; Identitas ID Guru
                </div>
              </div>
            </a>
          </div>
        </div>
      </div>
    </section>
  <?php else: ?>
    <?php
      if ($lihatTipe === 'guru') {
          $judulDetail = 'Data Akun Guru';
          $dataDetail  = $daftarAkunGuru;
      } elseif ($lihatTipe === 'wali_murid') {
          $judulDetail = 'Data Akun Wali Murid';
          $dataDetail  = $daftarAkunWaliMurid;
      } else {
          $judulDetail = 'Data Akun Kepala Sekolah';
          $dataDetail  = $daftarAkunKepalaSekolah;
      }
    ?>
    <section class="card akademika-card border-0 shadow-sm rounded-4">
      <div class="card-header bg-tosca-gradient text-white py-3 px-4 rounded-top-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h2 class="h5 fw-bold mb-0"><?= $escape($judulDetail); ?></h2>
        <div class="d-flex align-items-center gap-2">
          <span class="badge rounded-pill bg-light text-dark px-3 py-2">
            <?= count($dataDetail); ?> Akun
          </span>
          <a href="index.php?halaman=akun_pengguna" class="btn btn-light btn-sm fw-semibold rounded-3">
            &larr; Kembali ke buat akun
          </a>
        </div>
      </div>

      <div class="card-body p-4">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
              <tr>
                <th style="width: 70px;">No</th>
                <th>Username</th>
                <th>Nama Lengkap</th>
                <?php if ($lihatTipe === 'wali_murid'): ?>
                  <th>NIS Anak</th>
                <?php endif; ?>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($dataDetail === []): ?>
                <tr>
                  <td colspan="<?= $lihatTipe === 'wali_murid' ? '5' : '4'; ?>" class="text-center text-muted py-4">
                    Belum ada data akun.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($dataDetail as $idx => $akun): ?>
                  <tr>
                    <td><?= $idx + 1; ?></td>
                    <td class="fw-semibold"><?= $escape((string) ($akun['username'] ?? '-')); ?></td>
                    <td><?= $escape((string) ($akun['nama_lengkap'] ?? '-')); ?></td>
                    <?php if ($lihatTipe === 'wali_murid'): ?>
                      <td><?= $escape((string) ($akun['nis_anak'] ?? '-')); ?></td>
                    <?php endif; ?>
                    <td><?= $renderBadgeStatus((string) ($akun['status_akun'] ?? 'aktif')); ?></td>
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