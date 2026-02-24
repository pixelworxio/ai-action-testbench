<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Ai\Agents\Kyc\InitialDueDiligenceAgent;
use App\Events\AccountUpdated;
use App\Models\Account;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Pixelworxio\LaravelAiAction\Actions\RunAgentAction;
use Pixelworxio\LaravelAiAction\DTOs\AgentContext;

final class RunInitialDueDiligenceJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Account $account) {}

    public function handle(RunAgentAction $runner): void
    {
        $context = AgentContext::fromRecord($this->account);

        $result = $runner->execute(new InitialDueDiligenceAgent, $context);

        $this->account->update([
            'ai_due_diligence' => $result->structured,
            'status' => 'reviewing',
        ]);

        $this->account->refresh();

        AccountUpdated::dispatch($this->account);
    }

    public function failed(\Throwable $exception): void
    {
        AccountUpdated::dispatch($this->account->refresh());
    }
}
