<?php

declare(strict_types=1);

use App\Ai\Agents\Kyc\InitialDueDiligenceAgent;
use App\Ai\DTOs\Kyc\DueDiligenceResult;
use App\Events\BusinessApplicationSubmitted;
use App\Events\BusinessUpdated;
use App\Jobs\RunInitialDueDiligenceJob;
use App\Models\Business;
use App\Models\BusinessApplication;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Pixelworxio\LaravelAiAction\Testing\FakeAgentAction;

beforeEach(function (): void {
    FakeAgentAction::reset();
    FakeAgentAction::fakeResponse(
        InitialDueDiligenceAgent::class,
        'Due diligence complete.',
        [
            'business_legitimacy_indicators' => ['Company name is consistent', 'Physical address appears valid'],
            'identity_consistency_score' => 0.87,
            'web_presence_summary' => 'Active website with professional content.',
            'immediate_red_flags' => [],
            'completeness_score' => 85,
            'inconsistencies' => [],
            'recommended_priority' => 'standard',
        ]
    );
});

it('maps structured output to DueDiligenceResult DTO', function (): void {
    $business = Business::factory()->create();

    $job = new RunInitialDueDiligenceJob($business);
    $job->handle(new FakeAgentAction);

    $business->refresh();

    expect($business->ai_due_diligence)->toBeArray()
        ->and($business->ai_due_diligence['completeness_score'])->toBe(85)
        ->and($business->ai_due_diligence['recommended_priority'])->toBe('standard')
        ->and($business->ai_due_diligence['identity_consistency_score'])->toBe(0.87);

    $dto = DueDiligenceResult::fromArray($business->ai_due_diligence);
    expect($dto)->toBeInstanceOf(DueDiligenceResult::class)
        ->and($dto->completenessScore)->toBe(85)
        ->and($dto->recommendedPriority)->toBe('standard')
        ->and($dto->identityConsistencyScore)->toBe(0.87)
        ->and($dto->immediateRedFlags)->toBeArray();
});

it('dispatches RunInitialDueDiligenceJob when BusinessApplicationSubmitted fires', function (): void {
    Queue::fake();

    $application = BusinessApplication::factory()->create();
    Business::factory()->for($application, 'businessApplication')->create();

    BusinessApplicationSubmitted::dispatch($application);

    Queue::assertPushed(RunInitialDueDiligenceJob::class);
});

it('broadcasts BusinessUpdated after job completes', function (): void {
    Event::fake([BusinessUpdated::class]);

    $business = Business::factory()->create();
    $job = new RunInitialDueDiligenceJob($business);
    $job->handle(new FakeAgentAction);

    Event::assertDispatched(BusinessUpdated::class, fn (BusinessUpdated $event): bool => $event->business->id === $business->id);
});

it('sets status to reviewing after job completes', function (): void {
    $business = Business::factory()->create(['status' => 'pending']);

    $job = new RunInitialDueDiligenceJob($business);
    $job->handle(new FakeAgentAction);

    expect($business->fresh()->status)->toBe('reviewing');
});

it('broadcasts BusinessUpdated on job failure', function (): void {
    Event::fake([BusinessUpdated::class]);

    $business = Business::factory()->create(['status' => 'pending']);
    $job = new RunInitialDueDiligenceJob($business);
    $job->failed(new RuntimeException('AI provider error'));

    Event::assertDispatched(BusinessUpdated::class);
});

it('calls the agent', function (): void {
    $business = Business::factory()->create();

    $job = new RunInitialDueDiligenceJob($business);
    $job->handle(new FakeAgentAction);

    FakeAgentAction::assertAgentCalled(InitialDueDiligenceAgent::class);
});
