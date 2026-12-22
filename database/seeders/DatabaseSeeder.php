<?php

namespace Database\Seeders;

use App\Models\Dataset;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            ['name' => 'admin', 'password' => Hash::make('password')],
        );
        $admin->role = 'admin';
        $admin->save();

        $pemohon1 = User::firstOrCreate(
            ['email' => 'pemohon1@example.com'],
            ['name' => 'pemohon_1', 'password' => Hash::make('password')],
        );
        $pemohon1->role = 'pemohon';
        $pemohon1->save();

        $pemohon2 = User::firstOrCreate(
            ['email' => 'pemohon2@example.com'],
            ['name' => 'pemohon_2', 'password' => Hash::make('password')],
        );
        $pemohon2->role = 'pemohon';
        $pemohon2->save();

        $dataset1 = Dataset::firstOrCreate(
            ['kode' => 'DS01'],
            ['nama' => 'Data Cuaca Pesisir'],
        );
        $dataset2 = Dataset::firstOrCreate(
            ['kode' => 'DS02'],
            ['nama' => 'Citra Mangrove'],
        );

        DB::table('permintaans')->insertOrIgnore([
            [
                'kode' => 'AK01',
                'user_id' => $pemohon1->id,
                'dataset_id' => $dataset1->id,
                'catatan' => 'Permintaan akses data cuaca pesisir.',
                'status' => 'menunggu',
                'catatan_admin' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kode' => 'AK02',
                'user_id' => $pemohon2->id,
                'dataset_id' => $dataset2->id,
                'catatan' => 'Permintaan akses citra mangrove.',
                'status' => 'menunggu',
                'catatan_admin' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
