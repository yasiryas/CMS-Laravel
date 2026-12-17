<?php

declare(strict_types=1);

use App\Support\Install\InstallLock;

test('lock reports existence and writes a timestamp', function (): void {
    $path = storage_path('framework/testing/install-lock-'.uniqid().'.lock');
    $lock = new InstallLock($path);

    expect($lock->exists())->toBeFalse();

    $lock->write();

    expect($lock->exists())->toBeTrue()
        ->and(file_get_contents($path))->not->toBe('');

    unlink($path);
});
