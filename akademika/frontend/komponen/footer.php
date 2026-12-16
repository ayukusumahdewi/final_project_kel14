<?php

declare(strict_types=1);
<<<<<<< HEAD

require_once __DIR__ . '/../../backend/pengolahan/konfigurasi/Database.php';
require_once __DIR__ . '/../../backend/pengolahan/kelas/Guru.php';

$halamanAktif = $halamanAktif ?? 'dashboard';
$punyaAksesWaliKelas = false;

if ($roleAktif === 'guru' && !empty($_SESSION['user_id'])) {
    $dbSidebar = new Database();
    $guruSidebarModel = new Guru($dbSidebar->getKoneksi());
    $profilGuruSidebar = $guruSidebarModel->cariBerdasarkanUserId((int) $_SESSION['user_id']);
    if ($profilGuruSidebar !== null) {
        $punyaAksesWaliKelas = $guruSidebarModel->adalahWaliKelas((int) $profilGuruSidebar['id']);
    }
}

$renderIsiSidebar = static function () use ($roleAktif, $halamanAktif, $punyaAksesWaliKelas): void {
    ?>
    <div class="p-3 border-bottom border-white border-opacity-10">
      <div class="d-flex align-items-center gap-2">
        <div class="rounded-3 bg-white bg-opacity-10 p-2 text-white">
          <i class="bi bi-mortarboard-fill fs-4"></i>
        </div>
        <div>
          <div class="fw-bold tracking-wide">AKADEMIKA</div>
          <small class="text-white-50" style="font-size: 0.72rem;">Sistem Nilai Siswa</small>
        </div>
      </div>
    </div>

    <div class="p-3 overflow-y-auto">
      <ul class="nav flex-column">
        <li class="nav-item">
          <a class="nav-link <?= $halamanAktif === 'dashboard' ? 'active' : ''; ?>" href="index.php?halaman=dashboard">
            <i class="bi bi-speedometer2 me-2"></i> Dashboard
          </a>
        </li>

        <?php if ($roleAktif === 'admin'): ?>
          <li class="mt-3 mb-1 px-2 text-uppercase text-white-50 fw-semibold" style="font-size: 0.7rem;">Data Akademik</li>
          <li class="nav-item">
            <a class="nav-link <?= $halamanAktif === 'siswa' ? 'active' : ''; ?>" href="index.php?halaman=siswa">
              <i class="bi bi-people me-2"></i> Data Siswa
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $halamanAktif === 'guru' ? 'active' : ''; ?>" href="index.php?halaman=guru">
              <i class="bi bi-person-workspace me-2"></i> Data Guru
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $halamanAktif === 'wali_murid' ? 'active' : ''; ?>" href="index.php?halaman=wali_murid">
              <i class="bi bi-person-heart me-2"></i> Data Wali Murid
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $halamanAktif === 'kelas' ? 'active' : ''; ?>" href="index.php?halaman=kelas">
              <i class="bi bi-building me-2"></i> Data Kelas
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $halamanAktif === 'mata_pelajaran' ? 'active' : ''; ?>" href="index.php?halaman=mata_pelajaran">
              <i class="bi bi-journal-bookmark me-2"></i> Mata Pelajaran
            </a>
          </li>

          <li class="mt-3 mb-1 px-2 text-uppercase text-white-50 fw-semibold" style="font-size: 0.7rem;">Pengaturan &amp; Penugasan</li>
          <li class="nav-item">
            <a class="nav-link <?= $halamanAktif === 'penugasan' ? 'active' : ''; ?>" href="index.php?halaman=penugasan">
              <i class="bi bi-diagram-3 me-2"></i> Penugasan Guru &amp; Wali Kelas
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $halamanAktif === 'pengaturan_nilai' ? 'active' : ''; ?>" href="index.php?halaman=pengaturan_nilai">
              <i class="bi bi-sliders me-2"></i> Bobot, KKM &amp; Predikat
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $halamanAktif === 'laporan' ? 'active' : ''; ?>" href="index.php?halaman=laporan">
              <i class="bi bi-printer me-2"></i> Laporan Akademik
            </a>
          </li>
        <?php endif; ?>

        <?php if ($roleAktif === 'guru'): ?>
          <li class="mt-3 mb-1 px-2 text-uppercase text-white-50 fw-semibold" style="font-size: 0.7rem;">Guru Mata Pelajaran</li>
          <li class="nav-item">
            <a class="nav-link <?= $halamanAktif === 'nilai' ? 'active' : ''; ?>" href="index.php?halaman=nilai">
              <i class="bi bi-pencil-square me-2"></i> Input &amp; Kelola Nilai
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $halamanAktif === 'rekap_nilai' ? 'active' : ''; ?>" href="index.php?halaman=rekap_nilai">
              <i class="bi bi-table me-2"></i> Rekap Nilai Mapel
            </a>
          </li>

          <?php if ($punyaAksesWaliKelas): ?>
            <li class="mt-3 mb-1 px-2 text-uppercase text-white-50 fw-semibold" style="font-size: 0.7rem;">Wali Kelas</li>
            <li class="nav-item">
              <a class="nav-link <?= $halamanAktif === 'wali_kelas_dashboard' ? 'active' : ''; ?>" href="index.php?halaman=wali_kelas_dashboard">
                <i class="bi bi-clipboard-check me-2"></i> Dashboard Wali Kelas
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link <?= $halamanAktif === 'wali_kelas_nilai' ? 'active' : ''; ?>" href="index.php?halaman=wali_kelas_nilai">
                <i class="bi bi-eye me-2"></i> Pemantauan Nilai Kelas
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link <?= $halamanAktif === 'wali_kelas_rekap' ? 'active' : ''; ?>" href="index.php?halaman=wali_kelas_rekap">
                <i class="bi bi-file-earmark-bar-graph me-2"></i> Rekap &amp; Laporan Kelas
              </a>
            </li>
          <?php endif; ?>
        <?php endif; ?>

        <?php if ($roleAktif === 'kepala_sekolah'): ?>
          <li class="mt-3 mb-1 px-2 text-uppercase text-white-50 fw-semibold" style="font-size: 0.7rem;">Pemantauan (Read-Only)</li>
          <li class="nav-item">
            <a class="nav-link <?= $halamanAktif === 'pemantauan_guru' ? 'active' : ''; ?>" href="index.php?halaman=pemantauan_guru">
              <i class="bi bi-person-check me-2"></i> Aktivitas Guru
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $halamanAktif === 'pemantauan_kelas' ? 'active' : ''; ?>" href="index.php?halaman=pemantauan_kelas">
              <i class="bi bi-grid me-2"></i> Aktivitas Kelas
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $halamanAktif === 'log_aktivitas' ? 'active' : ''; ?>" href="index.php?halaman=log_aktivitas">
              <i class="bi bi-clock-history me-2"></i> Log Aktivitas
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $halamanAktif === 'laporan_akademik' ? 'active' : ''; ?>" href="index.php?halaman=laporan_akademik">
              <i class="bi bi-file-earmark-text me-2"></i> Laporan Sekolah
            </a>
          </li>
        <?php endif; ?>

        <?php if ($roleAktif === 'wali_murid'): ?>
          <li class="mt-3 mb-1 px-2 text-uppercase text-white-50 fw-semibold" style="font-size: 0.7rem;">Akademik Anak</li>
          <li class="nav-item">
            <a class="nav-link <?= $halamanAktif === 'profil_anak' ? 'active' : ''; ?>" href="index.php?halaman=profil_anak">
              <i class="bi bi-person-vcard me-2"></i> Profil Anak
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $halamanAktif === 'nilai_anak' ? 'active' : ''; ?>" href="index.php?halaman=nilai_anak">
              <i class="bi bi-journal-check me-2"></i> Nilai &amp; Predikat
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $halamanAktif === 'hasil_belajar' ? 'active' : ''; ?>" href="index.php?halaman=hasil_belajar">
              <i class="bi bi-award me-2"></i> Hasil Belajar &amp; Laporan
            </a>
          </li>
        <?php endif; ?>
      </ul>
    </div>
    <?php
};
?>

<aside class="akademika-sidebar d-none d-lg-block" style="width: 260px; min-width: 260px;">
  <?php $renderIsiSidebar(); ?>
</aside>

<div class="offcanvas offcanvas-start akademika-sidebar" tabindex="-1" id="sidebarOffcanvas" aria-labelledby="sidebarOffcanvasLabel" style="width: 260px;">
  <div class="offcanvas-header border-bottom border-white border-opacity-10">
    <h5 class="offcanvas-title fw-bold" id="sidebarOffcanvasLabel">Menu AKADEMIKA</h5>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
  </div>
  <div class="offcanvas-body p-0">
    <?php $renderIsiSidebar(); ?>
  </div>
</div>
=======
?>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(() => {
  const batasIdleMs = 5 * 60 * 1000; // 5 menit; ubah sesuai kebutuhan (misal 10 * 60 * 1000 untuk 10 menit)
  let timerIdle;

  const resetTimer = () => {
    clearTimeout(timerIdle);
    timerIdle = setTimeout(() => {
      window.location.href = 'backend/pengolahan/autentikasi/logout.php?timeout=1';
    }, batasIdleMs);
  };

  ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart'].forEach((evt) => {
    window.addEventListener(evt, resetTimer, { passive: true });
  });

  resetTimer();
})();
</script>
</body>
</html>
>>>>>>> fitur_backend
