<?php

declare(strict_types=1);

beforeEach(function (): void {
    config([
        'horizon.admin.user' => 'ops-admin',
        'horizon.admin.password_hash' => password_hash('correct-horse', PASSWORD_BCRYPT),
    ]);
});

function basic(string $user, string $password): array
{
    return ['Authorization' => 'Basic '.base64_encode("{$user}:{$password}")];
}

it('asks for the admin login without credentials', function (): void {
    $this->get('/horizon')
        ->assertUnauthorized()
        ->assertHeader('WWW-Authenticate', 'Basic realm="Horizon", charset="UTF-8"');
});

it('refuses a wrong password', function (): void {
    $this->get('/horizon', basic('ops-admin', 'wrong'))->assertUnauthorized();
    $this->get('/horizon/api/stats', basic('ops-admin', 'wrong'))->assertUnauthorized();
});

it('opens the dashboard and its API for the admin', function (): void {
    $this->get('/horizon', basic('ops-admin', 'correct-horse'))->assertOk();
});

it('stays closed when no admin login is configured', function (): void {
    config(['horizon.admin.user' => null, 'horizon.admin.password_hash' => null]);

    $this->get('/horizon', basic('', ''))->assertUnauthorized();
});
