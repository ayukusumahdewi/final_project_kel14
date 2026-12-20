<?php

declare(strict_types=1);

$escape = static function (?string $teks): string {
    return function_exists('escapeHtml')
        ? escapeHtml($teks)
        : htmlspecialchars((string) $teks, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$daftarWaliMurid = [];

if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $stmtWm = $pdo->query('SELECT * FROM `wali_murid` ORDER BY `id` DESC');
        if ($stmtWm) {
            foreach ($stmtWm->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $daftarWaliMurid[] = [
                    'id'           => (int) ($row['id'] ?? 0),
                    'user_id'      => (int) ($row['user_id'] ?? 0),
                    'nama_wali'    => (string) ($row['nama_wali'] ?? ($row['nama_lengkap'] ?? ($row['nama'] ?? '-'))),
                    'username'     => (string) ($row['username'] ?? ($row['no_hp'] ?? '-')),
                    'status_aktif' => ((int) ($row['status_aktif'] ?? 1)) === 1 ? 'Aktif' : 'Nonaktif',
                ];
            }
        }
    } catch (Throwable $e) {
        $daftarWaliMurid = [];
    }

    try {
        $stmtUsersWm = $pdo->query(
            "SELECT DISTINCT u.`id`, u.`username`, u.`nama_lengkap`
             FROM `users` u
             INNER JOIN `user_roles` ur ON ur.`user_id` = u.`id`
             INNER JOIN `roles` r ON r.`id` = ur.`role_id`
             WHERE LOWER(TRIM(r.`nama_role`)) IN ('wali_murid', 'wali murid', 'wali')
             ORDER BY u.`id` DESC"
        );
        if ($stmtUsersWm) {
            $userIdsSudahAda = array_filter(array_map(
                static fn(array $item): int => (int) ($item['user_id'] ?? 0),
                $daftarWaliMurid
            ));
            foreach ($stmtUsersWm->fetchAll(PDO::FETCH_ASSOC) as $uRow) {
                $uid = (int) ($uRow['id'] ?? 0);
                if ($uid > 0 && !in_array($uid, $userIdsSudahAda, true)) {
                    $daftarWaliMurid[] = [
                        'id'           => 0,
                        'user_id'      => $uid,
                        'nama_wali'    => (string) ($uRow['nama_lengkap'] ?? ($uRow['username'] ?? '-')),
                        'username'     => (string) ($uRow['username'] ?? '-'),
                        'status_aktif' => 'Aktif',
                    ];
                }
            }
        }
    } catch (Throwable $e) {
        // Abaikan jika struktur kolom berbeda
    }
}
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <section class="card akademika-card border-0 shadow-sm rounded-4">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4 rounded-top-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div>
        <h1 class="h5 fw-bold mb-0">
          <i class="bi bi-person-hearts me-2"></i>Data Wali Murid
        </h1>
        <small class="text-white-50">Daftar akun dan profil wali murid yang terdaftar</small>
      </div>
      <span class="badge rounded-pill bg-light text-tosca-dark px-3 py-2">
        Total: <?= count($daftarWaliMurid); ?> Wali Murid
      </span>
    </div>

    <div class="card-body p-4">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light">
            <tr>
              <th>#</th>
              <th>Username / ID</th>
              <th>Nama Wali Murid</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($daftarWaliMurid === []): ?>
              <tr>
                <td colspan="4" class="text-center text-muted py-4">Belum ada data wali murid.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($daftarWaliMurid as $idx => $wali): ?>
                <tr>
                  <td><?= $idx + 1; ?></td>
                  <td class="fw-semibold"><?= $escape($wali['username']); ?></td>
                  <td class="fw-medium"><?= $escape($wali['nama_wali']); ?></td>
                  <td>
                    <span class="badge rounded-pill text-bg-success"><?= $escape($wali['status_aktif']); ?></span>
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