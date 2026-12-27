<?php

declare(strict_types=1);

class Nilai
{
    private PDO $db;
    private PengaturanNilai $pengaturan;

    public function __construct(PDO $db, ?PengaturanNilai $pengaturan = null)
    {
        $this->db = $db;
        $this->pengaturan = $pengaturan ?? new PengaturanNilai($db);
    }

    public function hitungNilaiAkhir(float $tugas, float $uts, float $uas, ?array $aturan = null): float
    {
        $cfg = $aturan ?? $this->pengaturan->ambilPengaturanAktif();

        $bobotTugas = (float) ($cfg['bobot_tugas'] ?? 30.0) / 100.0;
        $bobotUts   = (float) ($cfg['bobot_uts'] ?? 30.0) / 100.0;
        $bobotUas   = (float) ($cfg['bobot_uas'] ?? 40.0) / 100.0;

        $nilaiAkhir = ($tugas * $bobotTugas) + ($uts * $bobotUts) + ($uas * $bobotUas);
        return round($nilaiAkhir, 2);
    }

    public function tentukanPredikat(float $nilaiAkhir, ?array $aturan = null): string
    {
        $cfg = $aturan ?? $this->pengaturan->ambilPengaturanAktif();

        $minA = (float) ($cfg['min_predikat_a'] ?? 90.0);
        $minB = (float) ($cfg['min_predikat_b'] ?? 80.0);
        $minC = (float) ($cfg['min_predikat_c'] ?? 70.0);
        $minD = (float) ($cfg['min_predikat_d'] ?? 60.0);

        if ($nilaiAkhir >= $minA) {
            return 'A';
        }
        if ($nilaiAkhir >= $minB) {
            return 'B';
        }
        if ($nilaiAkhir >= $minC) {
            return 'C';
        }
        if ($nilaiAkhir >= $minD) {
            return 'D';
        }

        return 'E';
    }

    public function tentukanStatusKkm(float $nilaiAkhir, ?float $kkm = null, ?array $aturan = null): string
    {
        $cfg = $aturan ?? $this->pengaturan->ambilPengaturanAktif();
        $batasKkm = $kkm ?? (float) ($cfg['kkm_default'] ?? 75.0);

        return $nilaiAkhir >= $batasKkm ? 'Tercapai' : 'Belum Tercapai';
    }

    public function hitungRingkasanStatistik(array $daftarNilai): array
    {
        if (empty($daftarNilai)) {
            return [
                'jumlah'       => 0,
                'rata_rata'    => 0.0,
                'tertinggi'    => 0.0,
                'terendah'     => 0.0,
                'mencapai_kkm' => 0,
                'belum_kkm'    => 0,
            ];
        }

        $jumlah      = count($daftarNilai);
        $total       = 0.0;
        $tertinggi   = null;
        $terendah    = null;
        $mencapaiKkm = 0;
        $belumKkm    = 0;

        foreach ($daftarNilai as $item) {
            $na = (float) ($item['nilai_akhir'] ?? 0.0);
            $total += $na;

            if ($tertinggi === null || $na > $tertinggi) {
                $tertinggi = $na;
            }
            if ($terendah === null || $na < $terendah) {
                $terendah = $na;
            }

            if (($item['status_kkm'] ?? '') === 'Tercapai') {
                $mencapaiKkm++;
            } else {
                $belumKkm++;
            }
        }

        return [
            'jumlah'       => $jumlah,
            'rata_rata'    => round($total / $jumlah, 2),
            'tertinggi'    => round((float) $tertinggi, 2),
            'terendah'     => round((float) $terendah, 2),
            'mencapai_kkm' => $mencapaiKkm,
            'belum_kkm'    => $belumKkm,
        ];
    }

    private function formatKodeSiswa(int $siswaId): string
    {
        try {
            $stmt = $this->db->prepare('SELECT `nis` FROM `siswa` WHERE `id` = :id LIMIT 1');
            $stmt->execute([':id' => $siswaId]);
            $nisRaw = strtoupper(trim((string) ($stmt->fetchColumn() ?: '')));
            if (preg_match('/^NIS[-_]?(\d+)$/i', $nisRaw, $m)) {
                return 'NIS-' . str_pad($m[1], 3, '0', STR_PAD_LEFT);
            }
            if ($nisRaw !== '' && !ctype_digit($nisRaw)) {
                return $nisRaw;
            }
        } catch (Throwable) {
            // Fallback ke format NIS dari ID siswa
        }

        return 'NIS-' . str_pad((string) max(1, $siswaId), 3, '0', STR_PAD_LEFT);
    }

    private function formatKodeGuru(int $guruId): string
    {
        try {
            $stmt = $this->db->prepare('SELECT * FROM `guru` WHERE `id` = :id LIMIT 1');
            $stmt->execute([':id' => $guruId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $kodeRaw = strtoupper(trim((string) ($row['kode_guru'] ?? ($row['nip'] ?? ''))));
                if (preg_match('/^G[-_]?(\d+)$/i', $kodeRaw, $m)) {
                    return 'G' . str_pad($m[1], 3, '0', STR_PAD_LEFT);
                }
                if ($kodeRaw !== '' && !ctype_digit($kodeRaw)) {
                    return $kodeRaw;
                }
            }
        } catch (Throwable) {
            // Fallback ke format G dari ID guru
        }

        return 'G' . str_pad((string) max(1, $guruId), 3, '0', STR_PAD_LEFT);
    }

    private function formatKodeMapel(int $mataPelajaranId): string
    {
        try {
            $stmt = $this->db->prepare('SELECT * FROM `mata_pelajaran` WHERE `id` = :id LIMIT 1');
            $stmt->execute([':id' => $mataPelajaranId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $kodeRaw = trim((string) ($row['kode_mapel'] ?? ($row['kode_mata_pelajaran'] ?? '')));
                if ($kodeRaw !== '') {
                    return $kodeRaw;
                }
            }
        } catch (Throwable) {
            // Fallback ke ID mapel sebagai string
        }

        return (string) $mataPelajaranId;
    }

    private function buatIdNilaiBaru(string $kodeSiswa): string
    {
        $bagianNis = preg_match('/(\d+)$/', $kodeSiswa, $m)
            ? str_pad($m[1], 3, '0', STR_PAD_LEFT)
            : '000';
        $prefix = 'N' . $bagianNis . '-';

        $stmt = $this->db->prepare('SELECT `id` FROM `nilai` WHERE `id` LIKE :prefix');
        $stmt->execute([':prefix' => $prefix . '%']);

        $maxUrut = 0;
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) ?: [] as $kodeLama) {
            if (preg_match('/-(\d+)$/', (string) $kodeLama, $mUrut)) {
                $maxUrut = max($maxUrut, (int) $mUrut[1]);
            }
        }

        return $prefix . str_pad((string) ($maxUrut + 1), 3, '0', STR_PAD_LEFT);
    }

    public function simpanNilai(
        int $siswaId,
        int $guruId,
        int $kelasId,
        int $mataPelajaranId,
        int $tahunAjaranId,
        int $semesterId,
        float $nilaiTugas,
        float $nilaiUts,
        float $nilaiUas,
        ?float $kkm = null
    ): bool {
        foreach ([$nilaiTugas, $nilaiUts, $nilaiUas] as $komponen) {
            if (!nilaiAngkaValid($komponen, 0.0, 100.0)) {
                throw new InvalidArgumentException('Komponen nilai harus berada pada rentang 0 sampai 100.');
            }
        }

        $aturan     = $this->pengaturan->ambilPengaturanAktif();
        $nilaiAkhir = $this->hitungNilaiAkhir($nilaiTugas, $nilaiUts, $nilaiUas, $aturan);
        $predikat   = $this->tentukanPredikat($nilaiAkhir, $aturan);
        $statusKkm  = $this->tentukanStatusKkm($nilaiAkhir, $kkm, $aturan);

        $kodeSiswa = $this->formatKodeSiswa($siswaId);
        $kodeGuru  = $this->formatKodeGuru($guruId);
        $kodeMapel = $this->formatKodeMapel($mataPelajaranId);

        $fTugas = round($nilaiTugas, 2);
        $fUts   = round($nilaiUts, 2);
        $fUas   = round($nilaiUas, 2);

        $stmtCek = $this->db->prepare(
            'SELECT `id` FROM `nilai`
             WHERE UPPER(TRIM(CAST(`siswa_id` AS CHAR))) IN (:kode_siswa, :id_siswa)
               AND `kelas_id` = :kelas_id
               AND UPPER(TRIM(CAST(`mata_pelajaran_id` AS CHAR))) IN (:kode_mapel, :id_mapel)
             LIMIT 1'
        );
        $stmtCek->execute([
            ':kode_siswa' => strtoupper($kodeSiswa),
            ':id_siswa'   => (string) $siswaId,
            ':kelas_id'   => $kelasId,
            ':kode_mapel' => strtoupper($kodeMapel),
            ':id_mapel'   => (string) $mataPelajaranId,
        ]);
        $idNilaiAda = $stmtCek->fetchColumn();

        if ($idNilaiAda !== false && $idNilaiAda !== null) {
            $sqlUpd = 'UPDATE `nilai`
                       SET `siswa_id` = :siswa_id,
                           `guru_id` = :guru_id,
                           `kelas_id` = :kelas_id,
                           `mata_pelajaran_id` = :mata_pelajaran_id,
                           `nilai_tugas` = :nilai_tugas,
                           `nilai_uts` = :nilai_uts,
                           `nilai_uas` = :nilai_uas,
                           `nilai_akhir` = :nilai_akhir,
                           `predikat` = :predikat,
                           `status_kkm` = :status_kkm
                       WHERE `id` = :id';

            $stmtUpd = $this->db->prepare($sqlUpd);
            return $stmtUpd->execute([
                ':siswa_id'          => $kodeSiswa,
                ':guru_id'           => $kodeGuru,
                ':kelas_id'          => $kelasId,
                ':mata_pelajaran_id' => $kodeMapel,
                ':nilai_tugas'       => $fTugas,
                ':nilai_uts'         => $fUts,
                ':nilai_uas'         => $fUas,
                ':nilai_akhir'       => $nilaiAkhir,
                ':predikat'          => $predikat,
                ':status_kkm'        => $statusKkm,
                ':id'                => (string) $idNilaiAda,
            ]);
        }

        $idNilaiBaru = $this->buatIdNilaiBaru($kodeSiswa);
        $sqlIns = 'INSERT INTO `nilai` (
                    `id`, `siswa_id`, `guru_id`, `kelas_id`, `mata_pelajaran_id`,
                    `nilai_tugas`, `nilai_uts`, `nilai_uas`,
                    `nilai_akhir`, `predikat`, `status_kkm`
                ) VALUES (
                    :id, :siswa_id, :guru_id, :kelas_id, :mata_pelajaran_id,
                    :nilai_tugas, :nilai_uts, :nilai_uas,
                    :nilai_akhir, :predikat, :status_kkm
                )';

        $stmtIns = $this->db->prepare($sqlIns);
        return $stmtIns->execute([
            ':id'                => $idNilaiBaru,
            ':siswa_id'          => $kodeSiswa,
            ':guru_id'           => $kodeGuru,
            ':kelas_id'          => $kelasId,
            ':mata_pelajaran_id' => $kodeMapel,
            ':nilai_tugas'       => $fTugas,
            ':nilai_uts'         => $fUts,
            ':nilai_uas'         => $fUas,
            ':nilai_akhir'       => $nilaiAkhir,
            ':predikat'          => $predikat,
            ':status_kkm'        => $statusKkm,
        ]);
    }
}