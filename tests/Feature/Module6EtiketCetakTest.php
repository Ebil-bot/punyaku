<?php

use App\Enums\JenisKelamin;
use App\Enums\KelasDiet;
use App\Enums\Peran;
use App\Enums\StatusCetak;
use App\Enums\StatusValidasi;
use App\Models\EtiketSaji;
use App\Models\Pasien;
use App\Models\Pengguna;
use App\Models\ResepMenu;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    isolateNutriCareFiles();
    $this->cook = Pengguna::query()->create([
        'username' => 'dapur_pragaan',
        'password_hash' => Hash::make('DapurPragaan2026!', ['rounds' => 12]),
        'role' => Peran::JuruMasak,
    ]);
    $this->dietitian = Pengguna::query()->create([
        'username' => 'nutrisionis_pragaan',
        'password_hash' => Hash::make('Nutrisionis2026!', ['rounds' => 12]),
        'role' => Peran::AhliGizi,
    ]);

    $this->cookToken = $this->postJson('/api/v1/auth/login', [
        'username' => 'dapur_pragaan',
        'password' => 'DapurPragaan2026!',
    ])->json('access_token');

    $this->dietitianToken = $this->postJson('/api/v1/auth/login', [
        'username' => 'nutrisionis_pragaan',
        'password' => 'Nutrisionis2026!',
    ])->json('access_token');
});

test('cook prints ready etiket, reprint fails 422, non-cook fails 403, print-all works', function (): void {
    $p1 = Pasien::query()->create([
        'no_rm' => 'RM-ET-1',
        'nama' => 'Pasien Etiket 1',
        'usia' => 44,
        'jenis_kelamin' => JenisKelamin::P,
        'kamar' => 'Melati 3A',
    ]);
    $p2 = Pasien::query()->create([
        'no_rm' => 'RM-ET-2',
        'nama' => 'Pasien Etiket 2',
        'usia' => 30,
        'jenis_kelamin' => JenisKelamin::L,
        'kamar' => 'Anggrek 1',
    ]);

    $r1 = ResepMenu::query()->create([
        'pasien_id' => $p1->id,
        'siklus_menu_id' => 104,
        'nama_menu' => 'Tim DM + R. Garam',
        'kategori_diet' => KelasDiet::DM_RGaram,
        'status_validasi' => StatusValidasi::Approved,
    ]);
    $r2 = ResepMenu::query()->create([
        'pasien_id' => $p2->id,
        'siklus_menu_id' => 101,
        'nama_menu' => 'Bubur Lunak',
        'kategori_diet' => KelasDiet::Lambung,
        'status_validasi' => StatusValidasi::Approved,
    ]);

    $e1 = EtiketSaji::query()->create([
        'pasien_id' => $p1->id,
        'resep_menu_id' => $r1->id,
        'nomor_kamar' => 'Melati 3A',
        'jenis_diet' => KelasDiet::DM_RGaram,
        'daftar_menu' => ['Nasi Tim', 'Ayam Rebus'],
        'status_cetak' => StatusCetak::Ready,
    ]);
    $e2 = EtiketSaji::query()->create([
        'pasien_id' => $p2->id,
        'resep_menu_id' => $r2->id,
        'nomor_kamar' => 'Anggrek 1',
        'jenis_diet' => KelasDiet::Lambung,
        'daftar_menu' => ['Bubur Beras', 'Sup Ayam'],
        'status_cetak' => StatusCetak::Ready,
    ]);

    $this->withToken($this->cookToken)->getJson("/api/v1/etiquette/{$p1->id}")
        ->assertOk()
        ->assertJsonPath('status_cetak', 'ready')
        ->assertJsonPath('printed_at', null);

    $this->withToken($this->dietitianToken)->postJson("/api/v1/etiquette/{$e1->id}/print")
        ->assertStatus(403)
        ->assertJsonPath('error.code', 'forbidden');

    $printed = $this->withToken($this->cookToken)->postJson("/api/v1/etiquette/{$e1->id}/print");
    $printed->assertOk()->assertJsonPath('status_cetak', 'printed');
    expect($printed->json('printed_at'))->not->toBeNull();

    $this->withToken($this->cookToken)->postJson("/api/v1/etiquette/{$e1->id}/print")
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'validation_failed');

    $this->withToken($this->cookToken)->postJson('/api/v1/etiquette/print-all')
        ->assertOk()
        ->assertJsonPath('printed_count', 1)
        ->assertJsonPath('etiket_ids', [$e2->id]);

    $this->actingAs($this->cook)
        ->get(route('etiket.print', ['etiket' => $e1->id, 'alergen' => 'kacang', 'monokrom' => 1]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('EtiketPrint')
            ->where('alergen', ['kacang'])
            ->where('monokrom', true)
        );
});
