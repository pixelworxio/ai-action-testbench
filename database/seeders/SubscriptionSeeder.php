<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Subscription;
use Illuminate\Database\Seeder;

class SubscriptionSeeder extends Seeder
{
    public function run(): void
    {
        $subscriptions = [
            // Low-risk (3)
            [
                'company_name' => 'Apex Analytics',
                'plan' => 'enterprise',
                'seats' => 45,
                'mrr' => 2400.00,
                'days_since_last_login' => 2,
                'open_support_tickets' => 0,
                'has_overdue_invoice' => false,
                'months_subscribed' => 18,
                'ai_risk_assessment' => [
                    'risk_score' => 12,
                    'risk_level' => 'low',
                    'recommended_action' => 'monitor',
                    'rationale' => 'Account is highly active with recent logins, no open tickets, and a clean billing history. Long tenure suggests strong product fit.',
                    'top_churn_signals' => [],
                ],
            ],
            [
                'company_name' => 'BrightPath Education',
                'plan' => 'growth',
                'seats' => 20,
                'mrr' => 890.00,
                'days_since_last_login' => 4,
                'open_support_tickets' => 0,
                'has_overdue_invoice' => false,
                'months_subscribed' => 24,
                'ai_risk_assessment' => [
                    'risk_score' => 8,
                    'risk_level' => 'low',
                    'recommended_action' => 'monitor',
                    'rationale' => 'Two years of continuous subscription with very recent login activity and zero support friction indicates a satisfied, stable customer.',
                    'top_churn_signals' => [],
                ],
            ],
            [
                'company_name' => 'Cascade Logistics',
                'plan' => 'enterprise',
                'seats' => 80,
                'mrr' => 4200.00,
                'days_since_last_login' => 3,
                'open_support_tickets' => 0,
                'has_overdue_invoice' => false,
                'months_subscribed' => 30,
                'ai_risk_assessment' => null,
            ],

            // Medium-risk (4)
            [
                'company_name' => 'Driftwood Media',
                'plan' => 'growth',
                'seats' => 12,
                'mrr' => 540.00,
                'days_since_last_login' => 18,
                'open_support_tickets' => 1,
                'has_overdue_invoice' => false,
                'months_subscribed' => 9,
                'ai_risk_assessment' => [
                    'risk_score' => 38,
                    'risk_level' => 'medium',
                    'recommended_action' => 'outreach',
                    'rationale' => 'Login frequency has declined recently and there is one open support ticket. Proactive check-in recommended to ensure product is meeting needs.',
                    'top_churn_signals' => [
                        '18 days since last login',
                        '1 unresolved support ticket',
                    ],
                ],
            ],
            [
                'company_name' => 'Ember Software',
                'plan' => 'starter',
                'seats' => 5,
                'mrr' => 199.00,
                'days_since_last_login' => 22,
                'open_support_tickets' => 2,
                'has_overdue_invoice' => true,
                'months_subscribed' => 6,
                'ai_risk_assessment' => [
                    'risk_score' => 55,
                    'risk_level' => 'medium',
                    'recommended_action' => 'outreach',
                    'rationale' => 'Combination of reduced login activity, multiple open tickets, and an overdue invoice warrants attention. Account is still within a recoverable range.',
                    'top_churn_signals' => [
                        '22 days since last login',
                        'Overdue invoice outstanding',
                        '2 open support tickets',
                    ],
                ],
            ],
            [
                'company_name' => 'Fieldstone Research',
                'plan' => 'growth',
                'seats' => 15,
                'mrr' => 720.00,
                'days_since_last_login' => 15,
                'open_support_tickets' => 1,
                'has_overdue_invoice' => false,
                'months_subscribed' => 14,
                'ai_risk_assessment' => null,
            ],
            [
                'company_name' => 'Granite Systems',
                'plan' => 'starter',
                'seats' => 8,
                'mrr' => 249.00,
                'days_since_last_login' => 25,
                'open_support_tickets' => 2,
                'has_overdue_invoice' => false,
                'months_subscribed' => 11,
                'ai_risk_assessment' => null,
            ],

            // High-risk (3)
            [
                'company_name' => 'Harrow Digital',
                'plan' => 'growth',
                'seats' => 18,
                'mrr' => 810.00,
                'days_since_last_login' => 38,
                'open_support_tickets' => 4,
                'has_overdue_invoice' => true,
                'months_subscribed' => 7,
                'ai_risk_assessment' => [
                    'risk_score' => 78,
                    'risk_level' => 'high',
                    'recommended_action' => 'escalate',
                    'rationale' => 'Extended login gap combined with four open tickets and overdue invoice indicates significant disengagement. Immediate escalation to account manager recommended.',
                    'top_churn_signals' => [
                        '38 days since last login',
                        '4 open support tickets unresolved',
                        'Overdue invoice outstanding',
                    ],
                ],
            ],
            [
                'company_name' => 'Ironclad Payments',
                'plan' => 'enterprise',
                'seats' => 35,
                'mrr' => 1800.00,
                'days_since_last_login' => 45,
                'open_support_tickets' => 3,
                'has_overdue_invoice' => true,
                'months_subscribed' => 15,
                'ai_risk_assessment' => [
                    'risk_score' => 82,
                    'risk_level' => 'high',
                    'recommended_action' => 'escalate',
                    'rationale' => 'A high-value enterprise account showing severe disengagement. 45 days without login, an overdue invoice, and three active tickets signal urgent intervention is required.',
                    'top_churn_signals' => [
                        '45 days since last login',
                        'Overdue invoice outstanding',
                        '3 open support tickets',
                        'High MRR at risk',
                    ],
                ],
            ],
            [
                'company_name' => 'Juniper Cloud',
                'plan' => 'starter',
                'seats' => 6,
                'mrr' => 199.00,
                'days_since_last_login' => 50,
                'open_support_tickets' => 3,
                'has_overdue_invoice' => false,
                'months_subscribed' => 5,
                'ai_risk_assessment' => null,
            ],

            // Critical-risk (2)
            [
                'company_name' => 'Kendrick Labs',
                'plan' => 'starter',
                'seats' => 3,
                'mrr' => 99.00,
                'days_since_last_login' => 68,
                'open_support_tickets' => 5,
                'has_overdue_invoice' => true,
                'months_subscribed' => 2,
                'ai_risk_assessment' => [
                    'risk_score' => 96,
                    'risk_level' => 'critical',
                    'recommended_action' => 'offer_discount',
                    'rationale' => 'Extremely short tenure, no recent login activity, five unresolved tickets, and overdue invoice. Account is likely to churn without immediate personal intervention and a retention offer.',
                    'top_churn_signals' => [
                        '68 days since last login',
                        '5 open support tickets',
                        'Overdue invoice outstanding',
                        'Only 2 months subscribed — low switching cost',
                    ],
                ],
            ],
            [
                'company_name' => 'Lakeview Ventures',
                'plan' => 'growth',
                'seats' => 10,
                'mrr' => 450.00,
                'days_since_last_login' => 72,
                'open_support_tickets' => 6,
                'has_overdue_invoice' => true,
                'months_subscribed' => 3,
                'ai_risk_assessment' => null,
            ],
        ];

        foreach ($subscriptions as $data) {
            Subscription::create($data);
        }
    }
}
