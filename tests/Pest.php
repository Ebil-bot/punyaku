<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)
    ->in('Unit');

function isolateNutriCareFiles(): string
{
    $dir = sys_get_temp_dir().'/nutricare_test_'.bin2hex(random_bytes(6));
    File::ensureDirectoryExists($dir.'/evaluasi');
    copy(base_path('data/siklus_menu_10_hari.json'), $dir.'/siklus_menu.json');
    if (is_file(base_path('data/cv_summary.json'))) {
        copy(base_path('data/cv_summary.json'), $dir.'/evaluasi/cv_summary.json');
    }

    config()->set('nutricare.siklus_menu_path', $dir.'/siklus_menu.json');
    config()->set('nutricare.akun_nonaktif_path', $dir.'/akun_nonaktif.json');
    config()->set('nutricare.api_tokens_path', $dir.'/api_tokens.json');
    config()->set('nutricare.evaluasi_dir', $dir.'/evaluasi');

    return $dir;
}
