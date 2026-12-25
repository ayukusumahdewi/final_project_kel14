<?php

declare(strict_types=1);

$escapeSidebar = static function (?string $teks): string {
    return function_exists('escapeHtml')
        ? escapeHtml($teks)
        : htmlspecialchars((string) $teks, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$roleAktifSidebar = strtolower(trim((string) ($_SESSION['role_aktif'] ?? ($_SESSION['role'] ?? 'user'))));
$halamanAktifSidebar = trim((string) ($_GET['halaman'] ?? 'beranda'));
if ($halamanAktifSidebar === '') {
    $halamanAktifSidebar = 'beranda';
}

$menuAdminSidebar = [
    ['halaman' => 'beranda',          'label' => 'Beranda',                     'ikon' => 'bi-house-door'],
    ['halaman' => 'persetujuan_akun', 'label' => 'Persetujuan Password (ACC)',  'ikon' => 'bi-person-check'],
    ['halaman' => 'akun_pengguna',    'label' => 'Buat Akun',                   'ikon' => 'bi-person-plus'],
    ['halaman' => 'siswa',            'label' => 'Data Siswa',                  'ikon' => 'bi-people'],
    ['halaman' => 'guru',             'label' => 'Data Guru',                   'ikon' => 'bi-person-badge'],
    ['halaman' => 'wali_murid',       'label' => 'Data Wali Murid',             'ikon' => 'bi-person-hearts'],
    ['halaman' => 'kelas',            'label' => 'Data Wali Kelas',             'ikon' => 'bi-building'],
    ['halaman' => 'mata_pelajaran',   'label' => 'Mata Pelajaran',              'ikon' => 'bi-journal-bookmark'],
    ['halaman' => 'bobot_kkm',        'label' => 'Bobot, KKM & Predikat',       'ikon' => 'bi-sliders'],
];

$menuGuruSidebar = [
    ['halaman' => 'beranda',        'label' => 'Beranda',               'ikon' => 'bi-house-door'],
    ['halaman' => 'siswa',          'label' => 'Data Siswa',            'ikon' => 'bi-people'],
    ['halaman' => 'kelas',          'label' => 'Data Wali Kelas',       'ikon' => 'bi-building'],
    ['halaman' => 'mata_pelajaran', 'label' => 'Mata Pelajaran',        'ikon' => 'bi-journal-bookmark'],
    ['halaman' => 'bobot_kkm',      'label' => 'Bobot, KKM & Predikat', 'ikon' => 'bi-sliders'],
    ['halaman' => 'biodata_guru',   'label' => 'Biodata Guru',          'ikon' => 'bi-person-vcard'],
];

$daftarMenuSidebar = match ($roleAktifSidebar) {
    'admin' => $menuAdminSidebar,
    'guru'  => $menuGuruSidebar,
    default => [],
};
?>

<?php if ($daftarMenuSidebar !== []): ?>
  <aside id="sidebarUtama" class="akademika-sidebar d-flex flex-column p-3 flex-shrink-0">
    <a href="index.php?halaman=beranda" class="d-flex align-items-center gap-2 text-white text-decoration-none fw-bold fs-5 px-2 py-2 mb-3 text-nowrap">
      <i class="bi bi-mortarboard-fill"></i>
      <span>AKADEMIKA</span>
    </a>

    <ul class="nav nav-pills flex-column gap-1">
      <?php foreach ($daftarMenuSidebar as $item): ?>
        <?php $aktif = $halamanAktifSidebar === (string) $item['halaman']; ?>
        <li class="nav-item">
          <a
            class="nav-link d-flex align-items-center justify-content-between text-nowrap <?= $aktif ? 'active fw-semibold' : ''; ?>"
            href="index.php?halaman=<?= $escapeSidebar((string) $item['halaman']); ?>"
          >
            <span>
              <i class="bi <?= $escapeSidebar((string) $item['ikon']); ?> me-2"></i>
              <?= $escapeSidebar((string) $item['label']); ?>
            </span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  </aside>
<?php endif; ?>