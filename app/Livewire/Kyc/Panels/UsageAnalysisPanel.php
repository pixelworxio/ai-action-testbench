<?php

declare(strict_types=1);

namespace App\Livewire\Kyc\Panels;

use App\Models\Business;
use Illuminate\View\View;
use Livewire\Component;

/**
 * Livewire island component — renders the Usage Analysis panel.
 *
 * @see DueDiligencePanel for the island pattern explanation.
 */
final class UsageAnalysisPanel extends Component
{
    public Business $business;

    public function render(): View
    {
        return view('livewire.kyc.panels.usage-analysis-panel');
    }
}
