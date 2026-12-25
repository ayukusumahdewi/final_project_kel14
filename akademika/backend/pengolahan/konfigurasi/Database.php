<?php

declare(strict_types=1);

class Database
{
    private string $host;
    private string $dbName;
    private string $username;
    private string $password;
    private string $charset;
    private ?PDO $koneksi = null;

    public function __construct(
        string $host = 'localhost',
        string $dbName = 'db_akademika',
        string $username = 'root',
        string $password = 'Aku00',
        string $charset = 'utf8mb4'
    ) {
        $this->host     = (string) ($_ENV['DB_HOST'] ?? getenv('DB_HOST') ?: $host);
        $this->dbName   = (string) ($_ENV['DB_NAME'] ?? getenv('DB_NAME') ?: $dbName);
        $this->username = (string) ($_ENV['DB_USER'] ?? getenv('DB_USER') ?: $username);
        $this->password = (string) ($_ENV['DB_PASS'] ?? getenv('DB_PASS') ?: $password);
        $this->charset  = $charset;
    }

    public function getKoneksi(): PDO
    {
        if ($this->koneksi instanceof PDO) {
            return $this->koneksi;
        }

        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            $this->host,
            $this->dbName,
            $this->charset
        );

        $opsi = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $this->koneksi = new PDO($dsn, $this->username, $this->password, $opsi);
            return $this->koneksi;
        } catch (PDOException $e) {
            throw new RuntimeException('Koneksi database gagal: ' . $e->getMessage(), 0, $e);
        }
    }

    public function tutupKoneksi(): void
    {
        $this->koneksi = null;
    }
}