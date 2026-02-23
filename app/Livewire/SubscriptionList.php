<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Ai\Agents\SubscriptionRiskAgent;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Pixelworxio\LaravelAiAction\Actions\RunAgentAction;
use Pixelworxio\LaravelAiAction\DTOs\AgentContext;

#[Layout('layouts.app')]
class SubscriptionList extends Component
{
    /** The ID of the subscription currently being re-analyzed from the list. */
    public ?int $analyzingId = null;

    /** @return Collection<int, Subscription> */
    private function loadSubscriptions(): Collection
    {
        return Subscription::query()
            ->orderByRaw('CASE WHEN ai_risk_assessment IS NOT NULL THEN 0 ELSE 1 END')
            ->orderByRaw("
                CASE json_extract(ai_risk_assessment, '$.risk_score')
                    WHEN NULL THEN 999
                    ELSE CAST(json_extract(ai_risk_assessment, '$.risk_score') AS INTEGER)
                END DESC
            ")
            ->orderBy('company_name')
            ->get();
    }

    /** Re-analyze a single subscription's churn risk from the list view. */
    public function analyzeRisk(int $id, RunAgentAction $runner): void
    {
        $subscription = Subscription::findOrFail($id);
        $this->analyzingId = $id;

        try {
            $context = AgentContext::fromRecord($subscription)
                ->withMeta('industry_benchmark_churn_rate', '5%');

            $result = $runner->execute(new SubscriptionRiskAgent, $context);

            $subscription->update([
                'ai_risk_assessment' => $result->structured,
                'ai_risk_assessed_at' => now(),
            ]);
        } finally {
            $this->analyzingId = null;
        }
    }

    /** Refresh the list when a SubscriptionDetail re-analyzes a subscription. */
    #[On('riskUpdated')]
    public function refreshList(): void
    {
        // Re-rendering is automatic; nothing extra needed.
    }

    public function render(): View
    {
        return view('livewire.subscription-list', [
            'subscriptions' => $this->loadSubscriptions(),
        ])->title('Subscriptions');
    }
}
