<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BusinessApplication extends Model
{
    /** @use HasFactory<\Database\Factories\BusinessApplicationFactory> */
    use HasFactory;

    protected $fillable = [
        'company_name',
        'dba',
        'industry',
        'website',
        'phone',
        'address_line_1',
        'address_line_2',
        'city',
        'state',
        'postal_code',
        'country',
        'business_license_number',
        'insurance_provider',
        'contact_name',
        'contact_email',
        'contact_phone',
        'contact_dob',
        'heard_via',
        'referred_by',
        'previous_platform',
    ];

    protected function casts(): array
    {
        return [
            'contact_dob' => 'date',
        ];
    }

    public function business(): HasOne
    {
        return $this->hasOne(Business::class, 'business_application_id');
    }
}
