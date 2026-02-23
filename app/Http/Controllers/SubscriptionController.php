<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Subscription;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function index(): View
    {
        $subscriptions = Subscription::query()
            ->orderBy('company_name')
            ->get();

        return view('subscriptions.index', compact('subscriptions'));
    }
}
