<?php

declare(strict_types=1);

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if ($roleCek !== 'wali_murid') {
    echo '<div class="alert alert-warning rounded-3">Halaman ini khusus untuk role Wali Murid.</div>';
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

$totalSiswa = 0;
$totalGuru  = 0;
$siswaPerKelas = [
    1 => 0,
    2 => 0,
    3 => 0,
    4 => 0,
    5 => 0,
    6 => 0,
];

$bobotTgs = 20;
$bobotUh  = 20;
$bobotUts = 30;
$bobotUas = 30;

try {
    if ($adaTabel($pdo, 'siswa')) {
        $kolSiswa = $ambilKolom($pdo, 'siswa');
        $stmtTotS = $pdo->query('SELECT COUNT(*) FROM `siswa`');
        if ($stmtTotS) {
            $totalSiswa = (int) ($stmtTotS->fetchColumn() ?: 0);
        }

        if (in_array('kelas_id', $kolSiswa, true)) {
            $sqlKls = 'SELECT `kelas_id`, COUNT(*) AS `jml` FROM `siswa` GROUP BY `kelas_id`';
            $stmtKls = $pdo->query($sqlKls);
            if ($stmtKls) {
                foreach ($stmtKls->fetchAll(PDO::FETCH_ASSOC) as $rk) {
                    $tingkat = (int) ($rk['kelas_id'] ?? 0);
                    $jmlKls  = (int) ($rk['jml'] ?? 0);
                    if (isset($siswaPerKelas[$tingkat])) {
                        $siswaPerKelas[$tingkat] = $jmlKls;
                    }
                }
            }
        } elseif (in_array('tingkat', $kolSiswa, true)) {
            $sqlTgk = 'SELECT `tingkat`, COUNT(*) AS `jml` FROM `siswa` GROUP BY `tingkat`';
            $stmtTgk = $pdo->query($sqlTgk);
            if ($stmtTgk) {
                foreach ($stmtTgk->fetchAll(PDO::FETCH_ASSOC) as $rt) {
                    $tingkat = (int) ($rt['tingkat'] ?? 0);
                    $jmlTgk  = (int) ($rt['jml'] ?? 0);
                    if (isset($siswaPerKelas[$tingkat])) {
                        $siswaPerKelas[$tingkat] = $jmlTgk;
                    }
                }
            }
        }
    }

    if ($adaTabel($pdo, 'guru')) {
        $stmtTotG = $pdo->query('SELECT COUNT(*) FROM `guru`');
        if ($stmtTotG) {
            $totalGuru = (int) ($stmtTotG->fetchColumn() ?: 0);
        }
    }
} catch (Throwable) {
    // Gunakan nilai default bila query gagal
}

$totalBobot = $bobotTgs + $bobotUh + $bobotUts + $bobotUas;
$chartId    = 'wmChart_' . substr(md5(__FILE__), 0, 6);
$donutId    = 'wmDonut_' . substr(md5(__FILE__), 0, 6);
?>

<style>
  .wm-dash-wrap {
    --c1: #00C5CD;
    --c2: #00CED1;
    --c3: #20B2AA;
    --c4: #48D1CC;
    --c5: #40E0D0;
    --ink: #043335;
    --soft: #effdfd;
    --line: #8be6e2;
  }
  .wm-dash-wrap .wm-stat-card,
  .wm-dash-wrap .wm-chart-card {
    background: #ffffff;
    border: 1px solid var(--line);
    border-radius: 16px;
    box-shadow: 0 2px 10px rgba(0, 197, 205, 0.08);
  }
  .wm-dash-wrap .wm-stat-label {
    font-size: 0.85rem;
    font-weight: 600;
    color: #3c6769;
    margin-bottom: 0.35rem;
  }
  .wm-dash-wrap .wm-stat-val {
    font-size: 1.75rem;
    font-weight: 800;
    color: var(--ink);
    line-height: 1.2;
  }
  .wm-dash-wrap .wm-stat-sub {
    font-size: 0.78rem;
    color: #4a7577;
    margin-top: 0.35rem;
  }
  .wm-dash-wrap .wm-card-title {
    font-size: 1rem;
    font-weight: 700;
    color: var(--ink);
    margin-bottom: 0.15rem;
  }
  .wm-dash-wrap .wm-card-sub {
    font-size: 0.8rem;
    color: #4a7577;
    margin-bottom: 0;
  }
  .wm-dash-wrap .wm-chart-head {
    padding: 1.15rem 1.35rem 0.85rem;
    border-bottom: 1px solid #d7f5f3;
  }
  .wm-dash-wrap .wm-chart-body {
    padding: 1.25rem 1.35rem;
  }
</style>

<div class="d-flex flex-column gap-4 ak-reveal wm-dash-wrap">
  <!-- 3 Kartu Ringkasan (Seragam dengan Beranda Admin) -->
  <div class="row g-3">
    <div class="col-12 col-md-4">
      <div class="wm-stat-card p-4 h-100">
        <div class="wm-stat-label">Total Siswa</div>
        <div class="wm-stat-val"><?= $totalSiswa; ?></div>
      </div>
    </div>

    <div class="col-12 col-md-4">
      <div class="wm-stat-card p-4 h-100">
        <div class="wm-stat-label">Total Guru</div>
        <div class="wm-stat-val"><?= $totalGuru; ?></div>
      </div>
    </div>

    <div class="col-12 col-md-4">
      <div class="wm-stat-card p-4 h-100">
        <div class="wm-stat-label">Bobot Nilai</div>
        <div class="wm-stat-val"><?= $totalBobot; ?>%</div>
        <div class="wm-stat-sub">
          Tgs <?= $bobotTgs; ?>% &middot; UH <?= $bobotUh; ?>% &middot; UTS <?= $bobotUts; ?>% &middot; UAS <?= $bobotUas; ?>%
        </div>
      </div>
    </div>
  </div>

  <!-- 2 Diagram (Seragam dengan Beranda Admin) -->
  <div class="row g-4">
    <div class="col-12 col-lg-7">
      <div class="wm-chart-card h-100">
        <div class="wm-chart-head">
          <h2 class="wm-card-title">Diagram Data Siswa Per Kelas (1&ndash;6)</h2>
          <p class="wm-card-sub">Jumlah data siswa pada tiap tingkat kelas</p>
        </div>
        <div class="wm-chart-body">
          <canvas id="<?= $escape($chartId); ?>" height="150"></canvas>
        </div>
      </div>
    </div>

    <div class="col-12 col-lg-5">
      <div class="wm-chart-card h-100">
        <div class="wm-chart-head">
          <h2 class="wm-card-title">Diagram Proporsi Total Siswa &amp; Total Guru</h2>
          <p class="wm-card-sub">Perbandingan jumlah total siswa dan total guru</p>
        </div>
        <div class="wm-chart-body d-flex align-items-center justify-content-center">
          <div style="width: 100%; max-width: 290px;">
            <canvas id="<?= $escape($donutId); ?>" height="230"></canvas>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') {
      return;
    }

    const barCtx = document.getElementById('<?= $escape($chartId); ?>');
    if (barCtx) {
      new Chart(barCtx, {
        type: 'bar',
        data: {
          labels: ['Kelas 1', 'Kelas 2', 'Kelas 3', 'Kelas 4', 'Kelas 5', 'Kelas 6'],
          datasets: [{
            label: 'Data Siswa',
            data: [
              <?= (int) $siswaPerKelas[1]; ?>,
              <?= (int) $siswaPerKelas[2]; ?>,
              <?= (int) $siswaPerKelas[3]; ?>,
              <?= (int) $siswaPerKelas[4]; ?>,
              <?= (int) $siswaPerKelas[5]; ?>,
              <?= (int) $siswaPerKelas[6]; ?>
            ],
            backgroundColor: '#48D1CC',
            borderColor: '#00C5CD',
            borderWidth: 1.5,
            borderRadius: 6
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: true,
          plugins: {
            legend: {
              position: 'top'
            }
          },
          scales: {
            y: {
              beginAtZero: true,
              ticks: {
                stepSize: 1
              }
            }
          }
        }
      });
    }

    const donutCtx = document.getElementById('<?= $escape($donutId); ?>');
    if (donutCtx) {
      new Chart(donutCtx, {
        type: 'doughnut',
        data: {
          labels: ['Total Siswa', 'Total Guru'],
          datasets: [{
            data: [<?= $totalSiswa; ?>, <?= $totalGuru; ?>],
            backgroundColor: ['#00C5CD', '#20B2AA'],
            borderColor: '#ffffff',
            borderWidth: 2
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: true,
          cutout: '58%',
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