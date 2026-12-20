<?php

declare(strict_types=1);

$adaTabel = static function (?PDO $dbConn, string $tabel): bool {
    if (!($dbConn instanceof PDO) || !preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
        return false;
    }
    try {
        $stmt = $dbConn->query('SHOW TABLES LIKE ' . $dbConn->quote($tabel));
        return (bool) ($stmt && $stmt->fetchColumn());
    } catch (Throwable) {
        return false;
    }
};

$ambilKolom = static function (?PDO $dbConn, string $tabel): array {
    if (!($dbConn instanceof PDO) || !preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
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

$ekstrakTingkat = static function (string $teks): string {
    $teks = trim($teks);
    if ($teks === '') {
        return '';
    }
    if (preg_match('/^(?:kelas\s*)?([1-6])(?:\b|[^0-9]|$)/i', $teks, $m)) {
        return $m[1];
    }
    return '';
};

$pdoKoneksi = (isset($pdo) && $pdo instanceof PDO) ? $pdo : null;

$jumlahSiswa = 0;
$jumlahGuru  = 0;
$bobotRingkas = [
    'tugas' => 20,
    'uh'    => 20,
    'uts'   => 30,
    'uas'   => 30,
];
$totalBobotAktif = 100;

$siswaPerKelas = ['1' => 0, '2' => 0, '3' => 0, '4' => 0, '5' => 0, '6' => 0];

if ($pdoKoneksi instanceof PDO) {
    try {
        $petaKelasTingkat = [];
        if ($adaTabel($pdoKoneksi, 'kelas')) {
            $kolKelas = $ambilKolom($pdoKoneksi, 'kelas');
            $colNamaK = $pilihKolom($kolKelas, ['nama_kelas', 'nama', 'kelas']) ?? 'nama_kelas';
            $colTgkK  = $pilihKolom($kolKelas, ['tingkat']);
            $sqlK     = $colTgkK !== null
                ? "SELECT `id`, `{$colNamaK}` AS nama_kelas, `{$colTgkK}` AS tingkat FROM `kelas`"
                : "SELECT `id`, `{$colNamaK}` AS nama_kelas FROM `kelas`";
            $stmtK = $pdoKoneksi->query($sqlK);
            if ($stmtK) {
                foreach ($stmtK->fetchAll(PDO::FETCH_ASSOC) ?: [] as $rk) {
                    $kid = (string) ($rk['id'] ?? '');
                    $knm = trim((string) ($rk['nama_kelas'] ?? ''));
                    $tgk = trim((string) ($rk['tingkat'] ?? ''));
                    if ($tgk === '') {
                        $tgk = $ekstrakTingkat($knm);
                    }
                    $petaKelasTingkat[$kid] = $tgk;
                }
            }
        }

        if ($adaTabel($pdoKoneksi, 'siswa')) {
            $kolSiswa = $ambilKolom($pdoKoneksi, 'siswa');
            $colKidS  = $pilihKolom($kolSiswa, ['kelas_id', 'id_kelas']);
            $colTgkS  = $pilihKolom($kolSiswa, ['tingkat', 'kelas']);

            $stmtS = $pdoKoneksi->query('SELECT * FROM `siswa`');
            $rowsS = $stmtS ? ($stmtS->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
            $jumlahSiswa = count($rowsS);

            foreach ($rowsS as $rs) {
                $kidRaw = ($colKidS !== null && isset($rs[$colKidS])) ? trim((string) $rs[$colKidS]) : '';
                $tgkRaw = ($colTgkS !== null && isset($rs[$colTgkS])) ? trim((string) $rs[$colTgkS]) : '';
                $tgk    = $ekstrakTingkat($tgkRaw);
                if ($tgk === '' && $kidRaw !== '' && isset($petaKelasTingkat[$kidRaw])) {
                    $tgk = $petaKelasTingkat[$kidRaw];
                }
                if ($tgk === '' && preg_match('/^[1-6]$/', $kidRaw)) {
                    $tgk = $kidRaw;
                }
                if (isset($siswaPerKelas[$tgk])) {
                    $siswaPerKelas[$tgk]++;
                }
            }
        }

        if ($adaTabel($pdoKoneksi, 'guru')) {
            $stmtG      = $pdoKoneksi->query('SELECT COUNT(*) FROM `guru`');
            $jumlahGuru = $stmtG ? (int) $stmtG->fetchColumn() : 0;
        }

        foreach (['bobot_kkm', 'bobot_nilai', 'pengaturan_nilai'] as $candBobot) {
            if ($adaTabel($pdoKoneksi, $candBobot)) {
                $kolB   = $ambilKolom($pdoKoneksi, $candBobot);
                $colTgs = $pilihKolom($kolB, ['bobot_tugas', 'tugas', 'pr']);
                $colUh  = $pilihKolom($kolB, ['bobot_uh', 'bobot_harian', 'uh', 'ulangan_harian']);
                $colUts = $pilihKolom($kolB, ['bobot_uts', 'bobot_sts', 'uts', 'sts']);
                $colUas = $pilihKolom($kolB, ['bobot_uas', 'bobot_sas', 'uas', 'sas']);

                $stmtB = $pdoKoneksi->query("SELECT * FROM `{$candBobot}` ORDER BY `id` ASC LIMIT 1");
                $rowB  = $stmtB ? ($stmtB->fetch(PDO::FETCH_ASSOC) ?: null) : null;
                if (is_array($rowB)) {
                    if ($colTgs !== null && isset($rowB[$colTgs])) {
                        $bobotRingkas['tugas'] = (int) $rowB[$colTgs];
                    }
                    if ($colUh !== null && isset($rowB[$colUh])) {
                        $bobotRingkas['uh'] = (int) $rowB[$colUh];
                    }
                    if ($colUts !== null && isset($rowB[$colUts])) {
                        $bobotRingkas['uts'] = (int) $rowB[$colUts];
                    }
                    if ($colUas !== null && isset($rowB[$colUas])) {
                        $bobotRingkas['uas'] = (int) $rowB[$colUas];
                    }
                }
                break;
            }
        }
    } catch (Throwable) {
        // Biarkan nilai ringkasan tetap aman bila ada kendala query
    }
}

$totalBobotAktif = $bobotRingkas['tugas'] + $bobotRingkas['uh'] + $bobotRingkas['uts'] + $bobotRingkas['uas'];
?>

<!-- Kartu Total Siswa, Total Guru, Bobot Nilai -->
<div class="row g-3 mb-4 ak-reveal">
  <div class="col-12 col-md-4">
    <div class="card akademika-card h-100">
      <div class="card-body p-4">
        <div class="small text-muted">Total Siswa</div>
        <div class="h3 fw-bold text-tosca-dark mb-0 mt-1"><?= (int) $jumlahSiswa; ?></div>
      </div>
    </div>
  </div>

  <div class="col-12 col-md-4">
    <div class="card akademika-card h-100">
      <div class="card-body p-4">
        <div class="small text-muted">Total Guru</div>
        <div class="h3 fw-bold text-tosca-dark mb-0 mt-1"><?= (int) $jumlahGuru; ?></div>
      </div>
    </div>
  </div>

  <div class="col-12 col-md-4">
    <div class="card akademika-card h-100">
      <div class="card-body p-4">
        <div class="small text-muted">Bobot Nilai</div>
        <div class="h3 fw-bold text-tosca-dark mb-1 mt-1"><?= (int) $totalBobotAktif; ?>%</div>
        <div class="small text-muted">
          Tgs <?= (int) $bobotRingkas['tugas']; ?>% · UH <?= (int) $bobotRingkas['uh']; ?>% · UTS <?= (int) $bobotRingkas['uts']; ?>% · UAS <?= (int) $bobotRingkas['uas']; ?>%
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Diagram Data Siswa & Total Guru -->
<div class="row g-4 ak-reveal">
  <div class="col-12 col-lg-7">
    <div class="card akademika-card h-100">
      <div class="card-body p-4">
        <div class="mb-3 pb-2 border-bottom">
          <h2 class="h6 fw-bold text-tosca-dark mb-0">Diagram Data Siswa Per Kelas (1–6)</h2>
          <small class="text-muted">Jumlah data siswa pada tiap tingkat kelas</small>
        </div>
        <div style="position: relative; height: 280px;">
          <canvas id="diagramPerKelas"></canvas>
        </div>
      </div>
    </div>
  </div>

  <div class="col-12 col-lg-5">
    <div class="card akademika-card h-100">
      <div class="card-body p-4">
        <div class="mb-3 pb-2 border-bottom">
          <h2 class="h6 fw-bold text-tosca-dark mb-0">Diagram Proporsi Total Siswa &amp; Total Guru</h2>
          <small class="text-muted">Perbandingan jumlah total siswa dan total guru</small>
        </div>
        <div style="position: relative; height: 280px;">
          <canvas id="diagramProporsi"></canvas>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  if (typeof Chart === 'undefined') return;

  const labelKelas = ['Kelas 1', 'Kelas 2', 'Kelas 3', 'Kelas 4', 'Kelas 5', 'Kelas 6'];
  const dataSiswaPerKelas = <?= json_encode(array_values($siswaPerKelas), JSON_THROW_ON_ERROR); ?>;

  const ctxKelas = document.getElementById('diagramPerKelas');
  if (ctxKelas) {
    new Chart(ctxKelas, {
      type: 'bar',
      data: {
        labels: labelKelas,
        datasets: [
          {
            label: 'Data Siswa',
            data: dataSiswaPerKelas,
            borderWidth: 1,
            borderRadius: 6
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
          y: {
            beginAtZero: true,
            ticks: {
              precision: 0
            }
          }
        }
      }
    });
  }

  const ctxProporsi = document.getElementById('diagramProporsi');
  if (ctxProporsi) {
    new Chart(ctxProporsi, {
      type: 'doughnut',
      data: {
        labels: ['Total Siswa', 'Total Guru'],
        datasets: [{
          label: 'Jumlah Data',
          data: [
            <?= (int) $jumlahSiswa; ?>,
            <?= (int) $jumlahGuru; ?>
          ],
          borderWidth: 1
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            position: 'bottom'
          }
        }
      }
    });
  }
});
</script>