<?php

declare(strict_types=1);

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if (!in_array($roleCek, ['kepala_sekolah', 'admin'], true)) {
    echo '<div class="alert alert-danger rounded-3">Akses ditolak. Halaman ini khusus Kepala Sekolah.</div>';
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

$formatIdKelas = static function (string $kode, int $idFallback = 0): string {
    $bersih = strtoupper(trim($kode));
    if ($bersih !== '' && $bersih !== '-') {
        return $bersih;
    }
    if ($idFallback > 0) {
        return 'KLS-' . str_pad((string) $idFallback, 3, '0', STR_PAD_LEFT);
    }
    return '-';
};

$formatNis = static function (string $nis, int $idFallback = 0): string {
    $bersih = strtoupper(trim($nis));
    if (preg_match('/^NIS[-_]?(\d+)$/i', $bersih, $m)) {
        return 'NIS-' . str_pad($m[1], 3, '0', STR_PAD_LEFT);
    }
    if ($bersih !== '' && $bersih !== '-') {
        return $bersih;
    }
    if ($idFallback > 0) {
        return 'NIS-' . str_pad((string) $idFallback, 3, '0', STR_PAD_LEFT);
    }
    return '-';
};

$subHalaman = isset($_GET['halaman']) && is_string($_GET['halaman']) ? trim($_GET['halaman']) : 'data_guru';
if (!in_array($subHalaman, ['data_guru', 'data_kelas', 'rekap_nilai'], true)) {
    $subHalaman = 'data_guru';
}

// Data Guru & Mapel
$daftarGuru = [];
if ($adaTabel($pdo, 'guru')) {
    try {
        $kolGuru  = $ambilKolom($pdo, 'guru');
        $kolNip   = in_array('nip', $kolGuru, true) ? '`nip`' : "'-'";
        $kolNama  = in_array('nama_guru', $kolGuru, true) ? '`nama_guru`' : "CONCAT('Guru #', `id`)";
        $kolMapel = in_array('mata_pelajaran', $kolGuru, true) ? '`mata_pelajaran`' : "'-'";
        $stmtG    = $pdo->query("SELECT `id`, {$kolNip} AS `nip`, {$kolNama} AS `nama_guru`, {$kolMapel} AS `mata_pelajaran` FROM `guru` ORDER BY `id` ASC");
        $daftarGuru = $stmtG ? ($stmtG->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
    } catch (Throwable) {
        $daftarGuru = [];
    }
}

// Data Kelas & Wali Kelas
$daftarKelas = [];
$kelasById   = [];
$idKelasById = [];
if ($adaTabel($pdo, 'kelas')) {
    try {
        $kolKelas = $ambilKolom($pdo, 'kelas');
        $kolNamaK = in_array('nama_kelas', $kolKelas, true) ? '`nama_kelas`' : "CONCAT('Kelas #', `id`)";
        $kolKodeK = in_array('kode_kelas', $kolKelas, true) ? '`kode_kelas`' : "'-'";
        $kolWk    = in_array('wali_kelas', $kolKelas, true) ? '`wali_kelas`' : "'-'";
        $stmtK    = $pdo->query("SELECT `id`, {$kolKodeK} AS `kode_kelas`, {$kolNamaK} AS `nama_kelas`, {$kolWk} AS `wali_kelas` FROM `kelas` ORDER BY `id` ASC");
        $daftarKelas = $stmtK ? ($stmtK->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        foreach ($daftarKelas as $kRow) {
            $kid = (int) ($kRow['id'] ?? 0);
            $kelasById[$kid] = (string) ($kRow['nama_kelas'] ?? '-');
            $idKelasById[$kid] = $formatIdKelas((string) ($kRow['kode_kelas'] ?? ''), $kid);
        }
    } catch (Throwable) {
        $daftarKelas = [];
    }
}

// Data Siswa
$daftarSiswa = [];
if ($adaTabel($pdo, 'siswa')) {
    try {
        $kolSw    = $ambilKolom($pdo, 'siswa');
        $kolNamaS = in_array('nama_siswa', $kolSw, true) ? '`nama_siswa`' : "CONCAT('Siswa #', `id`)";
        $kolNisS  = in_array('nis', $kolSw, true) ? '`nis`' : "'-'";
        $kolKlsS  = in_array('kelas_id', $kolSw, true) ? '`kelas_id`' : '0';
        $stmtS    = $pdo->query("SELECT `id`, {$kolNisS} AS `nis`, {$kolNamaS} AS `nama_siswa`, {$kolKlsS} AS `kelas_id` FROM `siswa` ORDER BY `id` ASC");
        $daftarSiswa = $stmtS ? ($stmtS->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
    } catch (Throwable) {
        $daftarSiswa = [];
    }
}

// KKM & Nilai Siswa (mendukung siswa_id berupa NIS-xxx maupun id angka)
$kkmAcuan = 75.0;
if ($adaTabel($pdo, 'mata_pelajaran')) {
    try {
        $kolMp = $ambilKolom($pdo, 'mata_pelajaran');
        if (in_array('kkm', $kolMp, true)) {
            $stmtKkm = $pdo->query("SELECT AVG(`kkm`) FROM `mata_pelajaran` WHERE `kkm` IS NOT NULL");
            $rataKkm = $stmtKkm ? $stmtKkm->fetchColumn() : null;
            if ($rataKkm !== false && $rataKkm !== null) {
                $kkmAcuan = round((float) $rataKkm, 1);
            }
        }
    } catch (Throwable) {
        // Gunakan nilai default
    }
}

$nilaiPerKunciSiswa = [];
if ($adaTabel($pdo, 'nilai')) {
    try {
        $kolN = $ambilKolom($pdo, 'nilai');
        $kolSwN = in_array('siswa_id', $kolN, true) ? 'siswa_id' : (in_array('id_siswa', $kolN, true) ? 'id_siswa' : null);
        $kolAngN = in_array('nilai_akhir', $kolN, true)
            ? 'nilai_akhir'
            : (in_array('nilai', $kolN, true) ? 'nilai' : (in_array('skor', $kolN, true) ? 'skor' : null));

        if ($kolSwN !== null && $kolAngN !== null) {
            $stmtN = $pdo->query("SELECT `id`, `{$kolSwN}` AS `sw_key`, `{$kolAngN}` AS `skor` FROM `nilai`");
            if ($stmtN) {
                foreach ($stmtN->fetchAll(PDO::FETCH_ASSOC) as $nr) {
                    if ($nr['skor'] === null || $nr['skor'] === '' || !is_numeric($nr['skor'])) {
                        continue;
                    }
                    $rawSw = strtoupper(trim((string) ($nr['sw_key'] ?? '')));
                    if ($rawSw === '') {
                        continue;
                    }
                    $kunciList = [$rawSw];
                    if (preg_match('/^NIS[-_]?(\d+)$/i', $rawSw, $m)) {
                        $kunciList[] = 'NIS-' . str_pad($m[1], 3, '0', STR_PAD_LEFT);
                        $kunciList[] = (string) (int) $m[1];
                    } elseif (ctype_digit($rawSw)) {
                        $numSw = (int) $rawSw;
                        $kunciList[] = 'NIS-' . str_pad((string) $numSw, 3, '0', STR_PAD_LEFT);
                    }
                    $barisId = (string) ($nr['id'] ?? spl_object_id((object) $nr));
                    foreach (array_unique($kunciList) as $kunci) {
                        $nilaiPerKunciSiswa[$kunci][$barisId] = (float) $nr['skor'];
                    }
                }
            }
        }
    } catch (Throwable) {
        $nilaiPerKunciSiswa = [];
    }
}
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div>
      <h1 class="h3 fw-bold text-tosca-dark mb-1">Monitoring Kepala Sekolah</h1>
      <p class="text-muted small mb-0">Pemantauan data guru, mata pelajaran, kelas, siswa, rekapitulasi nilai, dan KKM.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <a href="index.php?halaman=data_guru" class="btn btn-sm <?= $subHalaman === 'data_guru' ? 'btn-tosca' : 'btn-outline-tosca'; ?> fw-semibold rounded-3">
        Data Guru &amp; Data Mapel
      </a>
      <a href="index.php?halaman=data_kelas" class="btn btn-sm <?= $subHalaman === 'data_kelas' ? 'btn-tosca' : 'btn-outline-tosca'; ?> fw-semibold rounded-3">
        Data Kelas &amp; Siswa
      </a>
      <a href="index.php?halaman=rekap_nilai" class="btn btn-sm <?= $subHalaman === 'rekap_nilai' ? 'btn-tosca' : 'btn-outline-tosca'; ?> fw-semibold rounded-3">
        Rekap Nilai &amp; KKM
      </a>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-6 col-lg-3">
      <div class="card akademika-card border-0 shadow-sm rounded-4 p-3">
        <div class="text-muted small">Total Guru</div>
        <div class="h3 fw-bold text-tosca-dark mb-0"><?= count($daftarGuru); ?></div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="card akademika-card border-0 shadow-sm rounded-4 p-3">
        <div class="text-muted small">Total Kelas</div>
        <div class="h3 fw-bold text-tosca-dark mb-0"><?= count($daftarKelas); ?></div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="card akademika-card border-0 shadow-sm rounded-4 p-3">
        <div class="text-muted small">Total Siswa</div>
        <div class="h3 fw-bold text-tosca-dark mb-0"><?= count($daftarSiswa); ?></div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="card akademika-card border-0 shadow-sm rounded-4 p-3">
        <div class="text-muted small">KKM Acuan</div>
        <div class="h3 fw-bold text-tosca-dark mb-0"><?= number_format($kkmAcuan, 0); ?></div>
      </div>
    </div>
  </div>

  <?php if ($subHalaman === 'data_guru'): ?>
    <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
      <div class="card-header bg-tosca-gradient text-white py-3 px-4">
        <h2 class="h6 fw-bold mb-0"><i class="bi bi-person-badge me-2"></i>Data Guru &amp; Data Mapel</h2>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th class="ps-4" style="width: 60px;">No</th>
                <th>NIP</th>
                <th>Nama Guru</th>
                <th class="pe-4">Mata Pelajaran</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($daftarGuru === []): ?>
                <tr><td colspan="4" class="text-center text-muted py-4">Belum ada data guru.</td></tr>
              <?php else: ?>
                <?php foreach ($daftarGuru as $i => $g): ?>
                  <tr>
                    <td class="ps-4"><?= $i + 1; ?></td>
                    <td><?= $escape(trim((string) ($g['nip'] ?? '')) !== '' ? (string) $g['nip'] : '-'); ?></td>
                    <td class="fw-semibold text-tosca-dark"><?= $escape((string) ($g['nama_guru'] ?? '-')); ?></td>
                    <td class="pe-4"><?= $escape(trim((string) ($g['mata_pelajaran'] ?? '')) !== '' ? (string) $g['mata_pelajaran'] : '-'); ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </section>

    <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
      <div class="card-header bg-tosca-gradient text-white py-3 px-4">
        <h2 class="h6 fw-bold mb-0"><i class="bi bi-person-check me-2"></i>Daftar Wali Kelas &amp; Kelas</h2>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th class="ps-4" style="width: 60px;">No</th>
                <th>ID Kelas</th>
                <th>Kelas</th>
                <th class="pe-4">Wali Kelas</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($daftarKelas === []): ?>
                <tr><td colspan="4" class="text-center text-muted py-4">Belum ada data kelas.</td></tr>
              <?php else: ?>
                <?php foreach ($daftarKelas as $i => $k): ?>
                  <?php $kidRow = (int) ($k['id'] ?? 0); ?>
                  <tr>
                    <td class="ps-4"><?= $i + 1; ?></td>
                    <td><?= $escape($idKelasById[$kidRow] ?? $formatIdKelas((string) ($k['kode_kelas'] ?? ''), $kidRow)); ?></td>
                    <td class="fw-bold text-tosca-dark"><?= $escape((string) ($k['nama_kelas'] ?? '-')); ?></td>
                    <td class="pe-4"><?= $escape(trim((string) ($k['wali_kelas'] ?? '')) !== '' ? (string) $k['wali_kelas'] : '-'); ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </section>
  <?php elseif ($subHalaman === 'data_kelas'): ?>
    <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
      <div class="card-header bg-tosca-gradient text-white py-3 px-4">
        <h2 class="h6 fw-bold mb-0"><i class="bi bi-building me-2"></i>Data Kelas &amp; Siswa</h2>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th class="ps-4" style="width: 60px;">No</th>
                <th>NIS</th>
                <th>Nama Siswa</th>
                <th>ID Kelas</th>
                <th class="pe-4">Kelas</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($daftarSiswa === []): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada data siswa.</td></tr>
              <?php else: ?>
                <?php foreach ($daftarSiswa as $i => $s): ?>
                  <?php
                  $sidSw = (int) ($s['id'] ?? 0);
                  $kidSw = (int) ($s['kelas_id'] ?? 0);
                  ?>
                  <tr>
                    <td class="ps-4"><?= $i + 1; ?></td>
                    <td><?= $escape($formatNis((string) ($s['nis'] ?? ''), $sidSw)); ?></td>
                    <td class="fw-semibold text-tosca-dark"><?= $escape((string) ($s['nama_siswa'] ?? '-')); ?></td>
                    <td><?= $escape($idKelasById[$kidSw] ?? $formatIdKelas('', $kidSw)); ?></td>
                    <td class="pe-4"><?= $escape($kelasById[$kidSw] ?? '-'); ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </section>
  <?php else: ?>
    <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
      <div class="card-header bg-tosca-gradient text-white py-3 px-4">
        <h2 class="h6 fw-bold mb-0"><i class="bi bi-journal-check me-2"></i>Rekapitulasi Nilai &amp; KKM Siswa</h2>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th class="ps-4" style="width: 60px;">No</th>
                <th>NIS</th>
                <th>Nama Siswa</th>
                <th>ID Kelas</th>
                <th>Kelas</th>
                <th class="text-center">Rata-Rata Nilai</th>
                <th class="text-center">KKM</th>
                <th class="pe-4 text-center">Status KKM</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($daftarSiswa === []): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data siswa untuk rekap nilai.</td></tr>
              <?php else: ?>
                <?php foreach ($daftarSiswa as $i => $s): ?>
                  <?php
                  $sidSw = (int) ($s['id'] ?? 0);
                  $kidSw = (int) ($s['kelas_id'] ?? 0);
                  $nisSwRaw = trim((string) ($s['nis'] ?? ''));
                  $nisSwFmt = $formatNis($nisSwRaw, $sidSw);

                  $kumpulanSkor = [];
                  foreach (array_filter([
                      strtoupper($nisSwFmt),
                      strtoupper($nisSwRaw),
                      $sidSw > 0 ? (string) $sidSw : null,
                  ]) as $kunciCari) {
                      foreach ($nilaiPerKunciSiswa[$kunciCari] ?? [] as $bId => $skorVal) {
                          $kumpulanSkor[$bId] = $skorVal;
                      }
                  }

                  $rataS = $kumpulanSkor !== []
                      ? round(array_sum($kumpulanSkor) / count($kumpulanSkor), 1)
                      : null;
                  ?>
                  <tr>
                    <td class="ps-4"><?= $i + 1; ?></td>
                    <td><?= $escape($nisSwFmt); ?></td>
                    <td class="fw-semibold text-tosca-dark"><?= $escape((string) ($s['nama_siswa'] ?? '-')); ?></td>
                    <td><?= $escape($idKelasById[$kidSw] ?? $formatIdKelas('', $kidSw)); ?></td>
                    <td><?= $escape($kelasById[$kidSw] ?? '-'); ?></td>
                    <td class="text-center fw-bold"><?= $rataS !== null ? number_format($rataS, 1) : '-'; ?></td>
                    <td class="text-center"><?= number_format($kkmAcuan, 0); ?></td>
                    <td class="pe-4 text-center">
                      <?php if ($rataS === null): ?>
                        <span class="badge bg-secondary">Belum Ada Nilai</span>
                      <?php elseif ($rataS >= $kkmAcuan): ?>
                        <span class="badge bg-success">Memenuhi KKM</span>
                      <?php else: ?>
                        <span class="badge bg-danger">Di Bawah KKM</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </section>
  <?php endif; ?>
</div>