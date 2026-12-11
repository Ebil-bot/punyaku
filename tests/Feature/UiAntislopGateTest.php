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

    $this->admin = Pengguna::query()->create([
        'username' => 'admin_ui',
        'password_hash' => Hash::make('AdminPragaan2026!', ['rounds' => 12]),
        'role' => Peran::Admin,
    ]);
    $this->dietitian = Pengguna::query()->create([
        'username' => 'gizi_ui',
        'password_hash' => Hash::make('Nutrisionis2026!', ['rounds' => 12]),
        'role' => Peran::AhliGizi,
    ]);
    $this->cook = Pengguna::query()->create([
        'username' => 'dapur_ui',
        'password_hash' => Hash::make('DapurPragaan2026!', ['rounds' => 12]),
        'role' => Peran::JuruMasak,
    ]);

    $this->pasien = Pasien::query()->create([
        'no_rm' => 'RM-UI-001',
        'nama' => 'Pasien Uji UI',
        'usia' => 45,
        'jenis_kelamin' => JenisKelamin::P,
        'kamar' => 'Melati 3A',
    ]);
    $resep = ResepMenu::query()->create([
        'pasien_id' => $this->pasien->id,
        'siklus_menu_id' => 104,
        'nama_menu' => 'Tim DM + R. Garam',
        'kategori_diet' => KelasDiet::DM_RGaram,
        'status_validasi' => StatusValidasi::Approved,
    ]);
    $this->etiket = EtiketSaji::query()->create([
        'pasien_id' => $this->pasien->id,
        'resep_menu_id' => $resep->id,
        'nomor_kamar' => 'Melati 3A',
        'jenis_diet' => KelasDiet::DM_RGaram,
        'daftar_menu' => ['Nasi Tim', 'Ayam Rebus'],
        'status_cetak' => StatusCetak::Ready,
    ]);
});

test('all inertia react screens render expected components with zero em dashes', function (): void {
    $routes = [
        [null, '/login', 'Auth/Login'],
        [$this->dietitian, '/antrean', 'AntreanPasien'],
        [$this->dietitian, '/lembar-pasien', 'LembarPasien'],
        [$this->dietitian, '/siklus-menu', 'SiklusMenu'],
        [$this->dietitian, '/baki', 'DaftarBaki'],
        [$this->dietitian, '/evaluasi', 'LaporanEvaluasi'],
        [$this->admin, '/pengguna', 'KelolaPengguna'],
        [$this->cook, '/baki', 'DaftarBaki'],
        [$this->cook, "/etiket/{$this->etiket->id}/cetak", 'EtiketPrint'],
    ];

    foreach ($routes as [$user, $url, $component]) {
        if ($user !== null) {
            $this->actingAs($user);
        } else {
            auth()->logout();
        }

        $response = $this->get($url);
        $response->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component($component));

        $html = $response->getContent();
        expect($html)->toContain('<html lang="id">');
        expect($html)->not->toContain('—');
    }

    foreach (glob(resource_path('js/{Layouts,Pages,Pages/Auth}/*.jsx'), GLOB_BRACE) ?: [] as $jsxFile) {
        expect((string) file_get_contents($jsxFile))->not->toContain('—');
    }
});
