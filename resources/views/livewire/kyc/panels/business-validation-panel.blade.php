<div>
    @if ($business->ai_business_validation)
        @php
            $bv = $business->ai_business_validation;
            $findings = $bv['findings'] ?? [];
            $passCnt = collect($findings)->where('status', 'pass')->count();
            $warnCnt = collect($findings)->where('status', 'warn')->count();
            $failCnt = collect($findings)->where('status', 'fail')->count();
            $overallColor = $failCnt > 0 ? 'red' : ($warnCnt > 0 ? 'yellow' : 'green');
        @endphp

        <div x-data="{ expanded: false }" class="divide-y divide-zinc-100 dark:divide-zinc-800">

            <button
                type="button"
                @click="expanded = !expanded"
                class="w-full flex items-center justify-between px-6 py-4 hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors"
            >
                <div class="flex items-center gap-3">
                    <flux:icon.building-office class="size-5 text-zinc-400" />
                    <flux:heading size="lg">Business Validation</flux:heading>
                    <div class="flex items-center gap-1.5">
                        @if ($passCnt > 0) <span class="text-xs font-semibold text-green-600 dark:text-green-400">{{ $passCnt }} pass</span> @endif
                        @if ($warnCnt > 0) <span class="text-xs font-semibold text-yellow-600 dark:text-yellow-400">{{ $warnCnt }} warn</span> @endif
                        @if ($failCnt > 0) <span class="text-xs font-semibold text-red-600 dark:text-red-400">{{ $failCnt }} fail</span> @endif
                    </div>
                </div>
                <flux:icon.chevron-down class="size-4 text-zinc-400 transition-transform" x-bind:class="expanded && 'rotate-180'" />
            </button>

            <div x-show="expanded" x-collapse class="p-6 space-y-6">

                {{-- Findings grid --}}
                @if (!empty($findings))
                    <div>
                        <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-3">Findings</flux:text>
                        <div class="space-y-2">
                            @foreach ($findings as $finding)
                                @php
                                    $fColor = match($finding['status']) {
                                        'pass' => 'text-green-600 dark:text-green-400',
                                        'warn' => 'text-yellow-600 dark:text-yellow-400',
                                        'fail' => 'text-red-600 dark:text-red-400',
                                        default => 'text-zinc-500',
                                    };
                                    $fIcon = match($finding['status']) {
                                        'pass' => 'check-circle',
                                        'warn' => 'exclamation-circle',
                                        'fail' => 'x-circle',
                                        default => 'minus-circle',
                                    };
                                    $confidence = round(($finding['confidence'] ?? 0) * 100);
                                @endphp
                                <div class="flex items-center justify-between py-2 border-b border-zinc-100 dark:border-zinc-800 last:border-0">
                                    <div class="flex items-center gap-2">
                                        <flux:icon.{{ $fIcon }} class="size-4 {{ $fColor }}" />
                                        <span class="text-sm font-medium text-zinc-800 dark:text-zinc-200">{{ $finding['label'] }}</span>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <div class="w-16 bg-zinc-100 dark:bg-zinc-700 rounded-full h-1.5">
                                            <div class="h-1.5 rounded-full {{ $finding['status'] === 'pass' ? 'bg-green-500' : ($finding['status'] === 'warn' ? 'bg-yellow-400' : 'bg-red-500') }}" style="width: {{ $confidence }}%"></div>
                                        </div>
                                        <span class="text-xs text-zinc-400 tabular-nums w-8 text-right">{{ $confidence }}%</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <flux:separator />

                <div class="grid sm:grid-cols-2 gap-6">

                    <div class="space-y-4">
                        <div>
                            <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-1">Years in Operation</flux:text>
                            <p class="text-sm font-semibold text-zinc-900 dark:text-white">{{ $bv['years_in_operation_estimate'] ?? '—' }}</p>
                        </div>
                        <div>
                            <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-1">DBA Consistency</flux:text>
                            @php $dba = $bv['dba_consistency'] ?? []; @endphp
                            <div class="flex items-center gap-2">
                                @if ($dba['consistent'] ?? false)
                                    <flux:badge color="green" size="sm" rounded>Consistent</flux:badge>
                                @else
                                    <flux:badge color="yellow" size="sm" rounded>Inconsistent</flux:badge>
                                @endif
                            </div>
                            @if (!empty($dba['notes']))
                                <p class="text-xs text-zinc-400 mt-1">{{ $dba['notes'] }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="space-y-4">
                        @if (!empty($bv['negative_public_signals']))
                            <div>
                                <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-2">Negative Signals</flux:text>
                                <ul class="space-y-1.5">
                                    @foreach ($bv['negative_public_signals'] as $signal)
                                        <li class="flex items-start gap-2 text-sm text-red-700 dark:text-red-400">
                                            <flux:icon.exclamation-triangle class="size-4 shrink-0 mt-0.5" />
                                            {{ $signal }}
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if (!empty($bv['customer_sentiment_indicators']))
                            <div>
                                <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-2">Customer Sentiment</flux:text>
                                <ul class="space-y-1.5">
                                    @foreach ($bv['customer_sentiment_indicators'] as $indicator)
                                        <li class="flex items-start gap-2 text-sm text-zinc-600 dark:text-zinc-400">
                                            <flux:icon.chat-bubble-left-right class="size-4 shrink-0 mt-0.5 text-zinc-400" />
                                            {{ $indicator }}
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

    @else
        <div class="px-6 py-10 text-center">
            <flux:icon.building-office class="size-10 mx-auto text-zinc-300 dark:text-zinc-600 mb-3" />
            <flux:heading size="lg" class="mb-1">Business Validation Pending</flux:heading>
            <flux:text class="text-zinc-500">Complete the initial due diligence step first, then run business validation.</flux:text>
        </div>
    @endif
</div>
