<?php

declare(strict_types=1);

namespace App\Support\Install;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class InstallationStatus
{
    public function __construct(private readonly InstallLock $lock) {}

    public function isInstalled(): bool
    {
        return $this->lock->exists();
    }

    public function hasExistingUsers(): bool
    {
        try {
            return Schema::hasTable('users') && DB::table('users')->exists();
        } catch (\Throwable) {
            return false;
        }
    }

    public function tableCount(): int
    {
        try {
            return count(Schema::getAllTables());
        } catch (\Throwable) {
            return 0;
        }
    }
}
