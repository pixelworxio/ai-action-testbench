<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessSupportTicket extends Model
{
    /** @use HasFactory<\Database\Factories\BusinessSupportTicketFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'account_id',
        'subject',
        'status',
        'sentiment',
        'created_at',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'account_id');
    }
}
