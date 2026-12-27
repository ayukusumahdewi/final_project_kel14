<?php

declare(strict_types=1);

PerantaraPeran::wajibRole(['guru'], 'index.php');

$guruModel  = new Guru($pdo);
$siswaModel = new Siswa($pdo);
$nilaiModel = new Nilai($pdo);

$profilGuru = $guruModel->cariBerdasarkanUserId((int) $_SESSION['user_id']);
$guruId = $profilGuru !== null ? (int) $profilGuru['id'] : 0;

$taId  = (int) ($periodeAktif['tahun_ajaran']['id'] ?? 0);
$semId = (int) ($periodeAktif['semester']['id'] ?? 0);

$semuaPenugasan = $guruId > 0 ? $guruModel->ambilPenugasanMengajar($guruId) : [];
$penugasanAktif = array_values(array_filter(
    $semuaPenugasan,
    static fn(array $p): bool => (int) ($p['tahun_ajaran_id'] ?? $taId) === $taId
        && (int) ($p['semester_id'] ?? $semId) === $semId
));

$kelasTerpilih = isset($_GET['kelas_id']) ? (int) $_GET['kelas_id'] : 0;
$mapelTerpilih = isset($_GET['mapel_id']) ? (int) $_GET['mapel_id'] : 0;

if ($kelasTerpilih === 0 && $mapelTerpilih === 0 && !empty($penugasanAktif)) {
    $kelasTerpilih = (int) $penugasanAktif[0]['kelas_id'];
    $mapelTerpilih = (int) $penugasanAktif[0]['mata_pelajaran_id'];
}

$bolehKelola = $guruId > 0 && $kelasTerpilih > 0 && $mapelTerpilih > 0
    && $guruModel->cekPenugasanMengajar($guruId, $kelasTerpilih, $mapelTerpilih, $taId, $semId);

$daftarSiswa = [];
$petaNilai   = [];

if ($bolehKelola) {
    $daftarSiswa = $siswaModel->ambilSemua(null, $kelasTerpilih);

    $nisKeSiswaId = [];
    foreach ($daftarSiswa as $swItem) {
        $sidItem = (int) ($swItem['id'] ?? 0);
        if ($sidItem > 0) {
            $nisKeSiswaId[(string) $sidItem] = $sidItem;
            $nisBersih = strtoupper(trim((string) ($swItem['nis'] ?? '')));
            if ($nisBersih !== '') {
                $nisKeSiswaId[$nisBersih] = $sidItem;
                if (preg_match('/^NIS[-_]?(\d+)$/i', $nisBersih, $mNis)) {
                    $nisKeSiswaId['NIS-' . str_pad($mNis[1], 3, '0', STR_PAD_LEFT)] = $sidItem;
                    $nisKeSiswaId[(string) (int) $mNis[1]] = $sidItem;
                }
            }
        }
    }

    $sqlNilaiMap = 'SELECT siswa_id, nilai_tugas, nilai_uts, nilai_uas, nilai_akhir, predikat, status_kkm
                    FROM nilai
                    WHERE kelas_id = :kelas_id
                      AND mata_pelajaran_id = :mapel_id';
    $stmtMap = $pdo->prepare($sqlNilaiMap);
    $stmtMap->execute([
        ':kelas_id' => $kelasTerpilih,
        ':mapel_id' => $mapelTerpilih,
    ]);
    foreach ($stmtMap->fetchAll() as $row) {
        $kunciSw = strtoupper(trim((string) ($row['siswa_id'] ?? '')));
        if ($kunciSw !== '' && isset($nisKeSiswaId[$kunciSw])) {
            $petaNilai[$nisKeSiswaId[$kunciSw]] = $row;
        } elseif (ctype_digit($kunciSw)) {
            $petaNilai[(int) $kunciSw] = $row;
        }
    }
}
?>
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 gap-2">
  <div>
    <h1 class="h4 fw-bold text-tosca-dark mb-1">Input &amp; Kelola Nilai</h1>
    <p class="text-muted small mb-0">Nilai akhir, predikat, dan ketuntasan KKM dihitung otomatis saat disimpan.</p>
  </div>
  <span class="badge rounded-pill text-bg-light border text-tosca-primary px-3 py-2">Guru Mata Pelajaran</span>
</div>

<div class="card akademika-card mb-4">
  <div class="card-body p-4">
    <form action="index.php" method="GET" class="row g-3 align-items-end">
      <input type="hidden" name="halaman" value="nilai">
      <div class="col-12 col-md-9">
        <label class="form-label small fw-medium mb-1">Pilih Penugasan Kelas &amp; Mata Pelajaran</label>
        <select id="pilihPenugasan" class="form-select" onchange="pilihKelasMapel(this)">
          <?php if (empty($penugasanAktif)): ?>
            <option value="">Belum ada penugasan mengajar pada periode aktif</option>
          <?php else: ?>
            <?php foreach ($penugasanAktif as $tgs): ?>
              <?php
                $kId = (int) $tgs['kelas_id'];
                $mId = (int) $tgs['mata_pelajaran_id'];
                $selected = ($kId === $kelasTerpilih && $mId === $mapelTerpilih) ? 'selected' : '';
              ?>
              <option value="<?= $kId . ':' . $mId; ?>" <?= $selected; ?>>
                <?= escapeHtml((string) $tgs['nama_kelas'] . ' — ' . (string) $tgs['nama_mapel']); ?>
              </option>
            <?php endforeach; ?>
          <?php endif; ?>
        </select>
        <input type="hidden" name="kelas_id" id="inputKelasId" value="<?= $kelasTerpilih; ?>">
        <input type="hidden" name="mapel_id" id="inputMapelId" value="<?= $mapelTerpilih; ?>">
      </div>
      <div class="col-12 col-md-3">
        <button type="submit" class="btn btn-tosca w-100">
          <i class="bi bi-arrow-repeat me-1"></i> Muat Daftar Siswa
        </button>
      </div>
    </form>
  </div>
</div>

<?php if ($bolehKelola): ?>
  <form action="backend/pengolahan/pengendali/guru/NilaiController.php" method="POST">
    <?= inputTokenKeamanan(); ?>
    <input type="hidden" name="kelas_id" value="<?= $kelasTerpilih; ?>">
    <input type="hidden" name="mata_pelajaran_id" value="<?= $mapelTerpilih; ?>">

    <div class="card akademika-card">
      <div class="card-body p-4">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th style="width: 50px;">No</th>
                <th>NIS / Nama Siswa</th>
                <th style="width: 130px;">Tugas (0-100)</th>
                <th style="width: 130px;">UTS (0-100)</th>
                <th style="width: 130px;">UAS (0-100)</th>
                <th class="text-center">Nilai Akhir</th>
                <th class="text-center">Predikat</th>
                <th>Status KKM</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($daftarSiswa)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">Belum ada siswa di kelas ini.</td></tr>
              <?php else: ?>
                <?php foreach ($daftarSiswa as $idx => $sw): ?>
                  <?php
                    $sId = (int) $sw['id'];
                    $existing = $petaNilai[$sId] ?? null;
                  ?>
                  <tr>
                    <td><?= $idx + 1; ?></td>
                    <td>
                      <div class="fw-semibold"><?= escapeHtml((string) $sw['nama_siswa']); ?></div>
                      <small class="text-muted">NIS: <?= escapeHtml((string) $sw['nis']); ?></small>
                    </td>
                    <td>
                      <input type="number" step="0.01" min="0" max="100" name="nilai[<?= $sId; ?>][tugas]" class="form-control form-control-sm" value="<?= escapeHtml((string) ($existing['nilai_tugas'] ?? '0')); ?>" required>
                    </td>
                    <td>
                      <input type="number" step="0.01" min="0" max="100" name="nilai[<?= $sId; ?>][uts]" class="form-control form-control-sm" value="<?= escapeHtml((string) ($existing['nilai_uts'] ?? '0')); ?>" required>
                    </td>
                    <td>
                      <input type="number" step="0.01" min="0" max="100" name="nilai[<?= $sId; ?>][uas]" class="form-control form-control-sm" value="<?= escapeHtml((string) ($existing['nilai_uas'] ?? '0')); ?>" required>
                    </td>
                    <td class="text-center fw-bold text-tosca-dark">
                      <?= $existing !== null ? formatAngka($existing['nilai_akhir']) : '-'; ?>
                    </td>
                    <td class="text-center">
                      <?= $existing !== null ? '<span class="badge text-bg-light border text-tosca-primary">' . escapeHtml((string) $existing['predikat']) . '</span>' : '-'; ?>
                    </td>
                    <td>
                      <?php if ($existing === null): ?>
                        <span class="text-muted small">Belum dinilai</span>
                      <?php elseif ((string) $existing['status_kkm'] === 'Tercapai'): ?>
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

        <?php if (!empty($daftarSiswa)): ?>
          <div class="mt-4 d-flex justify-content-end">
            <button type="submit" class="btn btn-tosca px-4 py-2 fw-semibold">
              <i class="bi bi-save me-1"></i> Simpan Semua Nilai
            </button>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </form>
<?php else: ?>
  <div class="alert alert-warning rounded-3">Pilih kelas dan mata pelajaran yang ditugaskan kepada Anda untuk mulai menginput nilai.</div>
<?php endif; ?>

<script>
function pilihKelasMapel(el) {
  const bagian = el.value.split(':');
  if (bagian.length === 2) {
    document.getElementById('inputKelasId').value = bagian[0];
    document.getElementById('inputMapelId').value = bagian[1];
  }
}
</script>