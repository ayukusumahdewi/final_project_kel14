<?php

declare(strict_types=1);

$fileBeranda = dirname(__DIR__) . '/beranda.php';
if (is_file($fileBeranda)) {
    require_once $fileBeranda;
}

$escape = static function (?string $teks): string {
    return function_exists('escapeHtml')
        ? escapeHtml($teks)
        : htmlspecialchars((string) $teks, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$totalSiswa    = 0;
$totalGuru     = 0;
$bobotTugas    = 20;
$bobotUh       = 20;
$bobotUts      = 30;
$bobotUas      = 30;
$totalBobot    = 100;
$siswaPerKelas = [0, 0, 0, 0, 0, 0];

$deteksiTingkat = static function (string $teks): ?int {
    $bersih = strtolower(trim($teks));
    if ($bersih === '') {
        return null;
    }

    // Angka romawi I - VI
    $romawi = [
        'i'   => 1,
        'ii'  => 2,
        'iii' => 3,
        'iv'  => 4,
        'v'   => 5,
        'vi'  => 6,
    ];
    if (isset($romawi[$bersih])) {
        return $romawi[$bersih];
    }

    // Angka langsung "1".."6" atau "kelas 1".."kelas 6" atau "1A" / "Kelas 1 A" / "VI-A"
    if (preg_match('/\b([1-6])\b/', $bersih, $cocokAngka)) {
        return (int) $cocokAngka[1];
    }

    if (preg_match('/^(?:kelas|kls|tingkat|rombel)?[\s_-]*([1-6])(?:[\s_-]*[a-z0-9]+)?$/i', $bersih, $cocokPrefix)) {
        return (int) $cocokPrefix[1];
    }

    if (preg_match('/^(?:kelas|kls|tingkat|rombel)?[\s_-]*(vi|iv|iii|ii|i)(?:[\s_-]*[a-z0-9]+)?$/i', $bersih, $cocokRomawi)) {
        $kunciRomawi = strtolower($cocokRomawi[1]);
        return $romawi[$kunciRomawi] ?? null;
    }

    return null;
};

if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $cekSiswa = $pdo->query("SHOW TABLES LIKE 'siswa'");
        if ($cekSiswa && (bool) $cekSiswa->fetchColumn()) {
            $totalSiswa = (int) $pdo->query('SELECT COUNT(*) FROM `siswa`')->fetchColumn();

            $kolomSiswa = [];
            $stmtKolom  = $pdo->query('SHOW COLUMNS FROM `siswa`');
            if ($stmtKolom) {
                foreach ($stmtKolom->fetchAll(PDO::FETCH_ASSOC) as $kol) {
                    if (!empty($kol['Field'])) {
                        $kolomSiswa[] = (string) $kol['Field'];
                    }
                }
            }

            $kandidatKolomTeks = array_values(array_intersect(
                ['kelas', 'nama_kelas', 'tingkat', 'tingkat_kelas', 'rombel', 'nama_rombel'],
                $kolomSiswa
            ));

            $adaKelasId = in_array('kelas_id', $kolomSiswa, true);
            $adaRombelId = in_array('rombel_id', $kolomSiswa, true);

            if ($kandidatKolomTeks !== []) {
                $kolomUtama = $kandidatKolomTeks[0];
                $stmtKelas  = $pdo->query("SELECT `{$kolomUtama}` AS `label_kelas`, COUNT(*) AS `jumlah` FROM `siswa` GROUP BY `{$kolomUtama}`");
                if ($stmtKelas) {
                    foreach ($stmtKelas->fetchAll(PDO::FETCH_ASSOC) as $rowKelas) {
                        $tingkat = $deteksiTingkat((string) ($rowKelas['label_kelas'] ?? ''));
                        if ($tingkat !== null && $tingkat >= 1 && $tingkat <= 6) {
                            $siswaPerKelas[$tingkat - 1] += (int) ($rowKelas['jumlah'] ?? 0);
                        }
                    }
                }
            } elseif ($adaKelasId) {
                $cekTabelKelas = $pdo->query("SHOW TABLES LIKE 'kelas'");
                if ($cekTabelKelas && (bool) $cekTabelKelas->fetchColumn()) {
                    $kolomKelasTabel = [];
                    $stmtKolKelas    = $pdo->query('SHOW COLUMNS FROM `kelas`');
                    if ($stmtKolKelas) {
                        foreach ($stmtKolKelas->fetchAll(PDO::FETCH_ASSOC) as $kolK) {
                            if (!empty($kolK['Field'])) {
                                $kolomKelasTabel[] = (string) $kolK['Field'];
                            }
                        }
                    }

                    $pilihLabel = 'k.`id`';
                    foreach (['nama_kelas', 'kelas', 'tingkat', 'tingkat_kelas', 'nama'] as $calonLabel) {
                        if (in_array($calonLabel, $kolomKelasTabel, true)) {
                            $pilihLabel = "k.`{$calonLabel}`";
                            break;
                        }
                    }

                    $stmtRelasi = $pdo->query(
                        "SELECT {$pilihLabel} AS `label_kelas`, COUNT(s.`id`) AS `jumlah`
                         FROM `siswa` s
                         LEFT JOIN `kelas` k ON s.`kelas_id` = k.`id`
                         GROUP BY {$pilihLabel}"
                    );
                    if ($stmtRelasi) {
                        foreach ($stmtRelasi->fetchAll(PDO::FETCH_ASSOC) as $rowRelasi) {
                            $tingkat = $deteksiTingkat((string) ($rowRelasi['label_kelas'] ?? ''));
                            if ($tingkat !== null && $tingkat >= 1 && $tingkat <= 6) {
                                $siswaPerKelas[$tingkat - 1] += (int) ($rowRelasi['jumlah'] ?? 0);
                            }
                        }
                    }
                }
            } elseif ($adaRombelId) {
                $cekTabelRombel = $pdo->query("SHOW TABLES LIKE 'rombel'");
                if ($cekTabelRombel && (bool) $cekTabelRombel->fetchColumn()) {
                    $stmtRombel = $pdo->query(
                        'SELECT r.`nama_rombel` AS `label_kelas`, COUNT(s.`id`) AS `jumlah`
                         FROM `siswa` s
                         LEFT JOIN `rombel` r ON s.`rombel_id` = r.`id`
                         GROUP BY r.`nama_rombel`'
                    );
                    if ($stmtRombel) {
                        foreach ($stmtRombel->fetchAll(PDO::FETCH_ASSOC) as $rowRombel) {
                            $tingkat = $deteksiTingkat((string) ($rowRombel['label_kelas'] ?? ''));
                            if ($tingkat !== null && $tingkat >= 1 && $tingkat <= 6) {
                                $siswaPerKelas[$tingkat - 1] += (int) ($rowRombel['jumlah'] ?? 0);
                            }
                        }
                    }
                }
            }
        }
    } catch (Throwable $e) {
        $totalSiswa    = 0;
        $siswaPerKelas = [0, 0, 0, 0, 0, 0];
    }

    try {
        $cekGuru = $pdo->query("SHOW TABLES LIKE 'guru'");
        if ($cekGuru && (bool) $cekGuru->fetchColumn()) {
            $totalGuru = (int) $pdo->query('SELECT COUNT(*) FROM `guru`')->fetchColumn();
        }
    } catch (Throwable $e) {
        $totalGuru = 0;
    }

    foreach (['bobot_kkm', 'bobot_nilai', 'pengaturan_bobot'] as $tabelBobot) {
        try {
            $cekBobot = $pdo->query('SHOW TABLES LIKE ' . $pdo->quote($tabelBobot));
            if ($cekBobot && (bool) $cekBobot->fetchColumn()) {
                $stmtBobot = $pdo->query("SELECT * FROM `{$tabelBobot}` ORDER BY `id` DESC LIMIT 1");
                $rowBobot  = $stmtBobot ? $stmtBobot->fetch(PDO::FETCH_ASSOC) : false;
                if (is_array($rowBobot)) {
                    if (isset($rowBobot['bobot_tugas'])) {
                        $bobotTugas = (int) $rowBobot['bobot_tugas'];
                    } elseif (isset($rowBobot['tugas'])) {
                        $bobotTugas = (int) $rowBobot['tugas'];
                    }

                    if (isset($rowBobot['bobot_uh'])) {
                        $bobotUh = (int) $rowBobot['bobot_uh'];
                    } elseif (isset($rowBobot['uh'])) {
                        $bobotUh = (int) $rowBobot['uh'];
                    } elseif (isset($rowBobot['harian'])) {
                        $bobotUh = (int) $rowBobot['harian'];
                    }

                    if (isset($rowBobot['bobot_uts'])) {
                        $bobotUts = (int) $rowBobot['bobot_uts'];
                    } elseif (isset($rowBobot['uts'])) {
                        $bobotUts = (int) $rowBobot['uts'];
                    }

                    if (isset($rowBobot['bobot_uas'])) {
                        $bobotUas = (int) $rowBobot['bobot_uas'];
                    } elseif (isset($rowBobot['uas'])) {
                        $bobotUas = (int) $rowBobot['uas'];
                    }

                    $totalBobot = $bobotTugas + $bobotUh + $bobotUts + $bobotUas;
                    break;
                }
            }
        } catch (Throwable $e) {
            // Abaikan bila query gagal
        }
    }
}

$dataKelasJson    = json_encode($siswaPerKelas, JSON_THROW_ON_ERROR);
$dataProporsiJson = json_encode([$totalSiswa, $totalGuru], JSON_THROW_ON_ERROR);
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <!-- Kartu Statistik Utama -->
  <section class="row g-3 g-lg-4">
    <div class="col-12 col-md-4">
      <div class="card akademika-card border-0 shadow-sm h-100 rounded-4">
        <div class="card-body p-4">
          <div class="text-muted small fw-medium mb-1">Total Siswa</div>
          <div class="fs-2 fw-bold text-tosca-dark"><?= $totalSiswa; ?></div>
        </div>
      </div>
    </div>

    <div class="col-12 col-md-4">
      <div class="card akademika-card border-0 shadow-sm h-100 rounded-4">
        <div class="card-body p-4">
          <div class="text-muted small fw-medium mb-1">Total Guru</div>
          <div class="fs-2 fw-bold text-tosca-dark"><?= $totalGuru; ?></div>
        </div>
      </div>
    </div>

    <div class="col-12 col-md-4">
      <div class="card akademika-card border-0 shadow-sm h-100 rounded-4">
        <div class="card-body p-4">
          <div class="text-muted small fw-medium mb-1">Bobot Nilai</div>
          <div class="fs-2 fw-bold text-tosca-dark"><?= $totalBobot; ?>%</div>
          <div class="text-muted small mt-1">
            Tgs <?= $bobotTugas; ?>% &middot; UH <?= $bobotUh; ?>% &middot; UTS <?= $bobotUts; ?>% &middot; UAS <?= $bobotUas; ?>%
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Diagram Batang & Diagram Donat -->
  <section class="row g-3 g-lg-4">
    <div class="col-12 col-lg-7">
      <div class="card akademika-card border-0 shadow-sm h-100 rounded-4">
        <div class="card-body p-4">
          <h2 class="h6 fw-bold text-tosca-dark mb-1">Diagram Data Siswa Per Kelas (1&ndash;6)</h2>
          <p class="text-muted small mb-4">Jumlah data siswa pada tiap tingkat kelas</p>
          <div style="position: relative; height: 270px; width: 100%;">
            <canvas id="chartSiswaPerKelasGuru"></canvas>
          </div>
        </div>
      </div>
    </div>

    <div class="col-12 col-lg-5">
      <div class="card akademika-card border-0 shadow-sm h-100 rounded-4">
        <div class="card-body p-4">
          <h2 class="h6 fw-bold text-tosca-dark mb-1">Diagram Proporsi Total Siswa &amp; Total Guru</h2>
          <p class="text-muted small mb-4">Perbandingan jumlah total siswa dan total guru</p>
          <div style="position: relative; height: 270px; width: 100%;">
            <canvas id="chartProporsiSiswaGuru"></canvas>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;

    const elKelas = document.getElementById('chartSiswaPerKelasGuru');
    if (elKelas) {
      new Chart(elKelas, {
        type: 'bar',
        data: {
          labels: ['Kelas 1', 'Kelas 2', 'Kelas 3', 'Kelas 4', 'Kelas 5', 'Kelas 6'],
          datasets: [{
            label: 'Data Siswa',
            data: <?= $dataKelasJson; ?>,
            backgroundColor: '#7ec8f2',
            borderColor: '#5cb5ea',
            borderWidth: 1,
            borderRadius: 4
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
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

    const elProporsi = document.getElementById('chartProporsiSiswaGuru');
    if (elProporsi) {
      new Chart(elProporsi, {
        type: 'doughnut',
        data: {
          labels: ['Total Siswa', 'Total Guru'],
          datasets: [{
            data: <?= $dataProporsiJson; ?>,
            backgroundColor: ['#1d9bf0', '#ff6384'],
            borderWidth: 1
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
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