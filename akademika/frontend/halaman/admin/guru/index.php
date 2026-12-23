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

$daftarKelas = [];
if ($adaTabel($pdo, 'kelas')) {
    try {
        $kolKls = $ambilKolom($pdo, 'kelas');
        $kolNamaKls = in_array('nama_kelas', $kolKls, true)
            ? '`nama_kelas`'
            : (in_array('nama', $kolKls, true) ? '`nama`' : (in_array('kelas', $kolKls, true) ? '`kelas`' : null));
        if ($kolNamaKls !== null) {
            $stmtKls = $pdo->query("SELECT `id`, {$kolNamaKls} AS `nama_kelas` FROM `kelas` ORDER BY {$kolNamaKls} ASC");
            if ($stmtKls) {
                $daftarKelas = $stmtKls->fetchAll(PDO::FETCH_ASSOC) ?: [];
                usort($daftarKelas, static fn(array $a, array $b): int => strnatcasecmp(
                    (string) ($a['nama_kelas'] ?? ''),
                    (string) ($b['nama_kelas'] ?? '')
                ));
            }
        }
    } catch (Throwable) {
        $daftarKelas = [];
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
        $idGuruMentah  = trim((string) ($_POST['id_guru'] ?? ($_POST['nip'] ?? '')));
        $idGuruInput   = preg_replace('/\s+/', '', $idGuruMentah) ?? '';
        $namaInput     = trim((string) ($_POST['nama_guru'] ?? ''));
        $mapelInput    = trim((string) ($_POST['mata_pelajaran'] ?? ''));
        $jkInput       = strtoupper(trim((string) ($_POST['jenis_kelamin'] ?? '')));
        $noHpInput     = trim((string) ($_POST['no_hp'] ?? ''));
        $alamatInput   = trim((string) ($_POST['alamat'] ?? ''));
        $passwordInput = (string) ($_POST['password'] ?? '');
        $kelasInput    = trim((string) ($_POST['kelas_id'] ?? ''));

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
                    $usernameAkun = $idGuruInput !== ''
                        ? $idGuruInput
                        : ('guru_' . strtolower(preg_replace('/[^a-zA-Z0-9_]+/', '_', $namaInput) ?? 'akun') . '_' . random_int(10, 99));

                    $kolUsers = $ambilKolom($pdo, 'users');
                    $stmtCekU = $pdo->prepare('SELECT `id` FROM `users` WHERE `username` = :u LIMIT 1');
                    $stmtCekU->execute([':u' => $usernameAkun]);
                    $existingUser = $stmtCekU->fetch(PDO::FETCH_ASSOC);

                    if ($existingUser) {
                        $userIdBaru = (int) $existingUser['id'];
                    } else {
                        $pwMentah = $passwordInput !== '' ? $passwordInput : ($idGuruInput !== '' ? $idGuruInput : '123456');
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
                if ($idGuruInput !== '') {
                    if (in_array('nip', $kolGuru, true)) {
                        $kolInsertG[] = '`nip`';
                        $valInsertG[] = ':nip';
                        $paramG[':nip'] = $idGuruInput;
                    } elseif (in_array('nip_guru', $kolGuru, true)) {
                        $kolInsertG[] = '`nip_guru`';
                        $valInsertG[] = ':nip_guru';
                        $paramG[':nip_guru'] = $idGuruInput;
                    } elseif (in_array('kode_guru', $kolGuru, true)) {
                        $kolInsertG[] = '`kode_guru`';
                        $valInsertG[] = ':kode_guru';
                        $paramG[':kode_guru'] = $idGuruInput;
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

                if ($kelasInput !== '' && ctype_digit($kelasInput) && (int) $kelasInput > 0) {
                    if (in_array('kelas_id', $kolGuru, true)) {
                        $kolInsertG[] = '`kelas_id`';
                        $valInsertG[] = ':kelas_id';
                        $paramG[':kelas_id'] = (int) $kelasInput;
                    } elseif (in_array('id_kelas', $kolGuru, true)) {
                        $kolInsertG[] = '`id_kelas`';
                        $valInsertG[] = ':id_kelas';
                        $paramG[':id_kelas'] = (int) $kelasInput;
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
          <label for="idGuruInput" class="form-label small fw-semibold">ID Guru</label>
          <input
            type="text"
            id="idGuruInput"
            name="id_guru"
            class="form-control"
            placeholder="Contoh: G001"
          >
          <div class="form-text" style="font-size: 0.72rem;">
            Dipakai juga sebagai username akun login guru (opsional).
          </div>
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
          <label for="kelasGuru" class="form-label small fw-semibold">Kelas / Rombel</label>
          <select id="kelasGuru" name="kelas_id" class="form-select">
            <option value="">-- Belum Ditentukan --</option>
            <?php foreach ($daftarKelas as $kls): ?>
              <option value="<?= $escape((string) ($kls['id'] ?? '')); ?>">
                <?= $escape((string) ($kls['nama_kelas'] ?? '')); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-12 col-md-4">
          <label for="noHpGuru" class="form-label small fw-semibold">No. HP</label>
          <input type="text" id="noHpGuru" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx">
        </div>

        <div class="col-12 col-md-6">
          <label for="passwordGuru" class="form-label small fw-semibold">Password Awal Akun (Opsional)</label>
          <input type="password" id="passwordGuru" name="password" class="form-control" placeholder="Default: sama dengan ID Guru">
        </div>

        <div class="col-12 col-md-6">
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

  <!-- Kotak Pilihan Data Guru Per Kelas (1, 2, 3, 4, 5, 6) -->
  <div class="card akademika-card">
    <div class="card-body p-4">
      <div class="mb-3 pb-2 border-bottom">
        <h2 class="h5 fw-bold text-tosca-dark mb-0">Data Guru Per Kelas</h2>
        <small class="text-muted">Klik salah satu kotak kelas untuk membuka halaman data guru kelas tersebut beserta rombel A, B, C</small>
      </div>

      <div class="row g-3">
        <?php foreach (['1', '2', '3', '4', '5', '6'] as $tgkAngka): ?>
          <div class="col-6 col-md-4 col-lg-2">
            <a href="index.php?halaman=guru_kelas&amp;tingkat=<?= $tgkAngka; ?>"
               class="card akademika-card akademika-card-hover text-decoration-none h-100 border">
              <div class="card-body p-3 text-center">
                <div class="fw-bold text-tosca-dark fs-5 mb-1">Kelas <?= $tgkAngka; ?></div>
                <div class="small text-muted">Rombel A – C</div>
              </div>
            </a>
          </div>
        <?php endforeach; ?>

        <div class="col-12 col-md-6">
          <a href="index.php?halaman=guru_kelas&amp;tingkat=tanpa_kelas"
             class="btn btn-outline-secondary w-100 py-2">
            <i class="bi bi-folder-x me-1"></i> Lihat Guru Belum Ada Kelas
          </a>
        </div>

        <div class="col-12 col-md-6">
          <a href="index.php?halaman=guru_kelas&amp;tingkat=semua"
             class="btn btn-outline-tosca w-100 py-2">
            <i class="bi bi-person-badge me-1"></i> Lihat Semua Data Guru
          </a>
        </div>
      </div>
    </div>
  </div>
</div>