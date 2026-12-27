<?php

declare(strict_types=1);

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if (!in_array($roleCek, ['admin'], true)) {
    echo '<div class="alert alert-danger rounded-3">Akses ditolak. Halaman ini khusus Admin.</div>';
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

$pesanAksi = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tokenPost = null;
    foreach (['token_keamanan_form', 'csrf_token', 'token'] as $fieldToken) {
        if (isset($_POST[$fieldToken]) && is_string($_POST[$fieldToken])) {
            $tokenPost = $_POST[$fieldToken];
            break;
        }
    }

    $tokenValid = function_exists('validasiTokenKeamanan') ? (bool) validasiTokenKeamanan($tokenPost) : true;
    if (!$tokenValid) {
        $pesanAksi = ['tipe' => 'danger', 'teks' => 'Token keamanan tidak valid. Silakan muat ulang halaman.'];
    } else {
        $idReq         = (int) ($_POST['id_permintaan'] ?? 0);
        $aksiKeputusan = trim((string) ($_POST['aksi_keputusan'] ?? ''));
        $catatanAdmin  = trim((string) ($_POST['catatan_admin'] ?? ''));

        if ($idReq <= 0 || !in_array($aksiKeputusan, ['setujui', 'tolak'], true)) {
            $pesanAksi = ['tipe' => 'danger', 'teks' => 'Permintaan tindakan tidak valid.'];
        } else {
            try {
                if ($aksiKeputusan === 'setujui') {
                    $catatanFinal = $catatanAdmin !== '' ? $catatanAdmin : 'Disetujui Admin (batas waktu reset 8 jam).';
                    $stmtUpd = $pdo->prepare(
                        "UPDATE `permintaan_reset_password`
                         SET `status_verifikasi` = 'disetujui',
                             `catatan_admin` = :catatan,
                             `diperbarui_pada` = NOW()
                         WHERE `id` = :id"
                    );
                    $stmtUpd->execute([
                        ':catatan' => $catatanFinal,
                        ':id'      => $idReq,
                    ]);
                    $pesanAksi = [
                        'tipe' => 'success',
                        'teks' => "Permintaan reset password #{$idReq} berhasil disetujui. Pengguna dapat mengganti password dalam waktu maksimal 8 jam.",
                    ];
                } else {
                    $catatanFinal = $catatanAdmin !== '' ? $catatanAdmin : 'Ditolak oleh Admin.';
                    $stmtUpd = $pdo->prepare(
                        "UPDATE `permintaan_reset_password`
                         SET `status_verifikasi` = 'ditolak',
                             `catatan_admin` = :catatan,
                             `diperbarui_pada` = NOW()
                         WHERE `id` = :id"
                    );
                    $stmtUpd->execute([
                        ':catatan' => $catatanFinal,
                        ':id'      => $idReq,
                    ]);
                    $pesanAksi = [
                        'tipe' => 'warning',
                        'teks' => "Permintaan reset password #{$idReq} telah ditolak.",
                    ];
                }
            } catch (Throwable $e) {
                $pesanAksi = ['tipe' => 'danger', 'teks' => 'Gagal memperbarui status permintaan: ' . $e->getMessage()];
            }
        }
    }
}

$filterStatus = strtolower(trim((string) ($_GET['status'] ?? 'semua')));
$statusValid  = ['semua', 'menunggu', 'disetujui', 'ditolak', 'selesai'];
if (!in_array($filterStatus, $statusValid, true)) {
    $filterStatus = 'semua';
}

$daftarPermintaan = [];
try {
    $sql = "SELECT `id`, `user_id`, `username`, `status_verifikasi`, `catatan_admin`, `dibuat_pada`, `diperbarui_pada`,
                   DATE_ADD(COALESCE(`diperbarui_pada`, `dibuat_pada`), INTERVAL 8 HOUR) AS `batas_waktu`,
                   CASE
                       WHEN `status_verifikasi` = 'disetujui'
                            AND NOW() <= DATE_ADD(COALESCE(`diperbarui_pada`, `dibuat_pada`), INTERVAL 8 HOUR)
                       THEN 1
                       ELSE 0
                   END AS `masih_berlaku`
            FROM `permintaan_reset_password`";
    $params = [];
    if ($filterStatus !== 'semua') {
        $sql .= " WHERE `status_verifikasi` = :st";
        $params[':st'] = $filterStatus;
    }
    $sql .= " ORDER BY FIELD(`status_verifikasi`, 'menunggu', 'disetujui', 'ditolak', 'selesai'), `id` DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $daftarPermintaan = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {
    $pesanAksi = ['tipe' => 'danger', 'teks' => 'Gagal memuat data permintaan reset password: ' . $e->getMessage()];
}
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div>
      <h1 class="h3 fw-bold text-tosca-dark mb-1">Persetujuan Reset Password</h1>
      <p class="text-muted small mb-0">Kelola pengajuan lupa password pengguna. Setelah disetujui, pengguna memiliki waktu maksimal <strong>8 jam</strong> untuk mengganti password.</p>
    </div>
    <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm fw-semibold rounded-3 px-3 py-2">
      &larr; Kembali ke Beranda
    </a>
  </div>

  <?php if ($pesanAksi !== null): ?>
    <div class="alert alert-<?= $escape($pesanAksi['tipe']); ?> rounded-3 mb-0">
      <?= $escape($pesanAksi['teks']); ?>
    </div>
  <?php endif; ?>

  <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <h2 class="h6 fw-bold mb-0"><i class="bi bi-key-fill me-2"></i>Daftar Permintaan Reset Password</h2>
      <form method="GET" class="d-flex align-items-center gap-2 m-0">
        <input type="hidden" name="halaman" value="permintaan_reset_password">
        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
          <option value="semua" <?= $filterStatus === 'semua' ? 'selected' : ''; ?>>Semua Status</option>
          <option value="menunggu" <?= $filterStatus === 'menunggu' ? 'selected' : ''; ?>>Menunggu</option>
          <option value="disetujui" <?= $filterStatus === 'disetujui' ? 'selected' : ''; ?>>Disetujui</option>
          <option value="ditolak" <?= $filterStatus === 'ditolak' ? 'selected' : ''; ?>>Ditolak</option>
          <option value="selesai" <?= $filterStatus === 'selesai' ? 'selected' : ''; ?>>Selesai</option>
        </select>
      </form>
    </div>

    <div class="card-body p-4">
      <?php if ($daftarPermintaan === []): ?>
        <div class="alert alert-info mb-0 rounded-3">Belum ada data permintaan reset password untuk filter ini.</div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th style="width: 55px;">No</th>
                <th>Username</th>
                <th>Status</th>
                <th>Batas Waktu (8 Jam)</th>
                <th>Catatan Admin</th>
                <th style="min-width: 260px;">Tindakan</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($daftarPermintaan as $i => $row): ?>
                <?php
                $idRow      = (int) ($row['id'] ?? 0);
                $unameRow   = (string) ($row['username'] ?? '-');
                $statusRow  = (string) ($row['status_verifikasi'] ?? 'menunggu');
                $catatanRow = (string) ($row['catatan_admin'] ?? '');
                $batasRow   = (string) ($row['batas_waktu'] ?? '-');
                $berlakuRow = (int) ($row['masih_berlaku'] ?? 0) === 1;
                ?>
                <tr>
                  <td><?= $i + 1; ?></td>
                  <td class="fw-bold text-tosca-dark"><?= $escape($unameRow); ?></td>
                  <td>
                    <?php if ($statusRow === 'menunggu'): ?>
                      <span class="badge bg-warning text-dark">Menunggu</span>
                    <?php elseif ($statusRow === 'disetujui'): ?>
                      <?php if ($berlakuRow): ?>
                        <span class="badge bg-success">Disetujui (Aktif)</span>
                      <?php else: ?>
                        <span class="badge bg-secondary">Disetujui (Lewat 8 Jam)</span>
                      <?php endif; ?>
                    <?php elseif ($statusRow === 'selesai'): ?>
                      <span class="badge bg-primary">Selesai</span>
                    <?php else: ?>
                      <span class="badge bg-danger">Ditolak</span>
                    <?php endif; ?>
                  </td>
                  <td class="small">
                    <?php if ($statusRow === 'disetujui'): ?>
                      <div><?= $escape($batasRow); ?></div>
                      <span class="text-muted"><?= $berlakuRow ? 'Masih berlaku' : 'Kedaluwarsa'; ?></span>
                    <?php else: ?>
                      <span class="text-muted">-</span>
                    <?php endif; ?>
                  </td>
                  <td class="small"><?= $catatanRow !== '' ? $escape($catatanRow) : '<span class="text-muted">-</span>'; ?></td>
                  <td>
                    <?php if ($statusRow === 'menunggu'): ?>
                      <form method="POST" class="d-flex flex-column gap-2">
                        <?php if (function_exists('inputTokenKeamanan')): ?>
                          <?= inputTokenKeamanan(); ?>
                        <?php endif; ?>
                        <input type="hidden" name="id_permintaan" value="<?= $idRow; ?>">
                        <input
                          type="text"
                          name="catatan_admin"
                          class="form-control form-control-sm"
                          placeholder="Catatan Admin (opsional)"
                          value="<?= $escape($catatanRow); ?>"
                        >
                        <div class="d-flex gap-2">
                          <button type="submit" name="aksi_keputusan" value="setujui" class="btn btn-success btn-sm fw-semibold rounded-3">
                            <i class="bi bi-check-lg me-1"></i> Setujui (8 Jam)
                          </button>
                          <button type="submit" name="aksi_keputusan" value="tolak" class="btn btn-outline-danger btn-sm fw-semibold rounded-3">
                            <i class="bi bi-x-lg me-1"></i> Tolak
                          </button>
                        </div>
                      </form>
                    <?php else: ?>
                      <span class="text-muted small">Sudah diproses</span>
                    <?php endif; ?>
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