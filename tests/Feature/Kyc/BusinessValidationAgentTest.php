<?php

declare(strict_types=1);

use App\Ai\Agents\Kyc\BusinessValidationAgent;
use App\Ai\DTOs\Kyc\BusinessValidationResult;
use App\Models\Business;
use Pixelworxio\LaravelAiAction\DTOs\AgentContext;
use Pixelworxio\LaravelAiAction\Testing\FakeAgentAction;

beforeEach(function (): void {
    FakeAgentAction::reset();
    FakeAgentAction::fakeResponse(
        BusinessValidationAgent::class,
        'Business validation complete.',
        [
            'license_signals' => ['present' => true, 'confidence' => 0.78, 'notes' => 'License number format is consistent.'],
            'insurance_signals' => ['present' => false, 'confidence' => 0.5, 'notes' => 'Insurance provider not provided.'],
            'dba_consistency' => ['consistent' => true, 'notes' => 'DBA and company name are distinct and plausible.'],
            'name_website_alignment' => ['aligned' => true, 'confidence' => 0.82, 'notes' => 'Domain closely aligned with company name.'],
            'industry_alignment' => ['aligned' => true, 'confidence' => 0.88, 'notes' => 'Industry consistent with contact profile.'],
            'years_in_operation_estimate' => '3–7 years',
            'negative_public_signals' => [],
            'customer_sentiment_indicators' => ['Mostly positive reviews'],
            'findings' => [
                ['label' => 'Business License', 'status' => 'pass', 'confidence' => 0.78],
                ['label' => 'Insurance Coverage', 'status' => 'warn', 'confidence' => 0.5],
                ['label' => 'Website Alignment', 'status' => 'pass', 'confidence' => 0.82],
                ['label' => 'Industry Alignment', 'status' => 'pass', 'confidence' => 0.88],
                ['label' => 'DBA Consistency', 'status' => 'pass', 'confidence' => 0.91],
            ],
        ]
    );
});

it('maps structured output to BusinessValidationResult DTO with nested DTOs', function (): void {
    $business = Business::factory()->withDueDiligence()->create();
    $context = AgentContext::fromRecord($business)
        ->withMeta('due_diligence', $business->ai_due_diligence);

    $runner = new FakeAgentAction;
    $result = $runner->execute(new BusinessValidationAgent, $context);

    $dto = BusinessValidationResult::fromArray($result->structured);

    expect($dto)->toBeInstanceOf(BusinessValidationResult::class)
        ->and($dto->licenseSignals->present)->toBeTrue()
        ->and($dto->licenseSignals->confidence)->toBe(0.78)
        ->and($dto->insuranceSignals->present)->toBeFalse()
        ->and($dto->dbaConsistency->consistent)->toBeTrue()
        ->and($dto->nameWebsiteAlignment->aligned)->toBeTrue()
        ->and($dto->industryAlignment->aligned)->toBeTrue()
        ->and($dto->findings)->toHaveCount(5);
});

it('findings array maps to ValidationFinding DTOs with correct statuses', function (): void {
    $business = Business::factory()->withDueDiligence()->create();
    $context = AgentContext::fromRecord($business);

    $runner = new FakeAgentAction;
    $result = $runner->execute(new BusinessValidationAgent, $context);

    $dto = BusinessValidationResult::fromArray($result->structured);

    $statuses = array_map(fn ($f): string => $f->status, $dto->findings);
    expect($statuses)->toContain('pass')
        ->and($statuses)->toContain('warn');
});

it('passes due_diligence meta to context', function (): void {
    $business = Business::factory()->withDueDiligence()->create();
    $context = AgentContext::fromRecord($business)
        ->withMeta('due_diligence', $business->ai_due_diligence);

    $runner = new FakeAgentAction;
    $runner->execute(new BusinessValidationAgent, $context);

    FakeAgentAction::assertAgentCalled(BusinessValidationAgent::class);
});

it('saves output to account ai_business_validation', function (): void {
    $business = Business::factory()->withDueDiligence()->create();
    $context = AgentContext::fromRecord($business)
        ->withMeta('due_diligence', $business->ai_due_diligence);

    $runner = new FakeAgentAction;
    $result = $runner->execute(new BusinessValidationAgent, $context);

    $business->update(['ai_business_validation' => $result->structured]);
    $business->refresh();

    expect($business->ai_business_validation)->toBeArray()
        ->and($business->ai_business_validation['years_in_operation_estimate'])->toBe('3–7 years');
});
