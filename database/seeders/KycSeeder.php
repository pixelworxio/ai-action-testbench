<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Business;
use App\Models\BusinessFeatureUsage;
use App\Models\BusinessSupportTicket;
use App\Models\BusinessTransaction;
use App\Models\BusinessUser;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

final class KycSeeder extends Seeder
{
    public function run(): void
    {
        // 4 × approved — all 4 actions complete, full showcase
        Business::factory()->count(4)->approved()->create()->each(function (Business $business): void {
            $this->seedRelatedData($business, highVolume: true);
        });

        // 4–6 × flagged — action 1 only
        Business::factory()->count(5)->flagged()->create()->each(function (Business $business): void {
            $this->seedRelatedData($business, highVolume: false);
        });

        // 2–3 × reviewing — action 1 only
        Business::factory()->count(3)->reviewingAction1()->create()->each(function (Business $business): void {
            $this->seedRelatedData($business, highVolume: false);
        });

        // 2–3 × reviewing — actions 1 & 2
        Business::factory()->count(2)->reviewingAction2()->create()->each(function (Business $business): void {
            $this->seedRelatedData($business, highVolume: false);
        });

        // 2–3 × reviewing — actions 1, 2 & 3
        Business::factory()->count(2)->reviewingAction3()->create()->each(function (Business $business): void {
            $this->seedRelatedData($business, highVolume: false);
        });

        // 1–2 × rejected — all 3 KYC actions done
        Business::factory()->count(2)->rejected()->create()->each(function (Business $business): void {
            $this->seedRelatedData($business, highVolume: false);
        });

        // 1–2 × pending failure state — job failed, ai_due_diligence null
        Business::factory()->count(2)->pendingFailure()->create()->each(function (Business $business): void {
            $this->seedRelatedData($business, highVolume: false);
        });

        // Designate 2 businesses for egregious ticket volume (15–25 tickets)
        Business::query()->inRandomOrder()->limit(2)->get()->each(function (Business $business): void {
            BusinessSupportTicket::factory()
                ->count(fake()->numberBetween(15, 25))
                ->for($business)
                ->create();
        });
    }

    private function seedRelatedData(Business $business, bool $highVolume): void
    {
        // Business users: 3–6 per business
        $userCount = fake()->numberBetween(3, 6);
        BusinessUser::factory()->admin()->for($business)->create();
        BusinessUser::factory()->count($userCount - 1)->for($business)->create();

        // Transactions: 80–200 per business over 12 months, higher for approved
        $txCount = $highVolume
            ? fake()->numberBetween(130, 200)
            : fake()->numberBetween(80, 130);

        $this->seedTransactions($business, $txCount);

        // Feature usages: 5 features × 3 metrics × 12 periods
        $this->seedFeatureUsages($business);

        // Support tickets: 2–5 for most, some get 0
        $ticketCount = fake()->boolean(15) ? 0 : fake()->numberBetween(2, 5);
        if ($ticketCount > 0) {
            BusinessSupportTicket::factory()->count($ticketCount)->for($business)->create();
        }
    }

    private function seedTransactions(Business $business, int $count): void
    {
        $transactions = [];
        $now = Carbon::now();

        for ($i = 0; $i < $count; $i++) {
            $monthsAgo = fake()->numberBetween(0, 11);
            $transactedAt = $now->copy()->subMonths($monthsAgo)->subDays(fake()->numberBetween(0, 27));
            $type = fake()->randomElement(['purchase', 'purchase', 'purchase', 'refund', 'payout']);

            $transactions[] = [
                'account_id' => $business->id,
                'type' => $type,
                'amount' => match ($type) {
                    'refund' => fake()->randomFloat(2, 25, 500),
                    'payout' => fake()->randomFloat(2, 50, 800),
                    default => fake()->randomFloat(2, 99, 2500),
                },
                'description' => match ($type) {
                    'refund' => fake()->randomElement(['Duplicate charge refund', 'Service credit', 'Partial refund — unused seats']),
                    'payout' => fake()->randomElement(['Revenue share payout', 'Affiliate commission', 'Partner referral payout']),
                    default => fake()->randomElement(['Monthly subscription fee', 'Annual plan renewal', 'Add-on module purchase', 'API access tier upgrade']),
                },
                'transacted_at' => $transactedAt,
                'created_at' => $transactedAt,
                'updated_at' => $transactedAt,
            ];
        }

        BusinessTransaction::insert($transactions);
    }

    private function seedFeatureUsages(Business $business): void
    {
        $features = ['reporting', 'invoicing', 'api_calls', 'exports', 'document_generation'];
        $metrics = ['sessions', 'completions', 'volume'];
        $now = Carbon::now();

        $rows = [];
        foreach ($features as $feature) {
            foreach ($metrics as $metric) {
                for ($month = 0; $month < 12; $month++) {
                    $period = $now->copy()->subMonths($month)->format('Y-m');
                    $value = fake()->randomFloat(2, 0, 500);
                    $ts = $now->copy()->subMonths($month);

                    $rows[] = [
                        'account_id' => $business->id,
                        'feature' => $feature,
                        'metric' => $metric,
                        'value' => $value,
                        'period' => $period,
                        'created_at' => $ts,
                        'updated_at' => $ts,
                    ];
                }
            }
        }

        BusinessFeatureUsage::insert($rows);
    }
}
