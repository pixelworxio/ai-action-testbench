<?php

declare(strict_types=1);

namespace App\Ai\Agents\Kyc;

use App\Ai\DTOs\Kyc\KycRiskAssessmentResult;
use Pixelworxio\LaravelAiAction\Concerns\InteractsWithAgent;
use Pixelworxio\LaravelAiAction\Contracts\AgentAction;
use Pixelworxio\LaravelAiAction\Contracts\HasStructuredOutput;
use Pixelworxio\LaravelAiAction\DTOs\AgentContext;
use Pixelworxio\LaravelAiAction\DTOs\AgentResult;

final class KycRiskAssessmentAgent implements AgentAction, HasStructuredOutput
{
    use InteractsWithAgent;

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'risk_score' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 100],
                'risk_level' => ['type' => 'string', 'enum' => ['low', 'medium', 'high', 'critical']],
                'recommended_action' => ['type' => 'string', 'enum' => ['approve', 'manual_review', 'reject']],
                'confidence' => ['type' => 'number', 'minimum' => 0.0, 'maximum' => 1.0],
                'risk_signals' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'signal' => ['type' => 'string'],
                            'severity' => ['type' => 'string', 'enum' => ['low', 'medium', 'high']],
                        ],
                        'required' => ['signal', 'severity'],
                    ],
                ],
                'compliance_notes' => ['type' => 'array', 'items' => ['type' => 'string']],
                'decision_memo' => ['type' => 'string'],
            ],
            'required' => [
                'risk_score', 'risk_level', 'recommended_action', 'confidence',
                'risk_signals', 'compliance_notes', 'decision_memo',
            ],
        ];
    }

    public function mapOutput(array $raw): KycRiskAssessmentResult
    {
        return KycRiskAssessmentResult::fromArray($raw);
    }

    public function instructions(AgentContext $context): string
    {
        return 'You are a senior KYC risk officer making a final onboarding recommendation. Synthesize all prior findings into a definitive risk profile. Weigh all signals holistically, not just count red flags. The decision memo must be suitable as a compliance audit trail — factual, specific, and free of hedging language. It must reference specific findings from both prior actions. If recommended_action is manual_review, the memo must specify what additional information is needed. If the completeness score is high but elevated red flags exist, explain the conflict in the memo. If all findings pass but identity consistency is low, surface it as a compliance note.';
    }

    public function prompt(AgentContext $context): string
    {
        $lines = [
            '=== KYC RISK ASSESSMENT REQUEST ===',
            '',
        ];

        if (! empty($context->meta['due_diligence'])) {
            $lines[] = '--- Initial Due Diligence Results ---';
            $lines[] = json_encode($context->meta['due_diligence'], JSON_PRETTY_PRINT);
            $lines[] = '';
        }

        if (! empty($context->meta['business_validation'])) {
            $lines[] = '--- Business Validation Results ---';
            $lines[] = json_encode($context->meta['business_validation'], JSON_PRETTY_PRINT);
            $lines[] = '';
        }

        $lines[] = 'Synthesize all findings above into a final KYC risk assessment. Produce a risk_score (0–100), risk_level, recommended_action, confidence, risk_signals array, compliance_notes array, and a decision_memo that references specific findings from both prior actions.';

        return implode("\n", $lines);
    }

    public function handle(AgentContext $context): AgentResult
    {
        return app(\Pixelworxio\LaravelAiAction\Actions\RunAgentAction::class)->execute($this, $context);
    }
}
