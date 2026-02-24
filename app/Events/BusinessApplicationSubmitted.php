<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\BusinessApplication;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class BusinessApplicationSubmitted
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly BusinessApplication $businessApplication) {}
}
