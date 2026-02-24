<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Represents a business onboarding record created from a BusinessApplication.
 *
 * Holds the KYC workflow state (status), all four AI-generated JSON analysis
 * columns, and operational metadata (reviewed_by, reviewed_at). Has many
 * related sub-entities (users, transactions, feature usages, support tickets)
 * that are aggregated for the on-demand usage analysis.
 *
 * @property int $id
 * @property int $business_application_id
 * @property string $status pending|reviewing|approved|flagged|rejected
 * @property array|null $ai_due_diligence
 * @property array|null $ai_business_validation
 * @property array|null $ai_kyc_assessment
 * @property array|null $ai_usage_analysis
 * @property \Carbon\CarbonImmutable|null $ai_usage_analyzed_at
 * @property string|null $reviewed_by
 * @property \Carbon\CarbonImmutable|null $reviewed_at
 * @property \Carbon\CarbonImmutable $created_at
 * @property \Carbon\CarbonImmutable $updated_at
 */
final class Business extends Model
{
    /** @use HasFactory<\Database\Factories\BusinessFactory> */
    use HasFactory;

    protected $table = 'businesses';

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
        return $this->hasMany(BusinessUser::class, 'account_id');
    }

    public function businessTransactions(): HasMany
    {
        return $this->hasMany(BusinessTransaction::class, 'account_id');
    }

    public function businessFeatureUsages(): HasMany
    {
        return $this->hasMany(BusinessFeatureUsage::class, 'account_id');
    }

    public function businessSupportTickets(): HasMany
    {
        return $this->hasMany(BusinessSupportTicket::class, 'account_id');
    }
}
