<?php

declare(strict_types=1);

use App\Support\Install\DatabaseErrorMapper;

it('maps mysql error codes to specific indonesian messages', function (int $code, string $expected): void {
    $exception = new PDOException('SQLSTATE[HY000] ['.$code.'] test', $code);

    expect((new DatabaseErrorMapper)->messageFor($exception))->toContain($expected);
})->with([
    [1045, 'Kredensial database salah'],
    [1049, 'Database tidak ditemukan'],
    [1044, 'tidak punya akses'],
    [2002, 'Tidak bisa terhubung ke server database'],
    [2003, 'Tidak bisa terhubung ke server database'],
]);

it('falls back to a generic message for unknown errors', function (): void {
    $exception = new PDOException('SQLSTATE[HY000] [9999] unknown', 9999);

    expect((new DatabaseErrorMapper)->messageFor($exception))->toContain('Koneksi database gagal');
});
