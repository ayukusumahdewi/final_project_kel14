<?php

declare(strict_types=1);

$escape = static function (?string $teks): string {
    return function_exists('escapeHtml')
        ? escapeHtml($teks)
        : htmlspecialchars((string) $teks, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$namaGuru    = (string) ($_SESSION['nama_lengkap'] ?? ($_SESSION['username'] ?? 'Guru'));
$usernameNip = (string) ($_SESSION['username'] ?? '-');
$userIdGuru  = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;

$profilGuru = [];

if (isset($pdo) && $pdo instanceof PDO) {
    foreach (['guru', 'data_guru'] as $namaTabelGuru) {
        try {
            $cekTabel = $pdo->query('SHOW TABLES LIKE ' . $pdo->quote($namaTabelGuru));
            if ($cekTabel && (bool) $cekTabel->fetchColumn()) {
                $stmtProfil = $pdo->prepare(
                    "SELECT * FROM `{$namaTabelGuru}` WHERE `user_id` = :user_id OR `nip` = :nip LIMIT 1"
                );
                $stmtProfil->execute([
                    ':user_id' => $userIdGuru,
                    ':nip'     => $usernameNip,
                ]);
                $rowProfil = $stmtProfil->fetch(PDO::FETCH_ASSOC);
                if (is_array($rowProfil)) {
                    $profilGuru = $rowProfil;
                    break;
                }
            }
        } catch (Throwable $e) {
            $profilGuru = [];
        }
    }
}

$ambilField = static function (array $data, array $kunci, string $bawaan = '-'): string {
    foreach ($kunci as $k) {
        if (isset($data[$k]) && trim((string) $data[$k]) !== '') {
            return (string) $data[$k];
        }
    }
    return $bawaan;
};

$nipBiodata     = $ambilField($profilGuru, ['nip', 'username'], $usernameNip);
$namaBiodata    = $ambilField($profilGuru, ['nama_lengkap', 'nama_guru', 'nama'], $namaGuru);
$mapelBiodata   = $ambilField($profilGuru, ['mata_pelajaran', 'mapel', 'bidang_studi'], '-');
$jkBiodata      = $ambilField($profilGuru, ['jenis_kelamin', 'jk'], '-');
$teleponBiodata = $ambilField($profilGuru, ['no_hp', 'telepon', 'no_telepon', 'hp'], '-');
$emailBiodata   = $ambilField($profilGuru, ['email'], '-');
$alamatBiodata  = $ambilField($profilGuru, ['alamat'], '-');
$statusBiodata  = $ambilField($profilGuru, ['status_akun', 'status'], 'Aktif');
?>

<div class="d-flex flex-column gap-4 ak-reveal">
  <section class="card akademika-card border-0">
    <div class="card-header bg-tosca-gradient text-white py-3 px-4 rounded-top-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
      <div>
        <h1 class="h5 fw-bold mb-0">
          <i class="bi bi-person-vcard me-2"></i>Biodata Guru
        </h1>
        <small class="text-white-50">Informasi profil &amp; data kepegawaian guru</small>
      </div>
      <span class="badge rounded-pill bg-light text-tosca-dark px-3 py-2">
        <?= $escape(ucfirst($statusBiodata)); ?>
      </span>
    </div>

    <div class="card-body p-4">
      <div class="row g-3 small">
        <div class="col-12 col-md-6">
          <div class="p-3 rounded-3 border bg-light h-100">
            <div class="text-muted mb-1">NIP / Username</div>
            <div class="fw-bold text-tosca-dark"><?= $escape($nipBiodata); ?></div>
          </div>
        </div>

        <div class="col-12 col-md-6">
          <div class="p-3 rounded-3 border bg-light h-100">
            <div class="text-muted mb-1">Nama Lengkap</div>
            <div class="fw-bold text-tosca-dark"><?= $escape($namaBiodata); ?></div>
          </div>
        </div>

        <div class="col-12 col-md-4">
          <div class="p-3 rounded-3 border bg-light h-100">
            <div class="text-muted mb-1">Mata Pelajaran</div>
            <div class="fw-semibold text-tosca-dark"><?= $escape($mapelBiodata); ?></div>
          </div>
        </div>

        <div class="col-12 col-md-4">
          <div class="p-3 rounded-3 border bg-light h-100">
            <div class="text-muted mb-1">Jenis Kelamin</div>
            <div class="fw-semibold text-tosca-dark"><?= $escape($jkBiodata); ?></div>
          </div>
        </div>

        <div class="col-12 col-md-4">
          <div class="p-3 rounded-3 border bg-light h-100">
            <div class="text-muted mb-1">No. HP / Telepon</div>
            <div class="fw-semibold text-tosca-dark"><?= $escape($teleponBiodata); ?></div>
          </div>
        </div>

        <div class="col-12 col-md-6">
          <div class="p-3 rounded-3 border bg-light h-100">
            <div class="text-muted mb-1">Email</div>
            <div class="fw-semibold text-tosca-dark"><?= $escape($emailBiodata); ?></div>
          </div>
        </div>

        <div class="col-12 col-md-6">
          <div class="p-3 rounded-3 border bg-light h-100">
            <div class="text-muted mb-1">Alamat</div>
            <div class="fw-semibold text-tosca-dark"><?= $escape($alamatBiodata); ?></div>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>