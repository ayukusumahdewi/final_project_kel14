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

$ambilDetailKolom = static function (PDO $dbConn, string $tabel): array {
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $tabel)) {
        return [];
    }
    $detail = [];
    try {
        $stmt = $dbConn->query("SHOW COLUMNS FROM `{$tabel}`");
        if ($stmt) {
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                if (!empty($row['Field'])) {
                    $detail[(string) $row['Field']] = $row;
                }
            }
        }
    } catch (Throwable) {
        return [];
    }
    return $detail;
};

$tokenCsrf = function_exists('inputTokenKeamanan') ? inputTokenKeamanan() : '';
$pesanAksi = null;

$hasSiswa     = $adaTabel($pdo, 'siswa');
$kolSiswa     = $hasSiswa ? array_keys($ambilDetailKolom($pdo, 'siswa')) : [];
$hasRelasiWms = $adaTabel($pdo, 'wali_murid_siswa');

$daftarSiswaOpsi = [];
$siswaNamaById   = [];

try {
    if ($hasSiswa) {
        $kolNamaS = in_array('nama_siswa', $kolSiswa, true)
            ? 'nama_siswa'
            : (in_array('nama_lengkap', $kolSiswa, true) ? 'nama_lengkap' : (in_array('nama', $kolSiswa, true) ? 'nama' : null));
        $kolNisS  = in_array('nis', $kolSiswa, true) ? 'nis' : null;

        if ($kolNamaS !== null) {
            $selS = ['`id`', "`{$kolNamaS}` AS `nama_siswa`"];
            if ($kolNisS !== null) {
                $selS[] = "`{$kolNisS}` AS `nis`";
            }
            $stmtS = $pdo->query('SELECT ' . implode(', ', $selS) . ' FROM `siswa` ORDER BY `id` ASC');
            if ($stmtS) {
                $daftarSiswaOpsi = $stmtS->fetchAll(PDO::FETCH_ASSOC) ?: [];
                foreach ($daftarSiswaOpsi as $swItem) {
                    $siswaNamaById[(int) $swItem['id']] = (string) $swItem['nama_siswa'];
                }
            }
        }
    }
} catch (Throwable) {
    $daftarSiswaOpsi = [];
    $siswaNamaById   = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $adaTabel($pdo, 'wali_murid')) {
    $aksiPost = trim((string) ($_POST['aksi'] ?? ''));

    if ($aksiPost === 'edit_wali_murid') {
        $idWali     = (int) ($_POST['id'] ?? 0);
        $namaBaru   = trim((string) ($_POST['nama_wali'] ?? ''));
        $noHpBaru   = trim((string) ($_POST['no_hp'] ?? ''));
        $pekBaru    = trim((string) ($_POST['pekerjaan'] ?? ''));
        $alamatBaru = trim((string) ($_POST['alamat'] ?? ''));
        $siswaIdBr  = (int) ($_POST['siswa_id'] ?? 0);

        if ($idWali <= 0) {
            $pesanAksi = ['tipe' => 'warning', 'teks' => 'ID wali murid tidak valid.'];
        } elseif ($namaBaru === '') {
            $pesanAksi = ['tipe' => 'warning', 'teks' => 'Nama Wali Murid wajib diisi.'];
        } else {
            try {
                $pdo->beginTransaction();

                $detailWali = $ambilDetailKolom($pdo, 'wali_murid');
                $kolWali    = array_keys($detailWali);

                $kolPkW = in_array('id', $kolWali, true)
                    ? 'id'
                    : (in_array('wali_murid_id', $kolWali, true) ? 'wali_murid_id' : $kolWali[0]);

                $kolNamaW = in_array('nama_wali', $kolWali, true)
                    ? 'nama_wali'
                    : (in_array('nama_wali_murid', $kolWali, true) ? 'nama_wali_murid' : (in_array('nama_lengkap', $kolWali, true) ? 'nama_lengkap' : (in_array('nama', $kolWali, true) ? 'nama' : null)));
                $kolHpW   = in_array('no_hp', $kolWali, true)
                    ? 'no_hp'
                    : (in_array('telepon', $kolWali, true) ? 'telepon' : (in_array('hp', $kolWali, true) ? 'hp' : null));

                $setSql    = [];
                $paramsUpd = [':pk_id' => $idWali];

                if ($kolNamaW !== null) {
                    $setSql[]                = "`{$kolNamaW}` = :nama_wali";
                    $paramsUpd[':nama_wali'] = $namaBaru;
                }
                if ($kolHpW !== null) {
                    $setSql[]            = "`{$kolHpW}` = :no_hp";
                    $paramsUpd[':no_hp'] = $noHpBaru !== '' ? $noHpBaru : null;
                }
                if (in_array('pekerjaan', $kolWali, true)) {
                    $setSql[]                = '`pekerjaan` = :pekerjaan';
                    $paramsUpd[':pekerjaan'] = $pekBaru !== '' ? $pekBaru : null;
                }
                if (in_array('alamat', $kolWali, true)) {
                    $setSql[]              = '`alamat` = :alamat';
                    $paramsUpd[':alamat'] = $alamatBaru !== '' ? $alamatBaru : null;
                }

                if ($setSql !== []) {
                    $stmtUpd = $pdo->prepare(
                        'UPDATE `wali_murid` SET ' . implode(', ', $setSql) . " WHERE `{$kolPkW}` = :pk_id"
                    );
                    $stmtUpd->execute($paramsUpd);
                }

                if ($hasRelasiWms) {
                    $pdo->prepare('DELETE FROM `wali_murid_siswa` WHERE `wali_murid_id` = :wid')
                        ->execute([':wid' => $idWali]);

                    if ($siswaIdBr > 0) {
                        $pdo->prepare(
                            'INSERT INTO `wali_murid_siswa` (`wali_murid_id`, `siswa_id`) VALUES (:wid, :sid)'
                        )->execute([':wid' => $idWali, ':sid' => $siswaIdBr]);
                    }
                }

                $pdo->commit();
                $pesanAksi = ['tipe' => 'success', 'teks' => 'Data wali murid dan relasi siswa berhasil diperbarui.'];
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $pesanAksi = ['tipe' => 'danger', 'teks' => 'Gagal memperbarui data wali murid: ' . $e->getMessage()];
            }
        }
    } elseif ($aksiPost === 'hapus_wali_murid') {
        $idHapus = (int) ($_POST['id'] ?? 0);

        if ($idHapus <= 0) {
            $pesanAksi = ['tipe' => 'warning', 'teks' => 'ID wali murid tidak valid.'];
        } else {
            try {
                $pdo->beginTransaction();

                if ($hasRelasiWms) {
                    $pdo->prepare('DELETE FROM `wali_murid_siswa` WHERE `wali_murid_id` = :wid')
                        ->execute([':wid' => $idHapus]);
                }

                $detailWali = $ambilDetailKolom($pdo, 'wali_murid');
                $kolWali    = array_keys($detailWali);
                $kolPkW     = in_array('id', $kolWali, true)
                    ? 'id'
                    : (in_array('wali_murid_id', $kolWali, true) ? 'wali_murid_id' : $kolWali[0]);

                $uidTerkait = 0;
                if (in_array('user_id', $kolWali, true)) {
                    $stmtUid = $pdo->prepare("SELECT `user_id` FROM `wali_murid` WHERE `{$kolPkW}` = :pk_id LIMIT 1");
                    $stmtUid->execute([':pk_id' => $idHapus]);
                    $uidTerkait = (int) ($stmtUid->fetchColumn() ?: 0);
                }

                $pdo->prepare("DELETE FROM `wali_murid` WHERE `{$kolPkW}` = :pk_id")
                    ->execute([':pk_id' => $idHapus]);

                if ($uidTerkait > 0 && $adaTabel($pdo, 'users')) {
                    try {
                        $pdo->prepare('DELETE FROM `users` WHERE `id` = :uid')
                            ->execute([':uid' => $uidTerkait]);
                    } catch (Throwable) {
                        // Abaikan bila akun users masih dipakai tabel lain
                    }
                }

                $pdo->commit();
                $pesanAksi = ['tipe' => 'success', 'teks' => 'Data wali murid berhasil dihapus.'];
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $pesanAksi = ['tipe' => 'danger', 'teks' => 'Gagal menghapus data wali murid: ' . $e->getMessage()];
            }
        }
    }
}

$relasiByWali = [];
if ($hasRelasiWms) {
    try {
        $stmtRel = $pdo->query('SELECT `wali_murid_id`, `siswa_id` FROM `wali_murid_siswa` ORDER BY `id` ASC');
        if ($stmtRel) {
            foreach ($stmtRel->fetchAll(PDO::FETCH_ASSOC) as $relRow) {
                $widR = (int) ($relRow['wali_murid_id'] ?? 0);
                $sidR = (int) ($relRow['siswa_id'] ?? 0);
                if ($widR > 0 && $sidR > 0) {
                    $relasiByWali[$widR][] = $sidR;
                }
            }
        }
    } catch (Throwable) {
        $relasiByWali = [];
    }
}

$daftarWali = [];
try {
    if ($adaTabel($pdo, 'wali_murid')) {
        $detailWali = $ambilDetailKolom($pdo, 'wali_murid');
        $kolWali    = array_keys($detailWali);

        $kolPkW   = in_array('id', $kolWali, true)
            ? 'w.`id`'
            : (in_array('wali_murid_id', $kolWali, true) ? 'w.`wali_murid_id`' : "w.`{$kolWali[0]}`");
        $kolNamaW = in_array('nama_wali', $kolWali, true)
            ? 'w.`nama_wali`'
            : (in_array('nama_wali_murid', $kolWali, true) ? 'w.`nama_wali_murid`' : (in_array('nama_lengkap', $kolWali, true) ? 'w.`nama_lengkap`' : "CONCAT('Wali #', {$kolPkW})"));
        $kolHpW   = in_array('no_hp', $kolWali, true)
            ? 'w.`no_hp`'
            : (in_array('telepon', $kolWali, true) ? 'w.`telepon`' : "''");
        $kolPekW  = in_array('pekerjaan', $kolWali, true) ? 'w.`pekerjaan`' : "''";
        $kolAlmtW = in_array('alamat', $kolWali, true) ? 'w.`alamat`' : "''";

        $hasUsers = $adaTabel($pdo, 'users');
        $kolUsers = $hasUsers ? array_keys($ambilDetailKolom($pdo, 'users')) : [];
        $kolPkU   = in_array('id', $kolUsers, true)
            ? 'u.`id`'
            : (in_array('id_user', $kolUsers, true) ? 'u.`id_user`' : null);

        $hasUserIdWali = in_array('user_id', $kolWali, true);

        if ($hasUsers && $kolPkU !== null && in_array('username', $kolUsers, true) && $hasUserIdWali) {
            $kolKodeWali  = "COALESCE(NULLIF(TRIM(u.`username`), ''), CONCAT('#', {$kolPkW}))";
            $sqlJoinUsers = "LEFT JOIN `users` u ON {$kolPkU} = w.`user_id`";
        } else {
            $kolKodeWali  = "CONCAT('#', {$kolPkW})";
            $sqlJoinUsers = '';
        }

        $sqlList = "SELECT
                        {$kolPkW} AS `id`,
                        {$kolKodeWali} AS `id_wali_kode`,
                        {$kolNamaW} AS `nama_wali`,
                        {$kolHpW} AS `no_hp`,
                        {$kolPekW} AS `pekerjaan`,
                        {$kolAlmtW} AS `alamat`
                    FROM `wali_murid` w
                    {$sqlJoinUsers}
                    ORDER BY {$kolPkW} ASC";
        $stmtList = $pdo->query($sqlList);
        $rawWali  = $stmtList ? ($stmtList->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];

        $usernameByNamaWali = [];
        if ($hasUsers && in_array('username', $kolUsers, true)) {
            $kolNamaU = in_array('nama_lengkap', $kolUsers, true)
                ? 'nama_lengkap'
                : (in_array('nama', $kolUsers, true) ? 'nama' : null);
            if ($kolNamaU !== null) {
                $stmtU = $pdo->query("SELECT `username`, `{$kolNamaU}` AS `nama_u` FROM `users` WHERE TRIM(COALESCE(`username`, '')) <> ''");
                if ($stmtU) {
                    foreach ($stmtU->fetchAll(PDO::FETCH_ASSOC) as $uRow) {
                        $namaKey = strtolower(trim((string) ($uRow['nama_u'] ?? '')));
                        $usrVal  = trim((string) ($uRow['username'] ?? ''));
                        if ($namaKey !== '' && $usrVal !== '') {
                            $usernameByNamaWali[$namaKey] = $usrVal;
                        }
                    }
                }
            }
        }

        foreach ($rawWali as $rw) {
            $widCurr     = (int) ($rw['id'] ?? 0);
            $kodeCurr    = trim((string) ($rw['id_wali_kode'] ?? ''));
            $namaWaliStr = trim((string) ($rw['nama_wali'] ?? ''));

            if (($kodeCurr === '' || $kodeCurr === '#' . $widCurr) && $namaWaliStr !== '') {
                $kNama = strtolower($namaWaliStr);
                if (!empty($usernameByNamaWali[$kNama])) {
                    $kodeCurr = $usernameByNamaWali[$kNama];
                }
            }

            $sidsRelasi  = $relasiByWali[$widCurr] ?? [];
            $sidPertama  = $sidsRelasi !== [] ? (int) $sidsRelasi[0] : 0;
            $namaAnakArr = [];

            foreach ($sidsRelasi as $sidItem) {
                if (isset($siswaNamaById[$sidItem]) && $siswaNamaById[$sidItem] !== '') {
                    $namaAnakArr[] = $siswaNamaById[$sidItem];
                }
            }

            $rw['id_wali_kode'] = $kodeCurr;
            $rw['siswa_id']     = $sidPertama;
            $rw['nama_siswa']   = implode(', ', array_unique($namaAnakArr));
            $daftarWali[]       = $rw;
        }
    }
} catch (Throwable $e) {
    echo '<div class="alert alert-warning rounded-3 small">Info data wali murid: ' . $escape($e->getMessage()) . '</div>';
}
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div>
      <h1 class="h3 fw-bold text-tosca-dark mb-1">Data Wali Murid</h1>
      <p class="text-muted small mb-0">Kelola, ubah, atau hapus data wali murid yang terdaftar di sistem.</p>
    </div>
    <a href="index.php?halaman=beranda" class="btn btn-outline-tosca btn-sm fw-semibold rounded-3 px-3 py-2">
      &larr; Kembali ke Beranda
    </a>
  </div>

  <?php if ($pesanAksi !== null): ?>
    <div class="alert alert-<?= $escape($pesanAksi['tipe']); ?> alert-dismissible fade show rounded-3 shadow-sm mb-0" role="alert">
      <i class="bi bi-info-circle-fill me-2"></i>
      <?= $escape($pesanAksi['teks']); ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
  <?php endif; ?>

  <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div>
        <h2 class="h6 fw-bold mb-0">
          <i class="bi bi-person-hearts me-2"></i>Daftar Wali Murid Terdaftar
        </h2>
      </div>
      <span class="badge rounded-pill bg-light text-tosca-dark px-3 py-2 fw-semibold">
        <?= count($daftarWali); ?> Wali Murid
      </span>
    </div>

    <div class="card-body p-4">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th style="width: 60px;">No</th>
              <th style="width: 145px;">ID Wali Murid</th>
              <th>Nama Wali Murid</th>
              <th>Siswa (Anak)</th>
              <th>No. HP</th>
              <th>Pekerjaan</th>
              <th>Alamat</th>
              <th class="text-end" style="width: 170px;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($daftarWali === []): ?>
              <tr>
                <td colspan="8" class="text-center text-muted py-4">Belum ada data wali murid.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($daftarWali as $idx => $w): ?>
                <?php
                $idWaliRow   = (int) ($w['id'] ?? 0);
                $kodeWaliRow = trim((string) ($w['id_wali_kode'] ?? ''));
                if ($kodeWaliRow === '') {
                    $kodeWaliRow = '#' . $idWaliRow;
                }
                $siswaIdRow  = (int) ($w['siswa_id'] ?? 0);
                $namaWaliRow = (string) ($w['nama_wali'] ?? '-');
                $namaAnakRow = trim((string) ($w['nama_siswa'] ?? ''));
                $noHpRow     = trim((string) ($w['no_hp'] ?? ''));
                $pekRow      = trim((string) ($w['pekerjaan'] ?? ''));
                $alamatRow   = trim((string) ($w['alamat'] ?? ''));
                ?>
                <tr>
                  <td><?= $idx + 1; ?></td>
                  <td>
                    <span class="badge rounded-pill bg-light text-tosca-dark border px-3 py-1.5" title="ID Tabel: #<?= $idWaliRow; ?>">
                      <?= $escape($kodeWaliRow); ?>
                    </span>
                  </td>
                  <td class="fw-bold text-tosca-dark"><?= $escape($namaWaliRow); ?></td>
                  <td><?= $escape($namaAnakRow !== '' ? $namaAnakRow : '-'); ?></td>
                  <td><?= $escape($noHpRow !== '' ? $noHpRow : '-'); ?></td>
                  <td><?= $escape($pekRow !== '' ? $pekRow : '-'); ?></td>
                  <td><?= $escape($alamatRow !== '' ? $alamatRow : '-'); ?></td>
                  <td class="text-end text-nowrap">
                    <button
                      type="button"
                      class="btn btn-sm btn-outline-tosca fw-semibold rounded-3 btn-edit-wali"
                      data-bs-toggle="modal"
                      data-bs-target="#modalEditWaliMurid"
                      data-id="<?= $idWaliRow; ?>"
                      data-kode-wali="<?= $escape($kodeWaliRow); ?>"
                      data-siswa-id="<?= $siswaIdRow > 0 ? $siswaIdRow : '0'; ?>"
                      data-nama="<?= $escape($namaWaliRow !== '-' ? $namaWaliRow : ''); ?>"
                      data-hp="<?= $escape($noHpRow); ?>"
                      data-pekerjaan="<?= $escape($pekRow); ?>"
                      data-alamat="<?= $escape($alamatRow); ?>"
                      title="Edit Wali Murid"
                    >
                      <i class="bi bi-pencil-square"></i> Edit
                    </button>

                    <form method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus data wali murid ini?');">
                      <?= $tokenCsrf; ?>
                      <input type="hidden" name="aksi" value="hapus_wali_murid">
                      <input type="hidden" name="id" value="<?= $idWaliRow; ?>">
                      <button
                        type="submit"
                        class="btn btn-sm btn-outline-danger fw-semibold rounded-3"
                        title="Hapus Wali Murid"
                      >
                        <i class="bi bi-trash"></i> Hapus
                      </button>
                    </form>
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

<!-- Modal Edit Data Wali Murid -->
<div class="modal fade" id="modalEditWaliMurid" tabindex="-1" aria-labelledby="modalEditWaliMuridLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 rounded-4">
      <form method="POST">
        <?= $tokenCsrf; ?>
        <input type="hidden" name="aksi" value="edit_wali_murid">
        <input type="hidden" name="id" id="editWaliId" value="">

        <div class="modal-header bg-tosca-gradient text-white rounded-top-4">
          <h5 class="modal-title fw-bold" id="modalEditWaliMuridLabel">
            <i class="bi bi-pencil-square me-2"></i>Edit Data Wali Murid
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>

        <div class="modal-body p-4 d-flex flex-column gap-3">
          <div>
            <label for="editKodeWali" class="form-label small fw-semibold text-tosca-dark">ID Wali Murid</label>
            <input type="text" class="form-control rounded-3 bg-light" id="editKodeWali" readonly tabindex="-1">
            <div class="form-text" style="font-size: 0.72rem;">ID Wali Murid dikunci dan tidak dapat diubah.</div>
          </div>

          <div>
            <label for="editNamaWali" class="form-label small fw-semibold text-tosca-dark">
              Nama Lengkap Wali Murid <span class="text-danger">*</span>
            </label>
            <input type="text" class="form-control rounded-3" id="editNamaWali" name="nama_wali" required>
          </div>

          <div class="row g-3">
            <div class="col-sm-6">
              <label for="editNoHpWali" class="form-label small fw-semibold text-tosca-dark">No. HP</label>
              <input type="text" class="form-control rounded-3" id="editNoHpWali" name="no_hp" placeholder="Contoh: 081234567890">
            </div>

            <div class="col-sm-6">
              <label for="editPekerjaanWali" class="form-label small fw-semibold text-tosca-dark">Pekerjaan</label>
              <input type="text" class="form-control rounded-3" id="editPekerjaanWali" name="pekerjaan" placeholder="Opsional">
            </div>
          </div>

          <div>
            <label for="editSiswaWali" class="form-label small fw-semibold text-tosca-dark">Siswa (Anak)</label>
            <select class="form-select rounded-3" id="editSiswaWali" name="siswa_id">
              <option value="0">-- Tidak Ditentukan --</option>
              <?php foreach ($daftarSiswaOpsi as $swOpsi): ?>
                <?php
                $sidOpt  = (int) ($swOpsi['id'] ?? 0);
                $namaOpt = (string) ($swOpsi['nama_siswa'] ?? '-');
                $nisOpt  = trim((string) ($swOpsi['nis'] ?? ''));
                ?>
                <option value="<?= $sidOpt; ?>">
                  <?= $escape($namaOpt . ($nisOpt !== '' ? " ({$nisOpt})" : '')); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="editAlamatWali" class="form-label small fw-semibold text-tosca-dark">Alamat</label>
            <textarea class="form-control rounded-3" id="editAlamatWali" name="alamat" rows="2" placeholder="Alamat wali murid (opsional)"></textarea>
          </div>
        </div>

        <div class="modal-footer border-top-0 px-4 pb-4">
          <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-tosca fw-semibold px-4 rounded-3">
            <i class="bi bi-check-circle me-1"></i> Simpan Perubahan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.btn-edit-wali').forEach(function (btn) {
      btn.addEventListener('click', function () {
        document.getElementById('editWaliId').value = btn.getAttribute('data-id') || '';
        document.getElementById('editKodeWali').value = btn.getAttribute('data-kode-wali') || '';
        document.getElementById('editNamaWali').value = btn.getAttribute('data-nama') || '';
        document.getElementById('editNoHpWali').value = btn.getAttribute('data-hp') || '';
        document.getElementById('editPekerjaanWali').value = btn.getAttribute('data-pekerjaan') || '';
        document.getElementById('editSiswaWali').value = btn.getAttribute('data-siswa-id') || '0';
        document.getElementById('editAlamatWali').value = btn.getAttribute('data-alamat') || '';
      });
    });
  });
</script>