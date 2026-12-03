<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Penipuan Jual Beli Online',
            'Penipuan Investasi Bodong',
            'Phishing / Link Palsu',
            'Penipuan Lowongan Kerja',
            'Pinjaman Online Ilegal',
            'Lainnya',
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(['name' => $category]);
        }
    }
}