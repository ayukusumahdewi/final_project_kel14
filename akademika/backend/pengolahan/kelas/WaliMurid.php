<?php

declare(strict_types=1);

class WaliMurid
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function cariBerdasarkanUserId(int $userId): ?array
    {
        $sql = 'SELECT wm.id, wm.user_id, wm.nama_wali, wm.hubungan, wm.no_hp, wm.alamat, wm.dibuat_pada
                FROM wali_murid wm
                WHERE wm.user_id = :user_id
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        $data = $stmt->fetch();

        return $data ?: null;
    }

    public function ambilDaftarAnak(int $waliMuridId): array
    {
        $sql = 'SELECT s.id, s.nis, s.nisn, s.nama_siswa, s.jenis_kelamin,
                       s.tanggal_lahir, s.alamat, s.kelas_id, s.status_aktif,
                       k.kode_kelas, k.nama_kelas, k.tingkat
                FROM wali_murid_siswa wms
                JOIN siswa s ON wms.siswa_id = s.id
                LEFT JOIN kelas k ON s.kelas_id = k.id
                WHERE wms.wali_murid_id = :wali_murid_id
                ORDER BY s.nama_siswa ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':wali_murid_id' => $waliMuridId]);

        return $stmt->fetchAll();
    }

    public function punyaAksesSiswa(int $waliMuridId, int $siswaId): bool
    {
        $sql = 'SELECT 1
                FROM wali_murid_siswa
                WHERE wali_murid_id = :wali_murid_id AND siswa_id = :siswa_id
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':wali_murid_id' => $waliMuridId,
            ':siswa_id'      => $siswaId,
        ]);

        return (bool) $stmt->fetchColumn();
    }

    public function hubungkanSiswa(int $waliMuridId, int $siswaId): bool
    {
        $sql = 'INSERT IGNORE INTO wali_murid_siswa (wali_murid_id, siswa_id)
                VALUES (:wali_murid_id, :siswa_id)';

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':wali_murid_id' => $waliMuridId,
            ':siswa_id'      => $siswaId,
        ]);
    }
}