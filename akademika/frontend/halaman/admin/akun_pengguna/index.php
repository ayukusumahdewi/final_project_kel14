<?php

declare(strict_types=1);

$escape = static function (?string $teks): string {
    return function_exists('escapeHtml')
        ? escapeHtml($teks)
        : htmlspecialchars((string) $teks, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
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

$daftarAkunGuru         = isset($daftarAkunGuru) && is_array($daftarAkunGuru) ? $daftarAkunGuru : [];
$daftarAkunWaliMurid    = isset($daftarAkunWaliMurid) && is_array($daftarAkunWaliMurid) ? $daftarAkunWaliMurid : [];
$daftarAkunKepalaSekolah = isset($daftarAkunKepalaSekolah) && is_array($daftarAkunKepalaSekolah) ? $daftarAkunKepalaSekolah : [];

if ($daftarAkunGuru === [] && $daftarAkunWaliMurid === [] && $daftarAkunKepalaSekolah === [] && isset($daftarAkun) && is_array($daftarAkun)) {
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

if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $hasUsers     = $adaTabel($pdo, 'users');
        $kolomUsers   = $hasUsers ? $ambilKolom($pdo, 'users') : [];
        $hasUserRoles = $adaTabel($pdo, 'user_roles');
        $hasRoles     = $adaTabel($pdo, 'roles');
        $hasWaliMurid = $adaTabel($pdo, 'wali_murid');
        $kolomWali    = $hasWaliMurid ? $ambilKolom($pdo, 'wali_murid') : [];

        if ($daftarAkunGuru === [] && $hasUsers) {
            $kolStatusGuru = in_array('status_akun', $kolomUsers, true) ? "u.`status_akun`" : "'aktif'";
            $sqlGuru = "SELECT DISTINCT u.`id`, u.`username`, u.`nama_lengkap`, {$kolStatusGuru} AS `status_akun`
                          FROM `users` u ";
            if ($hasUserRoles && $hasRoles) {
                $sqlGuru .= "LEFT JOIN `user_roles` ur ON ur.`user_id` = u.`id`
                             LEFT JOIN `roles` r ON r.`id` = ur.`role_id`
                             WHERE LOWER(TRIM(COALESCE(r.`nama_role`, ''))) IN ('guru')";
            } elseif (in_array('role', $kolomUsers, true)) {
                $sqlGuru .= "WHERE LOWER(TRIM(COALESCE(u.`role`, ''))) IN ('guru')";
            } else {
                $sqlGuru .= "WHERE 1 = 0";
            }
            $sqlGuru .= " ORDER BY u.`id` DESC";

            $stmtGuru = $pdo->query($sqlGuru);
            if ($stmtGuru) {
                $daftarAkunGuru = $stmtGuru->fetchAll(PDO::FETCH_ASSOC) ?: [];
            }
        }

        if ($daftarAkunWaliMurid === []) {
            $waliByKey = [];

            if ($hasUsers) {
                $kolStatusWali = in_array('status_akun', $kolomUsers, true) ? "u.`status_akun`" : "'aktif'";
                $sqlUsersWali  = "SELECT DISTINCT u.`id`, u.`username`, u.`nama_lengkap`, {$kolStatusWali} AS `status_akun`
                                  FROM `users` u ";
                $kondisiRoleWali = [];
                if ($hasUserRoles && $hasRoles) {
                    $sqlUsersWali .= "LEFT JOIN `user_roles` ur ON ur.`user_id` = u.`id`
                                      LEFT JOIN `roles` r ON r.`id` = ur.`role_id` ";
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
                            $uid = (int) ($uRow['id'] ?? 0);
                            $key = $uid > 0 ? 'uid_' . $uid : 'usr_' . (string) ($uRow['username'] ?? '');
                            $waliByKey[$key] = [
                                'id'           => $uid,
                                'username'     => (string) ($uRow['username'] ?? '-'),
                                'nama_lengkap' => (string) ($uRow['nama_lengkap'] ?? '-'),
                                'status_akun'  => (string) ($uRow['status_akun'] ?? 'aktif'),
                            ];
                        }
                    }
                }
            }

            if ($hasWaliMurid) {
                $kolNamaWm = in_array('nama_wali', $kolomWali, true) ? "wm.`nama_wali`" : "''";
                $kolHpWm   = in_array('no_hp', $kolomWali, true) ? "wm.`no_hp`" : "''";
                $kolUidWm  = in_array('user_id', $kolomWali, true) ? "wm.`user_id`" : "0";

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

                        $key = $uid > 0 ? 'uid_' . $uid : 'wid_' . $wid;
                        if (!isset($waliByKey[$key])) {
                            $waliByKey[$key] = [
                                'id'           => $uid > 0 ? $uid : $wid,
                                'username'     => $username,
                                'nama_lengkap' => $nama,
                                'status_akun'  => 'aktif',
                            ];
                        } else {
                            if (($waliByKey[$key]['nama_lengkap'] === '' || $waliByKey[$key]['nama_lengkap'] === '-') && $nama !== '') {
                                $waliByKey[$key]['nama_lengkap'] = $nama;
                            }
                            if (($waliByKey[$key]['username'] === '' || $waliByKey[$key]['username'] === '-') && $username !== '-') {
                                $waliByKey[$key]['username'] = $username;
                            }
                        }
                    }
                }
            }

            $daftarAkunWaliMurid = array_values($waliByKey);
        }

        if ($daftarAkunKepalaSekolah === [] && $hasUsers) {
            $kolStatusKepsek = in_array('status_akun', $kolomUsers, true) ? "u.`status_akun`" : "'aktif'";
            $sqlKepsek = "SELECT DISTINCT u.`id`, u.`username`, u.`nama_lengkap`, {$kolStatusKepsek} AS `status_akun`
                            FROM `users` u ";
            if ($hasUserRoles && $hasRoles) {
                $sqlKepsek .= "LEFT JOIN `user_roles` ur ON ur.`user_id` = u.`id`
                               LEFT JOIN `roles` r ON r.`id` = ur.`role_id`
                               WHERE LOWER(TRIM(COALESCE(r.`nama_role`, ''))) IN ('kepala_sekolah', 'kepala sekolah')";
            } elseif (in_array('role', $kolomUsers, true)) {
                $sqlKepsek .= "WHERE LOWER(TRIM(COALESCE(u.`role`, ''))) IN ('kepala_sekolah', 'kepala sekolah')";
            } else {
                $sqlKepsek .= "WHERE 1 = 0";
            }
            $sqlKepsek .= " ORDER BY u.`id` DESC";

            $stmtKepsek = $pdo->query($sqlKepsek);
            if ($stmtKepsek) {
                $daftarAkunKepalaSekolah = $stmtKepsek->fetchAll(PDO::FETCH_ASSOC) ?: [];
            }
        }
    } catch (Throwable $e) {
        echo '<div class="alert alert-danger small rounded-3">Error memuat data akun: '
            . $escape($e->getMessage())
            . '</div>';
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

$sedangLihatDetail = $lihatTipe !== '';

$renderBadgeStatus = static function (string $status) use ($escape): string {
    $s = strtolower(trim($status));
    if ($s === 'aktif') {
        return '<span class="badge rounded-pill text-bg-success">Aktif</span>';
    }
    if ($s === 'menunggu') {
        return '<span class="badge rounded-pill text-bg-warning text-dark">Menunggu</span>';
    }
    if ($s === 'ditolak') {
        return '<span class="badge rounded-pill text-bg-danger">Ditolak</span>';
    }
    return '<span class="badge rounded-pill text-bg-secondary">' . $escape($status !== '' ? $status : '-') . '</span>';
};

$renderBarisAkun = static function (array $rows, string $tipeRole, string $labelIdentitas, string $labelKosong) use ($escape, $renderBadgeStatus, $renderTokenInput): void {
    if ($rows === []) {
        echo '<tr><td colspan="5" class="text-center text-muted py-4">' . $escape($labelKosong) . '</td></tr>';
        return;
    }

    foreach ($rows as $i => $row) {
        $idAkun     = isset($row['id']) ? (int) $row['id'] : 0;
        $username   = (string) ($row['username'] ?? '');
        $namaLengkp = (string) ($row['nama_lengkap'] ?? '');
        $statusAkun = strtolower(trim((string) ($row['status_akun'] ?? 'aktif')));
        if (!in_array($statusAkun, ['aktif', 'menunggu', 'ditolak'], true)) {
            $statusAkun = 'aktif';
        }
        ?>
        <tr>
          <td class="ps-4"><?= $i + 1; ?></td>
          <td>
            <span class="badge rounded-pill bg-light text-tosca-dark border px-3 py-1.5">
              <?= $escape($username); ?>
            </span>
          </td>
          <td class="fw-semibold"><?= $escape($namaLengkp); ?></td>
          <td><?= $renderBadgeStatus($statusAkun); ?></td>
          <td class="pe-4 text-end">
            <div class="d-inline-flex align-items-center gap-1">
              <button
                type="button"
                class="btn btn-sm btn-outline-primary rounded-3 btn-edit-akun"
                data-bs-toggle="modal"
                data-bs-target="#modalEditAkun"
                data-id="<?= $idAkun; ?>"
                data-role="<?= $escape($tipeRole); ?>"
                data-label-identitas="<?= $escape($labelIdentitas); ?>"
                data-username="<?= $escape($username); ?>"
                data-nama="<?= $escape($namaLengkp); ?>"
                data-status="<?= $escape($statusAkun); ?>"
                title="Edit Akun"
              >
                <i class="bi bi-pencil-square"></i> Edit
              </button>

              <form
                action="backend/pengolahan/admin/hapus_akun_pengguna.php"
                method="POST"
                class="d-inline"
                onsubmit="return confirm('Yakin ingin menghapus akun <?= $escape($username); ?> (<?= $escape($namaLengkp); ?>)?');"
              >
                <?= $renderTokenInput(); ?>
                <input type="hidden" name="id" value="<?= $idAkun; ?>">
                <input type="hidden" name="role" value="<?= $escape($tipeRole); ?>">
                <input type="hidden" name="kembali_ke" value="<?= $escape($tipeRole); ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger rounded-3" title="Hapus Akun">
                  <i class="bi bi-trash"></i> Hapus
                </button>
              </form>
            </div>
          </td>
        </tr>
        <?php
    }
};
?>

<style>
  .akun-pilihan-box {
    border: 1px solid var(--ak-border-soft, #bce8e4);
    border-radius: 0.9rem;
    background-color: #ffffff;
    transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
    cursor: pointer;
    text-decoration: none;
    color: var(--ak-teks-gelap, #0b3d3d);
  }
  .akun-pilihan-box:hover,
  .akun-pilihan-box.aktif {
    border-color: var(--ak-teal, #008080);
    box-shadow: 0 8px 20px rgba(0, 128, 128, 0.12);
    transform: translateY(-2px);
    background: linear-gradient(180deg, #ffffff 0%, #effaf9 100%);
  }
  .badge-akun-total {
    background-color: rgba(255, 255, 255, 0.18);
    color: #ffffff;
    border: 1px solid rgba(255, 255, 255, 0.28);
    font-weight: 600;
    padding: 0.45rem 0.85rem;
    backdrop-filter: blur(4px);
  }
  .btn-kembali-estetik {
    background-color: rgba(255, 255, 255, 0.94);
    color: var(--ak-teks-gelap, #0b3d3d);
    border: 1px solid rgba(255, 255, 255, 0.7);
    border-radius: 999px;
    padding: 0.38rem 0.95rem;
    font-weight: 600;
    transition: all 0.18s ease;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
  }
  .btn-kembali-estetik:hover {
    background-color: #ffffff;
    color: var(--ak-teal, #008080);
    transform: translateX(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
  }
</style>

<div class="d-flex flex-column gap-4 ak-reveal">
  <?php if (is_array($pesanFlash) && !empty($pesanFlash['pesan'])): ?>
    <?php
    $tipeAlert = (string) ($pesanFlash['tipe'] ?? 'info');
    if (!in_array($tipeAlert, ['success', 'danger', 'warning', 'info'], true)) {
        $tipeAlert = 'info';
    }
    ?>
    <div class="alert alert-<?= $escape($tipeAlert); ?> alert-dismissible fade show rounded-3 mb-0" role="alert">
      <?= $escape((string) $pesanFlash['pesan']); ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
  <?php endif; ?>

  <!-- Bagian Buat Akun ID Guru / NIS (disembunyikan saat melihat detail akun guru / wali murid / kepala sekolah) -->
  <section id="bagianBuatAkun" class="card akademika-card <?= $sedangLihatDetail ? 'd-none' : ''; ?>">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4 rounded-top-3">
      <h1 class="h5 fw-bold mb-0">
        <i class="bi bi-person-plus-fill me-2"></i>Buat Akun ID Guru / NIS
      </h1>
    </div>
    <div class="card-body p-4">
      <form action="backend/pengolahan/admin/simpan_akun_pengguna.php" method="POST" class="row g-3">
        <?= $renderTokenInput(); ?>
        <input type="hidden" name="halaman_asal" value="akun_pengguna">

        <div class="col-md-4">
          <label for="peranAkun" class="form-label small fw-semibold text-tosca-dark">Peran Akun</label>
          <select id="peranAkun" name="role" class="form-select" required>
            <option value="guru">Guru (ID Guru)</option>
            <option value="wali_murid">Wali Murid (NIS)</option>
            <option value="kepala_sekolah">Kepala Sekolah</option>
          </select>
        </div>

        <div class="col-md-4">
          <label for="usernameNipNis" class="form-label small fw-semibold text-tosca-dark">ID Guru / NIS (Username)</label>
          <input type="text" id="usernameNipNis" name="username" class="form-control" placeholder="Masukkan ID Guru atau NIS" required>
        </div>

        <div class="col-md-4">
          <label for="namaLengkapAkun" class="form-label small fw-semibold text-tosca-dark">Nama Lengkap</label>
          <input type="text" id="namaLengkapAkun" name="nama_lengkap" class="form-control" placeholder="Masukkan nama lengkap" required>
        </div>

        <div class="col-md-6">
          <label for="passwordAkun" class="form-label small fw-semibold text-tosca-dark">Password</label>
          <input type="password" id="passwordAkun" name="password" class="form-control" placeholder="Masukkan password awal" required>
        </div>

        <div class="col-md-6 d-flex align-items-end">
          <button type="submit" class="btn btn-tosca fw-semibold px-4 py-2 rounded-3 w-100">
            <i class="bi bi-check-circle me-1"></i> Simpan Akun
          </button>
        </div>
      </form>
    </div>
  </section>

  <!-- Kotak Pilihan Akun Guru, Akun Wali Murid & Akun Kepala Sekolah -->
  <section id="bagianPilihanAkun" class="card akademika-card <?= $sedangLihatDetail ? 'd-none' : ''; ?>">
    <div class="card-body p-4">
      <div class="mb-3">
        <h2 class="h5 fw-bold text-tosca-dark mb-1">Data Akun Berdasarkan Peran</h2>
        <p class="text-muted small mb-0">Klik salah satu kotak di bawah untuk menampilkan data akun guru, wali murid, atau kepala sekolah.</p>
      </div>

      <div class="row g-3">
        <div class="col-12 col-md-4">
          <button
            type="button"
            class="akun-pilihan-box w-100 p-4 text-center d-flex flex-column align-items-center justify-content-center gap-1"
            data-buka-tipe="guru"
          >
            <span class="fw-bold fs-4 text-tosca-dark">
              <i class="bi bi-person-workspace me-1"></i> Akun Guru
            </span>
            <span class="text-muted small"><?= count($daftarAkunGuru); ?> Akun Terdaftar &middot; Identitas ID Guru</span>
          </button>
        </div>

        <div class="col-12 col-md-4">
          <button
            type="button"
            class="akun-pilihan-box w-100 p-4 text-center d-flex flex-column align-items-center justify-content-center gap-1"
            data-buka-tipe="wali_murid"
          >
            <span class="fw-bold fs-4 text-tosca-dark">
              <i class="bi bi-person-hearts me-1"></i> Akun Wali Murid
            </span>
            <span class="text-muted small"><?= count($daftarAkunWaliMurid); ?> Akun Terdaftar &middot; Identitas NIS</span>
          </button>
        </div>

        <div class="col-12 col-md-4">
          <button
            type="button"
            class="akun-pilihan-box w-100 p-4 text-center d-flex flex-column align-items-center justify-content-center gap-1"
            data-buka-tipe="kepala_sekolah"
          >
            <span class="fw-bold fs-4 text-tosca-dark">
              <i class="bi bi-award me-1"></i> Akun Kepala Sekolah
            </span>
            <span class="text-muted small"><?= count($daftarAkunKepalaSekolah); ?> Akun Terdaftar &middot; Identitas ID Guru</span>
          </button>
        </div>
      </div>
    </div>
  </section>

  <!-- Tampilan Data Akun Guru -->
  <section id="viewAkunGuru" class="card akademika-card <?= $lihatTipe === 'guru' ? '' : 'd-none'; ?>">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4 rounded-top-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div>
        <h2 class="h5 fw-bold mb-0">
          <i class="bi bi-person-workspace me-2"></i>Data Akun Guru
        </h2>
        <small class="text-white-50">Daftar akun login guru (ID Guru / Username)</small>
      </div>
      <div class="d-flex align-items-center gap-2">
        <span class="badge rounded-pill badge-akun-total">
          <i class="bi bi-people-fill me-1"></i><?= count($daftarAkunGuru); ?> Akun
        </span>
        <button type="button" class="btn btn-sm btn-kembali-estetik btn-kembali-kotak">
          <i class="bi bi-arrow-left me-1"></i> Kembali ke Menu Akun
        </button>
      </div>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th class="ps-4" style="width: 60px;">No</th>
              <th>ID Guru (Username)</th>
              <th>Nama Lengkap</th>
              <th>Status</th>
              <th class="pe-4 text-end" style="width: 170px;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php $renderBarisAkun($daftarAkunGuru, 'guru', 'ID Guru (Username)', 'Belum ada data akun guru.'); ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>

  <!-- Tampilan Data Akun Wali Murid -->
  <section id="viewAkunWaliMurid" class="card akademika-card <?= $lihatTipe === 'wali_murid' ? '' : 'd-none'; ?>">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4 rounded-top-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div>
        <h2 class="h5 fw-bold mb-0">
          <i class="bi bi-person-hearts me-2"></i>Data Akun Wali Murid
        </h2>
        <small class="text-white-50">Daftar akun login wali murid (NIS / Username)</small>
      </div>
      <div class="d-flex align-items-center gap-2">
        <span class="badge rounded-pill badge-akun-total">
          <i class="bi bi-people-fill me-1"></i><?= count($daftarAkunWaliMurid); ?> Akun
        </span>
        <button type="button" class="btn btn-sm btn-kembali-estetik btn-kembali-kotak">
          <i class="bi bi-arrow-left me-1"></i> Kembali ke Menu Akun
        </button>
      </div>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th class="ps-4" style="width: 60px;">No</th>
              <th>NIS (Username)</th>
              <th>Nama Lengkap Orang Tua</th>
              <th>Status</th>
              <th class="pe-4 text-end" style="width: 170px;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php $renderBarisAkun($daftarAkunWaliMurid, 'wali_murid', 'NIS (Username)', 'Belum ada data akun wali murid.'); ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>

  <!-- Tampilan Data Akun Kepala Sekolah -->
  <section id="viewAkunKepalaSekolah" class="card akademika-card <?= $lihatTipe === 'kepala_sekolah' ? '' : 'd-none'; ?>">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4 rounded-top-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div>
        <h2 class="h5 fw-bold mb-0">
          <i class="bi bi-award me-2"></i>Data Akun Kepala Sekolah
        </h2>
        <small class="text-white-50">Daftar akun login kepala sekolah (ID Guru / Username)</small>
      </div>
      <div class="d-flex align-items-center gap-2">
        <span class="badge rounded-pill badge-akun-total">
          <i class="bi bi-people-fill me-1"></i><?= count($daftarAkunKepalaSekolah); ?> Akun
        </span>
        <button type="button" class="btn btn-sm btn-kembali-estetik btn-kembali-kotak">
          <i class="bi bi-arrow-left me-1"></i> Kembali ke Menu Akun
        </button>
      </div>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th class="ps-4" style="width: 60px;">No</th>
              <th>ID Guru (Username)</th>
              <th>Nama Lengkap</th>
              <th>Status</th>
              <th class="pe-4 text-end" style="width: 170px;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php $renderBarisAkun($daftarAkunKepalaSekolah, 'kepala_sekolah', 'ID Guru (Username)', 'Belum ada data akun kepala sekolah.'); ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</div>

<!-- Modal Edit Akun -->
<div class="modal fade" id="modalEditAkun" tabindex="-1" aria-labelledby="modalEditAkunLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 rounded-4">
      <form action="backend/pengolahan/admin/edit_akun_pengguna.php" method="POST">
        <?= $renderTokenInput(); ?>
        <input type="hidden" name="id" id="editAkunId" value="">
        <input type="hidden" name="role" id="editAkunRole" value="">
        <input type="hidden" name="kembali_ke" id="editAkunKembaliKe" value="">

        <div class="modal-header bg-tosca-gradient text-white rounded-top-4">
          <h5 class="modal-title fw-bold" id="modalEditAkunLabel">
            <i class="bi bi-pencil-square me-2"></i>Edit Akun
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>

        <div class="modal-body p-4 d-flex flex-column gap-3">
          <div>
            <label for="editUsername" class="form-label small fw-semibold text-tosca-dark" id="labelEditUsername">ID Guru / NIS (Username)</label>
            <input type="text" class="form-control bg-light" id="editUsername" readonly tabindex="-1">
            <div class="form-text" style="font-size: 0.72rem;">ID Guru / NIS tidak dapat diubah.</div>
          </div>

          <div>
            <label for="editNamaLengkap" class="form-label small fw-semibold text-tosca-dark" id="labelEditNamaLengkap">Nama Lengkap</label>
            <input type="text" class="form-control" name="nama_lengkap" id="editNamaLengkap" required>
          </div>

          <div>
            <label for="editStatusAkun" class="form-label small fw-semibold text-tosca-dark">Status Akun</label>
            <select class="form-select" name="status_akun" id="editStatusAkun" required>
              <option value="aktif">Aktif</option>
              <option value="menunggu">Menunggu</option>
              <option value="ditolak">Ditolak</option>
            </select>
          </div>

          <div>
            <label for="editPasswordBaru" class="form-label small fw-semibold text-tosca-dark">Password Baru (Opsional)</label>
            <input type="password" class="form-control" name="password_baru" id="editPasswordBaru" placeholder="Kosongkan jika tidak ingin mengganti password">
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
    const bagianBuat = document.getElementById('bagianBuatAkun');
    const bagianKotak = document.getElementById('bagianPilihanAkun');
    const viewGuru = document.getElementById('viewAkunGuru');
    const viewWali = document.getElementById('viewAkunWaliMurid');
    const viewKepsek = document.getElementById('viewAkunKepalaSekolah');
    const tombolBuka = document.querySelectorAll('[data-buka-tipe]');
    const tombolKembali = document.querySelectorAll('.btn-kembali-kotak');

    const selectPeran = document.getElementById('peranAkun');
    const labelNamaLengkap = document.querySelector('label[for="namaLengkapAkun"]');
    const inputNamaLengkap = document.getElementById('namaLengkapAkun');

    const sinkronLabelNamaLengkap = () => {
      if (!selectPeran || !labelNamaLengkap || !inputNamaLengkap) return;
      if (selectPeran.value === 'wali_murid') {
        labelNamaLengkap.textContent = 'Nama Lengkap Orang Tua';
        inputNamaLengkap.placeholder = 'Masukkan nama lengkap orang tua';
      } else {
        labelNamaLengkap.textContent = 'Nama Lengkap';
        inputNamaLengkap.placeholder = 'Masukkan nama lengkap';
      }
    };

    if (selectPeran) {
      selectPeran.addEventListener('change', sinkronLabelNamaLengkap);
      sinkronLabelNamaLengkap();
    }

    const tampilkanTipe = (tipe) => {
      if (bagianBuat) bagianBuat.classList.add('d-none');
      if (bagianKotak) bagianKotak.classList.add('d-none');
      if (viewGuru) viewGuru.classList.toggle('d-none', tipe !== 'guru');
      if (viewWali) viewWali.classList.toggle('d-none', tipe !== 'wali_murid');
      if (viewKepsek) viewKepsek.classList.toggle('d-none', tipe !== 'kepala_sekolah');
    };

    const tampilkanKotak = () => {
      if (viewGuru) viewGuru.classList.add('d-none');
      if (viewWali) viewWali.classList.add('d-none');
      if (viewKepsek) viewKepsek.classList.add('d-none');
      if (bagianBuat) bagianBuat.classList.remove('d-none');
      if (bagianKotak) bagianKotak.classList.remove('d-none');
    };

    tombolBuka.forEach((btn) => {
      btn.addEventListener('click', () => {
        const tipe = btn.getAttribute('data-buka-tipe');
        if (tipe) tampilkanTipe(tipe);
      });
    });

    tombolKembali.forEach((btn) => {
      btn.addEventListener('click', tampilkanKotak);
    });

    document.querySelectorAll('.btn-edit-akun').forEach((btn) => {
      btn.addEventListener('click', () => {
        const id = btn.getAttribute('data-id') || '';
        const role = btn.getAttribute('data-role') || '';
        const labelIdentitas = btn.getAttribute('data-label-identitas') || 'ID Guru / NIS (Username)';
        const username = btn.getAttribute('data-username') || '';
        const nama = btn.getAttribute('data-nama') || '';
        const status = btn.getAttribute('data-status') || 'aktif';

        document.getElementById('editAkunId').value = id;
        document.getElementById('editAkunRole').value = role;
        document.getElementById('editAkunKembaliKe').value = role;
        document.getElementById('labelEditUsername').textContent = labelIdentitas;
        document.getElementById('labelEditNamaLengkap').textContent = role === 'wali_murid'
          ? 'Nama Lengkap Orang Tua'
          : 'Nama Lengkap';
        document.getElementById('editUsername').value = username;
        document.getElementById('editNamaLengkap').value = nama;
        document.getElementById('editStatusAkun').value = status;
        document.getElementById('editPasswordBaru').value = '';
      });
    });
  });
</script>