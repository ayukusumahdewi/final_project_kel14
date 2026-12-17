<?php

declare(strict_types=1);

if (!isset($pdo) || !($pdo instanceof PDO)) {
    echo '<div class="alert alert-danger rounded-3">Koneksi database tidak tersedia.</div>';
    return;
}

if (function_exists('buatTokenKeamanan')) {
    buatTokenKeamanan();
}

$escape = static function (string $teks): string {
    return function_exists('escapeHtml') ? escapeHtml($teks) : htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
};

$pesanAksi = null;
$tipeAksi  = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_acc'])) {
    $tokenValid = true;
    if (function_exists('validasiTokenKeamanan')) {
        $tokenPost  = isset($_POST['token_keamanan_form']) && is_string($_POST['token_keamanan_form'])
            ? $_POST['token_keamanan_form']
            : null;
        $tokenValid = validasiTokenKeamanan($tokenPost);
    }

    if (!$tokenValid) {
        $pesanAksi = 'Token keamanan tidak valid. Silakan coba lagi.';
        $tipeAksi  = 'danger';
    } else {
        $targetUserId = (int) ($_POST['user_id'] ?? 0);
        $aksi         = (string) ($_POST['aksi_acc'] ?? '');

        if ($targetUserId <= 0 || !in_array($aksi, ['setujui', 'tolak'], true)) {
            $pesanAksi = 'Permintaan persetujuan tidak valid.';
            $tipeAksi  = 'danger';
        } else {
            $statusBaru = $aksi === 'setujui' ? 'aktif' : 'ditolak';
            $stmtUpdate = $pdo->prepare('UPDATE users SET status_akun = :status_akun WHERE id = :id');
            $stmtUpdate->execute([
                'status_akun' => $statusBaru,
                'id'          => $targetUserId,
            ]);

            if ($aksi === 'setujui') {
                $pesanAksi = 'Akun berhasil di-ACC (status: aktif).';
                $tipeAksi  = 'success';
            } else {
                $pesanAksi = 'Pengajuan akun telah ditolak (status: ditolak).';
                $tipeAksi  = 'warning';
            }
        }
    }
}

$totalMenunggu = 0;
$totalAktif    = 0;
$totalDitolak  = 0;

$stmtStat = $pdo->query("
    SELECT
        SUM(CASE WHEN status_akun = 'menunggu' THEN 1 ELSE 0 END) AS jml_menunggu,
        SUM(CASE WHEN status_akun = 'aktif' THEN 1 ELSE 0 END) AS jml_aktif,
        SUM(CASE WHEN status_akun = 'ditolak' THEN 1 ELSE 0 END) AS jml_ditolak
    FROM users
");
if ($stmtStat) {
    $rowStat       = $stmtStat->fetch(PDO::FETCH_ASSOC) ?: [];
    $totalMenunggu = (int) ($rowStat['jml_menunggu'] ?? 0);
    $totalAktif    = (int) ($rowStat['jml_aktif'] ?? 0);
    $totalDitolak  = (int) ($rowStat['jml_ditolak'] ?? 0);
}

$pendaftarMenunggu = [];
$hasUserRoles      = false;
$cekRoleTable      = $pdo->query("SHOW TABLES LIKE 'user_roles'");
if ($cekRoleTable && $cekRoleTable->fetchColumn()) {
    $hasUserRoles = true;
}

if ($hasUserRoles) {
    $stmtList = $pdo->query("
        SELECT u.id, u.nama_lengkap, u.username, u.status_akun, ur.role
        FROM users u
        LEFT JOIN user_roles ur ON ur.user_id = u.id
        WHERE u.status_akun = 'menunggu'
        ORDER BY u.id DESC
    ");
} else {
    $stmtList = $pdo->query("
        SELECT id, nama_lengkap, username, status_akun, NULL AS role
        FROM users
        WHERE status_akun = 'menunggu'
        ORDER BY id DESC
    ");
}

if ($stmtList) {
    $pendaftarMenunggu = $stmtList->fetchAll(PDO::FETCH_ASSOC) ?: [];
}
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 ak-reveal">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Dashboard Persetujuan Akun (ACC)</h1>
    <p class="text-muted small mb-0">Kelola pengajuan akun baru yang berstatus menunggu persetujuan admin</p>
  </div>
  <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm px-3 py-2 fw-semibold">
    <i class="bi bi-arrow-left me-1"></i>Kembali ke Beranda
  </a>
</div>

<?php if ($pesanAksi !== null): ?>
  <div class="alert alert-<?= $escape($tipeAksi); ?> alert-dismissible fade show rounded-3 shadow-sm mb-4 ak-reveal" role="alert">
    <i class="bi bi-check-circle-fill me-2"></i>
    <?= $escape($pesanAksi); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
  </div>
<?php endif; ?>

<div class="row g-3 mb-4 ak-reveal">
  <div class="col-12 col-md-4">
    <div class="card akademika-card h-100">
      <div class="card-body p-3 d-flex align-items-center justify-content-between">
        <div>
          <div class="small text-muted">Menunggu ACC</div>
          <div class="h3 fw-bold text-warning mb-0"><?= $totalMenunggu; ?></div>
        </div>
        <div class="rounded-3 bg-warning bg-opacity-10 text-warning p-3">
          <i class="bi bi-hourglass-split fs-4"></i>
        </div>
      </div>
    </div>
  </div>

  <div class="col-12 col-md-4">
    <div class="card akademika-card h-100">
      <div class="card-body p-3 d-flex align-items-center justify-content-between">
        <div>
          <div class="small text-muted">Akun Aktif</div>
          <div class="h3 fw-bold text-success mb-0"><?= $totalAktif; ?></div>
        </div>
        <div class="rounded-3 bg-success bg-opacity-10 text-success p-3">
          <i class="bi bi-person-check-fill fs-4"></i>
        </div>
      </div>
    </div>
  </div>

  <div class="col-12 col-md-4">
    <div class="card akademika-card h-100">
      <div class="card-body p-3 d-flex align-items-center justify-content-between">
        <div>
          <div class="small text-muted">Ditolak</div>
          <div class="h3 fw-bold text-danger mb-0"><?= $totalDitolak; ?></div>
        </div>
        <div class="rounded-3 bg-danger bg-opacity-10 text-danger p-3">
          <i class="bi bi-person-x-fill fs-4"></i>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="card akademika-card ak-reveal">
  <div class="card-body p-4">
    <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
      <div>
        <h2 class="h5 fw-bold text-tosca-dark mb-0">Antrean Pendaftar Baru</h2>
        <small class="text-muted">Setujui akun agar bisa login atau tolak jika tidak sesuai</small>
      </div>
      <span class="badge rounded-pill text-bg-warning text-dark"><?= count($pendaftarMenunggu); ?> Menunggu</span>
    </div>

    <?php if ($pendaftarMenunggu === []): ?>
      <div class="text-center py-4 text-muted">
        <i class="bi bi-inbox fs-2 d-block mb-2"></i>
        Tidak ada pendaftaran akun yang menunggu persetujuan saat ini.
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>#</th>
              <th>Nama Lengkap</th>
              <th>Username</th>
              <th>Peran Diajukan</th>
              <th>Status</th>
              <th class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($pendaftarMenunggu as $idx => $akun): ?>
              <?php
              $roleLabel = (string) ($akun['role'] ?? '-');
              if ($roleLabel === 'wali_murid') {
                  $roleLabel = 'Wali Murid';
              } elseif ($roleLabel === 'guru') {
                  $roleLabel = 'Guru';
              }
              ?>
              <tr>
                <td><?= $idx + 1; ?></td>
                <td class="fw-semibold"><?= $escape((string) ($akun['nama_lengkap'] ?? '-')); ?></td>
                <td><code><?= $escape((string) ($akun['username'] ?? '-')); ?></code></td>
                <td><?= $escape($roleLabel); ?></td>
                <td>
                  <span class="badge rounded-pill text-bg-warning text-dark">
                    <?= $escape((string) ($akun['status_akun'] ?? 'menunggu')); ?>
                  </span>
                </td>
                <td class="text-end">
                  <form method="POST" action="index.php?halaman=persetujuan_akun" class="d-inline-flex gap-1">
                    <?php if (function_exists('inputTokenKeamanan')): ?>
                      <?= inputTokenKeamanan(); ?>
                    <?php endif; ?>
                    <input type="hidden" name="user_id" value="<?= (int) ($akun['id'] ?? 0); ?>">
                    <button type="submit" name="aksi_acc" value="setujui" class="btn btn-sm btn-tosca fw-semibold">
                      <i class="bi bi-check-lg me-1"></i>ACC
                    </button>
                    <button type="submit" name="aksi_acc" value="tolak" class="btn btn-sm btn-outline-danger fw-semibold">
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