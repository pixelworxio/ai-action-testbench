<?php

declare(strict_types=1);

namespace App\Ai\Agents;

use Pixelworxio\LaravelAiAction\Concerns\InteractsWithAgent;
use Pixelworxio\LaravelAiAction\Contracts\AgentAction;
use Pixelworxio\LaravelAiAction\Contracts\HasStreamingResponse;
use Pixelworxio\LaravelAiAction\DTOs\AgentContext;
use Pixelworxio\LaravelAiAction\DTOs\AgentResult;

class SummarizePostAgent implements AgentAction, HasStreamingResponse
{
    use InteractsWithAgent;

    public function instructions(AgentContext $context): string
    {
        return 'You are a concise editorial assistant. Summarize the provided blog post in 2-3 sentences. Be direct. No filler phrases.';
    }

    public function prompt(AgentContext $context): string
    {
        $prompt = "Title: {$context->record->title}\n\n{$context->record->body}";

        if (filled($context->userInstruction)) {
            $prompt .= "\n\nUser instruction: {$context->userInstruction}";
        }

        return $prompt;
    }

    public function onChunk(string $chunk): bool
    {
        return true;
    }

    public function onComplete(AgentResult $result): void {}

    public function handle(AgentContext $context): AgentResult
    {
        return app(\Pixelworxio\LaravelAiAction\Actions\RunAgentAction::class)->execute($this, $context);
    }
}
