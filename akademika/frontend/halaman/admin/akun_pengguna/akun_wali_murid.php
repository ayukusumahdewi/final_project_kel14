<?php

declare(strict_types=1);

$escape = static function (?string $teks): string {
    return function_exists('escapeHtml')
        ? escapeHtml($teks)
        : htmlspecialchars((string) $teks, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$daftarAkunWaliMurid = [];
$pesanInfoQuery      = '';

if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $sql = "SELECT DISTINCT
                    u.`id`,
                    u.`username`,
                    u.`nama_lengkap`,
                    u.`status_akun`,
                    u.`status_aktif`
                FROM `users` u
                INNER JOIN `user_roles` ur ON ur.`user_id` = u.`id`
                INNER JOIN `roles` r ON r.`id` = ur.`role_id`
                WHERE LOWER(TRIM(r.`nama_role`)) IN ('wali_murid', 'wali murid', 'wali')
                ORDER BY u.`id` DESC";

        $stmt = $pdo->query($sql);
        if ($stmt) {
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $statusRaw = strtolower(trim((string) ($row['status_akun'] ?? '')));
                if ($statusRaw === '') {
                    $statusRaw = ((int) ($row['status_aktif'] ?? 1)) === 1 ? 'aktif' : 'nonaktif';
                }

                $isAktif = in_array($statusRaw, ['aktif', 'active', '1'], true);

                $daftarAkunWaliMurid[] = [
                    'id'           => (int) ($row['id'] ?? 0),
                    'username'     => (string) ($row['username'] ?? '-'),
                    'nama_lengkap' => (string) ($row['nama_lengkap'] ?? ($row['username'] ?? '-')),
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
              <th>Status</th>
              <th class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($daftarAkunWaliMurid === []): ?>
              <tr>
                <td colspan="5" class="text-center text-muted py-4">Belum ada data akun wali murid.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($daftarAkunWaliMurid as $idx => $akun): ?>
                <?php $badgeClass = $akun['is_aktif'] ? 'text-bg-success' : 'text-bg-secondary'; ?>
                <tr>
                  <td><?= $idx + 1; ?></td>
                  <td class="fw-semibold"><?= $escape($akun['username']); ?></td>
                  <td class="fw-medium"><?= $escape($akun['nama_lengkap']); ?></td>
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