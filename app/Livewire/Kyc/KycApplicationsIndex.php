<?php

declare(strict_types=1);

namespace App\Livewire\Kyc;

use App\Events\BusinessApplicationSubmitted;
use App\Models\Account;
use App\Models\BusinessApplication;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

#[Layout('layouts.app')]
final class KycApplicationsIndex extends Component
{
    /** @return Collection<int, Account> */
    private function loadAccounts(): Collection
    {
        return Account::query()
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
        $account = Account::create([
            'business_application_id' => $application->id,
            'status' => 'pending',
        ]);

        BusinessApplicationSubmitted::dispatch($application);

        $this->redirect(route('kyc.detail', $account), navigate: true);
    }

    #[On('echo:accounts,AccountUpdated')]
    public function refreshList(): void
    {
        // Re-render triggered automatically by the echo event.
    }

    public function render(): View
    {
        return view('livewire.kyc.kyc-applications-index', [
            'accounts' => $this->loadAccounts(),
        ])->title('KYC Applications');
    }
}
