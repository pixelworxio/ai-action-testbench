<?php

declare(strict_types=1);

use App\Ai\Agents\Kyc\KycRiskAssessmentAgent;
use App\Ai\DTOs\Kyc\KycRiskAssessmentResult;
use App\Models\Business;
use Pixelworxio\LaravelAiAction\DTOs\AgentContext;
use Pixelworxio\LaravelAiAction\Testing\FakeAgentAction;

beforeEach(function (): void {
    FakeAgentAction::reset();
    FakeAgentAction::fakeResponse(
        KycRiskAssessmentAgent::class,
        'KYC risk assessment complete.',
        [
            'risk_score' => 22,
            'risk_level' => 'low',
            'recommended_action' => 'approve',
            'confidence' => 0.91,
            'risk_signals' => [
                ['signal' => 'Complete application submitted', 'severity' => 'low'],
            ],
            'compliance_notes' => ['No sanctions matches detected.', 'PEP screening returned no matches.'],
            'decision_memo' => 'Application presents a strong legitimacy profile. Both prior actions confirm consistent identity signals. Recommended for immediate approval.',
        ]
    );
});

it('maps structured output to KycRiskAssessmentResult DTO', function (): void {
    $business = Business::factory()->withBusinessValidation()->create();
    $context = AgentContext::fromRecord($business)
        ->withMeta('due_diligence', $business->ai_due_diligence)
        ->withMeta('business_validation', $business->ai_business_validation);

    $runner = new FakeAgentAction;
    $result = $runner->execute(new KycRiskAssessmentAgent, $context);

    $dto = KycRiskAssessmentResult::fromArray($result->structured);

    expect($dto)->toBeInstanceOf(KycRiskAssessmentResult::class)
        ->and($dto->riskScore)->toBeBetween(0, 100)
        ->and($dto->riskLevel)->toBeIn(['low', 'medium', 'high', 'critical'])
        ->and($dto->recommendedAction)->toBeIn(['approve', 'manual_review', 'reject'])
        ->and($dto->confidence)->toBeBetween(0.0, 1.0)
        ->and($dto->decisionMemo)->not->toBeEmpty()
        ->and($dto->riskSignals)->toBeArray()
        ->and($dto->complianceNotes)->toBeArray();
});

it('risk score is within 0–100 range', function (): void {
    $business = Business::factory()->withBusinessValidation()->create();
    $context = AgentContext::fromRecord($business);

    $runner = new FakeAgentAction;
    $result = $runner->execute(new KycRiskAssessmentAgent, $context);

    $dto = KycRiskAssessmentResult::fromArray($result->structured);

    expect($dto->riskScore)->toBeGreaterThanOrEqual(0)
        ->and($dto->riskScore)->toBeLessThanOrEqual(100);
});

it('decision memo is non-empty', function (): void {
    $business = Business::factory()->withBusinessValidation()->create();
    $context = AgentContext::fromRecord($business);

    $runner = new FakeAgentAction;
    $result = $runner->execute(new KycRiskAssessmentAgent, $context);

    $dto = KycRiskAssessmentResult::fromArray($result->structured);

    expect($dto->decisionMemo)->toBeString()->not->toBeEmpty();
});

it('consumes both prior results from context meta', function (): void {
    $business = Business::factory()->withBusinessValidation()->create();
    $context = AgentContext::fromRecord($business)
        ->withMeta('due_diligence', $business->ai_due_diligence)
        ->withMeta('business_validation', $business->ai_business_validation);

    expect($context->meta)->toHaveKeys(['due_diligence', 'business_validation']);

    $runner = new FakeAgentAction;
    $runner->execute(new KycRiskAssessmentAgent, $context);

    FakeAgentAction::assertAgentCalled(KycRiskAssessmentAgent::class);
});

it('saves output to account ai_kyc_assessment', function (): void {
    $business = Business::factory()->withBusinessValidation()->create();
    $context = AgentContext::fromRecord($business);

    $runner = new FakeAgentAction;
    $result = $runner->execute(new KycRiskAssessmentAgent, $context);

    $business->update(['ai_kyc_assessment' => $result->structured]);
    $business->refresh();

    expect($business->ai_kyc_assessment)->toBeArray()
        ->and($business->ai_kyc_assessment['risk_score'])->toBe(22)
        ->and($business->ai_kyc_assessment['risk_level'])->toBe('low');
});
