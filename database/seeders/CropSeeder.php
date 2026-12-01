<?php

namespace Database\Seeders;

use App\Models\Crop;
use Illuminate\Database\Seeder;

class CropSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $crops = [
            [
                'name' => 'Cabai Merah',
                'category' => 'Sayuran Hortikultura',
                'planting_guide' => 'Penyiraman rutin setiap hari. Pemupukan susulan pada hari ke-14 dan ke-30. Pemantauan hama trip dan antraknosa secara berkala.',
                'estimated_harvest_days' => 90,
                'seeds_per_hectare' => 17000,
                'seed_unit' => 'Batang',
                'urea_kg_per_hectare' => 200,
                'npk_kg_per_hectare' => 300,
                'organic_kg_per_hectare' => 1500,
                'expected_yield_kg_per_hectare' => 12000,
                'yield_unit' => 'Kg Cabai Segar',
                'estimated_price_per_kg' => 35000,
            ],
            [
                'name' => 'Tomat',
                'category' => 'Sayuran Buah',
                'planting_guide' => 'Penyiraman teratur tanpa menggenangi bedengan. Pasang ajir/lanjaran pada hari ke-14. Pemupukan susulan hari ke-15 dan ke-35.',
                'estimated_harvest_days' => 70,
                'seeds_per_hectare' => 20000,
                'seed_unit' => 'Batang',
                'urea_kg_per_hectare' => 200,
                'npk_kg_per_hectare' => 300,
                'organic_kg_per_hectare' => 1500,
                'expected_yield_kg_per_hectare' => 25000,
                'yield_unit' => 'Kg Buah',
                'estimated_price_per_kg' => 10000,
            ],
            [
                'name' => 'Jagung Manis',
                'category' => 'Palawija',
                'planting_guide' => 'Jarak tanam 75 x 25 cm. Penyiangan gulma pada hari ke-15. Pemupukan NPK/Urea pada hari ke-21 dan hari ke-40.',
                'estimated_harvest_days' => 75,
                'seeds_per_hectare' => 70,
                'seed_unit' => 'Kg',
                'urea_kg_per_hectare' => 250,
                'npk_kg_per_hectare' => 300,
                'organic_kg_per_hectare' => 1500,
                'expected_yield_kg_per_hectare' => 18000,
                'yield_unit' => 'Kg Tongkol',
                'estimated_price_per_kg' => 7000,
            ],
            [
                'name' => 'Padi Sawah',
                'category' => 'Pangan Pokok',
                'planting_guide' => 'Pengairan macak-macak. Pemupukan dasar saat tanam, susulan pertama hari ke-14, dan susulan kedua hari ke-35.',
                'estimated_harvest_days' => 115,
                'seeds_per_hectare' => 250,
                'seed_unit' => 'Kg',
                'urea_kg_per_hectare' => 200,
                'npk_kg_per_hectare' => 300,
                'organic_kg_per_hectare' => 2000,
                'expected_yield_kg_per_hectare' => 6500,
                'yield_unit' => 'Kg Gabah Kering',
                'estimated_price_per_kg' => 7500,
            ],
            [
                'name' => 'Bawang Merah',
                'category' => 'Sayuran Umbi',
                'planting_guide' => 'Drainase tanah harus prima. Penyiraman pagi dan sore pada 10 hari pertama, kurangi intensitas saat umbi mulai terbentuk.',
                'estimated_harvest_days' => 60,
                'seeds_per_hectare' => 1000,
                'seed_unit' => 'Kg Umbi',
                'urea_kg_per_hectare' => 150,
                'npk_kg_per_hectare' => 400,
                'organic_kg_per_hectare' => 1500,
                'expected_yield_kg_per_hectare' => 10000,
                'yield_unit' => 'Kg Bawang Segar',
                'estimated_price_per_kg' => 28000,
            ],
            [
                'name' => 'Mentimun',
                'category' => 'Sayuran Buah',
                'planting_guide' => 'Pemasangan lanjaran pada minggu ke-2. Penyiraman intensif saat berbunga dan berbuah. Pemupukan organik cair tiap minggu.',
                'estimated_harvest_days' => 45,
                'seeds_per_hectare' => 10,
                'seed_unit' => 'Kg',
                'urea_kg_per_hectare' => 150,
                'npk_kg_per_hectare' => 300,
                'organic_kg_per_hectare' => 1500,
                'expected_yield_kg_per_hectare' => 20000,
                'yield_unit' => 'Kg',
                'estimated_price_per_kg' => 8000,
            ],
        ];

        foreach ($crops as $crop) {
            Crop::updateOrCreate(
                ['name' => $crop['name']],
                $crop
            );
        }
    }
}
