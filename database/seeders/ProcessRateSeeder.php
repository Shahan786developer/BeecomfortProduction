<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Process;
use App\Models\ProcessRate;
use Illuminate\Database\Seeder;

class ProcessRateSeeder extends Seeder
{
    public function run(): void
    {
        $cutting = Process::query()->where('slug', 'cutting')->first();
        $ruff = Process::query()->where('slug', 'ruff')->first();
        $complete = Process::query()->where('slug', 'complete')->first();
        $packing = Process::query()->where('slug', 'packing')->first();

        if (! $cutting || ! $ruff || ! $complete || ! $packing) {
            return;
        }

        // Cutting starts at the same rates as Ruff. Change them in Rate Master
        // if cutting is paid at a different rate.
        $rates = [
            ['std' => 4.50, 'plus' => 5.50, 'complete_std' => 8.00, 'complete_plus' => 9.50],
            ['std' => 4.00, 'plus' => 5.00, 'complete_std' => 7.50, 'complete_plus' => 9.00],
            ['std' => 5.00, 'plus' => 6.00, 'complete_std' => 9.00, 'complete_plus' => 10.50],
            ['std' => 4.75, 'plus' => 5.75, 'complete_std' => 8.50, 'complete_plus' => 10.00],
            ['std' => 3.50, 'plus' => 4.50, 'complete_std' => 6.50, 'complete_plus' => 8.00],
            ['std' => 5.50, 'plus' => 6.50, 'complete_std' => 10.00, 'complete_plus' => 11.50],
        ];

        $articles = Article::query()->orderBy('id')->get();

        foreach ($articles as $index => $article) {
            $rate = $rates[$index % count($rates)];

            ProcessRate::firstOrCreate(
                ['article_id' => $article->id, 'process_id' => $cutting->id],
                ['rate_std' => $rate['std'], 'rate_plus' => $rate['plus']]
            );

            ProcessRate::firstOrCreate(
                ['article_id' => $article->id, 'process_id' => $ruff->id],
                ['rate_std' => $rate['std'], 'rate_plus' => $rate['plus']]
            );

            ProcessRate::firstOrCreate(
                ['article_id' => $article->id, 'process_id' => $complete->id],
                ['rate_std' => $rate['complete_std'], 'rate_plus' => $rate['complete_plus']]
            );

            ProcessRate::firstOrCreate(
                ['article_id' => $article->id, 'process_id' => $packing->id],
                ['rate_std' => $rate['complete_std'], 'rate_plus' => $rate['complete_plus']]
            );
        }
    }
}
