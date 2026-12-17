<?php

declare(strict_types=1);

namespace App\Support\Install;

use PDO;
use PDOException;

class DatabaseConnectionTester
{
    public function __construct(private readonly DatabaseErrorMapper $mapper) {}

    /**
     * @param  array{host: string, port: int|string, database: string, username: string, password: string}  $connection
     */
    public function probe(array $connection): DatabaseProbe
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $connection['host'],
            $connection['port'],
            $connection['database'],
        );

        try {
            $pdo = new PDO(
                $dsn,
                $connection['username'],
                $connection['password'],
                [PDO::ATTR_TIMEOUT => 3, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
            );

            $statement = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ?');
            $statement->execute([$connection['database']]);
            $tableCount = (int) $statement->fetchColumn();

            $hasUsers = false;

            if ($tableCount > 0) {
                $usersCheck = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ? AND table_name = ?');
                $usersCheck->execute([$connection['database'], 'users']);

                if ((int) $usersCheck->fetchColumn() > 0) {
                    $hasUsers = (bool) $pdo->query('SELECT EXISTS(SELECT 1 FROM `users`)')->fetchColumn();
                }
            }

            return DatabaseProbe::success($tableCount, $hasUsers);
        } catch (PDOException $exception) {
            if ($this->extractCode($exception) === 1049) {
                try {
                    $this->serverConnection($connection);

                    return DatabaseProbe::missingDatabase();
                } catch (PDOException $fallback) {
                    return DatabaseProbe::failure($this->mapper->messageFor($fallback));
                }
            }

            return DatabaseProbe::failure($this->mapper->messageFor($exception));
        }
    }

    /**
     * @param  array{host: string, port: int|string, database: string, username: string, password: string}  $connection
     */
    public function createDatabase(array $connection): void
    {
        if (preg_match('/^[A-Za-z0-9_]+$/', $connection['database']) !== 1) {
            throw InstallerException::forDatabase('Nama database hanya boleh berisi huruf, angka, dan garis bawah.');
        }

        try {
            $pdo = $this->serverConnection($connection);
            $pdo->exec(sprintf(
                'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
                $connection['database'],
            ));
        } catch (PDOException $exception) {
            throw InstallerException::forDatabase($this->mapper->messageFor($exception));
        }
    }

    /**
     * @param  array{host: string, port: int|string, database: string, username: string, password: string}  $connection
     */
    private function serverConnection(array $connection): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;charset=utf8mb4',
            $connection['host'],
            $connection['port'],
        );

        return new PDO(
            $dsn,
            $connection['username'],
            $connection['password'],
            [PDO::ATTR_TIMEOUT => 3, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
        );
    }

    private function extractCode(PDOException $exception): int
    {
        if (preg_match('/\[(\d+)\]/', $exception->getMessage(), $matches) === 1) {
            return (int) $matches[1];
        }

        return is_numeric($exception->getCode()) ? (int) $exception->getCode() : 0;
    }
}
