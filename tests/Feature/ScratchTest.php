<?php

use Illuminate\Support\Facades\DB;

test('scratch connection', function (): void {
    dump(config('database.default'), DB::connection()->getDriverName(), DB::connection()->getDatabaseName(), app()->environment(), getenv('DB_CONNECTION'), $_ENV['DB_CONNECTION'] ?? null);
    expect(true)->toBeTrue();
});
