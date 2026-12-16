<?php

declare(strict_types=1);

class Kelas
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function ambilSemua(): array
    {
        $sql = 'SELECT id, kode_kelas, nama_kelas, tingkat, keterangan, dibuat_pada
                FROM kelas
                ORDER BY tingkat ASC, nama_kelas ASC';

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    public function cariBerdasarkanId(int $id): ?array
    {
        $sql = 'SELECT id, kode_kelas, nama_kelas, tingkat, keterangan, dibuat_pada
                FROM kelas
                WHERE id = :id
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $data = $stmt->fetch();

        return $data ?: null;
    }

    public function tambah(string $kodeKelas, string $namaKelas, string $tingkat, ?string $keterangan = null): int
    {
        $sql = 'INSERT INTO kelas (kode_kelas, nama_kelas, tingkat, keterangan)
                VALUES (:kode_kelas, :nama_kelas, :tingkat, :keterangan)';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':kode_kelas' => strtoupper(trim($kodeKelas)),
            ':nama_kelas' => trim($namaKelas),
            ':tingkat'    => trim($tingkat),
            ':keterangan' => $keterangan !== null && trim($keterangan) !== '' ? trim($keterangan) : null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function perbarui(int $id, string $kodeKelas, string $namaKelas, string $tingkat, ?string $keterangan = null): bool
    {
        $sql = 'UPDATE kelas
                SET kode_kelas = :kode_kelas,
                    nama_kelas = :nama_kelas,
                    tingkat = :tingkat,
                    keterangan = :keterangan
                WHERE id = :id';

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id'         => $id,
            ':kode_kelas' => strtoupper(trim($kodeKelas)),
            ':nama_kelas' => trim($namaKelas),
            ':tingkat'    => trim($tingkat),
            ':keterangan' => $keterangan !== null && trim($keterangan) !== '' ? trim($keterangan) : null,
        ]);
    }

    public function hapus(int $id): bool
    {
        $sql = 'DELETE FROM kelas WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }
}