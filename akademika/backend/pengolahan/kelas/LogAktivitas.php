<?php

declare(strict_types=1);

class LogAktivitas
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function catat(
        ?int $userId,
        string $namaPengguna,
        string $roleAktif,
        string $jenisAktivitas,
        string $deskripsi,
        ?string $dataTerkait = null
    ): bool {
        $sql = 'INSERT INTO log_aktivitas
                    (user_id, nama_pengguna, role_aktif, jenis_aktivitas, deskripsi, data_terkait, waktu_aktivitas)
                VALUES
                    (:user_id, :nama_pengguna, :role_aktif, :jenis_aktivitas, :deskripsi, :data_terkait, NOW())';

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':user_id'          => $userId,
            ':nama_pengguna'  => trim($namaPengguna),
            ':role_aktif'     => trim($roleAktif),
            ':jenis_aktivitas'=> trim($jenisAktivitas),
            ':deskripsi'        => trim($deskripsi),
            ':data_terkait'   => $dataTerkait !== null ? trim($dataTerkait) : null,
        ]);
    }

    public function ambilSemua(int $limit = 100): array
    {
        $limitAman = max(1, min($limit, 500));

        $sql = 'SELECT id, user_id, nama_pengguna, role_aktif, jenis_aktivitas, deskripsi, data_terkait, waktu_aktivitas
                FROM log_aktivitas
                ORDER BY waktu_aktivitas DESC, id DESC
                LIMIT :limit_baris';

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit_baris', $limitAman, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}