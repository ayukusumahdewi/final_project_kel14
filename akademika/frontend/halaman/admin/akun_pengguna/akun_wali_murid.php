<?php

declare(strict_types=1);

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

$daftarAkunWaliMurid = [];
$pesanInfoQuery      = '';

if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $nisByUserId   = [];
        $siswaInfoById = [];

        if ($adaTabel($pdo, 'siswa')) {
            $kolomSiswa = $ambilKolom($pdo, 'siswa');
            $kolPkS     = $pilihKolom($kolomSiswa, ['id', 'id_siswa']);
            $kolNamaS   = $pilihKolom($kolomSiswa, ['nama_siswa', 'nama_lengkap', 'nama']);
            $kolNisS    = $pilihKolom($kolomSiswa, ['nis', 'nisn']);
            if ($kolPkS !== null) {
                $selS   = ["`{$kolPkS}` AS `id`"];
                $selS[] = $kolNisS !== null ? "`{$kolNisS}` AS `nis`" : "'' AS `nis`";
                $selS[] = $kolNamaS !== null ? "`{$kolNamaS}` AS `nama_siswa`" : "'' AS `nama_siswa`";
                $stmtS  = $pdo->query('SELECT ' . implode(', ', $selS) . ' FROM `siswa`');
                if ($stmtS) {
                    foreach ($stmtS->fetchAll(PDO::FETCH_ASSOC) as $sRow) {
                        $sidStr = trim((string) ($sRow['id'] ?? ''));
                        if ($sidStr !== '') {
                            $siswaInfoById[$sidStr] = [
                                'nis'  => trim((string) ($sRow['nis'] ?? '')),
                                'nama' => trim((string) ($sRow['nama_siswa'] ?? '')),
                            ];
                        }
                    }
                }
            }
        }

        $widToUid = [];
        if ($adaTabel($pdo, 'wali_murid')) {
            $kolomWali = $ambilKolom($pdo, 'wali_murid');
            $kolPkW    = $pilihKolom($kolomWali, ['id', 'id_wali_murid', 'id_wali']);
            $kolUserW  = $pilihKolom($kolomWali, ['user_id', 'id_user']);
            $kolSiswaW = $pilihKolom($kolomWali, ['siswa_id', 'id_siswa', 'anak_id']);
            if ($kolPkW !== null && $kolUserW !== null) {
                $stmtWm = $pdo->query("SELECT `{$kolPkW}` AS `wid`, `{$kolUserW}` AS `uid`" . ($kolSiswaW !== null ? ", `{$kolSiswaW}` AS `sid`" : '') . ' FROM `wali_murid`');
                if ($stmtWm) {
                    foreach ($stmtWm->fetchAll(PDO::FETCH_ASSOC) as $mRow) {
                        $widStr = trim((string) ($mRow['wid'] ?? ''));
                        $uidInt = (int) ($mRow['uid'] ?? 0);
                        $sidStr = trim((string) ($mRow['sid'] ?? ''));
                        if ($widStr !== '') {
                            $widToUid[$widStr] = $uidInt;
                        }
                        if ($uidInt > 0 && $sidStr !== '' && isset($siswaInfoById[$sidStr]) && $siswaInfoById[$sidStr]['nis'] !== '') {
                            $nisByUserId[$uidInt][] = $siswaInfoById[$sidStr]['nis'];
                        }
                    }
                }
            }
        }

        if ($adaTabel($pdo, 'wali_murid_siswa') && $siswaInfoById !== []) {
            $kolomWms  = $ambilKolom($pdo, 'wali_murid_siswa');
            $kolWaliR  = $pilihKolom($kolomWms, ['wali_murid_id', 'id_wali_murid', 'id_wali']);
            $kolSiswaR = $pilihKolom($kolomWms, ['siswa_id', 'id_siswa']);
            if ($kolWaliR !== null && $kolSiswaR !== null) {
                $stmtRel = $pdo->query("SELECT `{$kolWaliR}` AS `wid`, `{$kolSiswaR}` AS `sid` FROM `wali_murid_siswa`");
                if ($stmtRel) {
                    foreach ($stmtRel->fetchAll(PDO::FETCH_ASSOC) as $rRow) {
                        $widStr = trim((string) ($rRow['wid'] ?? ''));
                        $sidStr = trim((string) ($rRow['sid'] ?? ''));
                        $uidInt = $widToUid[$widStr] ?? 0;
                        if ($uidInt > 0 && isset($siswaInfoById[$sidStr]) && $siswaInfoById[$sidStr]['nis'] !== '') {
                            $nisByUserId[$uidInt][] = $siswaInfoById[$sidStr]['nis'];
                        }
                    }
                }
            }
        }

        $kolUsers   = $adaTabel($pdo, 'users') ? $ambilKolom($pdo, 'users') : [];
        $kolPkUser  = $pilihKolom($kolUsers, ['id', 'id_user']);
        $kolNamaU   = $pilihKolom($kolUsers, ['nama_lengkap', 'nama']);
        $kolRoleU   = $pilihKolom($kolUsers, ['role', 'role_aktif', 'daftar_role', 'level', 'hak_akses']);
        $kolStatU   = $pilihKolom($kolUsers, ['status_akun', 'status']);
        $hasStatAkt = in_array('status_aktif', $kolUsers, true);

        if ($kolPkUser !== null && in_array('username', $kolUsers, true)) {
            $sqlU = 'SELECT '
                . "u.`{$kolPkUser}` AS `id`, "
                . 'u.`username`, '
                . ($kolNamaU !== null ? "u.`{$kolNamaU}` AS `nama_lengkap`, " : "'' AS `nama_lengkap`, ")
                . ($kolRoleU !== null ? "u.`{$kolRoleU}` AS `role_raw`, " : "'' AS `role_raw`, ")
                . ($kolStatU !== null ? "u.`{$kolStatU}` AS `status_akun`, " : "'' AS `status_akun`, ")
                . ($hasStatAkt ? 'u.`status_aktif`' : '1 AS `status_aktif`')
                . ' FROM `users` u';

            $hasRoleRel = $adaTabel($pdo, 'user_roles') && $adaTabel($pdo, 'roles');
            $whereParts = [];

            if ($kolRoleU !== null) {
                $whereParts[] = "LOWER(REPLACE(TRIM(CAST(u.`{$kolRoleU}` AS CHAR)), ' ', '_')) IN ('wali_murid', 'walimurid', 'wali', 'orang_tua')";
            }
            if ($hasRoleRel) {
                $whereParts[] = "EXISTS (
                    SELECT 1 FROM `user_roles` ur
                    INNER JOIN `roles` r ON r.`id` = ur.`role_id`
                    WHERE ur.`user_id` = u.`{$kolPkUser}`
                      AND LOWER(REPLACE(TRIM(r.`nama_role`), ' ', '_')) IN ('wali_murid', 'walimurid', 'wali', 'orang_tua')
                )";
            }

            if ($whereParts !== []) {
                $sqlU .= ' WHERE ' . implode(' OR ', $whereParts);
            }
            $sqlU .= " ORDER BY u.`{$kolPkUser}` DESC";

            $stmt      = $pdo->query($sqlU);
            $rowsUsers = $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];

            foreach ($rowsUsers as $row) {
                $uid       = (int) ($row['id'] ?? 0);
                $statusRaw = strtolower(trim((string) ($row['status_akun'] ?? '')));
                if ($statusRaw === '') {
                    $statusRaw = ((int) ($row['status_aktif'] ?? 1)) === 1 ? 'aktif' : 'nonaktif';
                }

                $isAktif = in_array($statusRaw, ['aktif', 'active', '1'], true);
                $nisArr  = $uid > 0 ? array_values(array_unique($nisByUserId[$uid] ?? [])) : [];

                $daftarAkunWaliMurid[] = [
                    'id'           => $uid,
                    'username'     => (string) ($row['username'] ?? '-'),
                    'nama_lengkap' => (string) ($row['nama_lengkap'] ?? ($row['username'] ?? '-')),
                    'nis_anak'     => implode(', ', $nisArr),
                    'status'       => $isAktif ? 'Aktif' : 'Nonaktif',
                    'is_aktif'     => $isAktif,
                ];
            }
        }
    } catch (Throwable $e) {
        $daftarAkunWaliMurid = [];
        $pesanInfoQuery      = 'Kendala memuat akun wali murid: ' . $e->getMessage();
    }
} else {
    $pesanInfoQuery = 'Koneksi database ($pdo) tidak tersedia.';
}
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <section class="card akademika-card border-0 shadow-sm rounded-4">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4 rounded-top-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div>
        <h1 class="h5 fw-bold mb-0">
          <i class="bi bi-person-hearts me-2"></i>Data Akun Wali Murid
        </h1>
        <small class="text-white-50">Daftar akun login wali murid (NIS / Username)</small>
      </div>
      <div class="d-flex align-items-center gap-2">
        <span class="badge rounded-pill bg-light text-tosca-dark px-3 py-2">
          <?= count($daftarAkunWaliMurid); ?> Akun
        </span>
        <a href="index.php?halaman=akun_pengguna" class="btn btn-light btn-sm fw-semibold rounded-3">
          &larr; Kembali ke buat akun
        </a>
      </div>
    </div>

    <div class="card-body p-4">
      <?php if ($pesanInfoQuery !== ''): ?>
        <div class="alert alert-danger small rounded-3">
          <?= $escape($pesanInfoQuery); ?>
        </div>
      <?php endif; ?>

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light">
            <tr>
              <th style="width: 70px;">No</th>
              <th>NIS (Username)</th>
              <th>Nama Lengkap</th>
              <th>NIS Anak</th>
              <th>Status</th>
              <th class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($daftarAkunWaliMurid === []): ?>
              <tr>
                <td colspan="6" class="text-center text-muted py-4">Belum ada data akun wali murid.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($daftarAkunWaliMurid as $idx => $akun): ?>
                <?php $badgeClass = $akun['is_aktif'] ? 'text-bg-success' : 'text-bg-secondary'; ?>
                <tr>
                  <td><?= $idx + 1; ?></td>
                  <td class="fw-semibold"><?= $escape($akun['username']); ?></td>
                  <td class="fw-medium"><?= $escape($akun['nama_lengkap']); ?></td>
                  <td><?= $escape((string) ($akun['nis_anak'] !== '' ? $akun['nis_anak'] : '-')); ?></td>
                  <td>
                    <span class="badge rounded-pill <?= $badgeClass; ?>"><?= $escape($akun['status']); ?></span>
                  </td>
                  <td class="text-end text-muted">-</td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</div>