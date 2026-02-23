<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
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
    ];

    protected function casts(): array
    {
        return [
            'ai_risk_assessment' => 'array',
            'has_overdue_invoice' => 'boolean',
        ];
    }
}
