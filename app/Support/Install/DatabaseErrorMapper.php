<?php

declare(strict_types=1);

namespace App\Support\Install;

use PDOException;

class DatabaseErrorMapper
{
    public function messageFor(PDOException $exception): string
    {
        $code = $this->extractCode($exception);

        return match ($code) {
            1045 => 'Kredensial database salah. Periksa username dan password.',
            1049 => 'Database tidak ditemukan. Buat dulu database tersebut.',
            1044 => 'User database tidak punya akses ke database ini.',
            2002, 2003 => 'Tidak bisa terhubung ke server database. Periksa host dan port.',
            default => 'Koneksi database gagal: '.$exception->getMessage(),
        };
    }

    private function extractCode(PDOException $exception): int
    {
        if (is_int($exception->getCode()) && $exception->getCode() !== 0) {
            return $exception->getCode();
        }

        if (preg_match('/\[(\d+)\]/', $exception->getMessage(), $matches) === 1) {
            return (int) $matches[1];
        }

        return is_numeric($exception->getCode()) ? (int) $exception->getCode() : 0;
    }
}
