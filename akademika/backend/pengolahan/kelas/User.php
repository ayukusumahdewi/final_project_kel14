<?php

declare(strict_types=1);

class User
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function cariBerdasarkanUsername(string $username): ?array
    {
        $sql = 'SELECT id, username, password, nama_lengkap, email, status_aktif, terakhir_login
                FROM users
                WHERE username = :username
                LIMIT 1';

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

        if ((int) $user['status_aktif'] !== 1) {
            return null;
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
                WHERE ur.user_id = :user_id AND r.nama_role = :nama_role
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