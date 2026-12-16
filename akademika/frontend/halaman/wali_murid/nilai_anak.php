<?php

declare(strict_types=1);

PerantaraPeran::wajibRole(['wali_murid'], 'index.php');

$waliModel  = new WaliMurid($pdo);
$nilaiModel = new Nilai($pdo);

$profilWali = $waliModel->cariBerdasarkanUserId((int) $_SESSION['user_id']);
$waliId = $profilWali !== null ? (int) $profilWali['id'] : 0;
$daftarAnak = $waliId > 0 ? $waliModel->ambilDaftarAnak($waliId) : [];

$siswaTerpilihId = isset($_GET['siswa_id']) ? (int) $_GET['siswa_id'] : (int) ($daftarAnak[0]['id'] ?? 0);

// Validasi ketat bahwa siswa_id memang terhubung ke wali murid yang sedang login
$anakAktif = null;
foreach ($daftarAnak as $anak) {
    if ((int) $anak['id'] === $siswaTerpilihId) {
        $anakAktif = $anak;
        break;
    }
}

if ($anakAktif === null && !empty($daftarAnak)) {
    $anakAktif = $daftarAnak[0];
    $siswaTerpilihId = (int) $anakAktif['id'];
}

$daftarNilaiAnak = [];
if ($waliId > 0 && $siswaTerpilihId > 0 && $waliModel->punyaAksesSiswa($waliId, $siswaTerpilihId)) {
    $sqlNilaiAnak = 'SELECT n.nilai_tugas, n.nilai_uts, n.nilai_uas, n.nilai_akhir, n.predikat, n.status_kkm,
                            mp.kode_mapel, mp.nama_mapel,
                            k.nama_kelas,
                            ta.tahun, sem.nama_semester
                     FROM nilai n
                     JOIN mata_pelajaran mp ON n.mata_pelajaran_id = mp.id
                     LEFT JOIN kelas k ON n.kelas_id = k.id
                     JOIN tahun_ajaran ta ON n.tahun_ajaran_id = ta.id
                     JOIN semester sem ON n.semester_id = sem.id
                     WHERE n.siswa_id = :siswa_id
                     ORDER BY ta.id DESC, sem.id DESC, mp.nama_mapel ASC';
    $stmtAnak = $pdo->prepare($sqlNilaiAnak);
    $stmtAnak->execute([':siswa_id' => $siswaTerpilihId]);
    $daftarNilaiAnak = $stmtAnak->fetchAll();
}

$statistikAnak = $nilaiModel->hitungRingkasanStatistik($daftarNilaiAnak);
?>
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Nilai &amp; Hasil Belajar Anak</h1>
    <p class="text-muted small mb-0">Lihat nilai tugas, UTS, UAS, nilai akhir, predikat, dan ketuntasan KKM anak Anda.</p>
  </div>
  <div class="d-flex align-items-center gap-2">
    <span class="badge rounded-pill bg-tosca-gradient px-3 py-2">Wali Murid</span>
    <?php if ($anakAktif !== null): ?>
      <button type="button" class="btn btn-outline-tosca btn-sm d-print-none" onclick="window.print()">
        <i class="bi bi-printer me-1"></i> Cetak Ringkasan
      </button>
    <?php endif; ?>
  </div>
</div>

<?php if (empty($daftarAnak)): ?>
  <div class="alert alert-info rounded-3">Belum ada data siswa yang terhubung dengan akun wali murid Anda. Silakan hubungi Admin sekolah.</div>
<?php else: ?>
  <div class="card akademika-card mb-4 d-print-none">
    <div class="card-body p-3 p-md-4">
      <form action="index.php" method="GET" class="row g-3 align-items-end">
        <input type="hidden" name="halaman" value="<?= escapeHtml($halamanAktif); ?>">
        <div class="col-12 col-md-9">
          <label class="form-label small fw-medium mb-1">Pilih Anak</label>
          <select name="siswa_id" class="form-select">
            <?php foreach ($daftarAnak as $anak): ?>
              <option value="<?= (int) $anak['id']; ?>" <?= (int) $anak['id'] === $siswaTerpilihId ? 'selected' : ''; ?>>
                <?= escapeHtml((string) $anak['nama_siswa']); ?> — NIS: <?= escapeHtml((string) $anak['nis']); ?> (<?= escapeHtml((string) ($anak['nama_kelas'] ?? 'Tanpa Kelas')); ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-12 col-md-3">
          <button type="submit" class="btn btn-tosca w-100">Tampilkan Nilai</button>
        </div>
      </form>
    </div>
  </div>

  <?php if ($anakAktif !== null): ?>
    <div class="card akademika-card mb-4">
      <div class="card-body p-4">
        <div class="row g-3 align-items-center">
          <div class="col-12 col-md-6">
            <div class="text-muted small">Nama Siswa</div>
            <div class="h5 fw-bold text-tosca-dark mb-1"><?= escapeHtml((string) $anakAktif['nama_siswa']); ?></div>
            <div class="small text-muted">NIS: <?= escapeHtml((string) $anakAktif['nis']); ?> | Kelas: <?= escapeHtml((string) ($anakAktif['nama_kelas'] ?? '-')); ?></div>
          </div>
          <div class="col-6 col-md-3">
            <div class="border rounded-3 p-3 text-center bg-light bg-opacity-50">
              <div class="text-muted small">Rata-rata Nilai</div>
              <div class="h4 fw-bold text-tosca-dark mb-0"><?= formatAngka($statistikAnak['rata_rata']); ?></div>
            </div>
          </div>
          <div class="col-6 col-md-3">
            <div class="border rounded-3 p-3 text-center bg-light bg-opacity-50">
              <div class="text-muted small">Tercapai KKM</div>
              <div class="h4 fw-bold text-success mb-0"><?= (int) $statistikAnak['mencapai_kkm']; ?> / <?= (int) $statistikAnak['jumlah']; ?></div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="card akademika-card">
      <div class="card-body p-4">
        <h2 class="h6 fw-bold text-tosca-dark mb-3">Rincian Nilai Mata Pelajaran</h2>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>No</th>
                <th>Mata Pelajaran</th>
                <th>Periode</th>
                <th class="text-center">Tugas</th>
                <th class="text-center">UTS</th>
                <th class="text-center">UAS</th>
                <th class="text-center">Nilai Akhir</th>
                <th class="text-center">Predikat</th>
                <th>Status KKM</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($daftarNilaiAnak)): ?>
                <tr><td colspan="9" class="text-center text-muted py-4">Belum ada nilai yang diinput untuk siswa ini.</td></tr>
              <?php else: ?>
                <?php foreach ($daftarNilaiAnak as $idx => $nl): ?>
                  <tr>
                    <td><?= $idx + 1; ?></td>
                    <td class="fw-semibold"><?= escapeHtml((string) $nl['nama_mapel']); ?></td>
                    <td class="small"><?= escapeHtml((string) $nl['tahun'] . ' - ' . (string) $nl['nama_semester']); ?></td>
                    <td class="text-center"><?= formatAngka($nl['nilai_tugas']); ?></td>
                    <td class="text-center"><?= formatAngka($nl['nilai_uts']); ?></td>
                    <td class="text-center"><?= formatAngka($nl['nilai_uas']); ?></td>
                    <td class="text-center fw-bold text-tosca-dark"><?= formatAngka($nl['nilai_akhir']); ?></td>
                    <td class="text-center"><span class="badge text-bg-light border text-tosca-primary"><?= escapeHtml((string) $nl['predikat']); ?></span></td>
                    <td>
                      <?php if ((string) $nl['status_kkm'] === 'Tercapai'): ?>
                        <span class="badge rounded-pill text-bg-success bg-opacity-75">Tercapai</span>
                      <?php else: ?>
                        <span class="badge rounded-pill text-bg-danger bg-opacity-75">Belum Tercapai</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  <?php endif; ?>
<?php endif; ?>