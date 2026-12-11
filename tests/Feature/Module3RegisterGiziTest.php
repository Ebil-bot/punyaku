<?php

use App\Enums\JenisKelamin;
use App\Enums\Peran;
use App\Models\Pasien;
use App\Models\Pengguna;
use Illuminate\Support\Facades\Hash;

beforeEach(function (): void {
    isolateNutriCareFiles();
    Pengguna::query()->create([
        'username' => 'nutrisionis_pragaan',
        'password_hash' => Hash::make('Nutrisionis2026!', ['rounds' => 12]),
        'role' => Peran::AhliGizi,
    ]);
    $this->token = $this->postJson('/api/v1/auth/login', [
        'username' => 'nutrisionis_pragaan',
        'password' => 'Nutrisionis2026!',
    ])->json('access_token');
});

test('stores nutrition register record and rejects empty diagnosis', function (): void {
    $pasien = Pasien::query()->create([
        'no_rm' => 'RM-2026-010',
        'nama' => 'Pasien Register',
        'usia' => 42,
        'jenis_kelamin' => JenisKelamin::P,
        'kamar' => 'Melati 1',
    ]);

    $this->withToken($this->token)->postJson("/api/v1/patients/{$pasien->id}/records", [
        'tanggal' => '2026-10-06',
        'diagnosa_medis' => '',
    ])->assertStatus(422)->assertJsonPath('error.code', 'validation_failed');

    $this->withToken($this->token)->postJson("/api/v1/patients/{$pasien->id}/records", [
        'tanggal' => '2026-10-06',
        'diagnosa_medis' => 'DM + HT',
    ])->assertCreated()->assertJsonPath('status', 'success');

    $records = $this->withToken($this->token)->getJson("/api/v1/patients/{$pasien->id}/records");
    $records->assertOk();
    expect($records->json('0.kelompok_umur'))->toBe('35–55');
    expect($records->json('0.diagnosa_medis'))->toBe('DM + HT');
});

test('derives kelompok_umur automatically at age boundaries 34, 35, 55, 56', function (): void {
    $cases = [
        [34, '<35'],
        [35, '35–55'],
        [55, '35–55'],
        [56, '>55'],
    ];

    foreach ($cases as $idx => [$usia, $expectedKu]) {
        $p = Pasien::query()->create([
            'no_rm' => "RM-BOUND-{$idx}",
            'nama' => "Pasien Batas {$usia}",
            'usia' => $usia,
            'jenis_kelamin' => JenisKelamin::L,
            'kamar' => 'Mawar 1',
        ]);

        $this->withToken($this->token)->postJson("/api/v1/patients/{$p->id}/records", [
            'tanggal' => '2026-10-06',
            'diagnosa_medis' => 'Obs. Febris',
        ])->assertCreated();

        $rec = $this->withToken($this->token)->getJson("/api/v1/patients/{$p->id}/records");
        expect($rec->json('0.kelompok_umur'))->toBe($expectedKu);
    }
});
