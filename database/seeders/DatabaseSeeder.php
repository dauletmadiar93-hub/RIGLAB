<?php
namespace Database\Seeders;
use App\Models\Product;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $items = json_decode(file_get_contents(database_path('catalog.json')), true, 512, JSON_THROW_ON_ERROR);
        foreach ($items as $item) Product::firstOrCreate(['slug' => $item['slug']], $item);
    }
}
