<?php

declare(strict_types=1);

namespace App\Providers;

use App\Ai\Agents\SubscriptionRiskAgent;
use App\Ai\Agents\SummarizePostAgent;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Pixelworxio\LaravelAiAction\Testing\FakeAgentAction;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Default: fake responses so the app works without an API key.
        // To use real AI responses: add ANTHROPIC_API_KEY to .env
        // and comment out this binding.
        $this->app->bind(
            \Pixelworxio\LaravelAiAction\Actions\RunAgentAction::class,
            function () {
                FakeAgentAction::fakeResponse(
                    SummarizePostAgent::class,
                    'This post covers the topic clearly and concisely. The author presents three key arguments supported by practical examples. Recommended for developers looking to understand the fundamentals.'
                );

                FakeAgentAction::fakeResponse(
                    SubscriptionRiskAgent::class,
                    'Fake structured response',
                    [
                        'risk_score' => 72,
                        'risk_level' => 'high',
                        'recommended_action' => 'outreach',
                        'rationale' => 'Account shows multiple churn signals including 45 days without login and an overdue invoice.',
                        'top_churn_signals' => [
                            '45 days since last login',
                            'Overdue invoice outstanding',
                            '3 open support tickets unresolved',
                        ],
                    ]
                );

                return new FakeAgentAction;
            }
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null
        );
    }
}
