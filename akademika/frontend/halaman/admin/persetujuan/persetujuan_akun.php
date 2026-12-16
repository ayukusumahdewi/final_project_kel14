<?php

declare(strict_types=1);

$rootPath = dirname(__DIR__, 4);

require_once $rootPath . '/backend/pengolahan/bantuan/token_keamanan.php';
require_once $rootPath . '/backend/pengolahan/bantuan/functions.php';
require_once $rootPath . '/backend/pengolahan/konfigurasi/Database.php';

if (function_exists('mulaiSessionAman')) {
    mulaiSessionAman();
} elseif (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($pdo) && class_exists('Database')) {
    $pdo = (new Database())->getKoneksi();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_acc'], $_POST['user_id'])) {
    $tokenPost = isset($_POST['token_keamanan_form']) && is_string($_POST['token_keamanan_form'])
        ? $_POST['token_keamanan_form']
        : null;

    if (!function_exists('validasiTokenKeamanan') || validasiTokenKeamanan($tokenPost)) {
        $targetId   = (int) $_POST['user_id'];
        $aksi       = (string) $_POST['aksi_acc'];
        $statusBaru = $aksi === 'setujui' ? 'aktif' : ($aksi === 'tolak' ? 'ditolak' : null);

        if ($targetId > 0 && $statusBaru !== null && isset($pdo)) {
            $stmtUpdate = $pdo->prepare('UPDATE users SET status_akun = :status_akun WHERE id = :id');
            $stmtUpdate->execute([
                'status_akun' => $statusBaru,
                'id'          => $targetId,
            ]);

            if (function_exists('setFlashPesan')) {
                setFlashPesan(
                    'success',
                    $statusBaru === 'aktif'
                        ? 'Akun berhasil di-ACC dan kini aktif untuk login.'
                        : 'Pengajuan akun telah ditolak.'
                );
            }

            $redirectHalaman = isset($_POST['redirect_halaman']) && is_string($_POST['redirect_halaman']) && $_POST['redirect_halaman'] !== ''
                ? $_POST['redirect_halaman']
                : 'persetujuan_akun';

            header('Location: ../../../index.php?halaman=' . urlencode($redirectHalaman));
            exit;
        }
    } elseif (function_exists('setFlashPesan')) {
        setFlashPesan('danger', 'Token keamanan tidak valid. Silakan muat ulang halaman.');
    }
}

$pendaftarMenunggu = [];
if (isset($pdo)) {
    $stmtMenunggu = $pdo->query(
        "SELECT id, nama_lengkap, username, status_akun
         FROM users
         WHERE status_akun = 'menunggu'
         ORDER BY id DESC"
    );
    if ($stmtMenunggu) {
        $pendaftarMenunggu = $stmtMenunggu->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

<div class="card akademika-card ak-reveal">
  <div class="card-body p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div>
        <h2 class="h5 fw-bold text-tosca-dark mb-1">Persetujuan Akun Baru (ACC)</h2>
        <p class="text-muted small mb-0">Kelola pendaftaran akun baru yang menunggu persetujuan admin</p>
      </div>
      <span class="badge rounded-pill text-bg-light border text-tosca-primary px-3 py-2">
        <?= count($pendaftarMenunggu); ?> Menunggu ACC
      </span>
    </div>

    <?php if (function_exists('ambilFlashPesan')): ?>
      <?php $flashAdmin = ambilFlashPesan(); ?>
      <?php if ($flashAdmin !== null): ?>
        <div class="alert alert-<?= escapeHtml((string) $flashAdmin['tipe']); ?> alert-dismissible fade show rounded-3" role="alert">
          <?= escapeHtml((string) $flashAdmin['pesan']); ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      <?php endif; ?>
    <?php endif; ?>

    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th style="width: 60px;">#</th>
            <th>Nama Lengkap</th>
            <th>Username</th>
            <th>Status</th>
            <th class="text-end" style="width: 190px;">Aksi ACC</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($pendaftarMenunggu)): ?>
            <tr>
              <td colspan="5" class="text-center text-muted py-4">
                Tidak ada pendaftaran akun yang menunggu ACC.
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($pendaftarMenunggu as $idx => $akun): ?>
              <tr>
                <td><?= $idx + 1; ?></td>
                <td class="fw-semibold"><?= escapeHtml((string) $akun['nama_lengkap']); ?></td>
                <td><code><?= escapeHtml((string) $akun['username']); ?></code></td>
                <td>
                  <span class="badge rounded-pill text-bg-warning text-dark">
                    <?= escapeHtml((string) $akun['status_akun']); ?>
                  </span>
                </td>
                <td class="text-end">
                  <form method="POST" action="" class="d-inline-flex gap-1">
                    <?php if (function_exists('inputTokenKeamanan')): ?>
                      <?= inputTokenKeamanan(); ?>
                    <?php endif; ?>
                    <input type="hidden" name="user_id" value="<?= (int) $akun['id']; ?>">
                    <button type="submit" name="aksi_acc" value="setujui" class="btn btn-sm btn-tosca">
                      <i class="bi bi-check-lg me-1"></i>ACC
                    </button>
                    <button type="submit" name="aksi_acc" value="tolak" class="btn btn-sm btn-outline-danger">
                      <i class="bi bi-x-lg me-1"></i>Tolak
                    </button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>