<?php

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Services\Auth\AkunNonaktifService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function (): void {
    isolateNutriCareFiles();
    RateLimiter::clear('nutrisionis_pragaan|127.0.0.1');
    RateLimiter::clear('wrong_user|127.0.0.1');

    Pengguna::query()->create([
        'username' => 'admin_pragaan',
        'password_hash' => Hash::make('AdminPragaan2026!', ['rounds' => 12]),
        'role' => Peran::Admin,
    ]);
    Pengguna::query()->create([
        'username' => 'nutrisionis_pragaan',
        'password_hash' => Hash::make('Nutrisionis2026!', ['rounds' => 12]),
        'role' => Peran::AhliGizi,
    ]);
    Pengguna::query()->create([
        'username' => 'dapur_pragaan',
        'password_hash' => Hash::make('DapurPragaan2026!', ['rounds' => 12]),
        'role' => Peran::JuruMasak,
    ]);
});

test('valid login issues token and web login redirects per role', function (): void {
    $res = $this->postJson('/api/v1/auth/login', [
        'username' => 'nutrisionis_pragaan',
        'password' => 'Nutrisionis2026!',
    ]);
    $res->assertOk()->assertJsonStructure(['access_token', 'token_type', 'role']);
    expect($res->json('role'))->toBe('ahli_gizi');

    $webRes = $this->post('/login', [
        'username' => 'dapur_pragaan',
        'password' => 'DapurPragaan2026!',
    ]);
    $webRes->assertRedirect('/baki');
});

test('wrong password fails and 6 rapid attempts trigger 429 rate limit', function (): void {
    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/v1/auth/login', [
            'username' => 'wrong_user',
            'password' => 'salah',
        ])->assertStatus(401)->assertJsonPath('error.code', 'unauthenticated');
    }

    $this->postJson('/api/v1/auth/login', [
        'username' => 'wrong_user',
        'password' => 'salah',
    ])->assertStatus(429)->assertJsonPath('error.code', 'too_many_attempts');
});

test('rbac enforces 403 across roles and disabled accounts are rejected', function (): void {
    $cookToken = $this->postJson('/api/v1/auth/login', [
        'username' => 'dapur_pragaan',
        'password' => 'DapurPragaan2026!',
    ])->json('access_token');

    $this->withToken($cookToken)
        ->getJson('/api/v1/patients')
        ->assertStatus(403)
        ->assertJsonPath('error.code', 'forbidden');

    $dietitianToken = $this->postJson('/api/v1/auth/login', [
        'username' => 'nutrisionis_pragaan',
        'password' => 'Nutrisionis2026!',
    ])->json('access_token');

    $this->withToken($dietitianToken)
        ->getJson('/api/v1/users')
        ->assertStatus(403)
        ->assertJsonPath('error.code', 'forbidden');

    $adminToken = $this->postJson('/api/v1/auth/login', [
        'username' => 'admin_pragaan',
        'password' => 'AdminPragaan2026!',
    ])->json('access_token');

    $cook = Pengguna::query()->where('username', 'dapur_pragaan')->firstOrFail();
    $this->withToken($adminToken)
        ->patchJson("/api/v1/users/{$cook->id}", ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('is_active', false);

    expect(app(AkunNonaktifService::class)->isDisabled($cook->id))->toBeTrue();

    $this->withToken($cookToken)
        ->getJson('/api/v1/etiquette')
        ->assertStatus(401);
});

test('root url renders landing page for guests and redirects authenticated users', function () {
    $this->get('/')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Landing'));

    $dietitian = Pengguna::query()->where('username', 'nutrisionis_pragaan')->firstOrFail();

    $this->actingAs($dietitian)
        ->get('/')
        ->assertRedirect('/antrean');
});
