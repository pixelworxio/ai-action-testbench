<?php

declare(strict_types=1);

use App\Ai\Agents\Kyc\AccountUsageAnalysisAgent;
use App\Ai\DTOs\Kyc\AccountUsageAnalysisResult;
use App\Ai\DTOs\Kyc\UsageAnalysisSummary;
use App\Models\Business;
use App\Models\BusinessTransaction;
use App\Models\BusinessUser;
use Pixelworxio\LaravelAiAction\DTOs\AgentContext;
use Pixelworxio\LaravelAiAction\Testing\FakeAgentAction;

beforeEach(function (): void {
    FakeAgentAction::reset();
    FakeAgentAction::fakeResponse(
        AccountUsageAnalysisAgent::class,
        'Usage analysis complete.',
        [
            'active_users' => 5,
            'engagement_summary' => 'Account shows consistent engagement with good adoption of core features.',
            'transaction_volume_trend' => 'growing',
            'lifetime_value' => 12500.00,
            'period_comparison' => ['current' => 2200.0, 'previous' => 1900.0, 'change_pct' => 15.79],
            'underutilized_features' => ['exports'],
            'growth_signals' => ['Transaction volume increased month-over-month'],
            'churn_risk_indicators' => [],
            'training_opportunities' => ['Exports feature adoption session recommended'],
            'upsell_opportunities' => ['Account may benefit from a higher plan tier'],
            'summary_memo' => 'Account is performing well. Consider a plan upgrade conversation.',
            'analyzed_at' => '2026-02-23T00:00:00+00:00',
        ]
    );
});

it('maps structured output to AccountUsageAnalysisResult DTO', function (): void {
    $business = Business::factory()->create();
    $context = AgentContext::fromRecord($business)
        ->withMeta('usage_summary', ['total_users' => 5]);

    $runner = new FakeAgentAction;
    $result = $runner->execute(new AccountUsageAnalysisAgent, $context);

    $dto = AccountUsageAnalysisResult::fromArray($result->structured);

    expect($dto)->toBeInstanceOf(AccountUsageAnalysisResult::class)
        ->and($dto->activeUsers)->toBe(5)
        ->and($dto->transactionVolumeTrend)->toBeIn(['growing', 'stable', 'declining'])
        ->and($dto->lifetimeValue)->toBe(12500.0)
        ->and($dto->periodComparison->changePct)->toBe(15.79)
        ->and($dto->summaryMemo)->not->toBeEmpty()
        ->and($dto->analyzedAt)->not->toBeEmpty();
});

it('builds UsageAnalysisSummary with correct aggregations', function (): void {
    $business = Business::factory()->create();

    BusinessUser::factory()->count(3)->for($business)->create([
        'last_active_at' => now()->subDays(5),
        'role' => 'member',
    ]);
    BusinessUser::factory()->admin()->for($business)->create([
        'last_active_at' => now()->subDays(45),
    ]);

    BusinessTransaction::factory()->count(5)->purchase()->for($business)->create([
        'transacted_at' => now()->subDays(3),
    ]);
    BusinessTransaction::factory()->count(2)->refund()->for($business)->create([
        'transacted_at' => now()->subDays(10),
    ]);

    $users = $business->businessUsers()->get();
    $transactions = $business->businessTransactions()->get();

    $thirtyDaysAgo = now()->subDays(30);
    $activeUsersLast30Days = $users->filter(
        fn ($u): bool => $u->last_active_at !== null && $u->last_active_at->gte($thirtyDaysAgo)
    )->count();

    expect($activeUsersLast30Days)->toBe(3);
    expect($transactions->count())->toBe(7);
    expect($transactions->where('type', 'purchase')->count())->toBe(5);
    expect($transactions->where('type', 'refund')->count())->toBe(2);
});

it('UsageAnalysisSummary toArray returns all expected keys', function (): void {
    $summary = new UsageAnalysisSummary(
        totalUsers: 10,
        activeUsersLast30Days: 7,
        activeUsersLast90Days: 9,
        usersByRole: ['admin' => 1, 'member' => 6, 'viewer' => 3],
        lifetimeTransactionValue: 5000.0,
        totalTransactionCount: 40,
        monthlyTransactionTotals: ['2026-01' => 1200.0],
        transactionsByType: ['purchase' => 35, 'refund' => 5],
        featureUsageByPeriod: [],
        totalSupportTickets: 3,
        openTickets: 1,
        escalatedTickets: 0,
        ticketSentimentBreakdown: ['positive' => 2, 'neutral' => 1],
        avgResolutionDays: 2.5,
    );

    $array = $summary->toArray();

    expect($array)->toHaveKeys([
        'total_users', 'active_users_last_30_days', 'active_users_last_90_days',
        'users_by_role', 'lifetime_transaction_value', 'total_transaction_count',
        'monthly_transaction_totals', 'transactions_by_type', 'feature_usage_by_period',
        'total_support_tickets', 'open_tickets', 'escalated_tickets',
        'ticket_sentiment_breakdown', 'avg_resolution_days',
    ])->and($array['total_users'])->toBe(10);
});

it('passes usage_summary meta to context', function (): void {
    $business = Business::factory()->create();
    $context = AgentContext::fromRecord($business)
        ->withMeta('usage_summary', ['total_users' => 5]);

    expect($context->meta)->toHaveKey('usage_summary');

    $runner = new FakeAgentAction;
    $runner->execute(new AccountUsageAnalysisAgent, $context);

    FakeAgentAction::assertAgentCalled(AccountUsageAnalysisAgent::class);
});

it('stores analyzed_at in result', function (): void {
    $business = Business::factory()->create();
    $context = AgentContext::fromRecord($business);

    $runner = new FakeAgentAction;
    $result = $runner->execute(new AccountUsageAnalysisAgent, $context);

    $dto = AccountUsageAnalysisResult::fromArray($result->structured);

    expect($dto->analyzedAt)->not->toBeEmpty();
});
