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
if ($adaTabel($pdo, 'mata_pelajaran')) {
    try {
        $kolMp = $ambilKolom($pdo, 'mata_pelajaran');
        $kolNamaMp = in_array('nama_mapel', $kolMp, true)
            ? '`nama_mapel`'
            : (in_array('nama_mata_pelajaran', $kolMp, true) ? '`nama_mata_pelajaran`' : (in_array('nama', $kolMp, true) ? '`nama`' : null));
        if ($kolNamaMp !== null) {
            $stmtMp = $pdo->query("SELECT `id`, {$kolNamaMp} AS `nama_mapel` FROM `mata_pelajaran`");
            if ($stmtMp) {
                foreach ($stmtMp->fetchAll(PDO::FETCH_ASSOC) as $rm) {
                    $mapelById[(int) ($rm['id'] ?? 0)] = trim((string) ($rm['nama_mapel'] ?? ''));
                }
            }
        }
    } catch (Throwable) {
        $mapelById = [];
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
?>

<div class="d-flex flex-column gap-4 ak-reveal">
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