<?php

declare(strict_types=1);

use App\Ai\Agents\Kyc\InitialDueDiligenceAgent;
use App\Ai\DTOs\Kyc\DueDiligenceResult;
use App\Events\AccountUpdated;
use App\Events\BusinessApplicationSubmitted;
use App\Jobs\RunInitialDueDiligenceJob;
use App\Models\Account;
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
    $account = Account::factory()->create();

    $job = new RunInitialDueDiligenceJob($account);
    $job->handle(new FakeAgentAction);

    $account->refresh();

    expect($account->ai_due_diligence)->toBeArray()
        ->and($account->ai_due_diligence['completeness_score'])->toBe(85)
        ->and($account->ai_due_diligence['recommended_priority'])->toBe('standard')
        ->and($account->ai_due_diligence['identity_consistency_score'])->toBe(0.87);

    $dto = DueDiligenceResult::fromArray($account->ai_due_diligence);
    expect($dto)->toBeInstanceOf(DueDiligenceResult::class)
        ->and($dto->completenessScore)->toBe(85)
        ->and($dto->recommendedPriority)->toBe('standard')
        ->and($dto->identityConsistencyScore)->toBe(0.87)
        ->and($dto->immediateRedFlags)->toBeArray();
});

it('dispatches RunInitialDueDiligenceJob when BusinessApplicationSubmitted fires', function (): void {
    Queue::fake();

    $application = BusinessApplication::factory()->create();
    Account::factory()->for($application, 'businessApplication')->create();

    BusinessApplicationSubmitted::dispatch($application);

    Queue::assertPushed(RunInitialDueDiligenceJob::class);
});

it('broadcasts AccountUpdated after job completes', function (): void {
    Event::fake([AccountUpdated::class]);

    $account = Account::factory()->create();
    $job = new RunInitialDueDiligenceJob($account);
    $job->handle(new FakeAgentAction);

    Event::assertDispatched(AccountUpdated::class, fn (AccountUpdated $event): bool => $event->account->id === $account->id);
});

it('sets status to reviewing after job completes', function (): void {
    $account = Account::factory()->create(['status' => 'pending']);

    $job = new RunInitialDueDiligenceJob($account);
    $job->handle(new FakeAgentAction);

    expect($account->fresh()->status)->toBe('reviewing');
});

it('broadcasts AccountUpdated on job failure', function (): void {
    Event::fake([AccountUpdated::class]);

    $account = Account::factory()->create(['status' => 'pending']);
    $job = new RunInitialDueDiligenceJob($account);
    $job->failed(new RuntimeException('AI provider error'));

    Event::assertDispatched(AccountUpdated::class);
});

it('calls the agent', function (): void {
    $account = Account::factory()->create();

    $job = new RunInitialDueDiligenceJob($account);
    $job->handle(new FakeAgentAction);

    FakeAgentAction::assertAgentCalled(InitialDueDiligenceAgent::class);
});
