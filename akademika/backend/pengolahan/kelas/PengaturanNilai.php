<?php

declare(strict_types=1);

class PengaturanNilai
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function ambilPengaturanAktif(): array
    {
        $sql = 'SELECT id, bobot_tugas, bobot_uts, bobot_uas, kkm_default,
                       min_predikat_a, min_predikat_b, min_predikat_c, min_predikat_d,
                       diperbarui_pada
                FROM pengaturan_nilai
                ORDER BY id ASC
                LIMIT 1';

        $stmt = $this->db->query($sql);
        $data = $stmt->fetch();

        if ($data) {
            return $data;
        }

        return [
            'id'             => 1,
            'bobot_tugas'    => 30.00,
            'bobot_uts'      => 30.00,
            'bobot_uas'      => 40.00,
            'kkm_default'    => 75.00,
            'min_predikat_a' => 90.00,
            'min_predikat_b' => 80.00,
            'min_predikat_c' => 70.00,
            'min_predikat_d' => 60.00,
        ];
    }

    public function simpanPengaturan(
        float $bobotTugas,
        float $bobotUts,
        float $bobotUas,
        float $kkmDefault,
        float $minA,
        float $minB,
        float $minC,
        float $minD
    ): bool {
        $totalBobot = round($bobotTugas + $bobotUts + $bobotUas, 2);
        if (abs($totalBobot - 100.0) > 0.001) {
            throw new InvalidArgumentException('Total bobot penilaian harus tepat 100%.');
        }

        if (!($minA > $minB && $minB > $minC && $minC > $minD && $minD >= 0 && $minA <= 100)) {
            throw new InvalidArgumentException('Rentang predikat tidak valid (pastikan A > B > C > D dalam rentang 0–100).');
        }

        $aktif = $this->ambilPengaturanAktif();

        if (!empty($aktif['diperbarui_pada'])) {
            $sql = 'UPDATE pengaturan_nilai
                    SET bobot_tugas = :bobot_tugas,
                        bobot_uts = :bobot_uts,
                        bobot_uas = :bobot_uas,
                        kkm_default = :kkm_default,
                        min_predikat_a = :min_a,
                        min_predikat_b = :min_b,
                        min_predikat_c = :min_c,
                        min_predikat_d = :min_d
                    WHERE id = :id';

            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                ':id'          => (int) $aktif['id'],
                ':bobot_tugas' => $bobotTugas,
                ':bobot_uts'   => $bobotUts,
                ':bobot_uas'   => $bobotUas,
                ':kkm_default' => $kkmDefault,
                ':min_a'       => $minA,
                ':min_b'       => $minB,
                ':min_c'       => $minC,
                ':min_d'       => $minD,
            ]);
        }

        $sql = 'INSERT INTO pengaturan_nilai (
                    bobot_tugas, bobot_uts, bobot_uas, kkm_default,
                    min_predikat_a, min_predikat_b, min_predikat_c, min_predikat_d
                ) VALUES (
                    :bobot_tugas, :bobot_uts, :bobot_uas, :kkm_default,
                    :min_a, :min_b, :min_c, :min_d
                )';

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':bobot_tugas' => $bobotTugas,
            ':bobot_uts'   => $bobotUts,
            ':bobot_uas'   => $bobotUas,
            ':kkm_default' => $kkmDefault,
            ':min_a'       => $minA,
            ':min_b'       => $minB,
            ':min_c'       => $minC,
            ':min_d'       => $minD,
        ]);
    }
}