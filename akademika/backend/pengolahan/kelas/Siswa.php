<?php

declare(strict_types=1);

class Siswa
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function ambilSemua(?string $kataKunci = null, ?int $kelasId = null): array
    {
        $sql = 'SELECT s.id, s.nis, s.nisn, s.nama_siswa, s.jenis_kelamin,
                       s.tanggal_lahir, s.alamat, s.kelas_id, s.status_aktif, s.dibuat_pada,
                       k.kode_kelas, k.nama_kelas, k.tingkat
                FROM siswa s
                LEFT JOIN kelas k ON s.kelas_id = k.id
                WHERE 1=1';

        $params = [];

        if ($kataKunci !== null && trim($kataKunci) !== '') {
            $sql .= ' AND (s.nama_siswa LIKE :kata_kunci OR s.nis LIKE :kata_kunci OR s.nisn LIKE :kata_kunci)';
            $params[':kata_kunci'] = '%' . trim($kataKunci) . '%';
        }

        if ($kelasId !== null && $kelasId > 0) {
            $sql .= ' AND s.kelas_id = :kelas_id';
            $params[':kelas_id'] = $kelasId;
        }

        $sql .= ' ORDER BY s.nama_siswa ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function cariBerdasarkanId(int $id): ?array
    {
        $sql = 'SELECT s.id, s.nis, s.nisn, s.nama_siswa, s.jenis_kelamin,
                       s.tanggal_lahir, s.alamat, s.kelas_id, s.status_aktif, s.dibuat_pada,
                       k.kode_kelas, k.nama_kelas, k.tingkat
                FROM siswa s
                LEFT JOIN kelas k ON s.kelas_id = k.id
                WHERE s.id = :id
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $data = $stmt->fetch();

        return $data ?: null;
    }

    public function tambah(
        string $nis,
        ?string $nisn,
        string $namaSiswa,
        string $jenisKelamin,
        ?string $tanggalLahir,
        ?string $alamat,
        ?int $kelasId,
        int $statusAktif = 1
    ): int {
        $sql = 'INSERT INTO siswa (
                    nis, nisn, nama_siswa, jenis_kelamin, tanggal_lahir, alamat, kelas_id, status_aktif
                ) VALUES (
                    :nis, :nisn, :nama_siswa, :jenis_kelamin, :tanggal_lahir, :alamat, :kelas_id, :status_aktif
                )';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':nis'           => trim($nis),
            ':nisn'          => $nisn !== null && trim($nisn) !== '' ? trim($nisn) : null,
            ':nama_siswa'    => trim($namaSiswa),
            ':jenis_kelamin' => strtoupper(trim($jenisKelamin)),
            ':tanggal_lahir' => $tanggalLahir !== null && trim($tanggalLahir) !== '' ? trim($tanggalLahir) : null,
            ':alamat'        => $alamat !== null && trim($alamat) !== '' ? trim($alamat) : null,
            ':kelas_id'      => ($kelasId !== null && $kelasId > 0) ? $kelasId : null,
            ':status_aktif'  => $statusAktif === 1 ? 1 : 0,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function perbarui(
        int $id,
        string $nis,
        ?string $nisn,
        string $namaSiswa,
        string $jenisKelamin,
        ?string $tanggalLahir,
        ?string $alamat,
        ?int $kelasId,
        int $statusAktif = 1
    ): bool {
        $sql = 'UPDATE siswa
                SET nis = :nis,
                    nisn = :nisn,
                    nama_siswa = :nama_siswa,
                    jenis_kelamin = :jenis_kelamin,
                    tanggal_lahir = :tanggal_lahir,
                    alamat = :alamat,
                    kelas_id = :kelas_id,
                    status_aktif = :status_aktif
                WHERE id = :id';

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id'            => $id,
            ':nis'           => trim($nis),
            ':nisn'          => $nisn !== null && trim($nisn) !== '' ? trim($nisn) : null,
            ':nama_siswa'    => trim($namaSiswa),
            ':jenis_kelamin' => strtoupper(trim($jenisKelamin)),
            ':tanggal_lahir' => $tanggalLahir !== null && trim($tanggalLahir) !== '' ? trim($tanggalLahir) : null,
            ':alamat'        => $alamat !== null && trim($alamat) !== '' ? trim($alamat) : null,
            ':kelas_id'      => ($kelasId !== null && $kelasId > 0) ? $kelasId : null,
            ':status_aktif'  => $statusAktif === 1 ? 1 : 0,
        ]);
    }

    public function hapus(int $id): bool
    {
        $sql = 'DELETE FROM siswa WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }
}