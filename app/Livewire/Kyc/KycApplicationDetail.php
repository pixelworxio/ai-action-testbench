<?php

declare(strict_types=1);

namespace App\Livewire\Kyc;

use App\Ai\Agents\Kyc\AccountUsageAnalysisAgent;
use App\Ai\Agents\Kyc\BusinessValidationAgent;
use App\Ai\Agents\Kyc\KycRiskAssessmentAgent;
use App\Ai\DTOs\Kyc\UsageAnalysisSummary;
use App\Events\BusinessUpdated;
use App\Models\Business;
use Carbon\Carbon;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Pixelworxio\LaravelAiAction\Actions\RunAgentAction;
use Pixelworxio\LaravelAiAction\DTOs\AgentContext;

#[Layout('layouts.app')]
final class KycApplicationDetail extends Component
{
    public Business $business;

    public bool $runningValidation = false;

    public bool $runningAssessment = false;

    public bool $runningUsageAnalysis = false;

    public function runBusinessValidation(RunAgentAction $runner): void
    {
        $this->runningValidation = true;

        $context = AgentContext::fromRecord($this->business)
            ->withMeta('due_diligence', $this->business->ai_due_diligence);

        $result = $runner->execute(new BusinessValidationAgent, $context);

        $this->business->update([
            'ai_business_validation' => $result->structured,
        ]);
        $this->business->refresh();

        BusinessUpdated::dispatch($this->business);

        $this->runningValidation = false;
    }

    public function runKycAssessment(RunAgentAction $runner): void
    {
        if (is_null($this->business->ai_business_validation)) {
            return;
        }

        $this->runningAssessment = true;

        $context = AgentContext::fromRecord($this->business)
            ->withMeta('due_diligence', $this->business->ai_due_diligence)
            ->withMeta('business_validation', $this->business->ai_business_validation);

        $result = $runner->execute(new KycRiskAssessmentAgent, $context);

        $this->business->update([
            'ai_kyc_assessment' => $result->structured,
        ]);
        $this->business->refresh();

        BusinessUpdated::dispatch($this->business);

        $this->runningAssessment = false;
    }

    public function runUsageAnalysis(RunAgentAction $runner): void
    {
        $this->runningUsageAnalysis = true;

        $summary = $this->buildUsageAnalysisSummary();

        $context = AgentContext::fromRecord($this->business)
            ->withMeta('usage_summary', $summary->toArray());

        $result = $runner->execute(new AccountUsageAnalysisAgent, $context);

        $this->business->update([
            'ai_usage_analysis' => $result->structured,
            'ai_usage_analyzed_at' => now(),
        ]);
        $this->business->refresh();

        BusinessUpdated::dispatch($this->business);

        $this->runningUsageAnalysis = false;
    }

    public function approve(): void
    {
        $this->business->update([
            'status' => 'approved',
            'reviewed_by' => auth()->user()->name,
            'reviewed_at' => now(),
        ]);
        $this->business->refresh();

        BusinessUpdated::dispatch($this->business);
    }

    public function flag(): void
    {
        $this->business->update([
            'status' => 'flagged',
            'reviewed_by' => auth()->user()->name,
            'reviewed_at' => now(),
        ]);
        $this->business->refresh();

        BusinessUpdated::dispatch($this->business);
    }

    public function reject(): void
    {
        $this->business->update([
            'status' => 'rejected',
            'reviewed_by' => auth()->user()->name,
            'reviewed_at' => now(),
        ]);
        $this->business->refresh();

        BusinessUpdated::dispatch($this->business);
    }

    #[On('echo:business.{business.id},BusinessUpdated')]
    public function handleBusinessUpdated(): void
    {
        $this->business->refresh();
    }

    private function buildUsageAnalysisSummary(): UsageAnalysisSummary
    {
        $business = $this->business;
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

    public function render(): View
    {
        return view('livewire.kyc.kyc-application-detail')
            ->title($this->business->businessApplication->company_name.' — KYC Review');
    }
}
