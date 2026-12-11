<?php

use App\Enums\Peran;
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

test('returns CV 5/10 summary with initial baseline disclaimer and records blind test', function (): void {
    $summary = $this->withToken($this->token)->getJson('/api/v1/evaluation/summary');
    $summary->assertOk()
        ->assertJsonStructure([
            'baseline_note',
            'cv_5_fold',
            'cv_10_fold',
            'blind_test',
            'blackbox_rekap',
        ]);
    expect($summary->json('baseline_note'))->toContain('bukan akurasi final');

    $this->withToken($this->token)->postJson('/api/v1/evaluation/blind-test', [
        'sample_id' => 'BT-001',
        'system_diet' => 'DM + R. Garam',
        'expert_diet' => 'DM + R. Garam',
        'note' => 'Sesuai klinis',
    ])->assertCreated()->assertJsonPath('agreed', true);

    $this->withToken($this->token)->postJson('/api/v1/evaluation/blind-test', [
        'sample_id' => 'BT-002',
        'system_diet' => 'TKTP',
        'expert_diet' => 'Lambung',
        'note' => 'Keluhan mual',
    ])->assertCreated()->assertJsonPath('agreed', false);

    $after = $this->withToken($this->token)->getJson('/api/v1/evaluation/summary');
    expect($after->json('blind_test.total'))->toBe(2);
    expect($after->json('blind_test.agreed'))->toBe(1);
    expect($after->json('blind_test.agreement_percent'))->toBe(50);

    $this->actingAs($this->user)
        ->get('/evaluasi')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('LaporanEvaluasi')
            ->where('summary.blind_test.total', 2)
        );
});
