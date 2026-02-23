<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Subscription;
use Illuminate\Database\Seeder;

class SubscriptionSeeder extends Seeder
{
    public function run(): void
    {
        // Pre-assessed accounts — spread across all four risk levels.
        Subscription::factory()->count(2)->lowRisk()->enterprise()->create();
        Subscription::factory()->count(2)->lowRisk()->growth()->create();
        Subscription::factory()->count(2)->mediumRisk()->growth()->create();
        Subscription::factory()->count(2)->mediumRisk()->starter()->create();
        Subscription::factory()->count(2)->highRisk()->growth()->create();
        Subscription::factory()->count(1)->highRisk()->enterprise()->create();
        Subscription::factory()->count(1)->criticalRisk()->starter()->create();
        Subscription::factory()->count(1)->criticalRisk()->growth()->create();

        // Unassessed accounts — no AI risk data yet.
        Subscription::factory()->count(3)->create();
    }
}
