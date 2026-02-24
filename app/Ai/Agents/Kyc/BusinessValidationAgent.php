<?php

declare(strict_types=1);

namespace App\Ai\Agents\Kyc;

use App\Ai\DTOs\Kyc\BusinessValidationResult;
use Carbon\Carbon;
use Pixelworxio\LaravelAiAction\Concerns\InteractsWithAgent;
use Pixelworxio\LaravelAiAction\Contracts\AgentAction;
use Pixelworxio\LaravelAiAction\Contracts\HasStructuredOutput;
use Pixelworxio\LaravelAiAction\DTOs\AgentContext;
use Pixelworxio\LaravelAiAction\DTOs\AgentResult;

final class BusinessValidationAgent implements AgentAction, HasStructuredOutput
{
    use InteractsWithAgent;

    public function outputSchema(): array
    {
        $signalSchema = [
            'type' => 'object',
            'properties' => [
                'present' => ['type' => 'boolean'],
                'confidence' => ['type' => 'number', 'minimum' => 0.0, 'maximum' => 1.0],
                'notes' => ['type' => 'string'],
            ],
            'required' => ['present', 'confidence', 'notes'],
        ];

        $consistencySchema = [
            'type' => 'object',
            'properties' => [
                'consistent' => ['type' => 'boolean'],
                'notes' => ['type' => 'string'],
            ],
            'required' => ['consistent', 'notes'],
        ];

        $alignmentSchema = [
            'type' => 'object',
            'properties' => [
                'aligned' => ['type' => 'boolean'],
                'confidence' => ['type' => 'number', 'minimum' => 0.0, 'maximum' => 1.0],
                'notes' => ['type' => 'string'],
            ],
            'required' => ['aligned', 'confidence', 'notes'],
        ];

        $findingSchema = [
            'type' => 'object',
            'properties' => [
                'label' => ['type' => 'string'],
                'status' => ['type' => 'string', 'enum' => ['pass', 'warn', 'fail']],
                'confidence' => ['type' => 'number', 'minimum' => 0.0, 'maximum' => 1.0],
            ],
            'required' => ['label', 'status', 'confidence'],
        ];

        return [
            'type' => 'object',
            'properties' => [
                'license_signals' => $signalSchema,
                'insurance_signals' => $signalSchema,
                'dba_consistency' => $consistencySchema,
                'name_website_alignment' => $alignmentSchema,
                'industry_alignment' => $alignmentSchema,
                'years_in_operation_estimate' => ['type' => 'string'],
                'negative_public_signals' => ['type' => 'array', 'items' => ['type' => 'string']],
                'customer_sentiment_indicators' => ['type' => 'array', 'items' => ['type' => 'string']],
                'findings' => ['type' => 'array', 'items' => $findingSchema],
            ],
            'required' => [
                'license_signals', 'insurance_signals', 'dba_consistency',
                'name_website_alignment', 'industry_alignment', 'years_in_operation_estimate',
                'negative_public_signals', 'customer_sentiment_indicators', 'findings',
            ],
        ];
    }

    public function mapOutput(array $raw): BusinessValidationResult
    {
        return BusinessValidationResult::fromArray($raw);
    }

    public function instructions(AgentContext $context): string
    {
        return 'You are a business verification specialist. Cross-reference submitted business details for internal consistency and corroborating signals. Do not assume external database access — reason only from the data provided. If no license number was provided, set license_signals.present to false with confidence reflecting the absence. If the industry is vague (e.g. "consulting"), note it in industry_alignment.notes with lower confidence. If no website was provided, set name_website_alignment.aligned to false with an explanatory note.';
    }

    public function prompt(AgentContext $context): string
    {
        $app = $context->record->businessApplication;
        $contactAge = Carbon::parse($app->contact_dob)->age;

        $lines = [
            '=== BUSINESS APPLICATION DATA ===',
            "Company Name: {$app->company_name}",
            'DBA: '.($app->dba ?? 'Not provided'),
            "Industry: {$app->industry}",
            'Website: '.($app->website ?? 'Not provided'),
            "Phone: {$app->phone}",
            "Address: {$app->address_line_1}".($app->address_line_2 ? ', '.$app->address_line_2 : '').
                ", {$app->city}, {$app->state} {$app->postal_code}, {$app->country}",
            'Business License Number: '.($app->business_license_number ? 'Provided ('.$app->business_license_number.')' : 'Not provided'),
            'Insurance Provider: '.($app->insurance_provider ?? 'Not provided'),
            "Contact Name: {$app->contact_name}",
            "Contact Email: {$app->contact_email}",
            "Contact Age: {$contactAge}",
            'Referred By: '.($app->referred_by ?? 'Not specified'),
            'Previous Platform: '.($app->previous_platform ?? 'Not specified'),
        ];

        if (! empty($context->meta['due_diligence'])) {
            $lines[] = '';
            $lines[] = '=== PRIOR DUE DILIGENCE FINDINGS ===';
            $lines[] = json_encode($context->meta['due_diligence'], JSON_PRETTY_PRINT);
        }

        $lines[] = '';
        $lines[] = 'Assess each validation dimension explicitly: license signals, insurance signals, DBA consistency, name/website alignment, industry alignment, years in operation estimate, negative public signals, customer sentiment indicators, and compile the findings array.';

        return implode("\n", $lines);
    }

    public function handle(AgentContext $context): AgentResult
    {
        return app(\Pixelworxio\LaravelAiAction\Actions\RunAgentAction::class)->execute($this, $context);
    }
}
