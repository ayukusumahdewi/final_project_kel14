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
        ? (string) escapeHtml($teks)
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

$biodataGuru = [
    'id'            => 0,
    'nama_guru'     => (string) ($namaLengkap ?? ($usernameLogin !== '' ? $usernameLogin : 'Guru')),
    'username'      => $usernameLogin !== '' ? $usernameLogin : '-',
    'nip'           => $usernameLogin !== '' ? $usernameLogin : '-',
    'jenis_kelamin' => '-',
    'no_hp'         => '-',
    'email'         => '-',
    'alamat'        => '-',
];

$pesanEdit = null;

// Cari data awal guru & user
$muatDataGuru = static function () use (
    $pdo,
    $adaTabel,
    $ambilKolom,
    $userIdLogin,
    $usernameLogin,
    &$biodataGuru
): void {
    if ($adaTabel($pdo, 'users') && $userIdLogin > 0) {
        $kolUsers = $ambilKolom($pdo, 'users');
        $kolNamaU = in_array('nama_lengkap', $kolUsers, true)
            ? 'nama_lengkap'
            : (in_array('nama', $kolUsers, true) ? 'nama' : null);
        $kolUserU = in_array('username', $kolUsers, true) ? 'username' : null;
        $kolEmail = in_array('email', $kolUsers, true) ? 'email' : null;

        $selectU = ['`id`'];
        if ($kolNamaU !== null) {
            $selectU[] = "`{$kolNamaU}` AS `nama_user`";
        }
        if ($kolUserU !== null) {
            $selectU[] = "`{$kolUserU}` AS `username_user`";
        }
        if ($kolEmail !== null) {
            $selectU[] = "`{$kolEmail}` AS `email_user`";
        }

        $stmtU = $pdo->prepare('SELECT ' . implode(', ', $selectU) . ' FROM `users` WHERE `id` = :uid LIMIT 1');
        $stmtU->execute([':uid' => $userIdLogin]);
        $rowU = $stmtU->fetch(PDO::FETCH_ASSOC);
        if (is_array($rowU)) {
            if (!empty($rowU['nama_user'])) {
                $biodataGuru['nama_guru'] = (string) $rowU['nama_user'];
            }
            if (!empty($rowU['username_user'])) {
                $biodataGuru['username'] = (string) $rowU['username_user'];
            }
            if (!empty($rowU['email_user'])) {
                $biodataGuru['email'] = (string) $rowU['email_user'];
            }
        }
    }

    if ($adaTabel($pdo, 'guru')) {
        $kolGuru = $ambilKolom($pdo, 'guru');
        $kondisi = [];
        $params  = [];

        if ($userIdLogin > 0 && in_array('user_id', $kolGuru, true)) {
            $kondisi[]      = '`user_id` = :uid';
            $params[':uid'] = $userIdLogin;
        }
        if ($usernameLogin !== '' && in_array('nip', $kolGuru, true)) {
            $kondisi[]      = '`nip` = :nip';
            $params[':nip'] = $usernameLogin;
        }

        if ($kondisi !== []) {
            $stmtG = $pdo->prepare('SELECT * FROM `guru` WHERE ' . implode(' OR ', $kondisi) . ' LIMIT 1');
            $stmtG->execute($params);
            $rowG = $stmtG->fetch(PDO::FETCH_ASSOC);
            if (is_array($rowG)) {
                $biodataGuru['id'] = (int) ($rowG['id'] ?? 0);

                $namaG = trim((string) ($rowG['nama_guru'] ?? ($rowG['nama_lengkap'] ?? ($rowG['nama'] ?? ''))));
                if ($namaG !== '') {
                    $biodataGuru['nama_guru'] = $namaG;
                }

                $nipG = trim((string) ($rowG['nip'] ?? ''));
                if ($nipG !== '') {
                    $biodataGuru['nip'] = $nipG;
                }

                $jkG = strtoupper(trim((string) ($rowG['jenis_kelamin'] ?? '')));
                if ($jkG !== '') {
                    $biodataGuru['jenis_kelamin'] = $jkG;
                }

                $hpG = trim((string) ($rowG['no_hp'] ?? ($rowG['telepon'] ?? ($rowG['hp'] ?? ''))));
                if ($hpG !== '') {
                    $biodataGuru['no_hp'] = $hpG;
                }

                $emailG = trim((string) ($rowG['email'] ?? ''));
                if ($emailG !== '') {
                    $biodataGuru['email'] = $emailG;
                }

                $almtG = trim((string) ($rowG['alamat'] ?? ''));
                if ($almtG !== '') {
                    $biodataGuru['alamat'] = $almtG;
                }
            }
        }
    }
};

try {
    $muatDataGuru();
} catch (Throwable $e) {
    echo '<div class="alert alert-warning rounded-3 small">Info data: ' . $escape($e->getMessage()) . '</div>';
}

// Proses simpan perubahan biodata guru (NIP dikunci, tidak ikut diubah)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['aksi'] ?? '') === 'edit_biodata_guru') {
    $tokenValid = true;
    if (function_exists('validasiTokenKeamanan')) {
        $tokenPost  = isset($_POST['token_keamanan_form']) && is_string($_POST['token_keamanan_form'])
            ? $_POST['token_keamanan_form']
            : null;
        $tokenValid = (bool) validasiTokenKeamanan($tokenPost);
    }

    $namaBaru   = trim((string) ($_POST['nama_guru'] ?? ''));
    $jkBaru     = strtoupper(trim((string) ($_POST['jenis_kelamin'] ?? '')));
    $noHpBaru   = trim((string) ($_POST['no_hp'] ?? ''));
    $emailBaru  = trim((string) ($_POST['email'] ?? ''));
    $alamatBaru = trim((string) ($_POST['alamat'] ?? ''));

    if (!$tokenValid) {
        $pesanEdit = ['tipe' => 'danger', 'teks' => 'Token keamanan form tidak valid. Silakan muat ulang halaman.'];
    } elseif ($namaBaru === '') {
        $pesanEdit = ['tipe' => 'warning', 'teks' => 'Nama Guru wajib diisi.'];
    } elseif ($userIdLogin <= 0 && (int) $biodataGuru['id'] <= 0) {
        $pesanEdit = ['tipe' => 'danger', 'teks' => 'Data akun guru tidak ditemukan.'];
    } else {
        try {
            $pdo->beginTransaction();

            if ($adaTabel($pdo, 'guru')) {
                $kolGuru = $ambilKolom($pdo, 'guru');
                $idGuru  = (int) $biodataGuru['id'];

                $kolNamaG = in_array('nama_guru', $kolGuru, true)
                    ? 'nama_guru'
                    : (in_array('nama_lengkap', $kolGuru, true) ? 'nama_lengkap' : (in_array('nama', $kolGuru, true) ? 'nama' : null));
                $kolHpG   = in_array('no_hp', $kolGuru, true)
                    ? 'no_hp'
                    : (in_array('telepon', $kolGuru, true) ? 'telepon' : (in_array('hp', $kolGuru, true) ? 'hp' : null));

                if ($idGuru > 0) {
                    $setSql = [];
                    $params = [':id' => $idGuru];

                    if ($kolNamaG !== null) {
                        $setSql[]             = "`{$kolNamaG}` = :nama_guru";
                        $params[':nama_guru'] = $namaBaru;
                    }
                    if (in_array('jenis_kelamin', $kolGuru, true)) {
                        $setSql[]      = '`jenis_kelamin` = :jk';
                        $params[':jk'] = in_array($jkBaru, ['L', 'P'], true) ? $jkBaru : null;
                    }
                    if ($kolHpG !== null) {
                        $setSql[]         = "`{$kolHpG}` = :no_hp";
                        $params[':no_hp'] = $noHpBaru !== '' ? $noHpBaru : null;
                    }
                    if (in_array('email', $kolGuru, true)) {
                        $setSql[]         = '`email` = :email';
                        $params[':email'] = $emailBaru !== '' ? $emailBaru : null;
                    }
                    if (in_array('alamat', $kolGuru, true)) {
                        $setSql[]          = '`alamat` = :alamat';
                        $params[':alamat'] = $alamatBaru !== '' ? $alamatBaru : null;
                    }

                    if ($setSql !== []) {
                        $pdo->prepare('UPDATE `guru` SET ' . implode(', ', $setSql) . ' WHERE `id` = :id')
                            ->execute($params);
                    }
                } elseif ($userIdLogin > 0) {
                    $colsIns = [];
                    $valsIns = [];

                    if (in_array('user_id', $kolGuru, true)) {
                        $colsIns[]           = 'user_id';
                        $valsIns[':user_id'] = $userIdLogin;
                    }
                    if ($kolNamaG !== null) {
                        $colsIns[]             = $kolNamaG;
                        $valsIns[':nama_guru'] = $namaBaru;
                    }
                    if (in_array('nip', $kolGuru, true)) {
                        $colsIns[]       = 'nip';
                        $valsIns[':nip'] = $usernameLogin !== '' ? $usernameLogin : null;
                    }
                    if (in_array('jenis_kelamin', $kolGuru, true)) {
                        $colsIns[]      = 'jenis_kelamin';
                        $valsIns[':jk'] = in_array($jkBaru, ['L', 'P'], true) ? $jkBaru : null;
                    }
                    if ($kolHpG !== null) {
                        $colsIns[]         = $kolHpG;
                        $valsIns[':no_hp'] = $noHpBaru !== '' ? $noHpBaru : null;
                    }
                    if (in_array('email', $kolGuru, true)) {
                        $colsIns[]         = 'email';
                        $valsIns[':email'] = $emailBaru !== '' ? $emailBaru : null;
                    }
                    if (in_array('alamat', $kolGuru, true)) {
                        $colsIns[]          = 'alamat';
                        $valsIns[':alamat'] = $alamatBaru !== '' ? $alamatBaru : null;
                    }

                    if ($colsIns !== []) {
                        $placeholders = array_keys($valsIns);
                        $sqlIns       = sprintf(
                            'INSERT INTO `guru` (%s) VALUES (%s)',
                            implode(', ', array_map(static fn(string $c): string => "`{$c}`", $colsIns)),
                            implode(', ', $placeholders)
                        );
                        $pdo->prepare($sqlIns)->execute($valsIns);
                    }
                }
            }

            if ($adaTabel($pdo, 'users') && $userIdLogin > 0) {
                $kolUsers = $ambilKolom($pdo, 'users');
                $setU     = [];
                $paramsU  = [':uid' => $userIdLogin];

                $kolNamaU = in_array('nama_lengkap', $kolUsers, true)
                    ? 'nama_lengkap'
                    : (in_array('nama', $kolUsers, true) ? 'nama' : null);
                if ($kolNamaU !== null) {
                    $setU[]                = "`{$kolNamaU}` = :nama_user";
                    $paramsU[':nama_user'] = $namaBaru;
                }
                if (in_array('email', $kolUsers, true)) {
                    $setU[]                 = '`email` = :email_user';
                    $paramsU[':email_user'] = $emailBaru !== '' ? $emailBaru : null;
                }

                if ($setU !== []) {
                    $pdo->prepare('UPDATE `users` SET ' . implode(', ', $setU) . ' WHERE `id` = :uid')
                        ->execute($paramsU);
                }
            }

            $pdo->commit();
            $_SESSION['nama_lengkap'] = $namaBaru;
            $muatDataGuru();
            $pesanEdit = ['tipe' => 'success', 'teks' => 'Biodata Guru berhasil diperbarui.'];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $pesanEdit = ['tipe' => 'danger', 'teks' => 'Gagal menyimpan biodata guru: ' . $e->getMessage()];
        }
    }
}

$labelJk = match ($biodataGuru['jenis_kelamin']) {
    'L'     => 'Laki-laki (L)',
    'P'     => 'Perempuan (P)',
    default => '-',
};

$nilaiNamaForm   = $biodataGuru['nama_guru'];
$nilaiNipForm    = $biodataGuru['nip'] !== '-' ? $biodataGuru['nip'] : '';
$nilaiJkForm     = in_array($biodataGuru['jenis_kelamin'], ['L', 'P'], true) ? $biodataGuru['jenis_kelamin'] : '';
$nilaiNoHpForm   = $biodataGuru['no_hp'] !== '-' ? $biodataGuru['no_hp'] : '';
$nilaiEmailForm  = $biodataGuru['email'] !== '-' ? $biodataGuru['email'] : '';
$nilaiAlamatForm = $biodataGuru['alamat'] !== '-' ? $biodataGuru['alamat'] : '';
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <?php if ($pesanEdit !== null): ?>
    <div class="alert alert-<?= $escape($pesanEdit['tipe']); ?> alert-dismissible fade show rounded-3 shadow-sm" role="alert">
      <i class="bi bi-info-circle-fill me-2"></i>
      <?= $escape($pesanEdit['teks']); ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
  <?php endif; ?>

  <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div>
        <h1 class="h5 fw-bold mb-0">
          <i class="bi bi-person-vcard-fill me-2"></i>Biodata Guru
        </h1>
        <small class="text-white-50">Informasi profil dan identitas guru terdaftar</small>
      </div>
      <div class="d-flex align-items-center gap-2">
        <button
          type="button"
          class="btn btn-light btn-sm fw-semibold text-tosca-dark rounded-3"
          data-bs-toggle="modal"
          data-bs-target="#modalEditBiodataGuru"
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
            <div class="text-muted small">Nama Guru</div>
            <div class="fw-bold text-tosca-dark fs-5 mt-1"><?= $escape($biodataGuru['nama_guru']); ?></div>
          </div>
        </div>

        <div class="col-12 col-md-6">
          <div class="p-3 border rounded-3 bg-white h-100">
            <div class="text-muted small">NIP / Username Akun</div>
            <div class="fw-bold text-tosca-dark fs-5 mt-1">
              <?= $escape($biodataGuru['nip']); ?>
              <?php if ($biodataGuru['username'] !== '-' && $biodataGuru['username'] !== $biodataGuru['nip']): ?>
                <span class="text-muted small fw-normal">(@<?= $escape($biodataGuru['username']); ?>)</span>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-12 col-md-4">
          <div class="p-3 border rounded-3 bg-white h-100">
            <div class="text-muted small">Jenis Kelamin</div>
            <div class="fw-bold text-tosca-dark fs-6 mt-1"><?= $escape($labelJk); ?></div>
          </div>
        </div>

        <div class="col-12 col-md-4">
          <div class="p-3 border rounded-3 bg-white h-100">
            <div class="text-muted small">No. HP</div>
            <div class="fw-bold text-tosca-dark fs-6 mt-1"><?= $escape($biodataGuru['no_hp']); ?></div>
          </div>
        </div>

        <div class="col-12 col-md-4">
          <div class="p-3 border rounded-3 bg-white h-100">
            <div class="text-muted small">Email</div>
            <div class="fw-bold text-tosca-dark fs-6 mt-1"><?= $escape($biodataGuru['email']); ?></div>
          </div>
        </div>
      </div>

      <div class="p-3 border rounded-3 bg-white">
        <div class="text-muted small">Alamat</div>
        <div class="fw-bold text-tosca-dark fs-6 mt-1"><?= $escape($biodataGuru['alamat']); ?></div>
      </div>
    </div>
  </section>
</div>

<!-- Modal Edit Biodata Guru -->
<div class="modal fade" id="modalEditBiodataGuru" tabindex="-1" aria-labelledby="modalEditBiodataGuruLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 rounded-4">
      <form method="POST">
        <?= $tokenCsrf; ?>
        <input type="hidden" name="aksi" value="edit_biodata_guru">

        <div class="modal-header bg-tosca-gradient text-white rounded-top-4">
          <h5 class="modal-title fw-bold" id="modalEditBiodataGuruLabel">
            <i class="bi bi-pencil-square me-2"></i>Edit Biodata Guru
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>

        <div class="modal-body p-4 d-flex flex-column gap-3">
          <div>
            <label for="editNamaGuru" class="form-label small fw-semibold text-tosca-dark">Nama Guru</label>
            <input type="text" class="form-control" id="editNamaGuru" name="nama_guru" value="<?= $escape($nilaiNamaForm); ?>" required>
          </div>

          <div class="row g-3">
            <div class="col-sm-6">
              <label for="editNipGuru" class="form-label small fw-semibold text-tosca-dark">NIP</label>
              <input
                type="text"
                class="form-control bg-light text-muted"
                id="editNipGuru"
                value="<?= $escape($nilaiNipForm); ?>"
                placeholder="-"
                readonly
                aria-readonly="true"
                style="cursor: not-allowed;"
              >
              <div class="form-text"><i class="bi bi-lock-fill me-1"></i>NIP tidak dapat diubah.</div>
            </div>

            <div class="col-sm-6">
              <label for="editJkGuru" class="form-label small fw-semibold text-tosca-dark">Jenis Kelamin</label>
              <select class="form-select" id="editJkGuru" name="jenis_kelamin">
                <option value="" <?= $nilaiJkForm === '' ? 'selected' : ''; ?>>-- Pilih --</option>
                <option value="L" <?= $nilaiJkForm === 'L' ? 'selected' : ''; ?>>Laki-laki (L)</option>
                <option value="P" <?= $nilaiJkForm === 'P' ? 'selected' : ''; ?>>Perempuan (P)</option>
              </select>
            </div>
          </div>

          <div class="row g-3">
            <div class="col-sm-6">
              <label for="editNoHpGuru" class="form-label small fw-semibold text-tosca-dark">No. HP</label>
              <input type="text" class="form-control" id="editNoHpGuru" name="no_hp" value="<?= $escape($nilaiNoHpForm); ?>" placeholder="Contoh: 081234567890">
            </div>

            <div class="col-sm-6">
              <label for="editEmailGuru" class="form-label small fw-semibold text-tosca-dark">Email</label>
              <input type="email" class="form-control" id="editEmailGuru" name="email" value="<?= $escape($nilaiEmailForm); ?>" placeholder="nama@sekolah.sch.id">
            </div>
          </div>

          <div>
            <label for="editAlamatGuru" class="form-label small fw-semibold text-tosca-dark">Alamat</label>
            <textarea class="form-control" id="editAlamatGuru" name="alamat" rows="2" placeholder="Masukkan alamat lengkap"><?= $escape($nilaiAlamatForm); ?></textarea>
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