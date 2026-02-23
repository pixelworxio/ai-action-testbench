<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Post;
use Illuminate\Database\Seeder;

class PostSeeder extends Seeder
{
    public function run(): void
    {
        // Published posts — a mix with and without AI summaries.
        Post::factory()->count(6)->published()->withSummary()->create();
        Post::factory()->count(4)->published()->create();

        // Draft posts — none pre-summarized.
        Post::factory()->count(3)->draft()->create();
    }
}
