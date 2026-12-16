<?php

declare(strict_types=1);

class Admin
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function ambilRingkasanSistem(): array
    {
        $totalSiswa = (int) $this->db->query('SELECT COUNT(*) FROM siswa')->fetchColumn();
        $totalGuru  = (int) $this->db->query('SELECT COUNT(*) FROM guru')->fetchColumn();
        $totalKelas = (int) $this->db->query('SELECT COUNT(*) FROM kelas')->fetchColumn();
        $totalMapel = (int) $this->db->query('SELECT COUNT(*) FROM mata_pelajaran')->fetchColumn();
        $totalNilai = (int) $this->db->query('SELECT COUNT(*) FROM nilai')->fetchColumn();

        return [
            'total_siswa' => $totalSiswa,
            'total_guru'  => $totalGuru,
            'total_kelas' => $totalKelas,
            'total_mapel' => $totalMapel,
            'total_nilai' => $totalNilai,
        ];
    }

    public function ambilPeriodeAktif(): array
    {
        $sqlTa = 'SELECT id, tahun, status_aktif FROM tahun_ajaran WHERE status_aktif = 1 ORDER BY id DESC LIMIT 1';
        $ta = $this->db->query($sqlTa)->fetch() ?: null;

        $semester = null;
        if ($ta !== null) {
            $sqlSem = 'SELECT id, tahun_ajaran_id, nama_semester, status_aktif
                       FROM semester
                       WHERE tahun_ajaran_id = :ta_id AND status_aktif = 1
                       ORDER BY id DESC LIMIT 1';
            $stmtSem = $this->db->prepare($sqlSem);
            $stmtSem->execute([':ta_id' => (int) $ta['id']]);
            $semester = $stmtSem->fetch() ?: null;
        }

        return [
            'tahun_ajaran' => $ta,
            'semester'     => $semester,
        ];
    }
}