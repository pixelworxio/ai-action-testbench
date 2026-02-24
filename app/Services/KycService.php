<?php

declare(strict_types=1);

namespace App\Services;

use App\Ai\DTOs\Kyc\UsageAnalysisSummary;
use App\Events\BusinessUpdated;
use App\Models\Business;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;

/**
 * Handles all business logic for KYC application workflows.
 *
 * Responsible for: operational decisions (approve/flag/reject),
 * aggregating usage data for analysis, and ensuring each
 * action is properly authorized before execution.
 */
final class KycService
{
    /**
     * Approve a business application, recording the reviewer and timestamp.
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     */
    public function approve(Business $business): void
    {
        Gate::authorize('decide', $business);

        $business->update([
            'status' => 'approved',
            'reviewed_by' => auth()->user()->name,
            'reviewed_at' => now(),
        ]);

        BusinessUpdated::dispatch($business->refresh());
    }

    /**
     * Flag a business application for further review.
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     */
    public function flag(Business $business): void
    {
        Gate::authorize('decide', $business);

        $business->update([
            'status' => 'flagged',
            'reviewed_by' => auth()->user()->name,
            'reviewed_at' => now(),
        ]);

        BusinessUpdated::dispatch($business->refresh());
    }

    /**
     * Reject a business application, recording the reviewer and timestamp.
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     */
    public function reject(Business $business): void
    {
        Gate::authorize('decide', $business);

        $business->update([
            'status' => 'rejected',
            'reviewed_by' => auth()->user()->name,
            'reviewed_at' => now(),
        ]);

        BusinessUpdated::dispatch($business->refresh());
    }

    /**
     * Build a UsageAnalysisSummary from the business's related models.
     *
     * Aggregates users, transactions, feature usages, and support tickets
     * into a single DTO to be passed as context to AccountUsageAnalysisAgent.
     * All relationship data is loaded in-memory to avoid N+1 queries.
     */
    public function buildUsageAnalysisSummary(Business $business): UsageAnalysisSummary
    {
        $now = Carbon::now();
        $thirtyDaysAgo = $now->copy()->subDays(30);
        $ninetyDaysAgo = $now->copy()->subDays(90);

        $users = $business->businessUsers()->get();
        $totalUsers = $users->count();
        $activeUsersLast30Days = $users->filter(
            fn ($u): bool => $u->last_active_at !== null && $u->last_active_at->gte($thirtyDaysAgo)
        )->count();
        $activeUsersLast90Days = $users->filter(
            fn ($u): bool => $u->last_active_at !== null && $u->last_active_at->gte($ninetyDaysAgo)
        )->count();

        $usersByRole = $users->groupBy('role')->map->count()->toArray();

        $transactions = $business->businessTransactions()->get();
        $lifetimeTransactionValue = (float) $transactions->sum('amount');
        $totalTransactionCount = $transactions->count();

        $monthlyTransactionTotals = $transactions
            ->groupBy(fn ($t): string => Carbon::parse($t->transacted_at)->format('Y-m'))
            ->map(fn ($group): float => (float) $group->sum('amount'))
            ->toArray();

        $transactionsByType = $transactions
            ->groupBy('type')
            ->map->count()
            ->toArray();

        $featureUsages = $business->businessFeatureUsages()->get();
        $featureUsageByPeriod = [];
        foreach ($featureUsages as $usage) {
            $featureUsageByPeriod[$usage->feature][$usage->period][$usage->metric] = (float) $usage->value;
        }

        $tickets = $business->businessSupportTickets()->get();
        $totalSupportTickets = $tickets->count();
        $openTickets = $tickets->where('status', 'open')->count();
        $escalatedTickets = $tickets->where('status', 'escalated')->count();

        $ticketSentimentBreakdown = $tickets
            ->whereNotNull('sentiment')
            ->groupBy('sentiment')
            ->map->count()
            ->toArray();

        $resolvedTickets = $tickets->where('status', 'resolved')->whereNotNull('resolved_at');
        $avgResolutionDays = 0.0;
        if ($resolvedTickets->count() > 0) {
            $avgResolutionDays = (float) $resolvedTickets->avg(
                fn ($t): float => (float) Carbon::parse($t->created_at)->diffInDays(Carbon::parse($t->resolved_at))
            );
        }

        return new UsageAnalysisSummary(
            totalUsers: $totalUsers,
            activeUsersLast30Days: $activeUsersLast30Days,
            activeUsersLast90Days: $activeUsersLast90Days,
            usersByRole: $usersByRole,
            lifetimeTransactionValue: $lifetimeTransactionValue,
            totalTransactionCount: $totalTransactionCount,
            monthlyTransactionTotals: $monthlyTransactionTotals,
            transactionsByType: $transactionsByType,
            featureUsageByPeriod: $featureUsageByPeriod,
            totalSupportTickets: $totalSupportTickets,
            openTickets: $openTickets,
            escalatedTickets: $escalatedTickets,
            ticketSentimentBreakdown: $ticketSentimentBreakdown,
            avgResolutionDays: round($avgResolutionDays, 1),
        );
    }
}
