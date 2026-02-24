<div>
    @if ($business->ai_usage_analysis)
        @php
            $ua = $business->ai_usage_analysis;
            $trend = $ua['transaction_volume_trend'] ?? 'stable';
            $trendColor = match($trend) {
                'growing'  => 'green',
                'stable'   => 'sky',
                'declining' => 'red',
                default    => 'zinc',
            };
            $trendIcon = match($trend) {
                'growing'  => 'arrow-trending-up',
                'stable'   => 'minus',
                'declining' => 'arrow-trending-down',
                default    => 'minus',
            };
            $pc = $ua['period_comparison'] ?? [];
            $changePct = $pc['change_pct'] ?? 0;
        @endphp

        <div x-data="{ expanded: false }" class="divide-y divide-zinc-100 dark:divide-zinc-800">

            <button
                type="button"
                @click="expanded = !expanded"
                class="w-full flex items-center justify-between px-6 py-4 hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors"
            >
                <div class="flex items-center gap-3">
                    <flux:icon.{{ $trendIcon }} class="size-5 {{ $trend === 'growing' ? 'text-green-500' : ($trend === 'declining' ? 'text-red-500' : 'text-sky-500') }}" />
                    <flux:badge variant="solid" color="{{ $trendColor }}" size="sm" rounded>
                        {{ ucfirst($trend) }}
                    </flux:badge>
                    <flux:text class="text-sm text-zinc-500">
                        LTV ${{ number_format($ua['lifetime_value'] ?? 0, 0) }}
                    </flux:text>
                    @if ($business->ai_usage_analyzed_at)
                        <flux:text class="text-xs text-zinc-400">
                            Analyzed {{ $business->ai_usage_analyzed_at->diffForHumans() }}
                        </flux:text>
                    @endif
                </div>
                <flux:icon.chevron-down class="size-4 text-zinc-400 transition-transform" x-bind:class="expanded && 'rotate-180'" />
            </button>

            <div x-show="expanded" x-collapse class="p-6 space-y-6">

                {{-- Key metrics --}}
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="bg-zinc-50 dark:bg-zinc-800/50 rounded-lg p-3">
                        <flux:text class="text-xs text-zinc-400 mb-1">Active Users</flux:text>
                        <p class="text-2xl font-bold text-zinc-900 dark:text-white tabular-nums">{{ $ua['active_users'] ?? '—' }}</p>
                    </div>
                    <div class="bg-zinc-50 dark:bg-zinc-800/50 rounded-lg p-3">
                        <flux:text class="text-xs text-zinc-400 mb-1">Lifetime Value</flux:text>
                        <p class="text-2xl font-bold text-zinc-900 dark:text-white tabular-nums">${{ number_format($ua['lifetime_value'] ?? 0, 0) }}</p>
                    </div>
                    <div class="bg-zinc-50 dark:bg-zinc-800/50 rounded-lg p-3">
                        <flux:text class="text-xs text-zinc-400 mb-1">MoM Change</flux:text>
                        <p class="text-2xl font-bold tabular-nums {{ $changePct >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                            {{ $changePct >= 0 ? '+' : '' }}{{ number_format($changePct, 1) }}%
                        </p>
                    </div>
                    <div class="bg-zinc-50 dark:bg-zinc-800/50 rounded-lg p-3">
                        <flux:text class="text-xs text-zinc-400 mb-1">Volume Trend</flux:text>
                        <div class="flex items-center gap-1.5 mt-1">
                            <flux:icon.{{ $trendIcon }} class="size-5 {{ $trend === 'growing' ? 'text-green-500' : ($trend === 'declining' ? 'text-red-500' : 'text-sky-500') }}" />
                            <span class="text-sm font-semibold text-zinc-900 dark:text-white capitalize">{{ $trend }}</span>
                        </div>
                    </div>
                </div>

                {{-- Engagement summary --}}
                <div>
                    <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-2">Engagement Summary</flux:text>
                    <p class="text-sm text-zinc-700 dark:text-zinc-300 leading-relaxed">{{ $ua['engagement_summary'] }}</p>
                </div>

                {{-- Period comparison bar chart --}}
                @if (!empty($pc['current']) && !empty($pc['previous']))
                    @php
                        $chartCurrent = (float) $pc['current'];
                        $chartPrevious = (float) $pc['previous'];
                        $chartMax = max($chartCurrent, $chartPrevious, 1);
                        $currentPct = round(($chartCurrent / $chartMax) * 100);
                        $previousPct = round(($chartPrevious / $chartMax) * 100);
                        $barColor = $changePct >= 0 ? 'bg-green-500' : 'bg-red-500';
                    @endphp
                    <div>
                        <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-3">Period Comparison</flux:text>
                        <div class="space-y-2.5">
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <span class="text-xs text-zinc-500">This period</span>
                                    <span class="text-xs font-semibold text-zinc-900 dark:text-white tabular-nums">${{ number_format($chartCurrent, 0) }}</span>
                                </div>
                                <div class="h-3 bg-zinc-100 dark:bg-zinc-700 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full {{ $barColor }}" style="width: {{ $currentPct }}%"></div>
                                </div>
                            </div>
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <span class="text-xs text-zinc-500">Previous period</span>
                                    <span class="text-xs font-semibold text-zinc-900 dark:text-white tabular-nums">${{ number_format($chartPrevious, 0) }}</span>
                                </div>
                                <div class="h-3 bg-zinc-100 dark:bg-zinc-700 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full bg-zinc-400 dark:bg-zinc-500" style="width: {{ $previousPct }}%"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                <flux:separator />

                <div class="grid sm:grid-cols-2 gap-6">

                    @if (!empty($ua['growth_signals']))
                        <div>
                            <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-2">Growth Signals</flux:text>
                            <ul class="space-y-1.5">
                                @foreach ($ua['growth_signals'] as $signal)
                                    <li class="flex items-start gap-2 text-sm text-green-700 dark:text-green-400">
                                        <flux:icon.arrow-trending-up class="size-4 shrink-0 mt-0.5" />
                                        {{ $signal }}
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if (!empty($ua['churn_risk_indicators']))
                        <div>
                            <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-2">Churn Risk</flux:text>
                            <ul class="space-y-1.5">
                                @foreach ($ua['churn_risk_indicators'] as $indicator)
                                    <li class="flex items-start gap-2 text-sm text-red-700 dark:text-red-400">
                                        <flux:icon.exclamation-circle class="size-4 shrink-0 mt-0.5" />
                                        {{ $indicator }}
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if (!empty($ua['upsell_opportunities']))
                        <div>
                            <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-2">Upsell Opportunities</flux:text>
                            <ul class="space-y-1.5">
                                @foreach ($ua['upsell_opportunities'] as $opp)
                                    <li class="flex items-start gap-2 text-sm text-indigo-700 dark:text-indigo-400">
                                        <flux:icon.sparkles class="size-4 shrink-0 mt-0.5" />
                                        {{ $opp }}
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if (!empty($ua['underutilized_features']))
                        <div>
                            <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-2">Underutilised Features</flux:text>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($ua['underutilized_features'] as $feature)
                                    <flux:badge color="zinc" size="sm" rounded>{{ str_replace('_', ' ', $feature) }}</flux:badge>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                @if (!empty($ua['training_opportunities']))
                    <div>
                        <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-2">Training Opportunities</flux:text>
                        <ul class="space-y-1.5">
                            @foreach ($ua['training_opportunities'] as $opp)
                                <li class="flex items-start gap-2 text-sm text-zinc-600 dark:text-zinc-400">
                                    <flux:icon.academic-cap class="size-4 shrink-0 mt-0.5 text-zinc-400" />
                                    {{ $opp }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (!empty($ua['summary_memo']))
                    <flux:separator />
                    <div>
                        <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-2">Account Manager Summary</flux:text>
                        <p class="text-sm text-zinc-700 dark:text-zinc-300 leading-relaxed italic">{{ $ua['summary_memo'] }}</p>
                    </div>
                @endif

            </div>
        </div>

    @else
        <div wire:loading.remove wire:target="runUsageAnalysis" class="px-6 py-10 text-center">
            <flux:icon.chart-bar class="size-10 mx-auto text-zinc-300 dark:text-zinc-600 mb-3" />
            <flux:heading size="lg" class="mb-1">No Usage Analysis Yet</flux:heading>
            <flux:text class="text-zinc-500">Click "Analyze Usage" above to generate an account health and engagement report.</flux:text>
        </div>
    @endif
</div>
