<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Ai\Agents\SubscriptionRiskAgent;
use App\Models\Subscription;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Pixelworxio\LaravelAiAction\Actions\RunAgentAction;
use Pixelworxio\LaravelAiAction\DTOs\AgentContext;

#[Layout('layouts.app')]
class SubscriptionDetail extends Component
{
    public Subscription $subscription;

    public bool $analyzing = false;

    public ?string $error = null;

    public function analyzeRisk(RunAgentAction $runner): void
    {
        $this->analyzing = true;
        $this->error = null;

        try {
            $context = AgentContext::fromRecord($this->subscription)
                ->withMeta('industry_benchmark_churn_rate', '5%');

            $result = $runner->execute(new SubscriptionRiskAgent, $context);

            $this->subscription->update([
                'ai_risk_assessment' => $result->structured,
                'ai_risk_assessed_at' => now(),
            ]);
            $this->subscription->refresh();

            $this->dispatch('riskUpdated', id: $this->subscription->id);
        } catch (\Throwable $e) {
            $this->error = 'Analysis failed: '.$e->getMessage();
        } finally {
            $this->analyzing = false;
        }
    }

    public function render(): View
    {
        return view('livewire.subscription-detail')
            ->title($this->subscription->company_name.' — Subscription Detail');
    }
}
