<?php

declare(strict_types=1);

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if ($roleCek !== 'admin') {
    echo '<div class="alert alert-danger rounded-3">Akses ditolak. Halaman ini khusus Admin.</div>';
    return;
}

if (!isset($pdo) || !($pdo instanceof PDO)) {
    echo '<div class="alert alert-danger rounded-3">Koneksi database tidak tersedia.</div>';
    return;
}

$escape = static function (string $teks): string {
    return function_exists('escapeHtml') ? escapeHtml($teks) : htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
};

$tokenCsrf = function_exists('inputTokenKeamanan') ? inputTokenKeamanan() : '';
$pesan     = null;

$tahunAktif = $pdo->query('SELECT `id`, `tahun` FROM `tahun_ajaran` ORDER BY `status_aktif` DESC, `id` DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: null;
$semesterAktif = null;

if ($tahunAktif) {
    $stmtSem = $pdo->prepare('SELECT `id`, `nama_semester` FROM `semester` WHERE `tahun_ajaran_id` = :ta_id ORDER BY `status_aktif` DESC, `id` DESC LIMIT 1');
    $stmtSem->execute([':ta_id' => (int) $tahunAktif['id']]);
    $semesterAktif = $stmtSem->fetch(PDO::FETCH_ASSOC) ?: null;
}

if (!$semesterAktif) {
    $semesterAktif = $pdo->query('SELECT `id`, `nama_semester` FROM `semester` ORDER BY `status_aktif` DESC, `id` DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tokenValid = true;
    if (function_exists('validasiTokenKeamanan')) {
        $token      = $_POST['token_keamanan_form'] ?? null;
        $tokenValid = validasiTokenKeamanan(is_string($token) ? $token : null);
    }

    if (!$tokenValid) {
        $pesan = ['tipe' => 'danger', 'teks' => 'Token keamanan form tidak valid.'];
    } elseif (!$tahunAktif || !$semesterAktif) {
        $pesan = ['tipe' => 'warning', 'teks' => 'Tahun ajaran atau semester belum tersedia.'];
    } else {
        $aksi    = (string) ($_POST['aksi'] ?? 'simpan');
        $kelasId = (int) ($_POST['kelas_id'] ?? 0);
        $guruId  = (int) ($_POST['guru_id'] ?? 0);
        $taId    = (int) $tahunAktif['id'];
        $semId   = (int) $semesterAktif['id'];

        try {
            if ($aksi === 'hapus' && $kelasId > 0) {
                $stmtDel = $pdo->prepare(
                    'DELETE FROM `penugasan_wali_kelas`
                     WHERE `kelas_id` = :kelas_id AND `tahun_ajaran_id` = :ta_id AND `semester_id` = :sem_id'
                );
                $stmtDel->execute([
                    ':kelas_id' => $kelasId,
                    ':ta_id'    => $taId,
                    ':sem_id'   => $semId,
                ]);
                $pesan = ['tipe' => 'success', 'teks' => 'Penugasan wali kelas berhasil dihapus.'];
            } elseif ($kelasId > 0 && $guruId > 0) {
                $stmtCek = $pdo->prepare(
                    'SELECT `id` FROM `penugasan_wali_kelas`
                     WHERE `kelas_id` = :kelas_id AND `tahun_ajaran_id` = :ta_id AND `semester_id` = :sem_id
                     LIMIT 1'
                );
                $stmtCek->execute([
                    ':kelas_id' => $kelasId,
                    ':ta_id'    => $taId,
                    ':sem_id'   => $semId,
                ]);
                $ada = $stmtCek->fetch(PDO::FETCH_ASSOC);

                if ($ada) {
                    $stmtUpd = $pdo->prepare('UPDATE `penugasan_wali_kelas` SET `guru_id` = :guru_id WHERE `id` = :id');
                    $stmtUpd->execute([
                        ':guru_id' => $guruId,
                        ':id'      => (int) $ada['id'],
                    ]);
                } else {
                    $stmtIns = $pdo->prepare(
                        'INSERT INTO `penugasan_wali_kelas` (`guru_id`, `kelas_id`, `tahun_ajaran_id`, `semester_id`)
                         VALUES (:guru_id, :kelas_id, :ta_id, :sem_id)'
                    );
                    $stmtIns->execute([
                        ':guru_id'  => $guruId,
                        ':kelas_id' => $kelasId,
                        ':ta_id'    => $taId,
                        ':sem_id'   => $semId,
                    ]);
                }
                $pesan = ['tipe' => 'success', 'teks' => 'Wali kelas berhasil disimpan.'];
            } else {
                $pesan = ['tipe' => 'warning', 'teks' => 'Pilih guru wali kelas terlebih dahulu.'];
            }
        } catch (Throwable $e) {
            $pesan = ['tipe' => 'danger', 'teks' => 'Gagal menyimpan data wali kelas: ' . $e->getMessage()];
        }
    }
}

$daftarGuru = $pdo->query('SELECT `id`, `nip`, `nama_guru` FROM `guru` WHERE `status_aktif` = 1 ORDER BY `nama_guru` ASC')->fetchAll(PDO::FETCH_ASSOC) ?: [];

$daftarPenugasan = [];
if ($tahunAktif && $semesterAktif) {
    $stmtList = $pdo->prepare(
        'SELECT
            k.`id` AS `kelas_id`,
            k.`kode_kelas`,
            k.`nama_kelas`,
            k.`tingkat`,
            pwk.`guru_id`,
            g.`nip`,
            g.`nama_guru`
         FROM `kelas` k
         LEFT JOIN `penugasan_wali_kelas` pwk
            ON pwk.`kelas_id` = k.`id`
            AND pwk.`tahun_ajaran_id` = :ta_id
            AND pwk.`semester_id` = :sem_id
         LEFT JOIN `guru` g ON g.`id` = pwk.`guru_id`
         ORDER BY k.`tingkat` ASC, k.`nama_kelas` ASC'
    );
    $stmtList->execute([
        ':ta_id'  => (int) $tahunAktif['id'],
        ':sem_id' => (int) $semesterAktif['id'],
    ]);
    $daftarPenugasan = $stmtList->fetchAll(PDO::FETCH_ASSOC) ?: [];
}
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2 ak-reveal">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Data Wali Kelas</h1>
    <p class="text-muted small mb-0">
      Periode aktif: <strong><?= $escape((string) ($tahunAktif['tahun'] ?? '-')); ?></strong>
      &middot; <strong><?= $escape((string) ($semesterAktif['nama_semester'] ?? '-')); ?></strong>
    </p>
  </div>
  <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm">
    <i class="bi bi-arrow-left me-1"></i> Kembali ke Beranda
  </a>
</div>

<?php if ($pesan !== null): ?>
  <div class="alert alert-<?= $escape($pesan['tipe']); ?> alert-dismissible fade show rounded-3 ak-reveal" role="alert">
    <i class="bi bi-info-circle-fill me-2"></i>
    <?= $escape($pesan['teks']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
  </div>
<?php endif; ?>

<div class="card akademika-card ak-reveal">
  <div class="card-body p-4">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>#</th>
            <th>Kelas</th>
            <th>NIP</th>
            <th>Wali Kelas</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($daftarPenugasan === []): ?>
            <tr>
              <td colspan="5" class="text-center text-muted py-4">Belum ada data kelas atau periode aktif.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($daftarPenugasan as $idx => $row): ?>
              <?php
              $kelasIdRow = (int) $row['kelas_id'];
              $guruIdRow  = (int) ($row['guru_id'] ?? 0);
              $adaWali    = $guruIdRow > 0;
              ?>
              <tr>
                <td><?= $idx + 1; ?></td>
                <td>
                  <strong><?= $escape((string) $row['nama_kelas']); ?></strong>
                </td>
                <td><?= $escape((string) ($row['nip'] ?? '-')); ?></td>
                <td>
                  <?php if ($adaWali): ?>
                    <span class="badge text-bg-success-subtle text-success border border-success-subtle px-2 py-1">
                      <?= $escape((string) $row['nama_guru']); ?>
                    </span>
                  <?php else: ?>
                    <span class="text-muted fst-italic">Belum ditetapkan</span>
                  <?php endif; ?>
                </td>
                <td class="text-end text-nowrap">
                  <button
                    type="button"
                    class="btn btn-sm btn-outline-tosca btn-buka-aksi"
                    data-target="formAksiWali<?= $kelasIdRow; ?>"
                  >
                    <i class="bi bi-pencil-square me-1"></i><?= $adaWali ? 'Ganti' : 'Atur'; ?>
                  </button>

                  <?php if ($adaWali): ?>
                    <form method="POST" class="d-inline" onsubmit="return confirm('Hapus wali kelas untuk kelas ini?');">
                      <?= $tokenCsrf; ?>
                      <input type="hidden" name="aksi" value="hapus">
                      <input type="hidden" name="kelas_id" value="<?= $kelasIdRow; ?>">
                      <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Wali Kelas">
                        <i class="bi bi-trash"></i>
                      </button>
                    </form>
                  <?php endif; ?>

                  <form
                    method="POST"
                    id="formAksiWali<?= $kelasIdRow; ?>"
                    class="d-none align-items-center justify-content-end gap-2 mt-2"
                  >
                    <?= $tokenCsrf; ?>
                    <input type="hidden" name="aksi" value="simpan">
                    <input type="hidden" name="kelas_id" value="<?= $kelasIdRow; ?>">
                    <select name="guru_id" class="form-select form-select-sm" style="max-width: 240px;" required>
                      <option value="">-- Pilih Guru --</option>
                      <?php foreach ($daftarGuru as $gru): ?>
                        <?php $gid = (int) $gru['id']; ?>
                        <option value="<?= $gid; ?>" <?= $gid === $guruIdRow ? 'selected' : ''; ?>>
                          <?= $escape((string) $gru['nama_guru']); ?> (<?= $escape((string) $gru['nip']); ?>)
                        </option>
                      <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-sm btn-tosca fw-semibold">Simpan</button>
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

<script>
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.btn-buka-aksi').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const targetId = btn.getAttribute('data-target');
        if (!targetId) return;
        const formEl = document.getElementById(targetId);
        if (!formEl) return;
        formEl.classList.toggle('d-none');
        formEl.classList.toggle('d-flex');
      });
    });
  });
</script>