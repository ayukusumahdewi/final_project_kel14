<?php

declare(strict_types=1);

$roleCek = strtolower((string) ($roleAktif ?? ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? ''))));
if ($roleCek !== 'wali_murid') {
    echo '<div class="alert alert-danger rounded-3">Akses ditolak. Halaman ini khusus Wali Murid.</div>';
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

$userIdLogin   = (int) ($_SESSION['user_id'] ?? 0);
$usernameLogin = trim((string) ($_SESSION['username'] ?? ''));

$biodataWali = [
    'nama_wali' => (string) ($namaLengkap ?? ($usernameLogin !== '' ? $usernameLogin : '-')),
    'username'  => $usernameLogin !== '' ? $usernameLogin : '-',
    'hubungan'  => 'Wali',
    'no_hp'     => '-',
    'pekerjaan' => '-',
    'alamat'    => '-',
];

$waliMuridId = 0;
$pesanEdit   = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['aksi'] ?? '') === 'edit_biodata_wali') {
    $tokenValid = true;
    if (function_exists('validasiTokenKeamanan')) {
        $tokenPost  = isset($_POST['token_keamanan_form']) && is_string($_POST['token_keamanan_form'])
            ? $_POST['token_keamanan_form']
            : null;
        $tokenValid = (bool) validasiTokenKeamanan($tokenPost);
    }

    $namaBaru      = trim((string) ($_POST['nama_wali'] ?? ''));
    $hubunganBaru  = trim((string) ($_POST['hubungan'] ?? 'Wali'));
    $noHpBaru      = trim((string) ($_POST['no_hp'] ?? ''));
    $pekerjaanBaru = trim((string) ($_POST['pekerjaan'] ?? ''));
    $alamatBaru    = trim((string) ($_POST['alamat'] ?? ''));

    if (!$tokenValid) {
        $pesanEdit = ['tipe' => 'danger', 'teks' => 'Token keamanan form tidak valid. Silakan muat ulang halaman.'];
    } elseif ($namaBaru === '') {
        $pesanEdit = ['tipe' => 'warning', 'teks' => 'Nama Wali Murid wajib diisi.'];
    } elseif ($userIdLogin <= 0) {
        $pesanEdit = ['tipe' => 'danger', 'teks' => 'Sesi akun tidak ditemukan.'];
    } else {
        try {
            $pdo->beginTransaction();

            if ($adaTabel($pdo, 'wali_murid')) {
                $kolWm = $ambilKolom($pdo, 'wali_murid');
                $stmtCek = $pdo->prepare('SELECT `id` FROM `wali_murid` WHERE `user_id` = :uid LIMIT 1');
                $stmtCek->execute([':uid' => $userIdLogin]);
                $idWmAda = (int) ($stmtCek->fetchColumn() ?: 0);

                if ($idWmAda > 0) {
                    $setSql = [];
                    $params = [':id' => $idWmAda];

                    if (in_array('nama_wali', $kolWm, true)) {
                        $setSql[]          = '`nama_wali` = :nama_wali';
                        $params[':nama_wali'] = $namaBaru;
                    }
                    if (in_array('hubungan', $kolWm, true)) {
                        $setSql[]          = '`hubungan` = :hubungan';
                        $params[':hubungan'] = $hubunganBaru !== '' ? $hubunganBaru : 'Wali';
                    }
                    if (in_array('no_hp', $kolWm, true)) {
                        $setSql[]       = '`no_hp` = :no_hp';
                        $params[':no_hp'] = $noHpBaru !== '' ? $noHpBaru : null;
                    }
                    if (in_array('pekerjaan', $kolWm, true)) {
                        $setSql[]           = '`pekerjaan` = :pekerjaan';
                        $params[':pekerjaan'] = $pekerjaanBaru !== '' ? $pekerjaanBaru : null;
                    }
                    if (in_array('alamat', $kolWm, true)) {
                        $setSql[]         = '`alamat` = :alamat';
                        $params[':alamat'] = $alamatBaru !== '' ? $alamatBaru : null;
                    }

                    if ($setSql !== []) {
                        $pdo->prepare('UPDATE `wali_murid` SET ' . implode(', ', $setSql) . ' WHERE `id` = :id')
                            ->execute($params);
                    }
                } else {
                    $colsIns = [];
                    $valsIns = [];
                    if (in_array('user_id', $kolWm, true)) {
                        $colsIns[]         = 'user_id';
                        $valsIns[':user_id'] = $userIdLogin;
                    }
                    if (in_array('nama_wali', $kolWm, true)) {
                        $colsIns[]            = 'nama_wali';
                        $valsIns[':nama_wali'] = $namaBaru;
                    }
                    if (in_array('hubungan', $kolWm, true)) {
                        $colsIns[]           = 'hubungan';
                        $valsIns[':hubungan'] = $hubunganBaru !== '' ? $hubunganBaru : 'Wali';
                    }
                    if (in_array('no_hp', $kolWm, true)) {
                        $colsIns[]        = 'no_hp';
                        $valsIns[':no_hp'] = $noHpBaru !== '' ? $noHpBaru : null;
                    }
                    if (in_array('pekerjaan', $kolWm, true)) {
                        $colsIns[]            = 'pekerjaan';
                        $valsIns[':pekerjaan'] = $pekerjaanBaru !== '' ? $pekerjaanBaru : null;
                    }
                    if (in_array('alamat', $kolWm, true)) {
                        $colsIns[]          = 'alamat';
                        $valsIns[':alamat'] = $alamatBaru !== '' ? $alamatBaru : null;
                    }

                    if ($colsIns !== []) {
                        $placeholders = array_map(static fn(string $c): string => ':' . $c, $colsIns);
                        $sqlIns       = sprintf(
                            'INSERT INTO `wali_murid` (%s) VALUES (%s)',
                            implode(', ', array_map(static fn(string $c): string => "`{$c}`", $colsIns)),
                            implode(', ', $placeholders)
                        );
                        $pdo->prepare($sqlIns)->execute($valsIns);
                    }
                }
            }

            if ($adaTabel($pdo, 'users')) {
                $kolUsers = $ambilKolom($pdo, 'users');
                $kolNamaU = in_array('nama_lengkap', $kolUsers, true)
                    ? 'nama_lengkap'
                    : (in_array('nama', $kolUsers, true) ? 'nama' : null);
                if ($kolNamaU !== null) {
                    $pdo->prepare("UPDATE `users` SET `{$kolNamaU}` = :nama WHERE `id` = :uid")
                        ->execute([':nama' => $namaBaru, ':uid' => $userIdLogin]);
                }
            }

            $pdo->commit();
            $_SESSION['nama_lengkap'] = $namaBaru;
            $namaLengkap              = $namaBaru;
            $pesanEdit                = ['tipe' => 'success', 'teks' => 'Biodata Wali Murid berhasil diperbarui.'];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $pesanEdit = ['tipe' => 'danger', 'teks' => 'Gagal menyimpan biodata: ' . $e->getMessage()];
        }
    }
}

$daftarAnak = [];

try {
    if ($adaTabel($pdo, 'users') && $userIdLogin > 0) {
        $kolUsers = $ambilKolom($pdo, 'users');
        $kolNamaU = in_array('nama_lengkap', $kolUsers, true) ? 'nama_lengkap' : (in_array('nama', $kolUsers, true) ? 'nama' : null);
        $kolUserU = in_array('username', $kolUsers, true) ? 'username' : null;

        $selectU = ['`id`'];
        if ($kolNamaU !== null) {
            $selectU[] = "`{$kolNamaU}` AS `nama_user`";
        }
        if ($kolUserU !== null) {
            $selectU[] = "`{$kolUserU}` AS `username_user`";
        }

        $stmtU = $pdo->prepare('SELECT ' . implode(', ', $selectU) . ' FROM `users` WHERE `id` = :uid LIMIT 1');
        $stmtU->execute([':uid' => $userIdLogin]);
        $rowU = $stmtU->fetch(PDO::FETCH_ASSOC);
        if (is_array($rowU)) {
            if (!empty($rowU['nama_user'])) {
                $biodataWali['nama_wali'] = (string) $rowU['nama_user'];
            }
            if (!empty($rowU['username_user'])) {
                $biodataWali['username'] = (string) $rowU['username_user'];
            }
        }
    }

    if ($adaTabel($pdo, 'wali_murid') && $userIdLogin > 0) {
        $kolWm  = $ambilKolom($pdo, 'wali_murid');
        if (in_array('user_id', $kolWm, true)) {
            $stmtWm = $pdo->prepare('SELECT * FROM `wali_murid` WHERE `user_id` = :uid LIMIT 1');
            $stmtWm->execute([':uid' => $userIdLogin]);
            $rowWm = $stmtWm->fetch(PDO::FETCH_ASSOC);
            if (is_array($rowWm)) {
                $waliMuridId = (int) ($rowWm['id'] ?? 0);
                if (!empty($rowWm['nama_wali'])) {
                    $biodataWali['nama_wali'] = (string) $rowWm['nama_wali'];
                }
                if (!empty($rowWm['hubungan'])) {
                    $biodataWali['hubungan'] = (string) $rowWm['hubungan'];
                }
                if (!empty($rowWm['no_hp'])) {
                    $biodataWali['no_hp'] = (string) $rowWm['no_hp'];
                }
                if (!empty($rowWm['pekerjaan'])) {
                    $biodataWali['pekerjaan'] = (string) $rowWm['pekerjaan'];
                }
                if (!empty($rowWm['alamat'])) {
                    $biodataWali['alamat'] = (string) $rowWm['alamat'];
                }
            }
        }
    }

    if ($adaTabel($pdo, 'siswa')) {
        $kolSiswa = $ambilKolom($pdo, 'siswa');
        $hasKelas = $adaTabel($pdo, 'kelas');
        $kolKelas = $hasKelas ? $ambilKolom($pdo, 'kelas') : [];

        $selectSiswa = ['s.*'];
        $joinKelas   = '';
        if ($hasKelas && in_array('kelas_id', $kolSiswa, true)) {
            $kolNamaKelas = in_array('nama_kelas', $kolKelas, true)
                ? 'k.`nama_kelas`'
                : (in_array('nama', $kolKelas, true) ? 'k.`nama`' : "''");
            $selectSiswa[] = "{$kolNamaKelas} AS `nama_kelas_tampil`";
            $joinKelas     = ' LEFT JOIN `kelas` k ON k.`id` = s.`kelas_id` ';
        }

        $kondisi = [];
        $params  = [];

        if ($waliMuridId > 0 && in_array('wali_murid_id', $kolSiswa, true)) {
            $kondisi[]      = 's.`wali_murid_id` = :wid';
            $params[':wid'] = $waliMuridId;
        }
        if ($userIdLogin > 0 && in_array('wali_murid_user_id', $kolSiswa, true)) {
            $kondisi[]       = 's.`wali_murid_user_id` = :wuid';
            $params[':wuid'] = $userIdLogin;
        }
        if ($kondisi === [] && $usernameLogin !== '' && in_array('nis', $kolSiswa, true)) {
            $kondisi[]      = 's.`nis` = :nis';
            $params[':nis'] = $usernameLogin;
        }

        if ($kondisi !== []) {
            $sqlSiswa = 'SELECT ' . implode(', ', $selectSiswa)
                . ' FROM `siswa` s ' . $joinKelas
                . ' WHERE (' . implode(' OR ', $kondisi) . ')'
                . ' ORDER BY s.`id` ASC';
            $stmtSiswa = $pdo->prepare($sqlSiswa);
            $stmtSiswa->execute($params);
            $daftarAnak = $stmtSiswa->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
    }
} catch (Throwable $e) {
    echo '<div class="alert alert-warning rounded-3 small">Info data: ' . $escape($e->getMessage()) . '</div>';
}

$nilaiNamaForm      = $biodataWali['nama_wali'];
$nilaiHubunganForm  = $biodataWali['hubungan'] !== '-' ? $biodataWali['hubungan'] : 'Wali';
$nilaiNoHpForm      = $biodataWali['no_hp'] !== '-' ? $biodataWali['no_hp'] : '';
$nilaiPekerjaanForm = $biodataWali['pekerjaan'] !== '-' ? $biodataWali['pekerjaan'] : '';
$nilaiAlamatForm    = $biodataWali['alamat'] !== '-' ? $biodataWali['alamat'] : '';
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <?php if ($pesanEdit !== null): ?>
    <div class="alert alert-<?= $escape($pesanEdit['tipe']); ?> alert-dismissible fade show rounded-3 shadow-sm" role="alert">
      <i class="bi bi-info-circle-fill me-2"></i>
      <?= $escape($pesanEdit['teks']); ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
  <?php endif; ?>

  <!-- Bagian 1: Biodata Wali Murid -->
  <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div>
        <h1 class="h5 fw-bold mb-0">
          <i class="bi bi-person-vcard-fill me-2"></i>Biodata Wali Murid
        </h1>
        <small class="text-white-50">Informasi akun dan identitas wali murid terdaftar</small>
      </div>
      <div class="d-flex align-items-center gap-2">
        <button
          type="button"
          class="btn btn-light btn-sm fw-semibold text-tosca-dark rounded-3"
          data-bs-toggle="modal"
          data-bs-target="#modalEditBiodataWali"
        >
          <i class="bi bi-pencil-square me-1"></i> Edit Biodata
        </button>
        <a href="index.php?halaman=beranda" class="btn btn-light btn-sm fw-semibold text-tosca-dark rounded-3">
          &larr; Kembali ke Beranda
        </a>
      </div>
    </div>

    <div class="card-body p-4">
      <div class="row g-3 mb-3">
        <div class="col-12 col-md-6">
          <div class="p-3 border rounded-3 bg-white h-100">
            <div class="text-muted small">Nama Wali Murid</div>
            <div class="fw-bold text-tosca-dark fs-5 mt-1"><?= $escape($biodataWali['nama_wali']); ?></div>
          </div>
        </div>

        <div class="col-12 col-md-6">
          <div class="p-3 border rounded-3 bg-white h-100">
            <div class="text-muted small">Username / ID Akun</div>
            <div class="fw-bold text-tosca-dark fs-5 mt-1"><?= $escape($biodataWali['username']); ?></div>
          </div>
        </div>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-12 col-md-4">
          <div class="p-3 border rounded-3 bg-white h-100">
            <div class="text-muted small">Hubungan</div>
            <div class="fw-bold text-tosca-dark fs-6 mt-1"><?= $escape($biodataWali['hubungan']); ?></div>
          </div>
        </div>

        <div class="col-12 col-md-4">
          <div class="p-3 border rounded-3 bg-white h-100">
            <div class="text-muted small">No. HP</div>
            <div class="fw-bold text-tosca-dark fs-6 mt-1"><?= $escape($biodataWali['no_hp']); ?></div>
          </div>
        </div>

        <div class="col-12 col-md-4">
          <div class="p-3 border rounded-3 bg-white h-100">
            <div class="text-muted small">Pekerjaan</div>
            <div class="fw-bold text-tosca-dark fs-6 mt-1"><?= $escape($biodataWali['pekerjaan']); ?></div>
          </div>
        </div>
      </div>

      <div class="p-3 border rounded-3 bg-white">
        <div class="text-muted small">Alamat</div>
        <div class="fw-bold text-tosca-dark fs-6 mt-1"><?= $escape($biodataWali['alamat']); ?></div>
      </div>
    </div>
  </section>

  <!-- Bagian 2: Biodata Anak -->
  <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div>
        <h2 class="h5 fw-bold mb-0">
          <i class="bi bi-people-fill me-2"></i>Biodata Anak
        </h2>
        <small class="text-white-50">Biodata siswa yang terhubung dengan akun wali murid</small>
      </div>
      <span class="badge rounded-pill bg-light text-tosca-dark px-3 py-2 fw-semibold">
        <?= count($daftarAnak); ?> Anak
      </span>
    </div>

    <div class="card-body p-4">
      <?php if ($daftarAnak === []): ?>
        <div class="alert alert-info mb-0 rounded-3">
          <i class="bi bi-info-circle me-1"></i>
          Belum ada biodata anak yang terhubung dengan akun wali murid ini.
        </div>
      <?php else: ?>
        <div class="d-flex flex-column gap-4">
          <?php foreach ($daftarAnak as $idx => $anak): ?>
            <?php
            $nisAnak   = trim((string) ($anak['nis'] ?? ''));
            $namaAnak  = trim((string) ($anak['nama_siswa'] ?? ($anak['nama'] ?? '')));
            $kelasAnak = trim((string) ($anak['nama_kelas_tampil'] ?? ($anak['kelas'] ?? '')));
            $jkAnak    = trim((string) ($anak['jenis_kelamin'] ?? ''));
            $almtAnak  = trim((string) ($anak['alamat'] ?? ''));
            ?>
            <div class="p-3 p-md-4 border rounded-3 bg-light">
              <?php if (count($daftarAnak) > 1): ?>
                <div class="small fw-semibold text-muted mb-3">Anak ke-<?= $idx + 1; ?></div>
              <?php endif; ?>

              <div class="row g-3 mb-3">
                <div class="col-12 col-md-6">
                  <div class="p-3 border rounded-3 bg-white h-100">
                    <div class="text-muted small">Nama Anak</div>
                    <div class="fw-bold text-tosca-dark fs-5 mt-1"><?= $escape($namaAnak !== '' ? $namaAnak : '-'); ?></div>
                  </div>
                </div>

                <div class="col-12 col-md-6">
                  <div class="p-3 border rounded-3 bg-white h-100">
                    <div class="text-muted small">NIS</div>
                    <div class="fw-bold text-tosca-dark fs-5 mt-1"><?= $escape($nisAnak !== '' ? $nisAnak : '-'); ?></div>
                  </div>
                </div>
              </div>

              <div class="row g-3 mb-3">
                <div class="col-12 col-md-6">
                  <div class="p-3 border rounded-3 bg-white h-100">
                    <div class="text-muted small">Kelas</div>
                    <div class="fw-bold text-tosca-dark fs-6 mt-1"><?= $escape($kelasAnak !== '' ? $kelasAnak : '-'); ?></div>
                  </div>
                </div>

                <div class="col-12 col-md-6">
                  <div class="p-3 border rounded-3 bg-white h-100">
                    <div class="text-muted small">Jenis Kelamin</div>
                    <div class="fw-bold text-tosca-dark fs-6 mt-1"><?= $escape($jkAnak !== '' ? $jkAnak : '-'); ?></div>
                  </div>
                </div>
              </div>

              <div class="p-3 border rounded-3 bg-white">
                <div class="text-muted small">Alamat</div>
                <div class="fw-bold text-tosca-dark fs-6 mt-1"><?= $escape($almtAnak !== '' ? $almtAnak : '-'); ?></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>
</div>

<!-- Modal Edit Biodata Wali Murid -->
<div class="modal fade" id="modalEditBiodataWali" tabindex="-1" aria-labelledby="modalEditBiodataWaliLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 rounded-4">
      <form method="POST">
        <?php if (function_exists('inputTokenKeamanan')): ?>
          <?= inputTokenKeamanan(); ?>
        <?php endif; ?>
        <input type="hidden" name="aksi" value="edit_biodata_wali">

        <div class="modal-header bg-tosca-gradient text-white rounded-top-4">
          <h5 class="modal-title fw-bold" id="modalEditBiodataWaliLabel">
            <i class="bi bi-pencil-square me-2"></i>Edit Biodata Wali Murid
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>

        <div class="modal-body p-4 d-flex flex-column gap-3">
          <div>
            <label for="editNamaWali" class="form-label small fw-semibold text-tosca-dark">Nama Wali Murid</label>
            <input type="text" class="form-control" id="editNamaWali" name="nama_wali" value="<?= $escape($nilaiNamaForm); ?>" required>
          </div>

          <div class="row g-3">
            <div class="col-sm-6">
              <label for="editHubunganWali" class="form-label small fw-semibold text-tosca-dark">Hubungan</label>
              <input type="text" class="form-control" id="editHubunganWali" name="hubungan" value="<?= $escape($nilaiHubunganForm); ?>">
            </div>
            <div class="col-sm-6">
              <label for="editNoHpWali" class="form-label small fw-semibold text-tosca-dark">No. HP</label>
              <input type="text" class="form-control" id="editNoHpWali" name="no_hp" value="<?= $escape($nilaiNoHpForm); ?>" placeholder="Contoh: 081234567890">
            </div>
          </div>

          <div>
            <label for="editPekerjaanWali" class="form-label small fw-semibold text-tosca-dark">Pekerjaan</label>
            <input type="text" class="form-control" id="editPekerjaanWali" name="pekerjaan" value="<?= $escape($nilaiPekerjaanForm); ?>" placeholder="Masukkan pekerjaan">
          </div>

          <div>
            <label for="editAlamatWali" class="form-label small fw-semibold text-tosca-dark">Alamat</label>
            <textarea class="form-control" id="editAlamatWali" name="alamat" rows="2" placeholder="Masukkan alamat lengkap"><?= $escape($nilaiAlamatForm); ?></textarea>
          </div>
        </div>

        <div class="modal-footer border-top-0 px-4 pb-4">
          <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-tosca fw-semibold px-4 rounded-3">
            <i class="bi bi-check-circle me-1"></i> Simpan Biodata
          </button>
        </div>
      </form>
    </div>
  </div>
</div>