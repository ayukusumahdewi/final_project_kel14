<?php

declare(strict_types=1);

class User
{
    private PDO $db;
    private ?bool $hasStatusAkun = null;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    private function adaKolomStatusAkun(): bool
    {
        if ($this->hasStatusAkun !== null) {
            return $this->hasStatusAkun;
        }

        try {
            $stmt = $this->db->query("SHOW COLUMNS FROM `users` LIKE 'status_akun'");
            $this->hasStatusAkun = (bool) ($stmt && $stmt->fetch());
        } catch (Throwable) {
            $this->hasStatusAkun = false;
        }

        return $this->hasStatusAkun;
    }

    public function cariBerdasarkanUsername(string $username): ?array
    {
        $selectKolom = 'id, username, password, nama_lengkap, email, status_aktif, terakhir_login';
        if ($this->adaKolomStatusAkun()) {
            $selectKolom .= ', status_akun';
        }

        $sql = "SELECT {$selectKolom}
                FROM users
                WHERE LOWER(username) = LOWER(:username)
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':username' => trim($username)]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public function verifikasiLogin(string $username, string $password): ?array
    {
        $user = $this->cariBerdasarkanUsername($username);
        if ($user === null) {
            return null;
        }

        if (isset($user['status_aktif']) && (int) $user['status_aktif'] !== 1) {
            return null;
        }

        if (isset($user['status_akun']) && is_string($user['status_akun']) && $user['status_akun'] !== '') {
            $status = strtolower(trim($user['status_akun']));
            if (!in_array($status, ['aktif', 'active', '1'], true)) {
                return null;
            }
        }

        if (!password_verify($password, (string) $user['password'])) {
            return null;
        }

        unset($user['password']);
        return $user;
    }

    public function ambilDaftarRole(int $userId): array
    {
        $sql = 'SELECT r.id, r.nama_role, r.keterangan
                FROM user_roles ur
                JOIN roles r ON ur.role_id = r.id
                WHERE ur.user_id = :user_id
                ORDER BY r.id ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':user_id' => $userId]);

        return $stmt->fetchAll();
    }

    public function punyaRole(int $userId, string $namaRole): bool
    {
        $sql = 'SELECT 1
                FROM user_roles ur
                JOIN roles r ON ur.role_id = r.id
                WHERE ur.user_id = :user_id AND LOWER(r.nama_role) = LOWER(:nama_role)
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':user_id'   => $userId,
            ':nama_role' => trim($namaRole),
        ]);

        return (bool) $stmt->fetchColumn();
    }

    public function perbaruiTerakhirLogin(int $userId): bool
    {
        $sql = 'UPDATE users SET terakhir_login = NOW() WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $userId]);
    }
}