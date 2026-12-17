<?php

declare(strict_types=1);

namespace App\Support\Install;

final class DatabaseProbe
{
    public function __construct(
        public readonly bool $connected,
        public readonly bool $databaseMissing,
        public readonly bool $hasUsers,
        public readonly int $tableCount,
        public readonly ?string $error = null,
    ) {}

    public static function success(int $tableCount, bool $hasUsers): self
    {
        return new self(true, false, $hasUsers, $tableCount);
    }

    public static function missingDatabase(string $message = 'Database tidak ditemukan. Buat dulu database tersebut.'): self
    {
        return new self(false, true, false, 0, $message);
    }

    public static function failure(string $error): self
    {
        return new self(false, false, false, 0, $error);
    }
}
