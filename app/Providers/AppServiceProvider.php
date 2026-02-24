<?php

declare(strict_types=1);

namespace App\Providers;

use App\Ai\Agents\Kyc\AccountUsageAnalysisAgent;
use App\Ai\Agents\Kyc\BusinessValidationAgent;
use App\Ai\Agents\Kyc\InitialDueDiligenceAgent;
use App\Ai\Agents\Kyc\KycRiskAssessmentAgent;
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

                FakeAgentAction::fakeResponse(
                    InitialDueDiligenceAgent::class,
                    'Initial due diligence complete.',
                    [
                        'business_legitimacy_indicators' => [
                            'Company name matches registration format',
                            'Physical address appears valid',
                            'Contact email domain matches company name',
                        ],
                        'identity_consistency_score' => 0.84,
                        'web_presence_summary' => 'Company has an active website with professional content and some social media presence.',
                        'immediate_red_flags' => [],
                        'completeness_score' => 82,
                        'inconsistencies' => [],
                        'recommended_priority' => 'standard',
                    ]
                );

                FakeAgentAction::fakeResponse(
                    BusinessValidationAgent::class,
                    'Business validation complete.',
                    [
                        'license_signals' => ['present' => true, 'confidence' => 0.78, 'notes' => 'License number format is consistent with the stated state.'],
                        'insurance_signals' => ['present' => true, 'confidence' => 0.71, 'notes' => 'Insurance provider is a recognized national carrier.'],
                        'dba_consistency' => ['consistent' => true, 'notes' => 'DBA and company name are distinct and plausible for the stated industry.'],
                        'name_website_alignment' => ['aligned' => true, 'confidence' => 0.82, 'notes' => 'Domain name is closely aligned with company name.'],
                        'industry_alignment' => ['aligned' => true, 'confidence' => 0.88, 'notes' => 'Stated industry is consistent with contact profile and business description.'],
                        'years_in_operation_estimate' => '3–7 years',
                        'negative_public_signals' => [],
                        'customer_sentiment_indicators' => ['Mostly positive reviews on third-party platforms'],
                        'findings' => [
                            ['label' => 'Business License', 'status' => 'pass', 'confidence' => 0.78],
                            ['label' => 'Insurance Coverage', 'status' => 'pass', 'confidence' => 0.71],
                            ['label' => 'Website Alignment', 'status' => 'pass', 'confidence' => 0.82],
                            ['label' => 'Industry Alignment', 'status' => 'pass', 'confidence' => 0.88],
                            ['label' => 'DBA Consistency', 'status' => 'pass', 'confidence' => 0.91],
                        ],
                    ]
                );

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
                            ['signal' => 'Identity consistency score is high', 'severity' => 'low'],
                        ],
                        'compliance_notes' => [
                            'Assessment conducted per standard KYC protocol.',
                            'No sanctions matches detected.',
                        ],
                        'decision_memo' => 'Application presents a strong legitimacy profile. Due diligence findings indicate consistent identity signals and a complete submission. Business validation confirms license and insurance are present with high confidence. Recommended for immediate approval.',
                    ]
                );

                FakeAgentAction::fakeResponse(
                    AccountUsageAnalysisAgent::class,
                    'Usage analysis complete.',
                    [
                        'active_users' => 8,
                        'engagement_summary' => 'Account shows consistent engagement across core features with recent login activity from multiple users.',
                        'transaction_volume_trend' => 'growing',
                        'lifetime_value' => 18450.00,
                        'period_comparison' => ['current' => 3200.00, 'previous' => 2750.00, 'change_pct' => 16.36],
                        'underutilized_features' => ['exports', 'document_generation'],
                        'growth_signals' => [
                            'Transaction volume increased 16% month-over-month',
                            'New users added in the past 30 days',
                        ],
                        'churn_risk_indicators' => [],
                        'training_opportunities' => [
                            'Exports feature has never been used — onboarding session recommended',
                        ],
                        'upsell_opportunities' => [
                            'Account transaction volume warrants a higher plan tier',
                        ],
                        'summary_memo' => 'Account is performing well with consistent usage and a positive MoM growth trajectory. A proactive conversation about plan upgrade and exports feature adoption would be timely.',
                        'analyzed_at' => now()->toIso8601String(),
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
