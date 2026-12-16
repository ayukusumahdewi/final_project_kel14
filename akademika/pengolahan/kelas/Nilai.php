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
                'jumlah'        => 0,
                'rata_rata'     => 0.0,
                'tertinggi'     => 0.0,
                'terendah'      => 0.0,
                'mencapai_kkm'  => 0,
                'belum_kkm'     => 0,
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

        $sql = 'INSERT INTO nilai (
                    siswa_id, guru_id, kelas_id, mata_pelajaran_id,
                    tahun_ajaran_id, semester_id,
                    nilai_tugas, nilai_uts, nilai_uas,
                    nilai_akhir, predikat, status_kkm
                ) VALUES (
                    :siswa_id, :guru_id, :kelas_id, :mata_pelajaran_id,
                    :tahun_ajaran_id, :semester_id,
                    :nilai_tugas, :nilai_uts, :nilai_uas,
                    :nilai_akhir, :predikat, :status_kkm
                )
                ON DUPLICATE KEY UPDATE
                    guru_id = VALUES(guru_id),
                    nilai_tugas = VALUES(nilai_tugas),
                    nilai_uts = VALUES(nilai_uts),
                    nilai_uas = VALUES(nilai_uas),
                    nilai_akhir = VALUES(nilai_akhir),
                    predikat = VALUES(predikat),
                    status_kkm = VALUES(status_kkm)';

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':siswa_id'          => $siswaId,
            ':guru_id'           => $guruId,
            ':kelas_id'          => $kelasId,
            ':mata_pelajaran_id' => $mataPelajaranId,
            ':tahun_ajaran_id'   => $tahunAjaranId,
            ':semester_id'       => $semesterId,
            ':nilai_tugas'       => round($nilaiTugas, 2),
            ':nilai_uts'         => round($nilaiUts, 2),
            ':nilai_uas'         => round($nilaiUas, 2),
            ':nilai_akhir'       => $nilaiAkhir,
            ':predikat'          => $predikat,
            ':status_kkm'        => $statusKkm,
        ]);
    }
}