<?php

declare(strict_types=1);

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if (!in_array($roleCek, ['guru', 'admin'], true)) {
    echo '<div class="alert alert-danger rounded-3">Akses ditolak. Halaman ini khusus Guru.</div>';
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

$tokenCsrf = function_exists('inputTokenKeamanan') ? inputTokenKeamanan() : '';

$userIdLogin   = (int) ($_SESSION['user_id'] ?? 0);
$usernameLogin = trim((string) ($_SESSION['username'] ?? ''));

$guruIdLogin   = 0;
$namaGuruLogin = (string) ($namaLengkap ?? ($usernameLogin !== '' ? $usernameLogin : 'Guru'));

try {
    if ($adaTabel($pdo, 'guru')) {
        $kolGuru = $ambilKolom($pdo, 'guru');
        $kondisi = [];
        $params  = [];

        if ($userIdLogin > 0 && in_array('user_id', $kolGuru, true)) {
            $kondisi[]       = '`user_id` = :uid';
            $params[':uid'] = $userIdLogin;
        }
        if ($usernameLogin !== '' && in_array('nip', $kolGuru, true)) {
            $kondisi[]       = '`nip` = :nip';
            $params[':nip'] = $usernameLogin;
        }

        if ($kondisi !== []) {
            $stmtG = $pdo->prepare('SELECT * FROM `guru` WHERE ' . implode(' OR ', $kondisi) . ' LIMIT 1');
            $stmtG->execute($params);
            $rowG = $stmtG->fetch(PDO::FETCH_ASSOC);
            if (is_array($rowG)) {
                $guruIdLogin = (int) ($rowG['id'] ?? 0);
                if (!empty($rowG['nama_guru'])) {
                    $namaGuruLogin = (string) $rowG['nama_guru'];
                }
            }
        }
    }
} catch (Throwable) {
    // Abaikan jika gagal membaca profil guru
}

$kelasPerwalian = [];
try {
    if ($adaTabel($pdo, 'kelas')) {
        $kolKelas = $ambilKolom($pdo, 'kelas');
        $kolNama  = in_array('nama_kelas', $kolKelas, true)
            ? 'k.`nama_kelas`'
            : (in_array('nama', $kolKelas, true) ? 'k.`nama`' : "CONCAT('Kelas #', k.`id`)");
        $kolTingkat = in_array('tingkat', $kolKelas, true) ? 'k.`tingkat`' : "''";

        $byId = [];

        if ($roleCek === 'admin') {
            $stmtAll = $pdo->query("SELECT k.`id` AS `kelas_id`, {$kolNama} AS `nama_kelas`, {$kolTingkat} AS `tingkat` FROM `kelas` k ORDER BY k.`id` ASC");
            if ($stmtAll) {
                foreach ($stmtAll->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    $kid = (int) ($r['kelas_id'] ?? 0);
                    if ($kid > 0) {
                        $byId[$kid] = [
                            'kelas_id'   => $kid,
                            'nama_kelas' => (string) ($r['nama_kelas'] ?? '-'),
                            'tingkat'    => (string) ($r['tingkat'] ?? ''),
                        ];
                    }
                }
            }
        } elseif ($guruIdLogin > 0) {
            if ($adaTabel($pdo, 'penugasan_wali_kelas')) {
                $stmtPwk = $pdo->prepare(
                    "SELECT DISTINCT k.`id` AS `kelas_id`, {$kolNama} AS `nama_kelas`, {$kolTingkat} AS `tingkat`
                     FROM `penugasan_wali_kelas` pwk
                     INNER JOIN `kelas` k ON k.`id` = pwk.`kelas_id`
                     WHERE pwk.`guru_id` = :gid
                     ORDER BY k.`id` ASC"
                );
                $stmtPwk->execute([':gid' => $guruIdLogin]);
                foreach ($stmtPwk->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    $kid = (int) ($r['kelas_id'] ?? 0);
                    if ($kid > 0) {
                        $byId[$kid] = [
                            'kelas_id'   => $kid,
                            'nama_kelas' => (string) ($r['nama_kelas'] ?? '-'),
                            'tingkat'    => (string) ($r['tingkat'] ?? ''),
                        ];
                    }
                }
            }

            if (in_array('wali_kelas_id', $kolKelas, true)) {
                $stmtKw = $pdo->prepare(
                    "SELECT k.`id` AS `kelas_id`, {$kolNama} AS `nama_kelas`, {$kolTingkat} AS `tingkat`
                     FROM `kelas` k
                     WHERE k.`wali_kelas_id` = :gid
                     ORDER BY k.`id` ASC"
                );
                $stmtKw->execute([':gid' => $guruIdLogin]);
                foreach ($stmtKw->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    $kid = (int) ($r['kelas_id'] ?? 0);
                    if ($kid > 0 && !isset($byId[$kid])) {
                        $byId[$kid] = [
                            'kelas_id'   => $kid,
                            'nama_kelas' => (string) ($r['nama_kelas'] ?? '-'),
                            'tingkat'    => (string) ($r['tingkat'] ?? ''),
                        ];
                    }
                }
            }
        }

        $kelasPerwalian = array_values($byId);
    }
} catch (Throwable $e) {
    echo '<div class="alert alert-warning rounded-3 small">Info data kelas: ' . $escape($e->getMessage()) . '</div>';
}

$kelasAktifId = isset($_GET['kelas_id']) ? (int) $_GET['kelas_id'] : 0;
$idsValid     = array_column($kelasPerwalian, 'kelas_id');
if ($kelasAktifId <= 0 || !in_array($kelasAktifId, $idsValid, true)) {
    $kelasAktifId = $idsValid !== [] ? (int) $idsValid[0] : 0;
}

$kelasAktif = null;
foreach ($kelasPerwalian as $kp) {
    if ((int) $kp['kelas_id'] === $kelasAktifId) {
        $kelasAktif = $kp;
        break;
    }
}

$pesanAksi = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['aksi'] ?? '') === 'simpan_nilai') {
    $tokenValid = true;
    if (function_exists('validasiTokenKeamanan')) {
        $tokenPost  = isset($_POST['token_keamanan_form']) && is_string($_POST['token_keamanan_form'])
            ? $_POST['token_keamanan_form']
            : null;
        $tokenValid = (bool) validasiTokenKeamanan($tokenPost);
    }

    $kelasPostId = (int) ($_POST['kelas_id'] ?? 0);
    $siswaPostId = (int) ($_POST['siswa_id'] ?? 0);
    $mapelPostId = (int) ($_POST['mata_pelajaran_id'] ?? 0);
    $tugasRaw    = trim((string) ($_POST['nilai_tugas'] ?? ''));
    $utsRaw      = trim((string) ($_POST['nilai_uts'] ?? ''));
    $uasRaw      = trim((string) ($_POST['nilai_uas'] ?? ''));

    $bolehAksesKelas = ($roleCek === 'admin') || ($kelasPostId > 0 && in_array($kelasPostId, $idsValid, true));

    if (!$tokenValid) {
        $pesanAksi = ['tipe' => 'danger', 'teks' => 'Token keamanan form tidak valid. Silakan muat ulang halaman.'];
    } elseif (!$bolehAksesKelas) {
        $pesanAksi = ['tipe' => 'danger', 'teks' => 'Anda tidak memiliki akses ke kelas ini.'];
    } elseif ($siswaPostId <= 0) {
        $pesanAksi = ['tipe' => 'warning', 'teks' => 'Pilih siswa terlebih dahulu.'];
    } elseif (!$adaTabel($pdo, 'nilai')) {
        $pesanAksi = ['tipe' => 'warning', 'teks' => 'Tabel nilai belum tersedia di database.'];
    } else {
        $tugasVal = is_numeric($tugasRaw) ? (float) $tugasRaw : 0.0;
        $utsVal   = is_numeric($utsRaw) ? (float) $utsRaw : 0.0;
        $uasVal   = is_numeric($uasRaw) ? (float) $uasRaw : 0.0;
        $akhirVal = round(($tugasVal + $utsVal + $uasVal) / 3, 2);

        try {
            $kolNilai = $ambilKolom($pdo, 'nilai');
            $colsIns  = [];
            $valsIns  = [];

            if (in_array('siswa_id', $kolNilai, true)) {
                $colsIns[]            = 'siswa_id';
                $valsIns[':siswa_id'] = $siswaPostId;
            }
            if ($kelasPostId > 0 && in_array('kelas_id', $kolNilai, true)) {
                $colsIns[]            = 'kelas_id';
                $valsIns[':kelas_id'] = $kelasPostId;
            }
            if ($mapelPostId > 0 && in_array('mata_pelajaran_id', $kolNilai, true)) {
                $colsIns[]                       = 'mata_pelajaran_id';
                $valsIns[':mata_pelajaran_id'] = $mapelPostId;
            } elseif ($mapelPostId > 0 && in_array('mapel_id', $kolNilai, true)) {
                $colsIns[]             = 'mapel_id';
                $valsIns[':mapel_id'] = $mapelPostId;
            }

            foreach (['nilai_tugas' => 'tugas', 'nilai_uts' => 'uts', 'nilai_uas' => 'uas'] as $colPanjang => $colPendek) {
                $valAngka = $colPanjang === 'nilai_tugas' ? $tugasVal : ($colPanjang === 'nilai_uts' ? $utsVal : $uasVal);
                if (in_array($colPanjang, $kolNilai, true)) {
                    $colsIns[]                  = $colPanjang;
                    $valsIns[':' . $colPanjang] = $valAngka;
                } elseif (in_array($colPendek, $kolNilai, true)) {
                    $colsIns[]                 = $colPendek;
                    $valsIns[':' . $colPendek] = $valAngka;
                }
            }

            if (in_array('nilai_akhir', $kolNilai, true)) {
                $colsIns[]               = 'nilai_akhir';
                $valsIns[':nilai_akhir'] = $akhirVal;
            }

            if ($colsIns === []) {
                throw new RuntimeException('Struktur kolom pada tabel nilai tidak dikenali.');
            }

            $placeholders = array_map(static fn(string $c): string => ':' . $c, $colsIns);
            $sqlNilai     = sprintf(
                'INSERT INTO `nilai` (%s) VALUES (%s)',
                implode(', ', array_map(static fn(string $c): string => "`{$c}`", $colsIns)),
                implode(', ', $placeholders)
            );
            $pdo->prepare($sqlNilai)->execute($valsIns);

            $kelasAktifId = $kelasPostId;
            $pesanAksi    = ['tipe' => 'success', 'teks' => 'Nilai siswa berhasil disimpan (Nilai Akhir: ' . $akhirVal . ').'];
        } catch (Throwable $e) {
            $pesanAksi = ['tipe' => 'danger', 'teks' => 'Gagal menyimpan nilai: ' . $e->getMessage()];
        }
    }
}

$daftarSiswa = [];
$daftarMapel = [];

try {
    if ($adaTabel($pdo, 'mata_pelajaran')) {
        $kolMapel  = $ambilKolom($pdo, 'mata_pelajaran');
        $kolNamaMp = in_array('nama_mapel', $kolMapel, true)
            ? 'nama_mapel'
            : (in_array('nama_mata_pelajaran', $kolMapel, true) ? 'nama_mata_pelajaran' : (in_array('nama', $kolMapel, true) ? 'nama' : null));
        if ($kolNamaMp !== null) {
            $stmtMp = $pdo->query("SELECT `id`, `{$kolNamaMp}` AS `nama_mp` FROM `mata_pelajaran` ORDER BY `id` ASC");
            if ($stmtMp) {
                $daftarMapel = $stmtMp->fetchAll(PDO::FETCH_ASSOC) ?: [];
            }
        }
    }

    if ($kelasAktifId > 0 && $adaTabel($pdo, 'siswa')) {
        $kolSiswa = $ambilKolom($pdo, 'siswa');
        if (in_array('kelas_id', $kolSiswa, true)) {
            $stmtS = $pdo->prepare('SELECT * FROM `siswa` WHERE `kelas_id` = :kid ORDER BY `id` ASC');
            $stmtS->execute([':kid' => $kelasAktifId]);
            $daftarSiswa = $stmtS->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
    }
} catch (Throwable $e) {
    echo '<div class="alert alert-warning rounded-3 small">Info data siswa: ' . $escape($e->getMessage()) . '</div>';
}
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <?php if ($pesanAksi !== null): ?>
    <div class="alert alert-<?= $escape($pesanAksi['tipe']); ?> alert-dismissible fade show rounded-3 shadow-sm" role="alert">
      <i class="bi bi-info-circle-fill me-2"></i>
      <?= $escape($pesanAksi['teks']); ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
  <?php endif; ?>

  <?php if ($kelasAktif === null): ?>
    <div class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
      <div class="card-header bg-tosca-gradient text-white py-3 px-4 d-flex justify-content-between align-items-center">
        <h1 class="h5 fw-bold mb-0"><i class="bi bi-building me-2"></i>Kelas Perwalian Saya</h1>
        <a href="index.php?halaman=beranda" class="btn btn-light btn-sm fw-semibold text-tosca-dark rounded-3">&larr; Kembali ke Beranda</a>
      </div>
      <div class="card-body p-4">
        <div class="alert alert-info mb-0 rounded-3">
          Akun <strong><?= $escape($namaGuruLogin); ?></strong> belum ditetapkan sebagai wali kelas pada kelas mana pun.
        </div>
      </div>
    </div>
  <?php else: ?>
    <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
      <div class="card-header bg-tosca-gradient text-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
          <h1 class="h5 fw-bold mb-0">
            <i class="bi bi-building me-2"></i>Kelas Perwalian — <?= $escape((string) $kelasAktif['nama_kelas']); ?>
          </h1>
          <small class="text-white-50">Wali Kelas: <?= $escape($namaGuruLogin); ?></small>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
          <?php if (count($kelasPerwalian) > 1): ?>
            <form method="GET" class="d-flex align-items-center gap-1 m-0">
              <input type="hidden" name="halaman" value="kelas">
              <select name="kelas_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <?php foreach ($kelasPerwalian as $kpOpt): ?>
                  <?php $optId = (int) $kpOpt['kelas_id']; ?>
                  <option value="<?= $optId; ?>" <?= $optId === $kelasAktifId ? 'selected' : ''; ?>>
                    <?= $escape((string) $kpOpt['nama_kelas']); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </form>
          <?php endif; ?>

          <span class="badge rounded-pill bg-light text-tosca-dark px-3 py-2 fw-semibold">
            <?= count($daftarSiswa); ?> Siswa
          </span>

          <a href="index.php?halaman=beranda" class="btn btn-light btn-sm fw-semibold text-tosca-dark rounded-3">
            &larr; Kembali ke Beranda
          </a>
        </div>
      </div>

      <div class="card-body p-4">
        <?php if ($daftarSiswa === []): ?>
          <div class="alert alert-info mb-0 rounded-3">
            Belum ada data siswa di kelas <strong><?= $escape((string) $kelasAktif['nama_kelas']); ?></strong>.
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th style="width: 60px;">No</th>
                  <th>NIS</th>
                  <th>Nama Siswa</th>
                  <th class="text-end">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($daftarSiswa as $idxS => $sw): ?>
                  <?php
                  $sidSw  = (int) ($sw['id'] ?? 0);
                  $nisSw  = (string) ($sw['nis'] ?? '-');
                  $namaSw = (string) ($sw['nama_siswa'] ?? ($sw['nama'] ?? '-'));
                  ?>
                  <tr>
                    <td><?= $idxS + 1; ?></td>
                    <td class="fw-semibold"><?= $escape($nisSw); ?></td>
                    <td class="fw-semibold text-tosca-dark"><?= $escape($namaSw); ?></td>
                    <td class="text-end">
                      <button
                        type="button"
                        class="btn btn-sm btn-tosca fw-semibold rounded-3 btn-tambah-nilai"
                        data-bs-toggle="modal"
                        data-bs-target="#modalTambahNilai"
                        data-siswa-id="<?= $sidSw; ?>"
                        data-siswa-nama="<?= $escape($namaSw); ?>"
                        data-siswa-nis="<?= $escape($nisSw); ?>"
                      >
                        <i class="bi bi-plus-circle me-1"></i> Tambah Nilai
                      </button>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </section>
  <?php endif; ?>
</div>

<!-- Modal Tambah Nilai Siswa -->
<div class="modal fade" id="modalTambahNilai" tabindex="-1" aria-labelledby="modalTambahNilaiLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 rounded-4">
      <form method="POST">
        <?= $tokenCsrf; ?>
        <input type="hidden" name="aksi" value="simpan_nilai">
        <input type="hidden" name="kelas_id" value="<?= (int) $kelasAktifId; ?>">
        <input type="hidden" name="siswa_id" id="inputNilaiSiswaId" value="">

        <div class="modal-header bg-tosca-gradient text-white rounded-top-4">
          <h5 class="modal-title fw-bold" id="modalTambahNilaiLabel">
            <i class="bi bi-journal-plus me-2"></i>Tambah Nilai Siswa
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>

        <div class="modal-body p-4 d-flex flex-column gap-3">
          <div class="p-3 border rounded-3 bg-light">
            <div class="small text-muted">Siswa Terpilih</div>
            <div class="fw-bold text-tosca-dark" id="teksInfoSiswa">-</div>
          </div>

          <?php if ($daftarMapel !== []): ?>
            <div>
              <label for="selectMapelNilai" class="form-label small fw-semibold text-tosca-dark">Mata Pelajaran</label>
              <select name="mata_pelajaran_id" id="selectMapelNilai" class="form-select">
                <option value="">-- Pilih Mata Pelajaran --</option>
                <?php foreach ($daftarMapel as $mp): ?>
                  <option value="<?= (int) ($mp['id'] ?? 0); ?>">
                    <?= $escape((string) ($mp['nama_mp'] ?? 'Mapel')); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php endif; ?>

          <div class="row g-3">
            <div class="col-sm-4">
              <label for="inputNilaiTugas" class="form-label small fw-semibold text-tosca-dark">Nilai Tugas</label>
              <input type="number" step="0.01" min="0" max="100" name="nilai_tugas" id="inputNilaiTugas" class="form-control" value="0" required>
            </div>
            <div class="col-sm-4">
              <label for="inputNilaiUts" class="form-label small fw-semibold text-tosca-dark">Nilai UTS</label>
              <input type="number" step="0.01" min="0" max="100" name="nilai_uts" id="inputNilaiUts" class="form-control" value="0" required>
            </div>
            <div class="col-sm-4">
              <label for="inputNilaiUas" class="form-label small fw-semibold text-tosca-dark">Nilai UAS</label>
              <input type="number" step="0.01" min="0" max="100" name="nilai_uas" id="inputNilaiUas" class="form-control" value="0" required>
            </div>
          </div>
        </div>

        <div class="modal-footer border-top-0 px-4 pb-4">
          <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-tosca fw-semibold px-4 rounded-3">
            <i class="bi bi-check-circle me-1"></i> Simpan Nilai
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.btn-tambah-nilai').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const sid  = btn.getAttribute('data-siswa-id') || '';
        const nama = btn.getAttribute('data-siswa-nama') || '';
        const nis  = btn.getAttribute('data-siswa-nis') || '';
        document.getElementById('inputNilaiSiswaId').value = sid;
        document.getElementById('teksInfoSiswa').textContent = nama + (nis ? ' (NIS: ' + nis + ')' : '');
      });
    });
  });
</script>