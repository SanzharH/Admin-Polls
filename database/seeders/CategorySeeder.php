<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

/**
 * Категории из media/categories.json.
 */
class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = File::json(base_path('media/categories.json'), JSON_THROW_ON_ERROR);

        foreach ($categories as $category) {
            Category::create(['title' => trim($category['title'])]);
        }
    }
}
