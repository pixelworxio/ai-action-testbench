<div class="max-w-4xl mx-auto px-4 py-8">

    {{-- Back link --}}
    <div class="mb-6">
        <flux:button href="{{ route('subscriptions.index') }}" variant="ghost" size="sm" icon="arrow-left">
            All Subscriptions
        </flux:button>
    </div>

    {{-- Header --}}
    <div class="flex flex-wrap items-start justify-between gap-4 mb-8">
        <div class="flex items-center gap-4">
            <flux:avatar
                name="{{ $subscription->company_name }}"
                color="auto"
                color:seed="{{ $subscription->id }}"
                size="lg"
                circle
            />
            <div>
                <flux:heading size="xl">{{ $subscription->company_name }}</flux:heading>
                <div class="flex items-center gap-2 mt-1.5">
                    <flux:badge
                        color="{{ match($subscription->plan) { 'starter' => 'sky', 'growth' => 'violet', 'enterprise' => 'amber', default => 'zinc' } }}"
                        rounded
                    >
                        {{ ucfirst($subscription->plan) }}
                    </flux:badge>
                    <flux:text class="text-zinc-500 font-medium">${{ number_format($subscription->mrr, 2) }}/mo</flux:text>
                    <flux:separator vertical class="h-4" />
                    <flux:text class="text-zinc-400 text-sm">{{ $subscription->seats }} {{ Str::plural('seat', $subscription->seats) }}</flux:text>
                </div>
            </div>
        </div>

        {{-- Analyze / Re-analyze button --}}
        <div>
            @if (! $subscription->ai_risk_assessment)
                <flux:button
                    wire:click="analyzeRisk"
                    wire:loading.attr="disabled"
                    wire:target="analyzeRisk"
                    variant="primary"
                    icon="sparkles"
                >
                    <span wire:loading.remove wire:target="analyzeRisk">Analyze Churn Risk</span>
                    <span wire:loading wire:target="analyzeRisk">Analyzing…</span>
                </flux:button>
            @else
                <flux:button
                    wire:click="analyzeRisk"
                    wire:loading.attr="disabled"
                    wire:target="analyzeRisk"
                    variant="ghost"
                    size="sm"
                    icon="arrow-path"
                >
                    <span wire:loading.remove wire:target="analyzeRisk">Re-analyze</span>
                    <span wire:loading wire:target="analyzeRisk">Analyzing…</span>
                </flux:button>
            @endif
        </div>
    </div>

    {{-- Account health signals --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-8">
        {{-- Days since last login --}}
        <div class="bg-white dark:bg-zinc-900 rounded-xl border {{ $subscription->days_since_last_login > 30 ? 'border-red-200 dark:border-red-900' : 'border-zinc-200 dark:border-zinc-700' }} p-4">
            <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-2">Days Since Login</flux:text>
            <p class="text-3xl font-bold tabular-nums {{ $subscription->days_since_last_login > 30 ? 'text-red-600 dark:text-red-400' : 'text-zinc-900 dark:text-white' }}">
                {{ $subscription->days_since_last_login }}
            </p>
            @if ($subscription->days_since_last_login > 30)
                <flux:text class="text-xs text-red-500 mt-1">⚠ Inactive</flux:text>
            @else
                <flux:text class="text-xs text-green-600 dark:text-green-400 mt-1">Active</flux:text>
            @endif
        </div>

        {{-- Open support tickets --}}
        <div class="bg-white dark:bg-zinc-900 rounded-xl border {{ $subscription->open_support_tickets > 0 ? 'border-red-200 dark:border-red-900' : 'border-zinc-200 dark:border-zinc-700' }} p-4">
            <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-2">Open Tickets</flux:text>
            <p class="text-3xl font-bold tabular-nums {{ $subscription->open_support_tickets > 0 ? 'text-red-600 dark:text-red-400' : 'text-zinc-900 dark:text-white' }}">
                {{ $subscription->open_support_tickets }}
            </p>
            @if ($subscription->open_support_tickets > 0)
                <flux:text class="text-xs text-red-500 mt-1">Needs attention</flux:text>
            @else
                <flux:text class="text-xs text-green-600 dark:text-green-400 mt-1">All clear</flux:text>
            @endif
        </div>

        {{-- Overdue invoice --}}
        <div class="bg-white dark:bg-zinc-900 rounded-xl border {{ $subscription->has_overdue_invoice ? 'border-red-200 dark:border-red-900' : 'border-zinc-200 dark:border-zinc-700' }} p-4">
            <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-2">Invoice Status</flux:text>
            <div class="mt-1">
                @if ($subscription->has_overdue_invoice)
                    <flux:badge variant="solid" color="red" rounded>Overdue</flux:badge>
                    <flux:text class="text-xs text-red-500 mt-2">Payment required</flux:text>
                @else
                    <flux:badge variant="solid" color="green" rounded>Paid</flux:badge>
                    <flux:text class="text-xs text-green-600 dark:text-green-400 mt-2">Up to date</flux:text>
                @endif
            </div>
        </div>

        {{-- Months subscribed --}}
        <div class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 p-4">
            <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-2">Tenure</flux:text>
            <p class="text-3xl font-bold text-zinc-900 dark:text-white tabular-nums">{{ $subscription->months_subscribed }}</p>
            <flux:text class="text-xs text-zinc-400 mt-1">{{ Str::plural('month', $subscription->months_subscribed) }}</flux:text>
        </div>
    </div>

    {{-- Error alert --}}
    @if ($error)
        <flux:callout variant="danger" icon="exclamation-triangle" class="mb-6">
            {{ $error }}
        </flux:callout>
    @endif

    {{-- Loading skeleton while analyzing --}}
    <div wire:loading wire:target="analyzeRisk" class="mb-6">
        <div class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 p-6">
            <div class="animate-pulse space-y-4">
                <div class="h-4 bg-zinc-200 dark:bg-zinc-700 rounded w-1/3"></div>
                <div class="h-3 bg-zinc-100 dark:bg-zinc-800 rounded-full w-full"></div>
                <div class="h-3 bg-zinc-100 dark:bg-zinc-800 rounded w-2/3"></div>
                <div class="h-3 bg-zinc-100 dark:bg-zinc-800 rounded w-3/4"></div>
                <div class="h-3 bg-zinc-100 dark:bg-zinc-800 rounded w-1/2"></div>
            </div>
        </div>
    </div>

    {{-- Assessment result --}}
    @if ($subscription->ai_risk_assessment)
        @php
            $assessment = $subscription->ai_risk_assessment;
            $riskLevel  = $assessment['risk_level'];
            $riskScore  = $assessment['risk_score'];
            $riskColor  = match($riskLevel) {
                'low'      => 'green',
                'medium'   => 'yellow',
                'high'     => 'orange',
                'critical' => 'red',
                default    => 'zinc',
            };
            $barColor   = match($riskLevel) {
                'low'      => 'bg-green-500',
                'medium'   => 'bg-yellow-400',
                'high'     => 'bg-orange-500',
                'critical' => 'bg-red-600',
                default    => 'bg-zinc-400',
            };
            $scoreColor = match($riskLevel) {
                'low'      => 'text-green-600 dark:text-green-400',
                'medium'   => 'text-yellow-600 dark:text-yellow-400',
                'high'     => 'text-orange-600 dark:text-orange-400',
                'critical' => 'text-red-600 dark:text-red-400',
                default    => 'text-zinc-500',
            };
        @endphp

        <div
            wire:loading.remove wire:target="analyzeRisk"
            x-data
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 overflow-hidden"
        >
            {{-- Assessment header --}}
            <div class="flex items-center justify-between px-6 py-4 border-b border-zinc-100 dark:border-zinc-800">
                <flux:heading size="lg">Churn Risk Assessment</flux:heading>
                <flux:badge variant="solid" color="{{ $riskColor }}" size="lg" rounded>
                    {{ ucfirst($riskLevel) }} Risk
                </flux:badge>
            </div>

            <div class="p-6 space-y-6">

                {{-- Score + bar --}}
                <div>
                    <div class="flex items-end justify-between mb-2">
                        <flux:text class="text-sm font-semibold text-zinc-500 uppercase tracking-widest">Risk Score</flux:text>
                        <span class="text-4xl font-black tabular-nums {{ $scoreColor }}">{{ $riskScore }}<span class="text-lg font-normal text-zinc-400">/100</span></span>
                    </div>
                    <div class="w-full bg-zinc-100 dark:bg-zinc-800 rounded-full h-2.5">
                        <div class="h-2.5 rounded-full transition-all {{ $barColor }}" style="width: {{ $riskScore }}%"></div>
                    </div>
                </div>

                <flux:separator />

                {{-- Two-column grid for action + rationale --}}
                <div class="grid sm:grid-cols-2 gap-6">
                    <div>
                        <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-2">Recommended Action</flux:text>
                        <p class="text-sm font-semibold text-zinc-900 dark:text-white capitalize">
                            {{ str_replace('_', ' ', $assessment['recommended_action']) }}
                        </p>
                    </div>

                    <div>
                        <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-2">Rationale</flux:text>
                        <p class="text-sm text-zinc-700 dark:text-zinc-300 leading-relaxed">
                            {{ $assessment['rationale'] }}
                        </p>
                    </div>
                </div>

                <flux:separator />

                {{-- Churn signals --}}
                <div>
                    <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-3">Top Churn Signals</flux:text>
                    <ul class="space-y-2">
                        @foreach ($assessment['top_churn_signals'] as $signal)
                            <li class="flex items-start gap-2 text-sm text-zinc-700 dark:text-zinc-300">
                                <flux:icon.exclamation-circle class="size-4 shrink-0 mt-0.5 {{ $scoreColor }}" />
                                {{ $signal }}
                            </li>
                        @endforeach
                    </ul>
                </div>

            </div>
        </div>
    @elseif (! $analyzing)
        {{-- Empty state --}}
        <div class="bg-white dark:bg-zinc-900 rounded-xl border border-dashed border-zinc-300 dark:border-zinc-700 p-12 text-center">
            <flux:icon.sparkles class="size-10 mx-auto text-zinc-300 dark:text-zinc-600 mb-4" />
            <flux:heading size="lg" class="mb-1">No risk assessment yet</flux:heading>
            <flux:text class="text-zinc-500 mb-6">Run an AI analysis to understand this account's churn risk.</flux:text>
            <flux:button
                wire:click="analyzeRisk"
                wire:loading.attr="disabled"
                wire:target="analyzeRisk"
                variant="primary"
                icon="sparkles"
            >
                Analyze Churn Risk
            </flux:button>
        </div>
    @endif

</div>
