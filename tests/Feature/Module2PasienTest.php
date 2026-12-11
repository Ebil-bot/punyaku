<?php

use App\Enums\Peran;
use App\Models\Pasien;
use App\Models\Pengguna;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    isolateNutriCareFiles();
    $this->user = Pengguna::query()->create([
        'username' => 'nutrisionis_pragaan',
        'password_hash' => Hash::make('Nutrisionis2026!', ['rounds' => 12]),
        'role' => Peran::AhliGizi,
    ]);
    $this->token = $this->postJson('/api/v1/auth/login', [
        'username' => 'nutrisionis_pragaan',
        'password' => 'Nutrisionis2026!',
    ])->json('access_token');
});

test('can create, read, update patient and reject duplicate no_rm', function (): void {
    $create = $this->withToken($this->token)->postJson('/api/v1/patients', [
        'no_rm' => 'RM-2026-001',
        'nama' => 'Pasien Uji 1',
        'usia' => 45,
        'jenis_kelamin' => 'P',
        'kamar' => 'Melati 3A',
    ]);
    $create->assertCreated()->assertJsonPath('no_rm', 'RM-2026-001');
    $id = $create->json('id');

    $this->withToken($this->token)->postJson('/api/v1/patients', [
        'no_rm' => 'RM-2026-001',
        'nama' => 'Pasien Duplikat',
        'usia' => 30,
        'jenis_kelamin' => 'L',
        'kamar' => 'Anggrek 1',
    ])->assertStatus(422)->assertJsonPath('error.code', 'validation_failed');

    $this->withToken($this->token)->patchJson("/api/v1/patients/{$id}", [
        'kamar' => 'Melati 3B',
    ])->assertOk()->assertJsonPath('kamar', 'Melati 3B');

    $this->withToken($this->token)->getJson("/api/v1/patients/{$id}")
        ->assertOk()
        ->assertJsonPath('kamar', 'Melati 3B');
});

test('inertia antrean pasien creates patient and renders queue', function (): void {
    $this->actingAs($this->user)
        ->post('/antrean/pasien', [
            'no_rm' => 'RM-2026-002',
            'nama' => 'Pasien Inertia',
            'usia' => 50,
            'jenis_kelamin' => 'L',
            'kamar' => 'Anggrek 2',
        ])
        ->assertRedirect();

    expect(Pasien::query()->where('no_rm', 'RM-2026-002')->exists())->toBeTrue();

    $this->actingAs($this->user)
        ->get('/antrean')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('AntreanPasien')
            ->has('rows', 1)
            ->where('rows.0.no_rm', 'RM-2026-002')
        );
});
