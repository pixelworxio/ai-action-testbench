<?php

declare(strict_types=1);

namespace App\Livewire\Kyc\Panels;

use App\Models\Account;
use Illuminate\View\View;
use Livewire\Component;

final class UsageAnalysisPanel extends Component
{
    public Account $account;

    public function render(): View
    {
        return view('livewire.kyc.panels.usage-analysis-panel');
    }
}
