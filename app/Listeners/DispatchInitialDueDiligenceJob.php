<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\BusinessApplicationSubmitted;
use App\Jobs\RunInitialDueDiligenceJob;
use App\Models\Account;

final class DispatchInitialDueDiligenceJob
{
    public function handle(BusinessApplicationSubmitted $event): void
    {
        $account = Account::query()
            ->where('business_application_id', $event->businessApplication->id)
            ->firstOrFail();

        RunInitialDueDiligenceJob::dispatch($account);
    }
}
