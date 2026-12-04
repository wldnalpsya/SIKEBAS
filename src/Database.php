<?php
declare(strict_types=1);

/**
 * Lapisan Koneksi & CRUD Database MySQL (PDO) untuk SIKEBAS.
 * Dirancang aman: jika layanan MySQL belum dinyalakan, aplikasi tetap berjalan
 * dan menampilkan status koneksi yang informatif tanpa error fatal.
 */
class Database
{
    private ?PDO $pdo = null;
    private string $lastError = '';

    public function __construct(array $cfg)
    {
        if (!extension_loaded('pdo_mysql')) {
            $this->lastError = 'Ekstensi PHP pdo_mysql belum aktif.';
            return;
        }

        try {
            $dsnBase = sprintf(
                'mysql:host=%s;port=%d;charset=%s',
                $cfg['host'],
                (int) $cfg['port'],
                $cfg['charset']
            );
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT            => 2,
            ];

            $conn = new PDO($dsnBase, $cfg['user'], $cfg['pass'], $options);

            // Buat database & tabel otomatis jika belum ada
            $dbName = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $cfg['dbname']);
            $conn->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $conn->exec("USE `{$dbName}`");
            $conn->exec("
                CREATE TABLE IF NOT EXISTS `evaluations` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `applicant_name` VARCHAR(120) NOT NULL,
                    `applicant_nim` VARCHAR(40) NOT NULL DEFAULT '',
                    `ipk` DECIMAL(4,2) NOT NULL,
                    `penghasilan` DECIMAL(5,2) NOT NULL,
                    `prestasi` DECIMAL(5,2) NOT NULL,
                    `final_score` DECIMAL(7,4) NOT NULL,
                    `status_kelayakan` VARCHAR(30) NOT NULL,
                    `fired_rules_count` INT UNSIGNED NOT NULL DEFAULT 0,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    INDEX `idx_score` (`final_score` DESC)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            $this->pdo = $conn;
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            $this->pdo = null;
        }
    }

    public function isConnected(): bool
    {
        return $this->pdo !== null;
    }

    public function getLastError(): string
    {
        return $this->lastError;
    }

    /**
     * Menyimpan hasil evaluasi Fuzzy Sugeno mahasiswa ke tabel evaluations.
     */
    public function saveEvaluation(string $name, string $nim, array $fuzzyResult): ?int
    {
        if (!$this->pdo) {
            return null;
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO `evaluations`
                (`applicant_name`, `applicant_nim`, `ipk`, `penghasilan`, `prestasi`, `final_score`, `status_kelayakan`, `fired_rules_count`)
            VALUES
                (:name, :nim, :ipk, :penghasilan, :prestasi, :score, :status, :fired)
        ");

        $stmt->execute([
            ':name'        => mb_substr(trim($name) ?: 'Kandidat Mahasiswa', 0, 120),
            ':nim'         => mb_substr(trim($nim), 0, 40),
            ':ipk'         => $fuzzyResult['inputs']['ipk'],
            ':penghasilan' => $fuzzyResult['inputs']['penghasilan'],
            ':prestasi'    => $fuzzyResult['inputs']['prestasi'],
            ':score'       => $fuzzyResult['defuzzification']['weighted_average'],
            ':status'      => $fuzzyResult['decision']['status'],
            ':fired'       => count($fuzzyResult['fired_rules']),
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Mengambil daftar peringkat kandidat tersimpan (skor tertinggi ke terendah).
     */
    public function getRankedEvaluations(int $limit = 100): array
    {
        if (!$this->pdo) {
            return [];
        }

        $stmt = $this->pdo->prepare("
            SELECT `id`, `applicant_name`, `applicant_nim`, `ipk`, `penghasilan`, `prestasi`,
                   `final_score`, `status_kelayakan`, `fired_rules_count`, `created_at`
            FROM `evaluations`
            ORDER BY `final_score` DESC, `id` DESC
            LIMIT :lim
        ");
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function deleteEvaluation(int $id): bool
    {
        if (!$this->pdo) {
            return false;
        }
        $stmt = $this->pdo->prepare('DELETE FROM `evaluations` WHERE `id` = :id');
        return $stmt->execute([':id' => $id]);
    }
}
