<?php

declare(strict_types=1);

namespace App\Livewire\Kyc\Panels;

use App\Models\Business;
use Illuminate\View\View;
use Livewire\Component;

/**
 * Livewire island component — renders the Due Diligence panel.
 *
 * Wrapped in @island() in the parent view so it re-renders independently
 * via Reverb without triggering a full-page update. Each panel receives
 * the Business model and reads the relevant ai_* JSON column directly.
 */
final class DueDiligencePanel extends Component
{
    public Business $business;

    public function render(): View
    {
        return view('livewire.kyc.panels.due-diligence-panel');
    }
}
