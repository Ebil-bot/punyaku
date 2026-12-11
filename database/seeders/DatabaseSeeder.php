<?php

namespace Database\Seeders;

use App\Enums\JenisKelamin;
use App\Enums\KelasDiet;
use App\Enums\KelompokUmur;
use App\Enums\Peran;
use App\Models\Pasien;
use App\Models\Pengguna;
use App\Models\RekamMedisHarian;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $rounds = max(12, (int) config('hashing.bcrypt.rounds', 12));

        $users = [
            [
                'username' => 'admin_pragaan',
                'password_hash' => Hash::make('admin1234', ['rounds' => $rounds]),
                'role' => Peran::Admin,
            ],
            [
                'username' => 'nutrisionis_pragaan',
                'password_hash' => Hash::make('gizi1234', ['rounds' => $rounds]),
                'role' => Peran::AhliGizi,
            ],
            [
                'username' => 'dapur_pragaan',
                'password_hash' => Hash::make('dapur1234', ['rounds' => $rounds]),
                'role' => Peran::JuruMasak,
            ],
        ];

        foreach ($users as $user) {
            Pengguna::query()->updateOrCreate(
                ['username' => $user['username']],
                [
                    'password_hash' => $user['password_hash'],
                    'role' => $user['role'],
                ]
            );
        }

        // Synthetic sample patients (no real patient PII)
        $samples = [
            [
                'no_rm' => 'RM-SYN-001',
                'nama' => 'Pasien Contoh A',
                'usia' => 45,
                'jenis_kelamin' => JenisKelamin::P,
                'kamar' => 'Melati 3A',
                'diagnosa' => 'DM + HT',
                'diet' => KelasDiet::DM_RGaram,
            ],
            [
                'no_rm' => 'RM-SYN-002',
                'nama' => 'Pasien Contoh B',
                'usia' => 29,
                'jenis_kelamin' => JenisKelamin::L,
                'kamar' => 'Anggrek 1',
                'diagnosa' => 'Gastritis',
                'diet' => null,
            ],
            [
                'no_rm' => 'RM-SYN-003',
                'nama' => 'Pasien Contoh C',
                'usia' => 58,
                'jenis_kelamin' => JenisKelamin::L,
                'kamar' => 'Mawar 2B',
                'diagnosa' => 'GEA',
                'diet' => KelasDiet::RSerat,
            ],
        ];

        foreach ($samples as $sample) {
            $pasien = Pasien::query()->updateOrCreate(
                ['no_rm' => $sample['no_rm']],
                [
                    'nama' => $sample['nama'],
                    'usia' => $sample['usia'],
                    'jenis_kelamin' => $sample['jenis_kelamin'],
                    'kamar' => $sample['kamar'],
                ]
            );

            if ($pasien->rekamMedisHarian()->count() === 0) {
                RekamMedisHarian::query()->create([
                    'pasien_id' => $pasien->id,
                    'tanggal' => now()->toDateString(),
                    'diagnosa_medis' => $sample['diagnosa'],
                    'kelompok_umur' => KelompokUmur::fromUsia($sample['usia']),
                    'jenis_kelamin' => $sample['jenis_kelamin'],
                    'hasil_klasifikasi_diet' => $sample['diet'],
                ]);
            }
        }
    }
}
