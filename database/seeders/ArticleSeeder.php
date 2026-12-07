<?php

namespace Database\Seeders;

use App\Models\Article;
use Illuminate\Database\Seeder;

class ArticleSeeder extends Seeder
{
    public function run(): void
    {
        $articles = [
            ['name' => 'Mens Vest', 'code' => 'MV-001', 'description' => 'Classic mens vest'],
            ['name' => 'Ladies Camisole', 'code' => 'LC-001', 'description' => 'Ladies camisole'],
            ['name' => 'Mens Brief', 'code' => 'MB-001', 'description' => 'Mens brief'],
            ['name' => 'Ladies Brief', 'code' => 'LB-001', 'description' => 'Ladies brief'],
            ['name' => 'Kids Vest', 'code' => 'KV-001', 'description' => 'Kids vest'],
            ['name' => 'Ladies Leggings', 'code' => 'LL-001', 'description' => 'Ladies leggings'],
        ];

        foreach ($articles as $article) {
            Article::firstOrCreate(['name' => $article['name']], $article + ['is_active' => true]);
        }
    }
}
