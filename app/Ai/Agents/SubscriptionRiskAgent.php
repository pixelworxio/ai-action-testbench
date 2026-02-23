<?php

declare(strict_types=1);

namespace App\Ai\Agents;

use Pixelworxio\LaravelAiAction\Concerns\InteractsWithAgent;
use Pixelworxio\LaravelAiAction\Contracts\AgentAction;
use Pixelworxio\LaravelAiAction\Contracts\HasStructuredOutput;
use Pixelworxio\LaravelAiAction\DTOs\AgentContext;
use Pixelworxio\LaravelAiAction\DTOs\AgentResult;

class SubscriptionRiskAgent implements AgentAction, HasStructuredOutput
{
    use InteractsWithAgent;

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'risk_score' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 100],
                'risk_level' => ['type' => 'string', 'enum' => ['low', 'medium', 'high', 'critical']],
                'recommended_action' => ['type' => 'string', 'enum' => ['monitor', 'outreach', 'escalate', 'offer_discount']],
                'rationale' => ['type' => 'string'],
                'top_churn_signals' => ['type' => 'array', 'items' => ['type' => 'string']],
            ],
            'required' => ['risk_score', 'risk_level', 'recommended_action', 'rationale', 'top_churn_signals'],
        ];
    }

    public function mapOutput(array $raw): mixed
    {
        return $raw;
    }

    public function instructions(AgentContext $context): string
    {
        return 'You are a SaaS customer success analyst. Evaluate the provided customer account data and return a structured churn risk assessment. Be precise. Base your assessment only on the provided data.';
    }

    public function prompt(AgentContext $context): string
    {
        $record = $context->record;

        $lines = [
            "Company Name: {$record->company_name}",
            "Plan: {$record->plan}",
            "Seats: {$record->seats}",
            "MRR: \${$record->mrr}",
            "Days Since Last Login: {$record->days_since_last_login}",
            "Open Support Tickets: {$record->open_support_tickets}",
            'Has Overdue Invoice: '.($record->has_overdue_invoice ? 'Yes' : 'No'),
            "Months Subscribed: {$record->months_subscribed}",
        ];

        foreach ($context->meta as $key => $value) {
            $label = ucwords(str_replace('_', ' ', $key));
            $lines[] = "{$label}: {$value}";
        }

        return implode("\n", $lines);
    }

    public function handle(AgentContext $context): AgentResult
    {
        return app(\Pixelworxio\LaravelAiAction\Actions\RunAgentAction::class)->execute($this, $context);
    }
}
