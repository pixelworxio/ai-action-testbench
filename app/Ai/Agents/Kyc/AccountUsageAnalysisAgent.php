<?php

declare(strict_types=1);

namespace App\Ai\Agents\Kyc;

use App\Ai\DTOs\Kyc\AccountUsageAnalysisResult;
use Pixelworxio\LaravelAiAction\Concerns\InteractsWithAgent;
use Pixelworxio\LaravelAiAction\Contracts\AgentAction;
use Pixelworxio\LaravelAiAction\Contracts\HasStructuredOutput;
use Pixelworxio\LaravelAiAction\DTOs\AgentContext;
use Pixelworxio\LaravelAiAction\DTOs\AgentResult;

final class AccountUsageAnalysisAgent implements AgentAction, HasStructuredOutput
{
    use InteractsWithAgent;

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'active_users' => ['type' => 'integer'],
                'engagement_summary' => ['type' => 'string'],
                'transaction_volume_trend' => ['type' => 'string', 'enum' => ['growing', 'stable', 'declining']],
                'lifetime_value' => ['type' => 'number'],
                'period_comparison' => [
                    'type' => 'object',
                    'properties' => [
                        'current' => ['type' => 'number'],
                        'previous' => ['type' => 'number'],
                        'change_pct' => ['type' => 'number'],
                    ],
                    'required' => ['current', 'previous', 'change_pct'],
                ],
                'underutilized_features' => ['type' => 'array', 'items' => ['type' => 'string']],
                'growth_signals' => ['type' => 'array', 'items' => ['type' => 'string']],
                'churn_risk_indicators' => ['type' => 'array', 'items' => ['type' => 'string']],
                'training_opportunities' => ['type' => 'array', 'items' => ['type' => 'string']],
                'upsell_opportunities' => ['type' => 'array', 'items' => ['type' => 'string']],
                'summary_memo' => ['type' => 'string'],
                'analyzed_at' => ['type' => 'string'],
            ],
            'required' => [
                'active_users', 'engagement_summary', 'transaction_volume_trend',
                'lifetime_value', 'period_comparison', 'underutilized_features',
                'growth_signals', 'churn_risk_indicators', 'training_opportunities',
                'upsell_opportunities', 'summary_memo', 'analyzed_at',
            ],
        ];
    }

    public function mapOutput(array $raw): AccountUsageAnalysisResult
    {
        return AccountUsageAnalysisResult::fromArray($raw);
    }

    public function instructions(AgentContext $context): string
    {
        return 'You are a customer success analyst for a business services platform. Identify engagement patterns, growth opportunities, and risk signals from account activity data. Surface actionable insights for account managers. If there are zero transactions, flag as a churn signal and note the account may be newly onboarded. If there are zero support tickets, note positively in the engagement summary. If the ticket count is very high (15+), surface in churn risk indicators and training opportunities. If feature usage has been declining for 3+ consecutive months, treat it as a strong churn signal. Set analyzed_at to the current UTC datetime in ISO 8601 format.';
    }

    public function prompt(AgentContext $context): string
    {
        $lines = [
            '=== ACCOUNT USAGE ANALYSIS REQUEST ===',
            '',
        ];

        if (! empty($context->meta['usage_summary'])) {
            $lines[] = '--- Usage Summary ---';
            $lines[] = json_encode($context->meta['usage_summary'], JSON_PRETTY_PRINT);
            $lines[] = '';
        }

        $lines[] = 'Analyze the usage summary above. Compare feature usage trends, identify underutilized capabilities relative to account size and type, and produce a summary_memo an account manager could act on immediately. Include active_users, engagement_summary, transaction_volume_trend, lifetime_value, period_comparison (most recent vs prior month), underutilized_features, growth_signals, churn_risk_indicators, training_opportunities, upsell_opportunities, and analyzed_at.';

        return implode("\n", $lines);
    }

    public function handle(AgentContext $context): AgentResult
    {
        return app(\Pixelworxio\LaravelAiAction\Actions\RunAgentAction::class)->execute($this, $context);
    }
}
