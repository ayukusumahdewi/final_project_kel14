<?php

declare(strict_types=1);

require_once __DIR__ . '/backend/pengolahan/bantuan/token_keamanan.php';
require_once __DIR__ . '/backend/pengolahan/bantuan/functions.php';
require_once __DIR__ . '/backend/pengolahan/konfigurasi/Database.php';
require_once __DIR__ . '/backend/pengolahan/perantara/PerantaraAutentikasi.php';
require_once __DIR__ . '/backend/pengolahan/perantara/PerantaraPeran.php';
require_once __DIR__ . '/backend/pengolahan/kelas/Admin.php';
require_once __DIR__ . '/backend/pengolahan/kelas/Guru.php';
require_once __DIR__ . '/backend/pengolahan/kelas/WaliMurid.php';
require_once __DIR__ . '/backend/pengolahan/kelas/LogAktivitas.php';

PerantaraAutentikasi::wajibLogin('login.php');

$roleAktif = PerantaraPeran::roleAktif();
$halamanParam = isset($_GET['halaman']) && is_string($_GET['halaman']) ? trim($_GET['halaman']) : 'dashboard';
$halamanAktif = $halamanParam !== '' ? $halamanParam : 'dashboard';

$judulHalaman = 'Dashboard - AKADEMIKA';

require_once __DIR__ . '/frontend/komponen/header.php';
require_once __DIR__ . '/frontend/komponen/sidebar.php';
require_once __DIR__ . '/frontend/komponen/navbar.php';

$flash = ambilFlashPesan();
if ($flash !== null) {
    echo '<div class="alert alert-' . escapeHtml((string) $flash['tipe']) . ' alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">';
    echo '<i class="bi bi-info-circle-fill me-2"></i>' . escapeHtml((string) $flash['pesan']);
    echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>';
    echo '</div>';
}

$db = new Database();
$pdo = $db->getKoneksi();
$adminModel = new Admin($pdo);
$periodeAktif = $adminModel->ambilPeriodeAktif();

/**
 * Memuat daftar file model dan view secara aman dengan akses koneksi PDO.
 *
 * @param array<int, string> $modelRelatif
 */
$muatHalaman = static function (array $modelRelatif, string $viewRelatif, PDO $pdo, ?string $labelPeringatan = null): void {
    foreach ($modelRelatif as $model) {
        require_once __DIR__ . '/' . ltrim($model, '/');
    }

    $fileView = __DIR__ . '/' . ltrim($viewRelatif, '/');
    if (is_file($fileView)) {
        require $fileView;
        return;
    }

    $pesan = $labelPeringatan ?? ('File <code>' . escapeHtml($viewRelatif) . '</code> belum tersedia.');
    echo '<div class="alert alert-warning rounded-3 shadow-sm">' . $pesan . '</div>';
};

switch ($roleAktif) {
    case 'admin':
<<<<<<< HEAD
        $ruteAdmin = [
            'kelas'            => [['backend/pengolahan/kelas/Kelas.php'], 'frontend/halaman/admin/kelas/index.php'],
            'siswa'            => [['backend/pengolahan/kelas/Siswa.php', 'backend/pengolahan/kelas/Kelas.php'], 'frontend/halaman/admin/siswa/index.php'],
            'guru'             => [['backend/pengolahan/kelas/Guru.php'], 'frontend/halaman/admin/guru/index.php'],
            'wali_murid'       => [['backend/pengolahan/kelas/WaliMurid.php', 'backend/pengolahan/kelas/Siswa.php'], 'frontend/halaman/admin/wali_murid/index.php'],
            'mata_pelajaran'   => [['backend/pengolahan/kelas/MataPelajaran.php'], 'frontend/halaman/admin/mata_pelajaran/index.php'],
            'penugasan'        => [['backend/pengolahan/kelas/Guru.php', 'backend/pengolahan/kelas/Kelas.php', 'backend/pengolahan/kelas/MataPelajaran.php'], 'frontend/halaman/admin/penugasan/index.php'],
            'pengaturan_nilai' => [['backend/pengolahan/kelas/PengaturanNilai.php'], 'frontend/halaman/admin/pengaturan_nilai/index.php'],
            'laporan'          => [['backend/pengolahan/kelas/Kelas.php', 'backend/pengolahan/kelas/MataPelajaran.php', 'backend/pengolahan/kelas/PengaturanNilai.php', 'backend/pengolahan/kelas/Nilai.php'], 'frontend/halaman/admin/laporan/index.php'],
        ];

        if (isset($ruteAdmin[$halamanAktif])) {
            [$models, $view] = $ruteAdmin[$halamanAktif];
            $muatHalaman($models, $view, $pdo);
=======
        if ($halamanAktif === 'kelas') {
            require_once __DIR__ . '/backend/pengolahan/kelas/Kelas.php';
            require __DIR__ . '/frontend/halaman/admin/kelas/index.php';
        } elseif ($halamanAktif === 'siswa') {
            require_once __DIR__ . '/backend/pengolahan/kelas/Siswa.php';
            require_once __DIR__ . '/backend/pengolahan/kelas/Kelas.php';
            require __DIR__ . '/frontend/halaman/admin/siswa/index.php';
        } elseif ($halamanAktif === 'guru') {
            require_once __DIR__ . '/backend/pengolahan/kelas/Guru.php';
            require __DIR__ . '/frontend/halaman/admin/guru/index.php';
        } elseif ($halamanAktif === 'wali_murid') {
            require_once __DIR__ . '/backend/pengolahan/kelas/WaliMurid.php';
            require_once __DIR__ . '/backend/pengolahan/kelas/Siswa.php';
            $fileWaliAdmin = __DIR__ . '/frontend/halaman/admin/wali_murid/index.php';
            if (is_file($fileWaliAdmin)) {
            require $fileWaliAdmin;
            } else {
                echo '<div class="alert alert-warning rounded-3">File <code>frontend/halaman/admin/wali_murid/index.php</code> belum ada di branch ini.</div>';
            }
        } elseif ($halamanAktif === 'mata_pelajaran') {
            require_once __DIR__ . '/backend/pengolahan/kelas/MataPelajaran.php';
            require __DIR__ . '/frontend/halaman/admin/mata_pelajaran/index.php';
        } elseif ($halamanAktif === 'penugasan') {
            require_once __DIR__ . '/backend/pengolahan/kelas/Guru.php';
            require_once __DIR__ . '/backend/pengolahan/kelas/Kelas.php';
            require_once __DIR__ . '/backend/pengolahan/kelas/MataPelajaran.php';
            require __DIR__ . '/frontend/halaman/admin/penugasan/index.php';
        } elseif ($halamanAktif === 'pengaturan_nilai') {
            require_once __DIR__ . '/backend/pengolahan/kelas/PengaturanNilai.php';
            require __DIR__ . '/frontend/halaman/admin/pengaturan_nilai/index.php';
        } elseif ($halamanAktif === 'laporan') {
            require_once __DIR__ . '/backend/pengolahan/kelas/Kelas.php';
            require_once __DIR__ . '/backend/pengolahan/kelas/MataPelajaran.php';
            require_once __DIR__ . '/backend/pengolahan/kelas/PengaturanNilai.php';
            require_once __DIR__ . '/backend/pengolahan/kelas/Nilai.php';
            require __DIR__ . '/frontend/halaman/admin/laporan/index.php';
>>>>>>> 60ce21ac318c7653d845e7cba025549e70b499eb
        } else {
            $ringkasanAdmin = $adminModel->ambilRingkasanSistem();
            require __DIR__ . '/frontend/halaman/admin/dashboard.php';
        }
        break;

    case 'guru':
        $guruModel = new Guru($pdo);
<<<<<<< HEAD
        if (in_array($halamanAktif, ['nilai', 'rekap_nilai'], true)) {
            $muatHalaman(
                ['backend/pengolahan/kelas/Siswa.php', 'backend/pengolahan/kelas/Nilai.php'],
                'frontend/halaman/guru/nilai/index.php',
                $pdo
            );
=======
        if ($halamanAktif === 'nilai' || $halamanAktif === 'rekap_nilai') {
            require_once __DIR__ . '/backend/pengolahan/kelas/Siswa.php';
            require_once __DIR__ . '/backend/pengolahan/kelas/Nilai.php';
            require __DIR__ . '/frontend/halaman/guru/nilai/index.php';
>>>>>>> 60ce21ac318c7653d845e7cba025549e70b499eb
        } elseif (in_array($halamanAktif, ['wali_kelas_dashboard', 'wali_kelas_nilai', 'wali_kelas_rekap'], true)) {
            $muatHalaman(
                ['backend/pengolahan/kelas/Nilai.php'],
                'frontend/halaman/guru/wali_kelas/index.php',
                $pdo
            );
        } else {
            $profilGuru = $guruModel->cariBerdasarkanUserId((int) $_SESSION['user_id']);
            $penugasanMengajar = $profilGuru !== null ? $guruModel->ambilPenugasanMengajar((int) $profilGuru['id']) : [];
            $penugasanWaliKelas = $profilGuru !== null ? $guruModel->ambilPenugasanWaliKelas((int) $profilGuru['id']) : [];
            require __DIR__ . '/frontend/halaman/guru/dashboard.php';
        }
        break;

    case 'kepala_sekolah':
        if (in_array($halamanAktif, ['pemantauan_guru', 'pemantauan_kelas', 'log_aktivitas', 'laporan_akademik'], true)) {
            $muatHalaman(
                ['backend/pengolahan/kelas/Kelas.php', 'backend/pengolahan/kelas/Nilai.php'],
                'frontend/halaman/kepala_sekolah/pemantauan.php',
                $pdo
            );
        } else {
            $ringkasanSekolah = $adminModel->ambilRingkasanSistem();
            $logModel = new LogAktivitas($pdo);
            $logTerbaru = $logModel->ambilSemua(10);
            require __DIR__ . '/frontend/halaman/kepala_sekolah/dashboard.php';
        }
        break;

    case 'wali_murid':
        $waliModel = new WaliMurid($pdo);
        if (in_array($halamanAktif, ['profil_anak', 'nilai_anak', 'hasil_belajar'], true)) {
            $muatHalaman(
                ['backend/pengolahan/kelas/Nilai.php'],
                'frontend/halaman/wali_murid/nilai_anak.php',
                $pdo
            );
        } else {
            $profilWali = $waliModel->cariBerdasarkanUserId((int) $_SESSION['user_id']);
            $daftarAnak = $profilWali !== null ? $waliModel->ambilDaftarAnak((int) $profilWali['id']) : [];
            require __DIR__ . '/frontend/halaman/wali_murid/dashboard.php';
        }
        break;

    default:
        echo '<div class="alert alert-danger rounded-3 shadow-sm">Peran aktif tidak dikenali. Silakan login ulang.</div>';
        break;
}

require_once __DIR__ . '/frontend/komponen/footer.php';