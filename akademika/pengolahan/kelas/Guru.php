<?php

declare(strict_types=1);

class Guru
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function ambilSemua(): array
    {
        $sql = 'SELECT g.id, g.user_id, g.nip, g.nama_guru, g.jenis_kelamin,
                       g.no_hp, g.alamat, g.status_aktif, g.dibuat_pada,
                       u.username, u.email
                FROM guru g
                JOIN users u ON g.user_id = u.id
                ORDER BY g.nama_guru ASC';

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    public function cariBerdasarkanUserId(int $userId): ?array
    {
        $sql = 'SELECT g.id, g.user_id, g.nip, g.nama_guru, g.jenis_kelamin,
                       g.no_hp, g.alamat, g.status_aktif, g.dibuat_pada
                FROM guru g
                WHERE g.user_id = :user_id
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        $data = $stmt->fetch();

        return $data ?: null;
    }

    public function ambilPenugasanMengajar(int $guruId): array
    {
        $sql = 'SELECT pg.id, pg.guru_id, pg.kelas_id, pg.mata_pelajaran_id,
                       pg.tahun_ajaran_id, pg.semester_id,
                       k.kode_kelas, k.nama_kelas, k.tingkat,
                       mp.kode_mapel, mp.nama_mapel,
                       ta.tahun, s.nama_semester
                FROM penugasan_guru pg
                JOIN kelas k ON pg.kelas_id = k.id
                JOIN mata_pelajaran mp ON pg.mata_pelajaran_id = mp.id
                JOIN tahun_ajaran ta ON pg.tahun_ajaran_id = ta.id
                JOIN semester s ON pg.semester_id = s.id
                WHERE pg.guru_id = :guru_id
                ORDER BY ta.id DESC, s.id DESC, k.nama_kelas ASC, mp.nama_mapel ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':guru_id' => $guruId]);

        return $stmt->fetchAll();
    }

    public function cekPenugasanMengajar(
        int $guruId,
        int $kelasId,
        int $mataPelajaranId,
        int $tahunAjaranId,
        int $semesterId
    ): bool {
        $sql = 'SELECT 1
                FROM penugasan_guru
                WHERE guru_id = :guru_id
                  AND kelas_id = :kelas_id
                  AND mata_pelajaran_id = :mapel_id
                  AND tahun_ajaran_id = :ta_id
                  AND semester_id = :semester_id
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':guru_id'     => $guruId,
            ':kelas_id'    => $kelasId,
            ':mapel_id'    => $mataPelajaranId,
            ':ta_id'       => $tahunAjaranId,
            ':semester_id' => $semesterId,
        ]);

        return (bool) $stmt->fetchColumn();
    }

    public function ambilPenugasanWaliKelas(int $guruId): array
    {
        $sql = 'SELECT pwk.id, pwk.guru_id, pwk.kelas_id, pwk.tahun_ajaran_id, pwk.semester_id,
                       k.kode_kelas, k.nama_kelas, k.tingkat,
                       ta.tahun, s.nama_semester
                FROM penugasan_wali_kelas pwk
                JOIN kelas k ON pwk.kelas_id = k.id
                JOIN tahun_ajaran ta ON pwk.tahun_ajaran_id = ta.id
                JOIN semester s ON pwk.semester_id = s.id
                WHERE pwk.guru_id = :guru_id
                ORDER BY ta.id DESC, s.id DESC, k.nama_kelas ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':guru_id' => $guruId]);

        return $stmt->fetchAll();
    }

    public function adalahWaliKelas(int $guruId, ?int $kelasId = null): bool
    {
        $sql = 'SELECT 1 FROM penugasan_wali_kelas WHERE guru_id = :guru_id';
        $params = [':guru_id' => $guruId];

        if ($kelasId !== null && $kelasId > 0) {
            $sql .= ' AND kelas_id = :kelas_id';
            $params[':kelas_id'] = $kelasId;
        }

        $sql .= ' LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (bool) $stmt->fetchColumn();
    }

    public function tambah(
        int $userId,
        string $nip,
        string $namaGuru,
        string $jenisKelamin,
        ?string $noHp,
        ?string $alamat,
        int $statusAktif = 1
    ): int {
        $sql = 'INSERT INTO guru (user_id, nip, nama_guru, jenis_kelamin, no_hp, alamat, status_aktif)
                VALUES (:user_id, :nip, :nama_guru, :jenis_kelamin, :no_hp, :alamat, :status_aktif)';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':user_id'       => $userId,
            ':nip'           => trim($nip),
            ':nama_guru'     => trim($namaGuru),
            ':jenis_kelamin' => strtoupper(trim($jenisKelamin)),
            ':no_hp'         => $noHp !== null && trim($noHp) !== '' ? trim($noHp) : null,
            ':alamat'        => $alamat !== null && trim($alamat) !== '' ? trim($alamat) : null,
            ':status_aktif'  => $statusAktif === 1 ? 1 : 0,
        ]);

        return (int) $this->db->lastInsertId();
    }
}