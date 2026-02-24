<?php

declare(strict_types=1);

namespace App\Ai\DTOs\Kyc;

final readonly class UsageAnalysisSummary
{
    /**
     * @param  array<string, int>  $usersByRole
     * @param  array<string, float>  $monthlyTransactionTotals
     * @param  array<string, int>  $transactionsByType
     * @param  array<string, array<string, array<string, float|int>>>  $featureUsageByPeriod
     * @param  array<string, int>  $ticketSentimentBreakdown
     */
    public function __construct(
        public readonly int $totalUsers,
        public readonly int $activeUsersLast30Days,
        public readonly int $activeUsersLast90Days,
        public readonly array $usersByRole,
        public readonly float $lifetimeTransactionValue,
        public readonly int $totalTransactionCount,
        public readonly array $monthlyTransactionTotals,
        public readonly array $transactionsByType,
        public readonly array $featureUsageByPeriod,
        public readonly int $totalSupportTickets,
        public readonly int $openTickets,
        public readonly int $escalatedTickets,
        public readonly array $ticketSentimentBreakdown,
        public readonly float $avgResolutionDays,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'total_users' => $this->totalUsers,
            'active_users_last_30_days' => $this->activeUsersLast30Days,
            'active_users_last_90_days' => $this->activeUsersLast90Days,
            'users_by_role' => $this->usersByRole,
            'lifetime_transaction_value' => $this->lifetimeTransactionValue,
            'total_transaction_count' => $this->totalTransactionCount,
            'monthly_transaction_totals' => $this->monthlyTransactionTotals,
            'transactions_by_type' => $this->transactionsByType,
            'feature_usage_by_period' => $this->featureUsageByPeriod,
            'total_support_tickets' => $this->totalSupportTickets,
            'open_tickets' => $this->openTickets,
            'escalated_tickets' => $this->escalatedTickets,
            'ticket_sentiment_breakdown' => $this->ticketSentimentBreakdown,
            'avg_resolution_days' => $this->avgResolutionDays,
        ];
    }
}
