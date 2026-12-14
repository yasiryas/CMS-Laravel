<?php

declare(strict_types=1);

test('home page can be rendered', function (): void {
    $response = $this->get('/');

    $response->assertOk();
});

test('guest is redirected from dashboard to login', function (): void {
    $response = $this->get('/dashboard');

    $response->assertRedirect('/login');
});
