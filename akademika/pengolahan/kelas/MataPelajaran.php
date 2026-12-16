<?php

declare(strict_types=1);

class MataPelajaran
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function ambilSemua(): array
    {
        $sql = 'SELECT id, kode_mapel, nama_mapel, deskripsi, dibuat_pada
                FROM mata_pelajaran
                ORDER BY nama_mapel ASC';

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    public function cariBerdasarkanId(int $id): ?array
    {
        $sql = 'SELECT id, kode_mapel, nama_mapel, deskripsi, dibuat_pada
                FROM mata_pelajaran
                WHERE id = :id
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $data = $stmt->fetch();

        return $data ?: null;
    }

    public function tambah(string $kodeMapel, string $namaMapel, ?string $deskripsi = null): int
    {
        $sql = 'INSERT INTO mata_pelajaran (kode_mapel, nama_mapel, deskripsi)
                VALUES (:kode_mapel, :nama_mapel, :deskripsi)';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':kode_mapel' => strtoupper(trim($kodeMapel)),
            ':nama_mapel' => trim($namaMapel),
            ':deskripsi'  => $deskripsi !== null && trim($deskripsi) !== '' ? trim($deskripsi) : null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function perbarui(int $id, string $kodeMapel, string $namaMapel, ?string $deskripsi = null): bool
    {
        $sql = 'UPDATE mata_pelajaran
                SET kode_mapel = :kode_mapel,
                    nama_mapel = :nama_mapel,
                    deskripsi = :deskripsi
                WHERE id = :id';

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id'         => $id,
            ':kode_mapel' => strtoupper(trim($kodeMapel)),
            ':nama_mapel' => trim($namaMapel),
            ':deskripsi'  => $deskripsi !== null && trim($deskripsi) !== '' ? trim($deskripsi) : null,
        ]);
    }

    public function hapus(int $id): bool
    {
        $sql = 'DELETE FROM mata_pelajaran WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }
}