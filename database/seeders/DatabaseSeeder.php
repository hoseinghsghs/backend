<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        Product::create([
            'name' => 'لپ تاپ لنوو',
            'slug' => 'lenovo-laptop',
            'description' => 'لپ تاپ مناسب برنامه نویسی',
            'price' => 45000000,
            'stock' => 10,
            'is_active' => true,
        ]);

        Product::create([
            'name' => 'گوشی سامسونگ',
            'slug' => 'samsung-phone',
            'description' => 'گوشی موبایل سامسونگ',
            'price' => 25000000,
            'stock' => 20,
            'is_active' => true,
        ]);

        Product::create([
            'name' => 'هدفون',
            'slug' => 'headphone',
            'description' => 'هدفون با کیفیت بالا',
            'price' => 2000000,
            'stock' => 0,
            'is_active' => false,
        ]);
    }
}
