<?php

namespace Database\Seeders;

use App\Models\Province;
use Illuminate\Database\Seeder;

class RegionSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            'Jawa Barat' => ['Kabupaten Bogor', 'Kabupaten Sukabumi', 'Kota Depok'],
            // LENGKAPI dari sumber resmi (Kemendagri/BPS).
        ];

        foreach ($data as $province => $regencies) {
            $p = Province::firstOrCreate(['name' => $province]);
            foreach ($regencies as $name) {
                $p->regencies()->firstOrCreate(['name' => $name]);
            }
        }
    }
}