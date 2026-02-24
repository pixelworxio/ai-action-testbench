<?php

declare(strict_types=1);

namespace App\Livewire\Kyc;

use App\Events\BusinessApplicationSubmitted;
use App\Models\Business;
use App\Models\BusinessApplication;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

#[Layout('layouts.app')]
final class KycApplicationsIndex extends Component
{
    /** @return Collection<int, Business> */
    private function loadBusinesses(): Collection
    {
        return Business::query()
            ->with('businessApplication')
            ->orderByRaw("CASE status
                WHEN 'pending' THEN 0
                WHEN 'reviewing' THEN 1
                WHEN 'flagged' THEN 2
                WHEN 'approved' THEN 3
                WHEN 'rejected' THEN 4
                ELSE 5
            END")
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function newApplication(): void
    {
        $application = BusinessApplication::factory()->create();
        $business = Business::create([
            'business_application_id' => $application->id,
            'status' => 'pending',
        ]);

        BusinessApplicationSubmitted::dispatch($application);

        $this->redirect(route('kyc.detail', $business), navigate: true);
    }

    #[On('echo:businesses,BusinessUpdated')]
    public function refreshList(): void
    {
        // Re-render triggered automatically by the echo event.
    }

    public function render(): View
    {
        return view('livewire.kyc.kyc-applications-index', [
            'businesses' => $this->loadBusinesses(),
        ])->title('KYC Applications');
    }
}
