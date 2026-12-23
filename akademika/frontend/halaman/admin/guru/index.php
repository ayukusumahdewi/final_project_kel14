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

$mapelById = [];
$daftarMapel = [];
if ($adaTabel($pdo, 'mata_pelajaran')) {
    try {
        $kolMp = $ambilKolom($pdo, 'mata_pelajaran');
        $kolNamaMp = in_array('nama_mapel', $kolMp, true)
            ? '`nama_mapel`'
            : (in_array('nama_mata_pelajaran', $kolMp, true) ? '`nama_mata_pelajaran`' : (in_array('nama', $kolMp, true) ? '`nama`' : null));
        if ($kolNamaMp !== null) {
            $stmtMp = $pdo->query("SELECT `id`, {$kolNamaMp} AS `nama_mapel` FROM `mata_pelajaran` ORDER BY {$kolNamaMp} ASC");
            if ($stmtMp) {
                foreach ($stmtMp->fetchAll(PDO::FETCH_ASSOC) as $rm) {
                    $idMp = (int) ($rm['id'] ?? 0);
                    $nmMp = trim((string) ($rm['nama_mapel'] ?? ''));
                    if ($nmMp !== '') {
                        $mapelById[$idMp] = $nmMp;
                        $daftarMapel[] = ['id' => $idMp, 'nama_mapel' => $nmMp];
                    }
                }
            }
        }
    } catch (Throwable) {
        $mapelById = [];
        $daftarMapel = [];
    }
}

$pesanAksi = null;
$tipePesan = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['aksi'] ?? '') === 'tambah_guru') {
    $tokenValid = true;
    if (function_exists('validasiTokenKeamanan')) {
        $tokenPost = isset($_POST['token_keamanan_form']) && is_string($_POST['token_keamanan_form'])
            ? $_POST['token_keamanan_form']
            : null;
        $tokenValid = (bool) validasiTokenKeamanan($tokenPost);
    }

    if (!$tokenValid) {
        $pesanAksi = 'Token keamanan tidak valid. Silakan muat ulang halaman dan coba lagi.';
        $tipePesan = 'danger';
    } else {
        $nipInput      = trim((string) ($_POST['nip'] ?? ''));
        $namaInput     = trim((string) ($_POST['nama_guru'] ?? ''));
        $mapelInput    = trim((string) ($_POST['mata_pelajaran'] ?? ''));
        $jkInput       = strtoupper(trim((string) ($_POST['jenis_kelamin'] ?? '')));
        $noHpInput     = trim((string) ($_POST['no_hp'] ?? ''));
        $alamatInput   = trim((string) ($_POST['alamat'] ?? ''));
        $passwordInput = (string) ($_POST['password'] ?? '');

        if ($namaInput === '' || !in_array($jkInput, ['L', 'P'], true)) {
            $pesanAksi = 'Nama guru dan jenis kelamin (L/P) wajib diisi.';
            $tipePesan = 'danger';
        } elseif (!$adaTabel($pdo, 'guru')) {
            $pesanAksi = 'Tabel guru belum tersedia di database.';
            $tipePesan = 'danger';
        } else {
            try {
                $pdo->beginTransaction();

                $kolGuru = $ambilKolom($pdo, 'guru');
                $userIdBaru = null;

                if ($adaTabel($pdo, 'users') && in_array('user_id', $kolGuru, true)) {
                    $usernameAkun = $nipInput !== ''
                        ? $nipInput
                        : strtolower(preg_replace('/[^a-zA-Z0-9_]+/', '_', $namaInput) ?? 'guru') . '_' . random_int(10, 99);

                    $kolUsers = $ambilKolom($pdo, 'users');
                    $stmtCekU = $pdo->prepare('SELECT `id` FROM `users` WHERE `username` = :u LIMIT 1');
                    $stmtCekU->execute([':u' => $usernameAkun]);
                    $existingUser = $stmtCekU->fetch(PDO::FETCH_ASSOC);

                    if ($existingUser) {
                        $userIdBaru = (int) $existingUser['id'];
                    } else {
                        $pwMentah = $passwordInput !== '' ? $passwordInput : ($nipInput !== '' ? $nipInput : '123456');
                        $pwHash   = password_hash($pwMentah, PASSWORD_DEFAULT);

                        $kolInsertU = [];
                        $valInsertU = [];
                        $paramU     = [];

                        if (in_array('username', $kolUsers, true)) {
                            $kolInsertU[] = '`username`';
                            $valInsertU[] = ':username';
                            $paramU[':username'] = $usernameAkun;
                        }
                        if (in_array('password', $kolUsers, true)) {
                            $kolInsertU[] = '`password`';
                            $valInsertU[] = ':password';
                            $paramU[':password'] = $pwHash;
                        }
                        if (in_array('nama_lengkap', $kolUsers, true)) {
                            $kolInsertU[] = '`nama_lengkap`';
                            $valInsertU[] = ':nama_lengkap';
                            $paramU[':nama_lengkap'] = $namaInput;
                        }
                        if (in_array('role', $kolUsers, true)) {
                            $kolInsertU[] = '`role`';
                            $valInsertU[] = ':role';
                            $paramU[':role'] = 'guru';
                        }
                        if (in_array('role_aktif', $kolUsers, true)) {
                            $kolInsertU[] = '`role_aktif`';
                            $valInsertU[] = ':role_aktif';
                            $paramU[':role_aktif'] = 'guru';
                        }
                        if (in_array('daftar_role', $kolUsers, true)) {
                            $kolInsertU[] = '`daftar_role`';
                            $valInsertU[] = ':daftar_role';
                            $paramU[':daftar_role'] = 'guru';
                        }
                        if (in_array('status_akun', $kolUsers, true)) {
                            $kolInsertU[] = '`status_akun`';
                            $valInsertU[] = ':status_akun';
                            $paramU[':status_akun'] = 'aktif';
                        }

                        if ($kolInsertU !== []) {
                            $sqlU = 'INSERT INTO `users` (' . implode(', ', $kolInsertU) . ') VALUES (' . implode(', ', $valInsertU) . ')';
                            $stmtInsU = $pdo->prepare($sqlU);
                            $stmtInsU->execute($paramU);
                            $userIdBaru = (int) $pdo->lastInsertId();
                        }
                    }
                }

                $kolInsertG = [];
                $valInsertG = [];
                $paramG     = [];

                if ($userIdBaru !== null && in_array('user_id', $kolGuru, true)) {
                    $kolInsertG[] = '`user_id`';
                    $valInsertG[] = ':user_id';
                    $paramG[':user_id'] = $userIdBaru;
                }
                if ($nipInput !== '') {
                    if (in_array('nip', $kolGuru, true)) {
                        $kolInsertG[] = '`nip`';
                        $valInsertG[] = ':nip';
                        $paramG[':nip'] = $nipInput;
                    } elseif (in_array('nip_guru', $kolGuru, true)) {
                        $kolInsertG[] = '`nip_guru`';
                        $valInsertG[] = ':nip_guru';
                        $paramG[':nip_guru'] = $nipInput;
                    }
                }

                if (in_array('nama_guru', $kolGuru, true)) {
                    $kolInsertG[] = '`nama_guru`';
                    $valInsertG[] = ':nama_guru';
                    $paramG[':nama_guru'] = $namaInput;
                } elseif (in_array('nama_lengkap', $kolGuru, true)) {
                    $kolInsertG[] = '`nama_lengkap`';
                    $valInsertG[] = ':nama_lengkap';
                    $paramG[':nama_lengkap'] = $namaInput;
                }

                if (in_array('jenis_kelamin', $kolGuru, true)) {
                    $kolInsertG[] = '`jenis_kelamin`';
                    $valInsertG[] = ':jenis_kelamin';
                    $paramG[':jenis_kelamin'] = $jkInput;
                } elseif (in_array('jk', $kolGuru, true)) {
                    $kolInsertG[] = '`jk`';
                    $valInsertG[] = ':jk';
                    $paramG[':jk'] = $jkInput;
                }

                if ($mapelInput !== '') {
                    if (in_array('mata_pelajaran', $kolGuru, true)) {
                        $kolInsertG[] = '`mata_pelajaran`';
                        $valInsertG[] = ':mata_pelajaran';
                        $paramG[':mata_pelajaran'] = $mapelInput;
                    } elseif (in_array('mapel', $kolGuru, true)) {
                        $kolInsertG[] = '`mapel`';
                        $valInsertG[] = ':mapel';
                        $paramG[':mapel'] = $mapelInput;
                    }

                    $idMapelCocok = array_search($mapelInput, $mapelById, true);
                    if ($idMapelCocok !== false) {
                        if (in_array('mata_pelajaran_id', $kolGuru, true)) {
                            $kolInsertG[] = '`mata_pelajaran_id`';
                            $valInsertG[] = ':mata_pelajaran_id';
                            $paramG[':mata_pelajaran_id'] = (int) $idMapelCocok;
                        } elseif (in_array('mapel_id', $kolGuru, true)) {
                            $kolInsertG[] = '`mapel_id`';
                            $valInsertG[] = ':mapel_id';
                            $paramG[':mapel_id'] = (int) $idMapelCocok;
                        }
                    }
                }

                if (in_array('no_hp', $kolGuru, true)) {
                    $kolInsertG[] = '`no_hp`';
                    $valInsertG[] = ':no_hp';
                    $paramG[':no_hp'] = $noHpInput;
                } elseif (in_array('telepon', $kolGuru, true)) {
                    $kolInsertG[] = '`telepon`';
                    $valInsertG[] = ':telepon';
                    $paramG[':telepon'] = $noHpInput;
                }

                if (in_array('alamat', $kolGuru, true)) {
                    $kolInsertG[] = '`alamat`';
                    $valInsertG[] = ':alamat';
                    $paramG[':alamat'] = $alamatInput;
                }

                if ($kolInsertG === []) {
                    throw new RuntimeException('Struktur kolom tabel guru tidak dikenali.');
                }

                $sqlG = 'INSERT INTO `guru` (' . implode(', ', $kolInsertG) . ') VALUES (' . implode(', ', $valInsertG) . ')';
                $stmtInsG = $pdo->prepare($sqlG);
                $stmtInsG->execute($paramG);

                $pdo->commit();
                $pesanAksi = 'Data guru berhasil ditambahkan.';
                $tipePesan = 'success';
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $pesanAksi = 'Gagal menambah data guru: ' . $e->getMessage();
                $tipePesan = 'danger';
            }
        }
    }
}

$daftarGuru = [];
if ($adaTabel($pdo, 'guru')) {
    try {
        $kolGuru = $ambilKolom($pdo, 'guru');
        $hasUsers = $adaTabel($pdo, 'users');
        $kolUsers = $hasUsers ? $ambilKolom($pdo, 'users') : [];

        $selectParts = ['g.`id`'];
        if (in_array('user_id', $kolGuru, true)) {
            $selectParts[] = 'g.`user_id`';
        }
        if (in_array('nip', $kolGuru, true)) {
            $selectParts[] = 'g.`nip`';
        } elseif (in_array('nip_guru', $kolGuru, true)) {
            $selectParts[] = 'g.`nip_guru` AS `nip`';
        } else {
            $selectParts[] = "'' AS `nip`";
        }

        if ($hasUsers && in_array('username', $kolUsers, true) && in_array('user_id', $kolGuru, true)) {
            $selectParts[] = 'u.`username`';
        } else {
            $selectParts[] = "'' AS `username`";
        }

        if (in_array('nama_guru', $kolGuru, true)) {
            $selectParts[] = 'g.`nama_guru`';
        } elseif ($hasUsers && in_array('nama_lengkap', $kolUsers, true) && in_array('user_id', $kolGuru, true)) {
            $selectParts[] = 'u.`nama_lengkap` AS `nama_guru`';
        } else {
            $selectParts[] = "'' AS `nama_guru`";
        }

        if (in_array('jenis_kelamin', $kolGuru, true)) {
            $selectParts[] = 'g.`jenis_kelamin`';
        } elseif (in_array('jk', $kolGuru, true)) {
            $selectParts[] = 'g.`jk` AS `jenis_kelamin`';
        } else {
            $selectParts[] = "'' AS `jenis_kelamin`";
        }

        if (in_array('no_hp', $kolGuru, true)) {
            $selectParts[] = 'g.`no_hp`';
        } elseif (in_array('telepon', $kolGuru, true)) {
            $selectParts[] = 'g.`telepon` AS `no_hp`';
        } else {
            $selectParts[] = "'' AS `no_hp`";
        }

        if (in_array('alamat', $kolGuru, true)) {
            $selectParts[] = 'g.`alamat`';
        } else {
            $selectParts[] = "'' AS `alamat`";
        }

        if (in_array('mata_pelajaran', $kolGuru, true)) {
            $selectParts[] = 'g.`mata_pelajaran`';
        } elseif (in_array('mapel', $kolGuru, true)) {
            $selectParts[] = 'g.`mapel` AS `mata_pelajaran`';
        } else {
            $selectParts[] = "'' AS `mata_pelajaran`";
        }

        if (in_array('mata_pelajaran_id', $kolGuru, true)) {
            $selectParts[] = 'g.`mata_pelajaran_id`';
        } elseif (in_array('mapel_id', $kolGuru, true)) {
            $selectParts[] = 'g.`mapel_id` AS `mata_pelajaran_id`';
        } else {
            $selectParts[] = '0 AS `mata_pelajaran_id`';
        }

        $sql = 'SELECT ' . implode(', ', $selectParts) . ' FROM `guru` g';
        if ($hasUsers && in_array('user_id', $kolGuru, true)) {
            $sql .= ' LEFT JOIN `users` u ON u.`id` = g.`user_id`';
        }
        $sql .= ' ORDER BY g.`id` ASC';

        $stmt = $pdo->query($sql);
        $daftarGuru = $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
    } catch (Throwable $e) {
        echo '<div class="alert alert-danger rounded-3 small">Gagal memuat data guru: ' . $escape($e->getMessage()) . '</div>';
        $daftarGuru = [];
    }
}

$tokenForm = function_exists('inputTokenKeamanan') ? inputTokenKeamanan() : '';
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <?php if ($pesanAksi !== null): ?>
    <div class="alert alert-<?= $escape($tipePesan); ?> rounded-3 mb-0" role="alert">
      <?= $escape($pesanAksi); ?>
    </div>
  <?php endif; ?>

  <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4">
      <h2 class="h6 fw-bold mb-0">
        <i class="bi bi-person-plus me-2"></i>Tambah Data Guru
      </h2>
    </div>

    <div class="card-body p-4">
      <form action="index.php?halaman=guru" method="POST" class="row g-3">
        <?= $tokenForm; ?>
        <input type="hidden" name="aksi" value="tambah_guru">

        <div class="col-12 col-md-4">
          <label for="nipGuru" class="form-label small fw-semibold">NIP / Username</label>
          <input type="text" id="nipGuru" name="nip" class="form-control" placeholder="Contoh: 113234">
        </div>

        <div class="col-12 col-md-5">
          <label for="namaGuru" class="form-label small fw-semibold">Nama Guru <span class="text-danger">*</span></label>
          <input type="text" id="namaGuru" name="nama_guru" class="form-control" required placeholder="Masukkan nama lengkap guru">
        </div>

        <div class="col-12 col-md-3">
          <label for="jkGuru" class="form-label small fw-semibold">Jenis Kelamin <span class="text-danger">*</span></label>
          <select id="jkGuru" name="jenis_kelamin" class="form-select" required>
            <option value="">-- Pilih --</option>
            <option value="L">L</option>
            <option value="P">P</option>
          </select>
        </div>

        <div class="col-12 col-md-4">
          <label for="mapelGuru" class="form-label small fw-semibold">Mata Pelajaran</label>
          <input type="text" id="mapelGuru" name="mata_pelajaran" list="daftarMapelGuru" class="form-control" placeholder="Contoh: Matematika">
          <?php if ($daftarMapel !== []): ?>
            <datalist id="daftarMapelGuru">
              <?php foreach ($daftarMapel as $mp): ?>
                <option value="<?= $escape((string) $mp['nama_mapel']); ?>"></option>
              <?php endforeach; ?>
            </datalist>
          <?php endif; ?>
        </div>

        <div class="col-12 col-md-4">
          <label for="noHpGuru" class="form-label small fw-semibold">No. HP</label>
          <input type="text" id="noHpGuru" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx">
        </div>

        <div class="col-12 col-md-4">
          <label for="passwordGuru" class="form-label small fw-semibold">Password Awal Akun (Opsional)</label>
          <input type="password" id="passwordGuru" name="password" class="form-control" placeholder="Default: sama dengan NIP">
        </div>

        <div class="col-12">
          <label for="alamatGuru" class="form-label small fw-semibold">Alamat</label>
          <input type="text" id="alamatGuru" name="alamat" class="form-control" placeholder="Masukkan alamat">
        </div>

        <div class="col-12 d-flex justify-content-end gap-2 pt-1">
          <button type="submit" class="btn btn-tosca fw-semibold px-4">
            <i class="bi bi-save me-1"></i> Simpan Data Guru
          </button>
        </div>
      </form>
    </div>
  </section>

  <section class="card akademika-card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <h1 class="h5 fw-bold mb-0">
        <i class="bi bi-person-badge me-2"></i>Data Guru Terdaftar
      </h1>
      <span class="badge rounded-pill bg-light text-tosca-dark px-3 py-2 fw-semibold">
        <?= count($daftarGuru); ?> Guru
      </span>
    </div>

    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th class="ps-4" style="width: 60px;">No</th>
              <th>NIP / Username</th>
              <th>Nama Guru</th>
              <th>Mata Pelajaran</th>
              <th>Jenis Kelamin</th>
              <th>No. HP</th>
              <th class="pe-4">Alamat</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($daftarGuru === []): ?>
              <tr>
                <td colspan="7" class="text-center text-muted py-4">Belum ada data guru terdaftar.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($daftarGuru as $i => $g): ?>
                <?php
                $identitas = trim((string) ($g['nip'] ?? ''));
                if ($identitas === '') {
                    $identitas = trim((string) ($g['username'] ?? ''));
                }
                if ($identitas === '') {
                    $identitas = '-';
                }

                $namaGuru = trim((string) ($g['nama_guru'] ?? ''));
                if ($namaGuru === '') {
                    $namaGuru = '-';
                }

                $mapelTampil = trim((string) ($g['mata_pelajaran'] ?? ''));
                $mpId = (int) ($g['mata_pelajaran_id'] ?? 0);
                if ($mapelTampil === '' && $mpId > 0 && isset($mapelById[$mpId]) && $mapelById[$mpId] !== '') {
                    $mapelTampil = $mapelById[$mpId];
                } elseif ($mapelTampil !== '' && ctype_digit($mapelTampil) && isset($mapelById[(int) $mapelTampil]) && $mapelById[(int) $mapelTampil] !== '') {
                    $mapelTampil = $mapelById[(int) $mapelTampil];
                }
                if ($mapelTampil === '') {
                    $mapelTampil = '-';
                }

                $jk = trim((string) ($g['jenis_kelamin'] ?? ''));
                $noHp = trim((string) ($g['no_hp'] ?? ''));
                $alamat = trim((string) ($g['alamat'] ?? ''));
                ?>
                <tr>
                  <td class="ps-4"><?= $i + 1; ?></td>
                  <td class="fw-bold"><?= $escape($identitas); ?></td>
                  <td class="fw-semibold text-tosca-dark"><?= $escape($namaGuru); ?></td>
                  <td><?= $escape($mapelTampil); ?></td>
                  <td><?= $escape($jk !== '' ? $jk : '-'); ?></td>
                  <td><?= $escape($noHp !== '' ? $noHp : '-'); ?></td>
                  <td class="pe-4"><?= $escape($alamat !== '' ? $alamat : '-'); ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</div>