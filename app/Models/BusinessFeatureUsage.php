<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessFeatureUsage extends Model
{
    /** @use HasFactory<\Database\Factories\BusinessFeatureUsageFactory> */
    use HasFactory;

    protected $fillable = [
        'account_id',
        'feature',
        'metric',
        'value',
        'period',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'account_id');
    }
}
