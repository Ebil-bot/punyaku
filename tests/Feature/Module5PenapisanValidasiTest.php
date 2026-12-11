<?php

use App\Enums\JenisKelamin;
use App\Enums\KelompokUmur;
use App\Enums\Peran;
use App\Models\EtiketSaji;
use App\Models\Pasien;
use App\Models\Pengguna;
use App\Models\RekamMedisHarian;
use App\Models\ResepMenu;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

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

test('eliminates peanut allergen menu with reason and atomically validates prescription', function (): void {
    Http::fake([
        '*/predict' => Http::response([
            'predicted_diet_class' => 'DM + R. Garam',
            'rule_path' => ['Diagnosa: DM + HT'],
            'model_version' => 'c45-v1.0',
        ], 200),
    ]);

    $pasien = Pasien::query()->create([
        'no_rm' => 'RM-L2-01',
        'nama' => 'Pasien Alergi',
        'usia' => 45,
        'jenis_kelamin' => JenisKelamin::P,
        'kamar' => 'Melati 3A',
    ]);
    $rec = RekamMedisHarian::query()->create([
        'pasien_id' => $pasien->id,
        'tanggal' => '2026-10-04',
        'diagnosa_medis' => 'DM + HT',
        'kelompok_umur' => KelompokUmur::Antara35Dan55,
        'jenis_kelamin' => JenisKelamin::P,
    ]);

    $gen = $this->withToken($this->token)->postJson("/api/v1/prescriptions/generate/{$rec->id}", [
        'berat_badan_kg' => 62,
        'tinggi_badan_cm' => 155,
        'faktor_aktivitas' => 1.2,
        'faktor_stres' => 1.0,
        'alergen' => ['kacang'],
    ]);

    $gen->assertOk();
    expect($gen->json('stage_2_constraint_filter.eliminated_menus.0.reason'))->toContain('kacang');
    $menuId = $gen->json('stage_2_constraint_filter.recommended_menus.0.menu_id');

    $this->withToken($this->token)->postJson("/api/v1/prescriptions/{$rec->id}/validate", [
        'diet_final' => 'DM',
        'alasan_perubahan' => null,
        'menu_id' => $menuId,
    ])->assertStatus(422)->assertJsonPath('error.code', 'validation_failed');

    $this->withToken($this->token)->postJson("/api/v1/prescriptions/{$rec->id}/validate", [
        'diet_final' => 'DM',
        'alasan_perubahan' => 'Tekanan darah pasien sudah stabil normal',
        'menu_id' => $menuId,
    ])->assertCreated()
        ->assertJsonPath('status_validasi', 'approved')
        ->assertJsonPath('status_cetak', 'ready');

    expect(ResepMenu::query()->count())->toBe(1);
    expect(EtiketSaji::query()->count())->toBe(1);
});

test('rejects invalid menu cycle update with 422 without corrupting active menu cycle', function (): void {
    $before = $this->withToken($this->token)->getJson('/api/v1/menu-cycle')->assertOk()->json();

    $this->withToken($this->token)->putJson('/api/v1/menu-cycle', [
        'versi' => '',
        'paket' => [],
    ])->assertStatus(422)->assertJsonPath('error.code', 'menu_cycle_invalid');

    $after = $this->withToken($this->token)->getJson('/api/v1/menu-cycle')->assertOk()->json();
    expect($after['versi'])->toBe($before['versi']);
});
