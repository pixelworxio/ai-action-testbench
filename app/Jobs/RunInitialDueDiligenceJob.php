<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Ai\Agents\Kyc\InitialDueDiligenceAgent;
use App\Events\BusinessUpdated;
use App\Models\Business;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Pixelworxio\LaravelAiAction\Actions\RunAgentAction;
use Pixelworxio\LaravelAiAction\DTOs\AgentContext;

final class RunInitialDueDiligenceJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Business $business) {}

    public function handle(RunAgentAction $runner): void
    {
        $context = AgentContext::fromRecord($this->business);

        $result = $runner->execute(new InitialDueDiligenceAgent, $context);

        $this->business->update([
            'ai_due_diligence' => $result->structured,
            'status' => 'reviewing',
        ]);

        $this->business->refresh();

        BusinessUpdated::dispatch($this->business);
    }

    public function failed(\Throwable $exception): void
    {
        BusinessUpdated::dispatch($this->business->refresh());
    }
}
