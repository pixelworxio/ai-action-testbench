<div>
    @if ($business->ai_business_validation)
        @php
            $bv = $business->ai_business_validation;
            $findings = $bv['findings'] ?? [];
            $passCnt = collect($findings)->where('status', 'pass')->count();
            $warnCnt = collect($findings)->where('status', 'warn')->count();
            $failCnt = collect($findings)->where('status', 'fail')->count();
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
                    <div class="flex items-center gap-2">
                        @if ($passCnt > 0) <flux:badge color="green" size="sm" rounded>{{ $passCnt }} pass</flux:badge> @endif
                        @if ($warnCnt > 0) <flux:badge color="yellow" size="sm" rounded>{{ $warnCnt }} warn</flux:badge> @endif
                        @if ($failCnt > 0) <flux:badge color="red" size="sm" rounded>{{ $failCnt }} fail</flux:badge> @endif
                    </div>
                </div>
                <flux:icon.chevron-down class="size-4 text-zinc-400 transition-transform" x-bind:class="expanded && 'rotate-180'" />
            </button>

            <div x-show="expanded" x-collapse class="p-6 space-y-6">

                {{--
                    Findings — what this section means:
                    Each row represents one verification check the AI performed against the
                    application data (license, insurance, website, etc.). Status indicates
                    whether the check passed, needs attention (warn), or failed. Confidence
                    reflects how certain the AI was in that finding, not the applicant's score.
                --}}
                @if (!empty($findings))
                    <div>
                        <div class="flex items-start justify-between gap-4 mb-3">
                            <div>
                                <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest">Verification Findings</flux:text>
                                <flux:text class="text-xs text-zinc-400 mt-0.5">AI-assessed checks across key application fields. Confidence reflects certainty in each finding.</flux:text>
                            </div>
                        </div>
                        <div class="space-y-1">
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
                                    $confColor = match(true) {
                                        $confidence >= 75 => 'bg-green-500',
                                        $confidence >= 50 => 'bg-yellow-400',
                                        default => 'bg-red-500',
                                    };
                                @endphp
                                <div class="flex items-center gap-3 py-2 border-b border-zinc-100 dark:border-zinc-800 last:border-0">
                                    <flux:icon.{{ $fIcon }} class="size-4 shrink-0 {{ $fColor }}" />
                                    <span class="text-sm font-medium text-zinc-800 dark:text-zinc-200 flex-1">{{ $finding['label'] }}</span>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <div class="w-20 bg-zinc-100 dark:bg-zinc-700 rounded-full h-1.5">
                                            <div class="h-1.5 rounded-full {{ $confColor }}" style="width: {{ $confidence }}%"></div>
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
                            <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-1">Est. Years in Operation</flux:text>
                            <p class="text-sm font-semibold text-zinc-900 dark:text-white">{{ $bv['years_in_operation_estimate'] ?? '—' }}</p>
                        </div>
                        <div>
                            <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-1">DBA Consistency</flux:text>
                            @php $dba = $bv['dba_consistency'] ?? []; @endphp
                            <div class="flex items-center gap-2">
                                @if ($dba['consistent'] ?? false)
                                    <flux:badge color="green" size="sm" rounded>Consistent</flux:badge>
                                @else
                                    <flux:badge color="yellow" size="sm" rounded>Review needed</flux:badge>
                                @endif
                            </div>
                            @if (!empty($dba['notes']))
                                <p class="text-xs text-zinc-400 mt-1 leading-snug">{{ $dba['notes'] }}</p>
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
