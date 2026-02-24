<div>
    @if ($business->ai_kyc_assessment)
        @php
            $kyc = $business->ai_kyc_assessment;
            $riskLevel = $kyc['risk_level'] ?? 'medium';
            $riskScore = $kyc['risk_score'] ?? 0;
            $riskColor = match($riskLevel) {
                'low'      => 'green',
                'medium'   => 'yellow',
                'high'     => 'orange',
                'critical' => 'red',
                default    => 'zinc',
            };
            $barColor = match($riskLevel) {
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

        <div x-data="{ expanded: false }" class="divide-y divide-zinc-100 dark:divide-zinc-800">

            <button
                type="button"
                @click="expanded = !expanded"
                class="w-full flex items-center justify-between px-6 py-4 hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors"
            >
                <div class="flex items-center gap-3">
                    <flux:icon.scale class="size-5 text-zinc-400" />
                    <flux:heading size="lg">KYC Risk Assessment</flux:heading>
                    <flux:badge variant="solid" color="{{ $riskColor }}" size="sm" rounded>
                        {{ ucfirst($riskLevel) }} Risk
                    </flux:badge>
                </div>
                <div class="flex items-center gap-4">
                    <div class="flex items-end gap-1">
                        <span class="text-2xl font-black tabular-nums {{ $scoreColor }}">{{ $riskScore }}</span>
                        <span class="text-xs text-zinc-400 mb-0.5">/100</span>
                    </div>
                    <div class="w-20 bg-zinc-100 dark:bg-zinc-700 rounded-full h-1.5">
                        <div class="h-1.5 rounded-full {{ $barColor }}" style="width: {{ $riskScore }}%"></div>
                    </div>
                    <flux:icon.chevron-down class="size-4 text-zinc-400 transition-transform" x-bind:class="expanded && 'rotate-180'" />
                </div>
            </button>

            <div x-show="expanded" x-collapse class="p-6 space-y-6">

                <div class="grid sm:grid-cols-2 gap-6">
                    <div>
                        <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-2">Recommended Action</flux:text>
                        <p class="text-sm font-bold text-zinc-900 dark:text-white capitalize">
                            {{ str_replace('_', ' ', $kyc['recommended_action'] ?? '—') }}
                        </p>
                        <div class="flex items-center gap-2 mt-1.5">
                            <flux:text class="text-xs text-zinc-400">Confidence:</flux:text>
                            <span class="text-xs font-semibold text-zinc-600 dark:text-zinc-300">{{ round(($kyc['confidence'] ?? 0) * 100) }}%</span>
                        </div>
                    </div>

                    @if (!empty($kyc['compliance_notes']))
                        <div>
                            <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-2">Compliance Notes</flux:text>
                            <ul class="space-y-1.5">
                                @foreach ($kyc['compliance_notes'] as $note)
                                    <li class="flex items-start gap-2 text-sm text-zinc-600 dark:text-zinc-400">
                                        <flux:icon.clipboard-document-check class="size-4 shrink-0 mt-0.5 text-zinc-400" />
                                        {{ $note }}
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>

                @if (!empty($kyc['risk_signals']))
                    <flux:separator />
                    <div>
                        <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-3">Risk Signals</flux:text>
                        <div class="space-y-2">
                            @foreach ($kyc['risk_signals'] as $signal)
                                @php
                                    $sigColor = match($signal['severity'] ?? 'low') {
                                        'high'   => 'text-red-600 dark:text-red-400',
                                        'medium' => 'text-amber-600 dark:text-amber-400',
                                        default  => 'text-zinc-500',
                                    };
                                    $sigBadge = match($signal['severity'] ?? 'low') {
                                        'high'   => 'red',
                                        'medium' => 'amber',
                                        default  => 'zinc',
                                    };
                                @endphp
                                <div class="flex items-center justify-between py-1.5 border-b border-zinc-100 dark:border-zinc-800 last:border-0">
                                    <div class="flex items-start gap-2 text-sm {{ $sigColor }}">
                                        <flux:icon.exclamation-triangle class="size-4 shrink-0 mt-0.5" />
                                        {{ $signal['signal'] }}
                                    </div>
                                    <flux:badge color="{{ $sigBadge }}" size="sm" rounded class="shrink-0 ml-3">
                                        {{ ucfirst($signal['severity'] ?? 'low') }}
                                    </flux:badge>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if (!empty($kyc['decision_memo']))
                    <flux:separator />
                    <div>
                        <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-2">Decision Memo</flux:text>
                        <p class="text-sm text-zinc-700 dark:text-zinc-300 leading-relaxed">{{ $kyc['decision_memo'] }}</p>
                    </div>
                @endif
            </div>
        </div>

    @else
        <div class="px-6 py-10 text-center">
            <flux:icon.scale class="size-10 mx-auto text-zinc-300 dark:text-zinc-600 mb-3" />
            <flux:heading size="lg" class="mb-1">Risk Assessment Pending</flux:heading>
            <flux:text class="text-zinc-500">Complete business validation first, then run the KYC risk assessment.</flux:text>
        </div>
    @endif
</div>
