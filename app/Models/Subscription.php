<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    /** @use HasFactory<\Database\Factories\SubscriptionFactory> */
    use HasFactory;

    protected $fillable = [
        'company_name',
        'plan',
        'seats',
        'mrr',
        'days_since_last_login',
        'open_support_tickets',
        'has_overdue_invoice',
        'months_subscribed',
        'ai_risk_assessment',
        'ai_risk_assessed_at',
    ];

    protected function casts(): array
    {
        return [
            'ai_risk_assessment' => 'array',
            'ai_risk_assessed_at' => 'datetime',
            'has_overdue_invoice' => 'boolean',
        ];
    }
}
