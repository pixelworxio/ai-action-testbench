<div class="max-w-6xl mx-auto px-4 py-8">

    {{-- Page header --}}
    <div class="flex items-center justify-between mb-8">
        <div>
            <flux:heading size="xl">Subscriptions</flux:heading>
            <flux:text class="mt-1 text-zinc-500">Monitor churn risk and account health across your customer base.</flux:text>
        </div>
        <flux:badge color="zinc" class="tabular-nums">
            {{ $subscriptions->count() }} accounts
        </flux:badge>
    </div>

    {{-- Summary stats --}}
    @php
        $assessed  = $subscriptions->filter(fn ($s) => $s->ai_risk_assessment)->count();
        $critical  = $subscriptions->filter(fn ($s) => ($s->ai_risk_assessment['risk_level'] ?? null) === 'critical')->count();
        $high      = $subscriptions->filter(fn ($s) => ($s->ai_risk_assessment['risk_level'] ?? null) === 'high')->count();
        $totalMrr  = $subscriptions->sum('mrr');
    @endphp

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-8">
        <div class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 p-4">
            <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-1">Total MRR</flux:text>
            <p class="text-2xl font-bold text-zinc-900 dark:text-white tabular-nums">${{ number_format($totalMrr, 0) }}</p>
        </div>
        <div class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 p-4">
            <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-1">Assessed</flux:text>
            <p class="text-2xl font-bold text-zinc-900 dark:text-white tabular-nums">{{ $assessed }}<span class="text-sm font-normal text-zinc-400"> / {{ $subscriptions->count() }}</span></p>
        </div>
        <div class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 p-4">
            <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-1">Critical Risk</flux:text>
            <p class="text-2xl font-bold {{ $critical > 0 ? 'text-red-600 dark:text-red-400' : 'text-zinc-900 dark:text-white' }} tabular-nums">{{ $critical }}</p>
        </div>
        <div class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 p-4">
            <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-1">High Risk</flux:text>
            <p class="text-2xl font-bold {{ $high > 0 ? 'text-orange-500 dark:text-orange-400' : 'text-zinc-900 dark:text-white' }} tabular-nums">{{ $high }}</p>
        </div>
    </div>

    {{-- Subscription table --}}
    <div class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 overflow-hidden">
        <table class="min-w-full">
            <thead>
                <tr class="border-b border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-800/50">
                    <th class="px-5 py-3 text-left text-xs font-semibold text-zinc-500 uppercase tracking-widest">Company</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-zinc-500 uppercase tracking-widest">Plan</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-zinc-500 uppercase tracking-widest">MRR</th>
                    <th class="px-5 py-3 text-center text-xs font-semibold text-zinc-500 uppercase tracking-widest">Risk</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-zinc-500 uppercase tracking-widest">Score</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-zinc-500 uppercase tracking-widest">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                @foreach ($subscriptions as $subscription)
                    @php
                        $risk      = $subscription->ai_risk_assessment;
                        $riskLevel = $risk['risk_level'] ?? null;
                        $riskScore = $risk['risk_score'] ?? null;
                        $isAnalyzing = $analyzingId === $subscription->id;

                        $rowHighlight = match($riskLevel) {
                            'critical' => 'bg-red-50/40 dark:bg-red-950/20',
                            'high'     => 'bg-orange-50/40 dark:bg-orange-950/20',
                            default    => '',
                        };
                    @endphp
                    <tr wire:key="row-{{ $subscription->id }}" class="group transition-colors hover:bg-zinc-50 dark:hover:bg-zinc-800/50 {{ $rowHighlight }}">

                        {{-- Company --}}
                        <td class="px-5 py-4 whitespace-nowrap">
                            <a href="{{ route('subscriptions.show', $subscription) }}" class="flex items-center gap-3 group/link">
                                <flux:avatar
                                    name="{{ $subscription->company_name }}"
                                    color="auto"
                                    color:seed="{{ $subscription->id }}"
                                    size="sm"
                                    circle
                                />
                                <div>
                                    <p class="text-sm font-semibold text-zinc-900 dark:text-white group-hover/link:text-indigo-600 dark:group-hover/link:text-indigo-400 transition-colors">
                                        {{ $subscription->company_name }}
                                    </p>
                                    <p class="text-xs text-zinc-400">{{ $subscription->seats }} {{ Str::plural('seat', $subscription->seats) }}</p>
                                </div>
                            </a>
                        </td>

                        {{-- Plan --}}
                        <td class="px-5 py-4 whitespace-nowrap">
                            <flux:badge
                                color="{{ match($subscription->plan) { 'starter' => 'sky', 'growth' => 'violet', 'enterprise' => 'amber', default => 'zinc' } }}"
                                size="sm"
                                rounded
                            >
                                {{ ucfirst($subscription->plan) }}
                            </flux:badge>
                        </td>

                        {{-- MRR --}}
                        <td class="px-5 py-4 whitespace-nowrap text-right">
                            <span class="text-sm font-semibold text-zinc-900 dark:text-white tabular-nums">${{ number_format($subscription->mrr, 0) }}</span>
                            <span class="text-xs text-zinc-400">/mo</span>
                        </td>

                        {{-- Risk level --}}
                        <td class="px-5 py-4 whitespace-nowrap text-center">
                            @if ($riskLevel)
                                <flux:badge
                                    variant="solid"
                                    color="{{ match($riskLevel) { 'low' => 'green', 'medium' => 'yellow', 'high' => 'orange', 'critical' => 'red', default => 'zinc' } }}"
                                    size="sm"
                                    rounded
                                >
                                    {{ ucfirst($riskLevel) }}
                                </flux:badge>
                            @else
                                <flux:badge color="zinc" size="sm" rounded>Not assessed</flux:badge>
                            @endif
                        </td>

                        {{-- Risk score bar --}}
                        <td class="px-5 py-4 whitespace-nowrap text-right">
                            @if ($riskScore !== null)
                                <div class="flex items-center justify-end gap-2">
                                    <div class="w-16 bg-zinc-100 dark:bg-zinc-700 rounded-full h-1.5">
                                        <div
                                            class="h-1.5 rounded-full {{ match($riskLevel) { 'low' => 'bg-green-500', 'medium' => 'bg-yellow-400', 'high' => 'bg-orange-500', 'critical' => 'bg-red-600', default => 'bg-zinc-400' } }}"
                                            style="width: {{ $riskScore }}%"
                                        ></div>
                                    </div>
                                    <span class="text-sm font-bold tabular-nums {{ match($riskLevel) { 'low' => 'text-green-600', 'medium' => 'text-yellow-600', 'high' => 'text-orange-600', 'critical' => 'text-red-600', default => 'text-zinc-500' } }}">
                                        {{ $riskScore }}
                                    </span>
                                </div>
                            @else
                                <span class="text-xs text-zinc-400">—</span>
                            @endif
                        </td>

                        {{-- Actions --}}
                        <td class="px-5 py-4 whitespace-nowrap text-right">
                            <div class="flex items-center justify-end gap-2">
                                <flux:button
                                    wire:click="analyzeRisk({{ $subscription->id }})"
                                    wire:loading.attr="disabled"
                                    wire:target="analyzeRisk({{ $subscription->id }})"
                                    size="xs"
                                    variant="ghost"
                                    icon="sparkles"
                                    class="opacity-0 group-hover:opacity-100 transition-opacity"
                                    tooltip="{{ $riskLevel ? 'Re-analyze' : 'Analyze risk' }}"
                                >
                                    <span wire:loading.remove wire:target="analyzeRisk({{ $subscription->id }})">
                                        {{ $riskLevel ? 'Re-analyze' : 'Analyze' }}
                                    </span>
                                    <span wire:loading wire:target="analyzeRisk({{ $subscription->id }})">
                                        Analyzing…
                                    </span>
                                </flux:button>

                                <flux:button
                                    href="{{ route('subscriptions.show', $subscription) }}"
                                    size="xs"
                                    variant="ghost"
                                    icon="arrow-right"
                                    tooltip="View details"
                                />
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
