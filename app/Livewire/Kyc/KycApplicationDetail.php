<?php

declare(strict_types=1);

namespace App\Livewire\Kyc;

use App\Ai\Agents\Kyc\AccountUsageAnalysisAgent;
use App\Ai\Agents\Kyc\BusinessValidationAgent;
use App\Ai\Agents\Kyc\KycRiskAssessmentAgent;
use App\Events\BusinessUpdated;
use App\Models\Business;
use App\Services\KycService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Pixelworxio\LaravelAiAction\Actions\RunAgentAction;
use Pixelworxio\LaravelAiAction\DTOs\AgentContext;

/**
 * Full-page Livewire component for reviewing a single KYC application.
 *
 * Manages the three-step KYC workflow (due diligence → validation →
 * risk assessment) and the on-demand usage analysis. Operational
 * decisions (approve/flag/reject) are delegated to KycService.
 *
 * Real-time updates arrive via Laravel Reverb on channel business.{id}.
 */
#[Layout('layouts.app')]
final class KycApplicationDetail extends Component
{
    public Business $business;

    public bool $runningValidation = false;

    public bool $runningAssessment = false;

    public bool $runningUsageAnalysis = false;

    /**
     * Step 2 — run business validation against the due diligence results.
     * Requires step 1 (due diligence) to be complete.
     */
    public function runBusinessValidation(RunAgentAction $runner): void
    {
        Gate::authorize('runAgentAction', $this->business);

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

    /**
     * Step 3 — synthesise a KYC risk assessment from the prior two steps.
     * Silently returns if step 2 has not yet been completed.
     */
    public function runKycAssessment(RunAgentAction $runner): void
    {
        if (is_null($this->business->ai_business_validation)) {
            return;
        }

        Gate::authorize('runAgentAction', $this->business);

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

    /**
     * On-demand usage analysis — can be run at any time regardless of
     * KYC step progress. Aggregates related model data via KycService.
     */
    public function runUsageAnalysis(RunAgentAction $runner, KycService $service): void
    {
        Gate::authorize('runAgentAction', $this->business);

        $this->runningUsageAnalysis = true;

        $summary = $service->buildUsageAnalysisSummary($this->business);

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

    /** Approve the application. Delegates authorization and dispatch to KycService. */
    public function approve(KycService $service): void
    {
        $service->approve($this->business);
        $this->business->refresh();
    }

    /** Flag the application for further review. Delegates authorization and dispatch to KycService. */
    public function flag(KycService $service): void
    {
        $service->flag($this->business);
        $this->business->refresh();
    }

    /** Reject the application. Delegates authorization and dispatch to KycService. */
    public function reject(KycService $service): void
    {
        $service->reject($this->business);
        $this->business->refresh();
    }

    /**
     * Handles the real-time BusinessUpdated broadcast from Reverb.
     *
     * Note: #[On] cannot be placed on render() — a dedicated method is
     * required. Re-rendering happens automatically once state is updated.
     */
    #[On('echo:business.{business.id},BusinessUpdated')]
    public function handleBusinessUpdated(): void
    {
        $this->business->refresh();
    }

    public function render(): View
    {
        return view('livewire.kyc.kyc-application-detail')
            ->title($this->business->businessApplication->company_name.' — KYC Review');
    }
}
