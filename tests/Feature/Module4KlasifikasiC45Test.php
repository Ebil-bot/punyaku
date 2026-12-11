<?php

use App\Enums\JenisKelamin;
use App\Enums\KelompokUmur;
use App\Enums\Peran;
use App\Models\Pasien;
use App\Models\Pengguna;
use App\Models\RekamMedisHarian;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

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

test('classifies DM + HT, Gastritis + HT, and unrecognized diagnoses within <2s', function (): void {
    Http::fake([
        '*/predict' => function ($request) {
            $diag = mb_strtolower((string) $request['diagnosa_medis']);
            $diet = match (true) {
                str_contains($diag, 'dm') && str_contains($diag, 'ht') => 'DM + R. Garam',
                str_contains($diag, 'gastritis') && str_contains($diag, 'ht') => 'Lambung + R. Garam',
                default => 'TKTP',
            };

            return Http::response([
                'predicted_diet_class' => $diet,
                'rule_path' => ["Diagnosa: {$request['diagnosa_medis']}"],
                'model_version' => 'c45-v1.0',
            ], 200);
        },
    ]);

    $pasien = Pasien::query()->create([
        'no_rm' => 'RM-C45-01',
        'nama' => 'Pasien C45',
        'usia' => 45,
        'jenis_kelamin' => JenisKelamin::P,
        'kamar' => 'Melati 3A',
    ]);

    $cases = [
        ['DM + HT', 'DM + R. Garam'],
        ['Gastritis + HT', 'Lambung + R. Garam'],
        ['Diagnosis Baru XYZ', 'TKTP'],
    ];

    foreach ($cases as [$diag, $expected]) {
        $rec = RekamMedisHarian::query()->create([
            'pasien_id' => $pasien->id,
            'tanggal' => '2026-10-04',
            'diagnosa_medis' => $diag,
            'kelompok_umur' => KelompokUmur::Antara35Dan55,
            'jenis_kelamin' => JenisKelamin::P,
        ]);

        $resp = $this->withToken($this->token)->postJson("/api/v1/prescriptions/generate/{$rec->id}", [
            'berat_badan_kg' => 62,
            'tinggi_badan_cm' => 155,
            'faktor_aktivitas' => 1.2,
            'faktor_stres' => 1.0,
            'alergen' => ['kacang'],
        ]);

        $resp->assertOk()
            ->assertJsonPath('stage_1_classification.predicted_diet_class', $expected);
        expect($resp->json('processing_ms'))->toBeLessThan(2000);
    }
});

test('returns 503 and offers manual diet fallback when ML service is unavailable', function (): void {
    Http::fake([
        '*/predict' => static fn () => throw new ConnectionException('Connection refused'),
    ]);

    $pasien = Pasien::query()->create([
        'no_rm' => 'RM-C45-DOWN',
        'nama' => 'Pasien Fallback',
        'usia' => 40,
        'jenis_kelamin' => JenisKelamin::L,
        'kamar' => 'Anggrek 1',
    ]);
    $rec = RekamMedisHarian::query()->create([
        'pasien_id' => $pasien->id,
        'tanggal' => '2026-10-04',
        'diagnosa_medis' => 'DM',
        'kelompok_umur' => KelompokUmur::Antara35Dan55,
        'jenis_kelamin' => JenisKelamin::L,
    ]);

    $this->withToken($this->token)
        ->postJson("/api/v1/prescriptions/generate/{$rec->id}")
        ->assertStatus(503)
        ->assertJsonPath('error.code', 'ml_service_unavailable');

    $this->actingAs($this->user)
        ->post("/lembar-pasien/{$pasien->id}/klasifikasi", [
            'record_id' => $rec->id,
            'tanggal' => '2026-10-04',
            'kelompok_umur' => '35–55',
            'jenis_kelamin' => 'L',
            'diagnosa_medis' => 'DM',
        ])
        ->assertRedirect("/lembar-pasien/{$pasien->id}")
        ->assertSessionHas('mlError');

    $this->actingAs($this->user)
        ->post("/lembar-pasien/{$pasien->id}/validasi", [
            'record_id' => $rec->id,
            'tanggal' => '2026-10-04',
            'kelompok_umur' => '35–55',
            'jenis_kelamin' => 'L',
            'diagnosa_medis' => 'DM',
            'diet_final' => 'DM',
            'menu_id' => 0,
            'custom_menu_name' => 'Menu Manual DM',
        ])
        ->assertRedirect("/lembar-pasien/{$pasien->id}");

    expect($pasien->etiketSaji()->count())->toBe(1);
});
