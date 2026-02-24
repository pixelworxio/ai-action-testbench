<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    /** @use HasFactory<\Database\Factories\AccountFactory> */
    use HasFactory;

    protected $fillable = [
        'business_application_id',
        'status',
        'ai_due_diligence',
        'ai_business_validation',
        'ai_kyc_assessment',
        'ai_usage_analysis',
        'ai_usage_analyzed_at',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'ai_due_diligence' => 'array',
            'ai_business_validation' => 'array',
            'ai_kyc_assessment' => 'array',
            'ai_usage_analysis' => 'array',
            'ai_usage_analyzed_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function businessApplication(): BelongsTo
    {
        return $this->belongsTo(BusinessApplication::class);
    }

    public function businessUsers(): HasMany
    {
        return $this->hasMany(BusinessUser::class);
    }

    public function businessTransactions(): HasMany
    {
        return $this->hasMany(BusinessTransaction::class);
    }

    public function businessFeatureUsages(): HasMany
    {
        return $this->hasMany(BusinessFeatureUsage::class);
    }

    public function businessSupportTickets(): HasMany
    {
        return $this->hasMany(BusinessSupportTicket::class);
    }
}
