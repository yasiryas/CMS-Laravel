<?php

declare(strict_types=1);

use App\Support\Install\RequirementChecker;

test('checks expose required entries with unique keys', function (): void {
    $checks = (new RequirementChecker)->checks();

    $keys = array_column($checks, 'key');

    expect($keys)->toContain('php', 'pdo_mysql', 'mbstring', 'openssl', 'fileinfo', 'env_writable', 'build_manifest')
        ->and($keys)->toBe(array_unique($keys))
        ->and($checks[0])->toHaveKeys(['key', 'label', 'ok', 'required', 'hint']);
});

test('passes is true only when every required check is ok', function (): void {
    $checker = new RequirementChecker;
    $requiredOk = collect($checker->checks())
        ->where('required', true)
        ->every(fn (array $check): bool => $check['ok']);

    expect($checker->passes())->toBe($requiredOk);
});
