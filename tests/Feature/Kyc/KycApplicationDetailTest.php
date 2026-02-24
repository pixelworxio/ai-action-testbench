<?php

declare(strict_types=1);

use App\Ai\Agents\Kyc\AccountUsageAnalysisAgent;
use App\Ai\Agents\Kyc\BusinessValidationAgent;
use App\Ai\Agents\Kyc\KycRiskAssessmentAgent;
use App\Events\BusinessUpdated;
use App\Livewire\Kyc\KycApplicationDetail;
use App\Models\Business;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Pixelworxio\LaravelAiAction\Testing\FakeAgentAction;

beforeEach(function (): void {
    FakeAgentAction::reset();

    FakeAgentAction::fakeResponse(
        BusinessValidationAgent::class,
        'Business validation complete.',
        [
            'license_signals' => ['present' => true, 'confidence' => 0.78, 'notes' => 'Valid.'],
            'insurance_signals' => ['present' => true, 'confidence' => 0.7, 'notes' => 'Valid.'],
            'dba_consistency' => ['consistent' => true, 'notes' => 'Consistent.'],
            'name_website_alignment' => ['aligned' => true, 'confidence' => 0.82, 'notes' => 'Aligned.'],
            'industry_alignment' => ['aligned' => true, 'confidence' => 0.85, 'notes' => 'Aligned.'],
            'years_in_operation_estimate' => '3–7 years',
            'negative_public_signals' => [],
            'customer_sentiment_indicators' => ['Mostly positive'],
            'findings' => [
                ['label' => 'Business License', 'status' => 'pass', 'confidence' => 0.78],
            ],
        ]
    );

    FakeAgentAction::fakeResponse(
        KycRiskAssessmentAgent::class,
        'KYC assessment complete.',
        [
            'risk_score' => 20,
            'risk_level' => 'low',
            'recommended_action' => 'approve',
            'confidence' => 0.92,
            'risk_signals' => [],
            'compliance_notes' => ['No issues found.'],
            'decision_memo' => 'Application approved with high confidence based on prior findings.',
        ]
    );

    FakeAgentAction::fakeResponse(
        AccountUsageAnalysisAgent::class,
        'Usage analysis complete.',
        [
            'active_users' => 3,
            'engagement_summary' => 'Consistent usage.',
            'transaction_volume_trend' => 'stable',
            'lifetime_value' => 5000.0,
            'period_comparison' => ['current' => 500.0, 'previous' => 480.0, 'change_pct' => 4.17],
            'underutilized_features' => [],
            'growth_signals' => [],
            'churn_risk_indicators' => [],
            'training_opportunities' => [],
            'upsell_opportunities' => [],
            'summary_memo' => 'Account is stable.',
            'analyzed_at' => now()->toIso8601String(),
        ]
    );
});

it('renders the detail component', function (): void {
    $user = User::factory()->create();
    $business = Business::factory()->withDueDiligence()->create();

    Livewire::actingAs($user)
        ->test(KycApplicationDetail::class, ['business' => $business])
        ->assertOk();
});

it('runBusinessValidation saves result to account', function (): void {
    $user = User::factory()->create();
    $business = Business::factory()->withDueDiligence()->create();

    Event::fake([BusinessUpdated::class]);

    Livewire::actingAs($user)
        ->test(KycApplicationDetail::class, ['business' => $business])
        ->call('runBusinessValidation')
        ->assertHasNoErrors();

    $business->refresh();
    expect($business->ai_business_validation)->toBeArray()
        ->and($business->ai_business_validation['years_in_operation_estimate'])->toBe('3–7 years');
});

it('runBusinessValidation dispatches BusinessUpdated', function (): void {
    $user = User::factory()->create();
    $business = Business::factory()->withDueDiligence()->create();

    Event::fake([BusinessUpdated::class]);

    Livewire::actingAs($user)
        ->test(KycApplicationDetail::class, ['business' => $business])
        ->call('runBusinessValidation');

    Event::assertDispatched(BusinessUpdated::class);
});

it('runKycAssessment is blocked when ai_business_validation is null', function (): void {
    $user = User::factory()->create();
    $business = Business::factory()->withDueDiligence()->create();

    expect($business->ai_business_validation)->toBeNull();

    Livewire::actingAs($user)
        ->test(KycApplicationDetail::class, ['business' => $business])
        ->call('runKycAssessment');

    // Action should not call the agent when step 2 not complete
    FakeAgentAction::assertAgentNotCalled(KycRiskAssessmentAgent::class);
});

it('runKycAssessment proceeds when ai_business_validation is set', function (): void {
    $user = User::factory()->create();
    $business = Business::factory()->withBusinessValidation()->create();

    Event::fake([BusinessUpdated::class]);

    Livewire::actingAs($user)
        ->test(KycApplicationDetail::class, ['business' => $business])
        ->call('runKycAssessment')
        ->assertHasNoErrors();

    $business->refresh();
    expect($business->ai_kyc_assessment)->toBeArray()
        ->and($business->ai_kyc_assessment['risk_score'])->toBe(20);
});

it('ops decision buttons only visible after KYC assessment complete', function (): void {
    $user = User::factory()->create();

    $businessWithoutAssessment = Business::factory()->withDueDiligence()->create();
    Livewire::actingAs($user)
        ->test(KycApplicationDetail::class, ['business' => $businessWithoutAssessment])
        ->assertDontSee('Approve')
        ->assertDontSee('Reject');

    $businessWithAssessment = Business::factory()->reviewingAction3()->create();
    Livewire::actingAs($user)
        ->test(KycApplicationDetail::class, ['business' => $businessWithAssessment])
        ->assertSee('Approve')
        ->assertSee('Reject');
});

it('approve sets status to approved and saves reviewed_by', function (): void {
    $user = User::factory()->create();
    $business = Business::factory()->reviewingAction3()->create();

    Event::fake([BusinessUpdated::class]);

    Livewire::actingAs($user)
        ->test(KycApplicationDetail::class, ['business' => $business])
        ->call('approve');

    $business->refresh();
    expect($business->status)->toBe('approved')
        ->and($business->reviewed_by)->toBe($user->name)
        ->and($business->reviewed_at)->not->toBeNull();
});

it('flag sets status to flagged and saves reviewed_by', function (): void {
    $user = User::factory()->create();
    $business = Business::factory()->reviewingAction3()->create();

    Event::fake([BusinessUpdated::class]);

    Livewire::actingAs($user)
        ->test(KycApplicationDetail::class, ['business' => $business])
        ->call('flag');

    $business->refresh();
    expect($business->status)->toBe('flagged')
        ->and($business->reviewed_by)->toBe($user->name)
        ->and($business->reviewed_at)->not->toBeNull();
});

it('reject sets status to rejected and saves reviewed_by', function (): void {
    $user = User::factory()->create();
    $business = Business::factory()->reviewingAction3()->create();

    Event::fake([BusinessUpdated::class]);

    Livewire::actingAs($user)
        ->test(KycApplicationDetail::class, ['business' => $business])
        ->call('reject');

    $business->refresh();
    expect($business->status)->toBe('rejected')
        ->and($business->reviewed_by)->toBe($user->name)
        ->and($business->reviewed_at)->not->toBeNull();
});

it('runUsageAnalysis saves result and sets ai_usage_analyzed_at', function (): void {
    $user = User::factory()->create();
    $business = Business::factory()->create();

    Event::fake([BusinessUpdated::class]);

    Livewire::actingAs($user)
        ->test(KycApplicationDetail::class, ['business' => $business])
        ->call('runUsageAnalysis')
        ->assertHasNoErrors();

    $business->refresh();
    expect($business->ai_usage_analysis)->toBeArray()
        ->and($business->ai_usage_analyzed_at)->not->toBeNull();
});

it('ops decisions dispatch BusinessUpdated', function (): void {
    $user = User::factory()->create();
    $business = Business::factory()->reviewingAction3()->create();

    Event::fake([BusinessUpdated::class]);

    Livewire::actingAs($user)
        ->test(KycApplicationDetail::class, ['business' => $business])
        ->call('approve');

    Event::assertDispatched(BusinessUpdated::class);
});
