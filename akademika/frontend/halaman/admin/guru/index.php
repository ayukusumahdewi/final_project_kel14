<?php

declare(strict_types=1);

$escape = static function (?string $teks): string {
    return function_exists('escapeHtml')
        ? escapeHtml($teks)
        : htmlspecialchars((string) $teks, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$usernameLogin = trim((string) ($_SESSION['username'] ?? ''));
$namaLogin     = trim((string) ($_SESSION['nama_lengkap'] ?? ''));
$userIdLogin   = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;

$nipTanpaSuffix = preg_replace('/_\d+$/', '', $usernameLogin);
$nipTanpaSuffix = is_string($nipTanpaSuffix) ? trim($nipTanpaSuffix) : $usernameLogin;

$guruLogin       = null;
$daftarKelasId   = [];
$daftarNamaKelas = [];
$daftarSiswa     = [];
$infoPenugasan   = 'Menampilkan data siswa.';

if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $stmtGuru = $pdo->prepare(
            'SELECT * FROM `guru`
             WHERE (`user_id` > 0 AND `user_id` = :user_id)
                OR (`nip` <> \'\' AND `nip` = :nip_utuh)
                OR (`nip` <> \'\' AND `nip` = :nip_bersih)
             ORDER BY
                CASE
                    WHEN `user_id` > 0 AND `user_id` = :user_id_sort THEN 1
                    WHEN `nip` = :nip_utuh_sort THEN 2
                    WHEN `nip` = :nip_bersih_sort THEN 3
                    ELSE 4
                END ASC,
                `id` ASC
             LIMIT 1'
        );
        $stmtGuru->execute([
            ':user_id'         => $userIdLogin,
            ':nip_utuh'        => $usernameLogin,
            ':nip_bersih'      => $nipTanpaSuffix,
            ':user_id_sort'    => $userIdLogin,
            ':nip_utuh_sort'   => $usernameLogin,
            ':nip_bersih_sort' => $nipTanpaSuffix,
        ]);
        $rowGuru = $stmtGuru->fetch(PDO::FETCH_ASSOC);
        if (is_array($rowGuru)) {
            $guruLogin = $rowGuru;
        } elseif ($namaLogin !== '') {
            $stmtNama = $pdo->prepare(
                'SELECT * FROM `guru` WHERE LOWER(TRIM(`nama_guru`)) = LOWER(TRIM(:nama_guru)) LIMIT 1'
            );
            $stmtNama->execute([':nama_guru' => $namaLogin]);
            $rowNama = $stmtNama->fetch(PDO::FETCH_ASSOC);
            if (is_array($rowNama)) {
                $guruLogin = $rowNama;
            }
        }
    } catch (Throwable $e) {
        $guruLogin = null;
    }

    try {
        $stmtAllKelas = $pdo->query('SELECT `id`, `kode_kelas`, `nama_kelas`, `tingkat` FROM `kelas` ORDER BY `nama_kelas` ASC');
        if ($stmtAllKelas) {
            foreach ($stmtAllKelas->fetchAll(PDO::FETCH_ASSOC) as $rk) {
                $kid   = (int) ($rk['id'] ?? 0);
                $label = trim((string) ($rk['nama_kelas'] ?? ''));
                if ($kid > 0) {
                    $daftarNamaKelas[$kid] = $label !== '' ? $label : 'Kelas #' . $kid;
                }
            }
        }
    } catch (Throwable $e) {
        $daftarNamaKelas = [];
    }

    if (is_array($guruLogin)) {
        $guruId = (int) ($guruLogin['id'] ?? 0);

        if (!empty($guruLogin['kelas_id'])) {
            $daftarKelasId[] = (int) $guruLogin['kelas_id'];
        }

        try {
            $stmtPg = $pdo->prepare(
                'SELECT DISTINCT `kelas_id` FROM `penugasan_guru` WHERE `guru_id` = :guru_id AND `kelas_id` > 0'
            );
            $stmtPg->execute([':guru_id' => $guruId]);
            foreach ($stmtPg->fetchAll(PDO::FETCH_COLUMN) as $kId) {
                $daftarKelasId[] = (int) $kId;
            }
        } catch (Throwable $e) {
            // Abaikan bila tabel belum ada atau gagal
        }

        try {
            $stmtPn = $pdo->prepare(
                'SELECT DISTINCT `kelas_id` FROM `penugasan` WHERE `guru_id` = :guru_id AND `kelas_id` IS NOT NULL AND `kelas_id` > 0'
            );
            $stmtPn->execute([':guru_id' => $guruId]);
            foreach ($stmtPn->fetchAll(PDO::FETCH_COLUMN) as $kId) {
                $daftarKelasId[] = (int) $kId;
            }
        } catch (Throwable $e) {
            // Abaikan bila tabel belum ada atau gagal
        }

        $daftarKelasId = array_values(array_unique(array_filter(
            $daftarKelasId,
            static fn(int $id): bool => $id > 0
        )));
    }

    try {
        if ($daftarKelasId !== []) {
            $placeholders = implode(',', array_fill(0, count($daftarKelasId), '?'));
            $stmtSiswa    = $pdo->prepare(
                "SELECT s.*, k.`nama_kelas`, k.`tingkat`
                 FROM `siswa` s
                 LEFT JOIN `kelas` k ON s.`kelas_id` = k.`id`
                 WHERE s.`kelas_id` IN ({$placeholders})
                 ORDER BY s.`nama_siswa` ASC"
            );
            $stmtSiswa->execute($daftarKelasId);
            $daftarSiswa   = $stmtSiswa->fetchAll(PDO::FETCH_ASSOC);
            $infoPenugasan = 'Menampilkan siswa pada kelas yang ditugaskan kepada guru.';
        } else {
            $stmtSiswa = $pdo->query(
                'SELECT s.*, k.`nama_kelas`, k.`tingkat`
                 FROM `siswa` s
                 LEFT JOIN `kelas` k ON s.`kelas_id` = k.`id`
                 ORDER BY s.`nama_siswa` ASC'
            );
            if ($stmtSiswa) {
                $daftarSiswa = $stmtSiswa->fetchAll(PDO::FETCH_ASSOC);
            }
            $infoPenugasan = is_array($guruLogin)
                ? 'Profil guru ditemukan, namun belum ada penugasan kelas (`kelas_id`) pada guru ini sehingga menampilkan seluruh data siswa sementara.'
                : 'Profil guru belum ditemukan di tabel `guru` (menampilkan seluruh data siswa sementara).';
        }
    } catch (Throwable $e) {
        $daftarSiswa = [];
    }
}

$namaGuruTampil  = is_array($guruLogin)
    ? (string) ($guruLogin['nama_guru'] ?? ($namaLogin !== '' ? $namaLogin : 'Guru'))
    : ($namaLogin !== '' ? $namaLogin : 'Guru');
$mapelGuruTampil = is_array($guruLogin) ? (string) ($guruLogin['mata_pelajaran'] ?? '-') : '-';
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <section class="card akademika-card border-0 shadow-sm rounded-4">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4 rounded-top-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div>
        <h1 class="h5 fw-bold mb-0">
          <i class="bi bi-people me-2"></i>Data Siswa
        </h1>
        <small class="text-white-50">
          Guru: <strong class="text-white"><?= $escape($namaGuruTampil); ?></strong>
          &middot; Mapel: <strong class="text-white"><?= $escape($mapelGuruTampil); ?></strong>
        </small>
      </div>
      <span class="badge rounded-pill bg-light text-tosca-dark px-3 py-2">
        Total: <?= count($daftarSiswa); ?> Siswa
      </span>
    </div>

    <div class="card-body p-4">
      <div class="alert alert-info small rounded-3">
        <i class="bi bi-info-circle me-1"></i> <?= $escape($infoPenugasan); ?>
      </div>

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light">
            <tr>
              <th>#</th>
              <th>NIS</th>
              <th>NISN</th>
              <th>Nama Siswa</th>
              <th>JK</th>
              <th>Kelas</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($daftarSiswa === []): ?>
              <tr>
                <td colspan="7" class="text-center text-muted py-4">Belum ada data siswa.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($daftarSiswa as $idx => $siswa): ?>
                <?php
                $nisVal   = (string) ($siswa['nis'] ?? '-');
                $nisnVal  = (string) ($siswa['nisn'] ?? '-');
                $namaVal  = (string) ($siswa['nama_siswa'] ?? '-');
                $jkVal    = (string) ($siswa['jenis_kelamin'] ?? '-');
                $kelasVal = (string) ($siswa['nama_kelas'] ?? ($daftarNamaKelas[(int) ($siswa['kelas_id'] ?? 0)] ?? '-'));
                $aktifVal = ((int) ($siswa['status_aktif'] ?? 1)) === 1 ? 'Aktif' : 'Nonaktif';
                ?>
                <tr>
                  <td><?= $idx + 1; ?></td>
                  <td class="fw-semibold"><?= $escape($nisVal); ?></td>
                  <td><?= $escape($nisnVal); ?></td>
                  <td class="fw-medium"><?= $escape($namaVal); ?></td>
                  <td><?= $escape($jkVal); ?></td>
                  <td><?= $escape($kelasVal); ?></td>
                  <td>
                    <span class="badge rounded-pill <?= $aktifVal === 'Aktif' ? 'text-bg-success' : 'text-bg-secondary'; ?>">
                      <?= $escape($aktifVal); ?>
                    </span>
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