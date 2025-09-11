<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;
use Illuminate\Support\Facades\Schema;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Kosongkan tabel dulu untuk menghindari duplikat jika seeder dijalankan lagi
        Schema::disableForeignKeyConstraints();
        Category::truncate();
        Schema::enableForeignKeyConstraints();

        $categories = [
            "Makanan & Minuman",
            "Transportasi",
            "Tagihan & Utilitas",
            "Belanja Kebutuhan",
            "Belanja Pakaian",
            "Hiburan",
            "Kesehatan",
            "Pendidikan",
            "Gaji",
            "Hadiah",
            "Investasi",
            "Donasi",
            "Lainnya"
        ];

        foreach ($categories as $categoryName) {
            Category::create(['name' => $categoryName]);
        }
    }
}
