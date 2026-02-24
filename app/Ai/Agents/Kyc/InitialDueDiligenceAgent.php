<?php

declare(strict_types=1);

namespace App\Ai\Agents\Kyc;

use App\Ai\DTOs\Kyc\DueDiligenceResult;
use Carbon\Carbon;
use Pixelworxio\LaravelAiAction\Concerns\InteractsWithAgent;
use Pixelworxio\LaravelAiAction\Contracts\AgentAction;
use Pixelworxio\LaravelAiAction\Contracts\HasStructuredOutput;
use Pixelworxio\LaravelAiAction\DTOs\AgentContext;
use Pixelworxio\LaravelAiAction\DTOs\AgentResult;

final class InitialDueDiligenceAgent implements AgentAction, HasStructuredOutput
{
    use InteractsWithAgent;

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'business_legitimacy_indicators' => [
                    'type' => 'array',
                    'items' => ['type' => 'string'],
                ],
                'identity_consistency_score' => ['type' => 'number', 'minimum' => 0.0, 'maximum' => 1.0],
                'web_presence_summary' => ['type' => 'string'],
                'immediate_red_flags' => [
                    'type' => 'array',
                    'items' => ['type' => 'string'],
                ],
                'completeness_score' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 100],
                'inconsistencies' => [
                    'type' => 'array',
                    'items' => ['type' => 'string'],
                ],
                'recommended_priority' => [
                    'type' => 'string',
                    'enum' => ['standard', 'elevated', 'urgent'],
                ],
            ],
            'required' => [
                'business_legitimacy_indicators',
                'identity_consistency_score',
                'web_presence_summary',
                'immediate_red_flags',
                'completeness_score',
                'inconsistencies',
                'recommended_priority',
            ],
        ];
    }

    public function mapOutput(array $raw): DueDiligenceResult
    {
        return DueDiligenceResult::fromArray($raw);
    }

    public function instructions(AgentContext $context): string
    {
        return 'You are a financial compliance analyst performing initial due diligence screening for a business onboarding platform. Assess submitted data for legitimacy, consistency, and red flags without making a final approval decision. If a website is absent, note it as a minor signal but do not treat it as an automatic red flag. If a business license number is absent, note it as a data completeness gap. If a DBA is present but identical to the company name, flag it as redundant rather than suspicious.';
    }

    public function prompt(AgentContext $context): string
    {
        $app = $context->record->businessApplication;
        $contactAge = Carbon::parse($app->contact_dob)->age;

        $lines = [
            "Company Name: {$app->company_name}",
            'DBA: '.($app->dba ?? 'Not provided'),
            "Industry: {$app->industry}",
            'Website: '.($app->website ?? 'Not provided'),
            "Phone: {$app->phone}",
            "Address: {$app->address_line_1}".($app->address_line_2 ? ', '.$app->address_line_2 : '').
                ", {$app->city}, {$app->state} {$app->postal_code}, {$app->country}",
            'Business License Number: '.($app->business_license_number ? 'Provided' : 'Not provided'),
            'Insurance Provider: '.($app->insurance_provider ?? 'Not provided'),
            "Contact Name: {$app->contact_name}",
            "Contact Email: {$app->contact_email}",
            "Contact Age: {$contactAge}",
            'Heard Via: '.($app->heard_via ?? 'Not specified'),
            'Previous Platform: '.($app->previous_platform ?? 'Not specified'),
        ];

        return implode("\n", $lines);
    }

    public function handle(AgentContext $context): AgentResult
    {
        return app(\Pixelworxio\LaravelAiAction\Actions\RunAgentAction::class)->execute($this, $context);
    }
}
