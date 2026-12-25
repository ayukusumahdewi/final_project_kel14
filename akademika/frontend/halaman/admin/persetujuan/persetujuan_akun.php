<?php

declare(strict_types=1);

if (!isset($pdo) || !($pdo instanceof PDO)) {
    echo '<div class="alert alert-danger rounded-3 ak-reveal ak-visible">Koneksi database tidak tersedia.</div>';
    return;
}

if (function_exists('buatTokenKeamanan')) {
    buatTokenKeamanan();
}

$escape = static function (string $teks): string {
    return function_exists('escapeHtml') ? escapeHtml($teks) : htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
};

$ambilKolomTabel = static function (PDO $dbConn, string $tabel): array {
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
        return [];
    }
    try {
        $kolom = [];
        $stmt = $dbConn->query("SHOW COLUMNS FROM `{$tabel}`");
        if ($stmt) {
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                if (!empty($row['Field'])) {
                    $kolom[] = (string) $row['Field'];
                }
            }
        }
        return $kolom;
    } catch (Throwable) {
        return [];
    }
};

$adaTabel = static function (PDO $dbConn, string $tabel): bool {
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
        return false;
    }
    try {
        $stmt = $dbConn->query("SHOW TABLES LIKE " . $dbConn->quote($tabel));
        return (bool) ($stmt && $stmt->fetchColumn());
    } catch (Throwable) {
        return false;
    }
};

$pilihKolom = static function (array $kolom, array $kandidat): ?string {
    foreach ($kandidat as $k) {
        if (in_array($k, $kolom, true)) {
            return $k;
        }
    }
    return null;
};

$pesanAksi = null;
$tipeAksi  = 'info';
$errorDb   = null;

$tabelReset = $adaTabel($pdo, 'permintaan_reset_password')
    ? 'permintaan_reset_password'
    : ($adaTabel($pdo, 'reset_password') ? 'reset_password' : null);

$kolomReset = $tabelReset !== null ? $ambilKolomTabel($pdo, $tabelReset) : [];
$colStatus  = $pilihKolom($kolomReset, ['status_verifikasi', 'status']) ?? 'status_verifikasi';
$colUserId  = $pilihKolom($kolomReset, ['user_id', 'id_user']);
$colUnameR  = $pilihKolom($kolomReset, ['username', 'user_login', 'identifier']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_reset'])) {
    $tokenValid = true;
    if (function_exists('validasiTokenKeamanan')) {
        $tokenPost = isset($_POST['token_keamanan_form']) && is_string($_POST['token_keamanan_form'])
            ? $_POST['token_keamanan_form']
            : null;
        $tokenValid = validasiTokenKeamanan($tokenPost);
    }

    if (!$tokenValid) {
        $pesanAksi = 'Token keamanan tidak valid.';
        $tipeAksi  = 'danger';
    } elseif ($tabelReset === null) {
        $pesanAksi = 'Tabel permintaan reset password belum tersedia.';
        $tipeAksi  = 'warning';
    } else {
        $reqId = (int) ($_POST['req_id'] ?? 0);
        $aksi  = (string) ($_POST['aksi_reset'] ?? '');

        if ($reqId > 0 && in_array($aksi, ['setujui', 'tolak'], true)) {
            try {
                $statusBaru = $aksi === 'setujui' ? 'disetujui' : 'ditolak';
                $stmt = $pdo->prepare("UPDATE `{$tabelReset}` SET `{$colStatus}` = :status WHERE `id` = :id");
                $stmt->execute([
                    'status' => $statusBaru,
                    'id'     => $reqId,
                ]);

                $pesanAksi = $aksi === 'setujui'
                    ? 'Verifikasi lupa password disetujui. Pengguna kini dapat mengisi password baru.'
                    : 'Pengajuan lupa password telah ditolak.';
                $tipeAksi = $aksi === 'setujui' ? 'success' : 'warning';
            } catch (Throwable $e) {
                $pesanAksi = 'Gagal memperbarui status permintaan: ' . $e->getMessage();
                $tipeAksi  = 'danger';
            }
        }
    }
}

$daftarPermintaan = [];

if ($tabelReset === null) {
    $errorDb = 'Tabel permintaan reset password tidak ditemukan di database.';
} else {
    try {
        $kolomUsers = $ambilKolomTabel($pdo, 'users');
        $colNamaU   = $pilihKolom($kolomUsers, ['nama_lengkap', 'nama', 'username']) ?? 'username';
        $colUnameU  = $pilihKolom($kolomUsers, ['username', 'nip', 'nis']) ?? 'username';

        $selectUname = $colUnameR !== null
            ? "COALESCE(r.`{$colUnameR}`, u.`{$colUnameU}`)"
            : "u.`{$colUnameU}`";

        $sqlRoleSelect = 'NULL AS role';
        $sqlRoleJoin   = '';

        if ($adaTabel($pdo, 'user_roles')) {
            $kolomUr     = $ambilKolomTabel($pdo, 'user_roles');
            $sqlRoleJoin = 'LEFT JOIN `user_roles` ur ON ur.`user_id` = u.`id`';
            $colRoleUr   = $pilihKolom($kolomUr, ['role', 'nama_role', 'peran', 'role_name']);
            if ($colRoleUr !== null) {
                $sqlRoleSelect = "ur.`{$colRoleUr}` AS role";
            } elseif (in_array('role_id', $kolomUr, true) && $adaTabel($pdo, 'roles')) {
                $kolomRoles  = $ambilKolomTabel($pdo, 'roles');
                $sqlRoleJoin .= ' LEFT JOIN `roles` rl ON rl.`id` = ur.`role_id`';
                $colRoleRl   = $pilihKolom($kolomRoles, ['nama_role', 'role', 'nama', 'peran']);
                if ($colRoleRl !== null) {
                    $sqlRoleSelect = "rl.`{$colRoleRl}` AS role";
                }
            }
        } elseif (in_array('role', $kolomUsers, true)) {
            $sqlRoleSelect = 'u.`role` AS role';
        } elseif (in_array('peran', $kolomUsers, true)) {
            $sqlRoleSelect = 'u.`peran` AS role';
        }

        if ($colUserId !== null && $adaTabel($pdo, 'users')) {
            $sql = "
                SELECT r.`id`, r.`{$colUserId}` AS user_id, {$selectUname} AS username,
                       r.`{$colStatus}` AS status_verifikasi,
                       u.`{$colNamaU}` AS nama_lengkap, {$sqlRoleSelect}
                FROM `{$tabelReset}` r
                INNER JOIN `users` u ON u.`id` = r.`{$colUserId}`
                {$sqlRoleJoin}
                WHERE LOWER(TRIM(r.`{$colStatus}`)) = 'menunggu'
                ORDER BY r.`id` DESC
            ";
        } else {
            $unameExpr = $colUnameR !== null ? "r.`{$colUnameR}`" : "'-'";
            $sql = "
                SELECT r.`id`, 0 AS user_id, {$unameExpr} AS username,
                       r.`{$colStatus}` AS status_verifikasi,
                       {$unameExpr} AS nama_lengkap, NULL AS role
                FROM `{$tabelReset}` r
                WHERE LOWER(TRIM(r.`{$colStatus}`)) = 'menunggu'
                ORDER BY r.`id` DESC
            ";
        }

        $stmt = $pdo->query($sql);
        if ($stmt) {
            $daftarPermintaan = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
    } catch (Throwable $e) {
        $errorDb = 'Gagal memuat antrean lupa password: ' . $e->getMessage();
    }
}
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 ak-reveal ak-visible">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Persetujuan Lupa Password</h1>
    <p class="text-muted small mb-0">Verifikasi pengajuan lupa password dari Guru atau Wali Murid</p>
  </div>
  <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm px-3 py-2 fw-semibold">
    <i class="bi bi-arrow-left me-1"></i>Kembali ke Beranda
  </a>
</div>

<?php if ($pesanAksi !== null): ?>
  <div class="alert alert-<?= $escape($tipeAksi); ?> alert-dismissible fade show rounded-3 shadow-sm mb-4 ak-reveal ak-visible" role="alert">
    <i class="bi bi-check-circle-fill me-2"></i>
    <?= $escape($pesanAksi); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
  </div>
<?php endif; ?>

<?php if ($errorDb !== null): ?>
  <div class="alert alert-warning rounded-3 mb-4 ak-reveal ak-visible" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    <?= $escape($errorDb); ?>
  </div>
<?php endif; ?>

<div class="card akademika-card ak-reveal ak-visible">
  <div class="card-body p-4">
    <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
      <div>
        <h2 class="h5 fw-bold text-tosca-dark mb-0">Antrean Verifikasi Lupa Password</h2>
        <small class="text-muted">Setujui agar pengguna bisa memasukkan password baru dan konfirmasi password</small>
      </div>
      <span class="badge rounded-pill text-bg-warning text-dark"><?= count($daftarPermintaan); ?> Menunggu</span>
    </div>

    <?php if ($daftarPermintaan === []): ?>
      <div class="text-center py-4 text-muted">
        <i class="bi bi-inbox fs-2 d-block mb-2"></i>
        Belum ada permintaan lupa password yang menunggu verifikasi.
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>#</th>
              <th>Nama Lengkap</th>
              <th>Username</th>
              <th>Peran</th>
              <th>Status</th>
              <th class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($daftarPermintaan as $idx => $item): ?>
              <?php
              $roleRaw   = strtolower(trim((string) ($item['role'] ?? '')));
              $roleLabel = match ($roleRaw) {
                  'wali_murid' => 'Wali Murid',
                  'guru'       => 'Guru',
                  ''           => '-',
                  default      => ucfirst(str_replace('_', ' ', $roleRaw)),
              };
              ?>
              <tr>
                <td><?= $idx + 1; ?></td>
                <td class="fw-semibold"><?= $escape((string) ($item['nama_lengkap'] ?? '-')); ?></td>
                <td><code><?= $escape((string) ($item['username'] ?? '-')); ?></code></td>
                <td><?= $escape($roleLabel); ?></td>
                <td>
                  <span class="badge rounded-pill text-bg-warning text-dark">
                    <?= $escape((string) ($item['status_verifikasi'] ?? 'menunggu')); ?>
                  </span>
                </td>
                <td class="text-end">
                  <form method="POST" action="index.php?halaman=persetujuan_akun" class="d-inline-flex gap-1">
                    <?php if (function_exists('inputTokenKeamanan')): ?>
                      <?= inputTokenKeamanan(); ?>
                    <?php endif; ?>
                    <input type="hidden" name="req_id" value="<?= (int) ($item['id'] ?? 0); ?>">
                    <button type="submit" name="aksi_reset" value="setujui" class="btn btn-sm btn-tosca fw-semibold">
                      <i class="bi bi-check-lg me-1"></i>Setujui
                    </button>
                    <button type="submit" name="aksi_reset" value="tolak" class="btn btn-sm btn-outline-danger fw-semibold">
                      <i class="bi bi-x-lg me-1"></i>Tolak
                    </button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>