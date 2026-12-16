<?php

declare(strict_types=1);

PerantaraPeran::wajibRole(['admin'], 'index.php');

$guruModel  = new Guru($pdo);
$kelasModel = new Kelas($pdo);
$mapelModel = new MataPelajaran($pdo);

$daftarGuru  = $guruModel->ambilSemua();
$daftarKelas = $kelasModel->ambilSemua();
$daftarMapel = $mapelModel->ambilSemua();

$sqlMengajar = 'SELECT pg.id, g.nama_guru, g.nip, k.nama_kelas, mp.nama_mapel, ta.tahun, s.nama_semester
                FROM penugasan_guru pg
                JOIN guru g ON pg.guru_id = g.id
                JOIN kelas k ON pg.kelas_id = k.id
                JOIN mata_pelajaran mp ON pg.mata_pelajaran_id = mp.id
                JOIN tahun_ajaran ta ON pg.tahun_ajaran_id = ta.id
                JOIN semester s ON pg.semester_id = s.id
                ORDER BY ta.id DESC, s.id DESC, k.nama_kelas ASC, mp.nama_mapel ASC';
$daftarMengajar = $pdo->query($sqlMengajar)->fetchAll();

$sqlWaliKelas = 'SELECT pwk.id, g.nama_guru, g.nip, k.nama_kelas, ta.tahun, s.nama_semester
                 FROM penugasan_wali_kelas pwk
                 JOIN guru g ON pwk.guru_id = g.id
                 JOIN kelas k ON pwk.kelas_id = k.id
                 JOIN tahun_ajaran ta ON pwk.tahun_ajaran_id = ta.id
                 JOIN semester s ON pwk.semester_id = s.id
                 ORDER BY ta.id DESC, s.id DESC, k.nama_kelas ASC';
$daftarWaliKelas = $pdo->query($sqlWaliKelas)->fetchAll();
?>
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Penugasan Guru &amp; Wali Kelas</h1>
    <p class="text-muted small mb-0">Atur penugasan mengajar mata pelajaran dan penetapan wali kelas (bagian dari peran Guru).</p>
  </div>
  <span class="badge rounded-pill text-bg-light border text-tosca-primary px-3 py-2">Periode Aktif</span>
</div>

<div class="row g-4 mb-4">
  <div class="col-12 col-xl-7">
    <div class="card akademika-card h-100">
      <div class="card-body p-4">
        <h2 class="h6 fw-bold text-tosca-dark mb-3">Tambah Penugasan Mengajar</h2>
        <form action="backend/pengolahan/pengendali/admin/PenugasanController.php" method="POST" class="row g-3">
          <?= inputTokenKeamanan(); ?>
          <input type="hidden" name="aksi" value="tambah_mengajar">
          <div class="col-md-4">
            <label class="form-label small fw-medium">Guru</label>
            <select name="guru_id" class="form-select" required>
              <option value="" selected disabled>Pilih guru</option>
              <?php foreach ($daftarGuru as $gr): ?>
                <option value="<?= (int) $gr['id']; ?>"><?= escapeHtml((string) $gr['nama_guru']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-medium">Kelas</label>
            <select name="kelas_id" class="form-select" required>
              <option value="" selected disabled>Pilih kelas</option>
              <?php foreach ($daftarKelas as $kls): ?>
                <option value="<?= (int) $kls['id']; ?>"><?= escapeHtml((string) $kls['nama_kelas']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-medium">Mata Pelajaran</label>
            <select name="mata_pelajaran_id" class="form-select" required>
              <option value="" selected disabled>Pilih mapel</option>
              <?php foreach ($daftarMapel as $mp): ?>
                <option value="<?= (int) $mp['id']; ?>"><?= escapeHtml((string) $mp['nama_mapel']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12 text-end">
            <button type="submit" class="btn btn-tosca">
              <i class="bi bi-plus-circle me-1"></i> Simpan Penugasan Mengajar
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="col-12 col-xl-5">
    <div class="card akademika-card h-100">
      <div class="card-body p-4">
        <h2 class="h6 fw-bold text-tosca-dark mb-3">Tetapkan Wali Kelas</h2>
        <form action="backend/pengolahan/pengendali/admin/PenugasanController.php" method="POST" class="row g-3">
          <?= inputTokenKeamanan(); ?>
          <input type="hidden" name="aksi" value="tetapkan_wali_kelas">
          <div class="col-md-6">
            <label class="form-label small fw-medium">Guru Wali Kelas</label>
            <select name="guru_id" class="form-select" required>
              <option value="" selected disabled>Pilih guru</option>
              <?php foreach ($daftarGuru as $gr): ?>
                <option value="<?= (int) $gr['id']; ?>"><?= escapeHtml((string) $gr['nama_guru']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-medium">Kelas</label>
            <select name="kelas_id" class="form-select" required>
              <option value="" selected disabled>Pilih kelas</option>
              <?php foreach ($daftarKelas as $kls): ?>
                <option value="<?= (int) $kls['id']; ?>"><?= escapeHtml((string) $kls['nama_kelas']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12 text-end">
            <button type="submit" class="btn btn-outline-tosca">
              <i class="bi bi-person-badge me-1"></i> Tetapkan Wali Kelas
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-12 col-xl-7">
    <div class="card akademika-card">
      <div class="card-body p-4">
        <h2 class="h6 fw-bold text-tosca-dark mb-3">Daftar Penugasan Mengajar</h2>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Guru</th>
                <th>Kelas</th>
                <th>Mapel</th>
                <th>Periode</th>
                <th class="text-end">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($daftarMengajar)): ?>
                <tr><td colspan="5" class="text-center text-muted py-3">Belum ada penugasan mengajar.</td></tr>
              <?php else: ?>
                <?php foreach ($daftarMengajar as $m): ?>
                  <tr>
                    <td class="fw-semibold"><?= escapeHtml((string) $m['nama_guru']); ?></td>
                    <td><?= escapeHtml((string) $m['nama_kelas']); ?></td>
                    <td><?= escapeHtml((string) $m['nama_mapel']); ?></td>
                    <td class="small"><?= escapeHtml((string) $m['tahun'] . ' - ' . (string) $m['nama_semester']); ?></td>
                    <td class="text-end">
                      <form action="backend/pengolahan/pengendali/admin/PenugasanController.php" method="POST" class="d-inline" onsubmit="return confirm('Hapus penugasan mengajar ini?');">
                        <?= inputTokenKeamanan(); ?>
                        <input type="hidden" name="aksi" value="hapus_mengajar">
                        <input type="hidden" name="id" value="<?= (int) $m['id']; ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="col-12 col-xl-5">
    <div class="card akademika-card">
      <div class="card-body p-4">
        <h2 class="h6 fw-bold text-tosca-dark mb-3">Daftar Wali Kelas</h2>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Kelas</th>
                <th>Wali Kelas</th>
                <th>Periode</th>
                <th class="text-end">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($daftarWaliKelas)): ?>
                <tr><td colspan="4" class="text-center text-muted py-3">Belum ada wali kelas ditetapkan.</td></tr>
              <?php else: ?>
                <?php foreach ($daftarWaliKelas as $wk): ?>
                  <tr>
                    <td class="fw-semibold"><?= escapeHtml((string) $wk['nama_kelas']); ?></td>
                    <td><?= escapeHtml((string) $wk['nama_guru']); ?></td>
                    <td class="small"><?= escapeHtml((string) $wk['tahun'] . ' - ' . (string) $wk['nama_semester']); ?></td>
                    <td class="text-end">
                      <form action="backend/pengolahan/pengendali/admin/PenugasanController.php" method="POST" class="d-inline" onsubmit="return confirm('Hapus penugasan wali kelas ini?');">
                        <?= inputTokenKeamanan(); ?>
                        <input type="hidden" name="aksi" value="hapus_wali_kelas">
                        <input type="hidden" name="id" value="<?= (int) $wk['id']; ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>