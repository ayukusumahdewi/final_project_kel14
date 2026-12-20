<?php

declare(strict_types=1);

$escape = static function (?string $teks): string {
    return function_exists('escapeHtml')
        ? escapeHtml($teks)
        : htmlspecialchars((string) $teks, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$daftarAkunGuru      = isset($daftarAkunGuru) && is_array($daftarAkunGuru) ? $daftarAkunGuru : [];
$daftarAkunWaliMurid = isset($daftarAkunWaliMurid) && is_array($daftarAkunWaliMurid) ? $daftarAkunWaliMurid : [];

if ($daftarAkunGuru === [] && $daftarAkunWaliMurid === [] && isset($daftarAkun) && is_array($daftarAkun)) {
    foreach ($daftarAkun as $akun) {
        $peranStr = strtolower((string) ($akun['peran'] ?? $akun['nama_role'] ?? $akun['role'] ?? ''));
        if (str_contains($peranStr, 'guru')) {
            $daftarAkunGuru[] = $akun;
        } elseif (str_contains($peranStr, 'wali')) {
            $daftarAkunWaliMurid[] = $akun;
        }
    }
}

if (($daftarAkunGuru === [] || $daftarAkunWaliMurid === []) && isset($pdo) && $pdo instanceof PDO) {
    try {
        if ($daftarAkunGuru === []) {
            $stmtGuru = $pdo->query(
                "SELECT DISTINCT u.`id`, u.`username`, u.`nama_lengkap`, u.`status_akun`
                 FROM `users` u
                 LEFT JOIN `user_roles` ur ON ur.`user_id` = u.`id`
                 LEFT JOIN `roles` r ON r.`id` = ur.`role_id`
                 WHERE LOWER(COALESCE(r.`nama_role`, '')) = 'guru'
                 ORDER BY u.`id` DESC"
            );
            if ($stmtGuru) {
                $rowsGuru = $stmtGuru->fetchAll(PDO::FETCH_ASSOC);
                if (is_array($rowsGuru)) {
                    $daftarAkunGuru = $rowsGuru;
                }
            }
        }

        if ($daftarAkunWaliMurid === []) {
            $stmtWali = $pdo->query(
                "SELECT DISTINCT u.`id`, u.`username`, u.`nama_lengkap`, u.`status_akun`
                 FROM `users` u
                 LEFT JOIN `user_roles` ur ON ur.`user_id` = u.`id`
                 LEFT JOIN `roles` r ON r.`id` = ur.`role_id`
                 WHERE LOWER(COALESCE(r.`nama_role`, '')) = 'wali_murid'
                 ORDER BY u.`id` DESC"
            );
            if ($stmtWali) {
                $rowsWali = $stmtWali->fetchAll(PDO::FETCH_ASSOC);
                if (is_array($rowsWali)) {
                    $daftarAkunWaliMurid = $rowsWali;
                }
            }
        }
    } catch (Throwable $e) {
        // Biarkan array kosong jika struktur tabel berbeda
    }
}

$lihatTipe = isset($_GET['lihat']) && in_array($_GET['lihat'], ['guru', 'wali_murid'], true)
    ? (string) $_GET['lihat']
    : '';

$sedangLihatDetail = $lihatTipe !== '';

$renderBadgeStatus = static function (string $status) use ($escape): string {
    $s = strtolower(trim($status));
    if ($s === 'aktif') {
        return '<span class="badge rounded-pill text-bg-success">Aktif</span>';
    }
    if ($s === 'menunggu') {
        return '<span class="badge rounded-pill text-bg-warning text-dark">Menunggu</span>';
    }
    if ($s === 'ditolak') {
        return '<span class="badge rounded-pill text-bg-danger">Ditolak</span>';
    }
    return '<span class="badge rounded-pill text-bg-secondary">' . $escape($status !== '' ? $status : '-') . '</span>';
};

$renderBarisAkun = static function (array $rows, string $tipeRole, string $labelIdentitas, string $labelKosong) use ($escape, $renderBadgeStatus): void {
    if ($rows === []) {
        echo '<tr><td colspan="5" class="text-center text-muted py-4">' . $escape($labelKosong) . '</td></tr>';
        return;
    }

    foreach ($rows as $i => $row) {
        $idAkun     = isset($row['id']) ? (int) $row['id'] : 0;
        $username   = (string) ($row['username'] ?? '');
        $namaLengkp = (string) ($row['nama_lengkap'] ?? '');
        $statusAkun = strtolower(trim((string) ($row['status_akun'] ?? 'aktif')));
        if (!in_array($statusAkun, ['aktif', 'menunggu', 'ditolak'], true)) {
            $statusAkun = 'aktif';
        }
        ?>
        <tr>
          <td class="ps-4"><?= $i + 1; ?></td>
          <td>
            <span class="badge rounded-pill bg-light text-tosca-dark border px-3 py-1.5">
              <?= $escape($username); ?>
            </span>
          </td>
          <td class="fw-semibold"><?= $escape($namaLengkp); ?></td>
          <td><?= $renderBadgeStatus($statusAkun); ?></td>
          <td class="pe-4 text-end">
            <div class="d-inline-flex align-items-center gap-1">
              <button
                type="button"
                class="btn btn-sm btn-outline-primary rounded-3 btn-edit-akun"
                data-bs-toggle="modal"
                data-bs-target="#modalEditAkun"
                data-id="<?= $idAkun; ?>"
                data-role="<?= $escape($tipeRole); ?>"
                data-label-identitas="<?= $escape($labelIdentitas); ?>"
                data-username="<?= $escape($username); ?>"
                data-nama="<?= $escape($namaLengkp); ?>"
                data-status="<?= $escape($statusAkun); ?>"
                title="Edit Akun"
              >
                <i class="bi bi-pencil-square"></i> Edit
              </button>

              <form
                action="backend/pengolahan/admin/hapus_akun_pengguna.php"
                method="POST"
                class="d-inline"
                onsubmit="return confirm('Yakin ingin menghapus akun <?= $escape($username); ?> (<?= $escape($namaLengkp); ?>)?');"
              >
                <?php if (function_exists('inputTokenKeamanan')): ?>
                  <?= inputTokenKeamanan(); ?>
                <?php endif; ?>
                <input type="hidden" name="id" value="<?= $idAkun; ?>">
                <input type="hidden" name="role" value="<?= $escape($tipeRole); ?>">
                <input type="hidden" name="kembali_ke" value="<?= $escape($tipeRole); ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger rounded-3" title="Hapus Akun">
                  <i class="bi bi-trash"></i> Hapus
                </button>
              </form>
            </div>
          </td>
        </tr>
        <?php
    }
};
?>

<style>
  .akun-pilihan-box {
    border: 1px solid var(--ak-border-soft, #bce8e4);
    border-radius: 0.9rem;
    background-color: #ffffff;
    transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
    cursor: pointer;
    text-decoration: none;
    color: var(--ak-teks-gelap, #0b3d3d);
  }
  .akun-pilihan-box:hover,
  .akun-pilihan-box.aktif {
    border-color: var(--ak-teal, #008080);
    box-shadow: 0 8px 20px rgba(0, 128, 128, 0.12);
    transform: translateY(-2px);
    background: linear-gradient(180deg, #ffffff 0%, #effaf9 100%);
  }
</style>

<div class="d-flex flex-column gap-4 ak-reveal">
  <!-- Bagian Buat Akun NIP / NIS (disembunyikan saat melihat detail akun guru / wali murid) -->
  <section id="bagianBuatAkun" class="card akademika-card <?= $sedangLihatDetail ? 'd-none' : ''; ?>">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4 rounded-top-3">
      <h1 class="h5 fw-bold mb-0">
        <i class="bi bi-person-plus-fill me-2"></i>Buat Akun NIP / NIS
      </h1>
    </div>
    <div class="card-body p-4">
      <form action="backend/pengolahan/admin/simpan_akun_pengguna.php" method="POST" class="row g-3">
        <?php if (function_exists('inputTokenKeamanan')): ?>
          <?= inputTokenKeamanan(); ?>
        <?php endif; ?>
        <input type="hidden" name="halaman_asal" value="akun_pengguna">

        <div class="col-md-4">
          <label for="peranAkun" class="form-label small fw-semibold text-tosca-dark">Peran Akun</label>
          <select id="peranAkun" name="role" class="form-select" required>
            <option value="guru">Guru (NIP)</option>
            <option value="wali_murid">Wali Murid (NIS)</option>
          </select>
        </div>

        <div class="col-md-4">
          <label for="usernameNipNis" class="form-label small fw-semibold text-tosca-dark">NIP / NIS (Username)</label>
          <input type="text" id="usernameNipNis" name="username" class="form-control" placeholder="Masukkan NIP atau NIS" required>
        </div>

        <div class="col-md-4">
          <label for="namaLengkapAkun" class="form-label small fw-semibold text-tosca-dark">Nama Lengkap</label>
          <input type="text" id="namaLengkapAkun" name="nama_lengkap" class="form-control" placeholder="Masukkan nama lengkap" required>
        </div>

        <div class="col-md-6">
          <label for="passwordAkun" class="form-label small fw-semibold text-tosca-dark">Password</label>
          <input type="password" id="passwordAkun" name="password" class="form-control" placeholder="Masukkan password awal" required>
        </div>

        <div class="col-md-6 d-flex align-items-end">
          <button type="submit" class="btn btn-tosca fw-semibold px-4 py-2 rounded-3 w-100">
            <i class="bi bi-check-circle me-1"></i> Simpan Akun
          </button>
        </div>
      </form>
    </div>
  </section>

  <!-- Kotak Pilihan Akun Guru & Akun Wali Murid -->
  <section id="bagianPilihanAkun" class="card akademika-card <?= $sedangLihatDetail ? 'd-none' : ''; ?>">
    <div class="card-body p-4">
      <div class="mb-3">
        <h2 class="h5 fw-bold text-tosca-dark mb-1">Data Akun Berdasarkan Peran</h2>
        <p class="text-muted small mb-0">Klik salah satu kotak di bawah untuk menampilkan data akun guru atau wali murid.</p>
      </div>

      <div class="row g-3">
        <div class="col-12 col-md-6">
          <button
            type="button"
            class="akun-pilihan-box w-100 p-4 text-center d-flex flex-column align-items-center justify-content-center gap-1"
            data-buka-tipe="guru"
          >
            <span class="fw-bold fs-4 text-tosca-dark">
              <i class="bi bi-person-workspace me-1"></i> Akun Guru
            </span>
            <span class="text-muted small"><?= count($daftarAkunGuru); ?> Akun Terdaftar &middot; Identitas NIP</span>
          </button>
        </div>

        <div class="col-12 col-md-6">
          <button
            type="button"
            class="akun-pilihan-box w-100 p-4 text-center d-flex flex-column align-items-center justify-content-center gap-1"
            data-buka-tipe="wali_murid"
          >
            <span class="fw-bold fs-4 text-tosca-dark">
              <i class="bi bi-person-hearts me-1"></i> Akun Wali Murid
            </span>
            <span class="text-muted small"><?= count($daftarAkunWaliMurid); ?> Akun Terdaftar &middot; Identitas NIS</span>
          </button>
        </div>
      </div>
    </div>
  </section>

  <!-- Tampilan Data Akun Guru -->
  <section id="viewAkunGuru" class="card akademika-card <?= $lihatTipe === 'guru' ? '' : 'd-none'; ?>">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4 rounded-top-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div>
        <h2 class="h5 fw-bold mb-0">
          <i class="bi bi-person-workspace me-2"></i>Data Akun Guru
        </h2>
        <small class="text-white-50">Daftar akun login guru (NIP / Username)</small>
      </div>
      <div class="d-flex align-items-center gap-2">
        <span class="badge rounded-pill bg-light text-tosca-dark"><?= count($daftarAkunGuru); ?> Akun</span>
        <button type="button" class="btn btn-light btn-sm fw-semibold text-tosca-dark rounded-3 btn-kembali-kotak">
          <i class="bi bi-arrow-left me-1"></i> Kembali ke Kotak
        </button>
      </div>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th class="ps-4" style="width: 60px;">No</th>
              <th>NIP (Username)</th>
              <th>Nama Lengkap</th>
              <th>Status</th>
              <th class="pe-4 text-end" style="width: 170px;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php $renderBarisAkun($daftarAkunGuru, 'guru', 'NIP (Username)', 'Belum ada data akun guru.'); ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>

  <!-- Tampilan Data Akun Wali Murid -->
  <section id="viewAkunWaliMurid" class="card akademika-card <?= $lihatTipe === 'wali_murid' ? '' : 'd-none'; ?>">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4 rounded-top-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div>
        <h2 class="h5 fw-bold mb-0">
          <i class="bi bi-person-hearts me-2"></i>Data Akun Wali Murid
        </h2>
        <small class="text-white-50">Daftar akun login wali murid (NIS / Username)</small>
      </div>
      <div class="d-flex align-items-center gap-2">
        <span class="badge rounded-pill bg-light text-tosca-dark"><?= count($daftarAkunWaliMurid); ?> Akun</span>
        <button type="button" class="btn btn-light btn-sm fw-semibold text-tosca-dark rounded-3 btn-kembali-kotak">
          <i class="bi bi-arrow-left me-1"></i> Kembali ke Kotak
        </button>
      </div>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th class="ps-4" style="width: 60px;">No</th>
              <th>NIS (Username)</th>
              <th>Nama Lengkap</th>
              <th>Status</th>
              <th class="pe-4 text-end" style="width: 170px;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php $renderBarisAkun($daftarAkunWaliMurid, 'wali_murid', 'NIS (Username)', 'Belum ada data akun wali murid.'); ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</div>

<!-- Modal Edit Akun -->
<div class="modal fade" id="modalEditAkun" tabindex="-1" aria-labelledby="modalEditAkunLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 rounded-4">
      <form action="backend/pengolahan/admin/edit_akun_pengguna.php" method="POST">
        <?php if (function_exists('inputTokenKeamanan')): ?>
          <?= inputTokenKeamanan(); ?>
        <?php endif; ?>
        <input type="hidden" name="id" id="editAkunId" value="">
        <input type="hidden" name="role" id="editAkunRole" value="">
        <input type="hidden" name="kembali_ke" id="editAkunKembaliKe" value="">

        <div class="modal-header bg-tosca-gradient text-white rounded-top-4">
          <h5 class="modal-title fw-bold" id="modalEditAkunLabel">
            <i class="bi bi-pencil-square me-2"></i>Edit Akun
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>

        <div class="modal-body p-4 d-flex flex-column gap-3">
          <div>
            <label for="editUsername" class="form-label small fw-semibold text-tosca-dark" id="labelEditUsername">NIP / NIS (Username)</label>
            <input type="text" class="form-control" name="username" id="editUsername" required>
          </div>

          <div>
            <label for="editNamaLengkap" class="form-label small fw-semibold text-tosca-dark">Nama Lengkap</label>
            <input type="text" class="form-control" name="nama_lengkap" id="editNamaLengkap" required>
          </div>

          <div>
            <label for="editStatusAkun" class="form-label small fw-semibold text-tosca-dark">Status Akun</label>
            <select class="form-select" name="status_akun" id="editStatusAkun" required>
              <option value="aktif">Aktif</option>
              <option value="menunggu">Menunggu</option>
              <option value="ditolak">Ditolak</option>
            </select>
          </div>

          <div>
            <label for="editPasswordBaru" class="form-label small fw-semibold text-tosca-dark">Password Baru (Opsional)</label>
            <input type="password" class="form-control" name="password_baru" id="editPasswordBaru" placeholder="Kosongkan jika tidak ingin mengganti password">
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
    const bagianBuat = document.getElementById('bagianBuatAkun');
    const bagianKotak = document.getElementById('bagianPilihanAkun');
    const viewGuru = document.getElementById('viewAkunGuru');
    const viewWali = document.getElementById('viewAkunWaliMurid');
    const tombolBuka = document.querySelectorAll('[data-buka-tipe]');
    const tombolKembali = document.querySelectorAll('.btn-kembali-kotak');

    const tampilkanTipe = (tipe) => {
      if (bagianBuat) bagianBuat.classList.add('d-none');
      if (bagianKotak) bagianKotak.classList.add('d-none');
      if (viewGuru) viewGuru.classList.toggle('d-none', tipe !== 'guru');
      if (viewWali) viewWali.classList.toggle('d-none', tipe !== 'wali_murid');
    };

    const tampilkanKotak = () => {
      if (viewGuru) viewGuru.classList.add('d-none');
      if (viewWali) viewWali.classList.add('d-none');
      if (bagianBuat) bagianBuat.classList.remove('d-none');
      if (bagianKotak) bagianKotak.classList.remove('d-none');
    };

    tombolBuka.forEach((btn) => {
      btn.addEventListener('click', () => {
        const tipe = btn.getAttribute('data-buka-tipe');
        if (tipe) tampilkanTipe(tipe);
      });
    });

    tombolKembali.forEach((btn) => {
      btn.addEventListener('click', tampilkanKotak);
    });

    document.querySelectorAll('.btn-edit-akun').forEach((btn) => {
      btn.addEventListener('click', () => {
        const id = btn.getAttribute('data-id') || '';
        const role = btn.getAttribute('data-role') || '';
        const labelIdentitas = btn.getAttribute('data-label-identitas') || 'NIP / NIS (Username)';
        const username = btn.getAttribute('data-username') || '';
        const nama = btn.getAttribute('data-nama') || '';
        const status = btn.getAttribute('data-status') || 'aktif';

        document.getElementById('editAkunId').value = id;
        document.getElementById('editAkunRole').value = role;
        document.getElementById('editAkunKembaliKe').value = role;
        document.getElementById('labelEditUsername').textContent = labelIdentitas;
        document.getElementById('editUsername').value = username;
        document.getElementById('editNamaLengkap').value = nama;
        document.getElementById('editStatusAkun').value = status;
        document.getElementById('editPasswordBaru').value = '';
      });
    });
  });
</script>