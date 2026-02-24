<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\BusinessApplicationSubmitted;
use App\Jobs\RunInitialDueDiligenceJob;
use App\Models\Business;

final class DispatchInitialDueDiligenceJob
{
    public function handle(BusinessApplicationSubmitted $event): void
    {
        $business = Business::query()
            ->where('business_application_id', $event->businessApplication->id)
            ->firstOrFail();

        RunInitialDueDiligenceJob::dispatch($business);
    }
}
