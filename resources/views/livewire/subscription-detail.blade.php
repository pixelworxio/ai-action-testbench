<x-layouts::app>
    <div class="max-w-4xl mx-auto px-4 py-8">
        {{-- Back link --}}
        <a href="{{ route('subscriptions.index') }}" class="text-sm text-gray-500 hover:text-gray-700 mb-6 inline-block">
            &larr; All Subscriptions
        </a>

        {{-- Header --}}
        <div class="flex flex-wrap items-start justify-between gap-4 mb-8">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">{{ $subscription->company_name }}</h1>
                <div class="flex items-center gap-3 mt-2">
                    <span @class([
                        'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                        'bg-blue-100 text-blue-800' => $subscription->plan === 'starter',
                        'bg-purple-100 text-purple-800' => $subscription->plan === 'growth',
                        'bg-amber-100 text-amber-800' => $subscription->plan === 'enterprise',
                    ])>
                        {{ ucfirst($subscription->plan) }}
                    </span>
                    <span class="text-gray-600 font-medium">${{ number_format($subscription->mrr, 2) }} / mo</span>
                    <span class="text-gray-400 text-sm">{{ $subscription->seats }} seats</span>
                </div>
            </div>
        </div>

        {{-- Account signals grid --}}
        <div class="grid grid-cols-2 gap-4 mb-8">
            <div class="bg-white rounded-lg border border-gray-200 p-4">
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Days Since Last Login</p>
                <p @class([
                    'text-2xl font-bold',
                    'text-red-600' => $subscription->days_since_last_login > 30,
                    'text-gray-900' => $subscription->days_since_last_login <= 30,
                ])>
                    {{ $subscription->days_since_last_login }}
                </p>
            </div>

            <div class="bg-white rounded-lg border border-gray-200 p-4">
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Open Support Tickets</p>
                <p @class([
                    'text-2xl font-bold',
                    'text-red-600' => $subscription->open_support_tickets > 0,
                    'text-gray-900' => $subscription->open_support_tickets === 0,
                ])>
                    {{ $subscription->open_support_tickets }}
                </p>
            </div>

            <div class="bg-white rounded-lg border border-gray-200 p-4">
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Overdue Invoice</p>
                @if ($subscription->has_overdue_invoice)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                        Overdue
                    </span>
                @else
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                        No overdue invoice
                    </span>
                @endif
            </div>

            <div class="bg-white rounded-lg border border-gray-200 p-4">
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Months Subscribed</p>
                <p class="text-2xl font-bold text-gray-900">{{ $subscription->months_subscribed }}</p>
            </div>
        </div>

        {{-- Error alert --}}
        @if ($error)
            <div class="mb-6 rounded-lg bg-red-50 border border-red-200 p-4">
                <p class="text-sm text-red-700">{{ $error }}</p>
            </div>
        @endif

        {{-- Analyze button (shown when no assessment) --}}
        @if (! $subscription->ai_risk_assessment)
            <div class="mb-6">
                <button
                    wire:click="analyzeRisk"
                    x-bind:disabled="$wire.analyzing"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-sm font-medium rounded-lg transition-colors"
                >
                    <span wire:loading wire:target="analyzeRisk" class="inline-block h-4 w-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                    <span wire:loading.remove wire:target="analyzeRisk">Analyze Churn Risk</span>
                    <span wire:loading wire:target="analyzeRisk">Analyzing…</span>
                </button>
            </div>
        @endif

        {{-- Assessment result --}}
        @if ($subscription->ai_risk_assessment)
            <div x-data x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-semibold text-gray-900">Churn Risk Assessment</h2>
                    <button
                        wire:click="analyzeRisk"
                        x-bind:disabled="$wire.analyzing"
                        class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium text-gray-600 bg-gray-100 hover:bg-gray-200 disabled:opacity-50 disabled:cursor-not-allowed rounded-md transition-colors"
                    >
                        <span wire:loading wire:target="analyzeRisk" class="inline-block h-3 w-3 border-2 border-gray-500 border-t-transparent rounded-full animate-spin"></span>
                        <span wire:loading.remove wire:target="analyzeRisk">Re-analyze</span>
                        <span wire:loading wire:target="analyzeRisk">Analyzing…</span>
                    </button>
                </div>

                {{-- Risk score --}}
                <div class="mb-4">
                    <div class="flex items-center justify-between mb-1">
                        <span class="text-sm font-medium text-gray-700">Risk Score</span>
                        <span class="text-sm font-bold text-gray-900">{{ $subscription->ai_risk_assessment['risk_score'] }} / 100</span>
                    </div>
                    <div class="w-full bg-gray-100 rounded-full h-2">
                        <div
                            class="h-2 rounded-full transition-all"
                            style="width: {{ $subscription->ai_risk_assessment['risk_score'] }}%"
                            @class([
                                'bg-green-500' => $subscription->ai_risk_assessment['risk_level'] === 'low',
                                'bg-yellow-400' => $subscription->ai_risk_assessment['risk_level'] === 'medium',
                                'bg-orange-500' => $subscription->ai_risk_assessment['risk_level'] === 'high',
                                'bg-red-600' => $subscription->ai_risk_assessment['risk_level'] === 'critical',
                            ])
                        ></div>
                    </div>
                </div>

                {{-- Risk level badge --}}
                <div class="mb-4">
                    <span @class([
                        'inline-flex items-center px-3 py-1 rounded-full text-sm font-medium',
                        'bg-green-100 text-green-800' => $subscription->ai_risk_assessment['risk_level'] === 'low',
                        'bg-yellow-100 text-yellow-800' => $subscription->ai_risk_assessment['risk_level'] === 'medium',
                        'bg-orange-100 text-orange-800' => $subscription->ai_risk_assessment['risk_level'] === 'high',
                        'bg-red-100 text-red-800' => $subscription->ai_risk_assessment['risk_level'] === 'critical',
                    ])>
                        {{ ucfirst($subscription->ai_risk_assessment['risk_level']) }} Risk
                    </span>
                </div>

                {{-- Recommended action --}}
                <div class="mb-4">
                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Recommended Action</p>
                    <p class="text-sm font-medium text-gray-900 capitalize">{{ str_replace('_', ' ', $subscription->ai_risk_assessment['recommended_action']) }}</p>
                </div>

                {{-- Rationale --}}
                <div class="mb-4">
                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Rationale</p>
                    <p class="text-sm text-gray-700">{{ $subscription->ai_risk_assessment['rationale'] }}</p>
                </div>

                {{-- Churn signals --}}
                <div>
                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-2">Top Churn Signals</p>
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($subscription->ai_risk_assessment['top_churn_signals'] as $signal)
                            <li class="text-sm text-gray-700">{{ $signal }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif
    </div>
</x-layouts::app>
