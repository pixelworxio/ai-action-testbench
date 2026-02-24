<div>
    @if ($business->ai_due_diligence)
        @php
            $dd = $business->ai_due_diligence;
            $priority = $dd['recommended_priority'] ?? 'standard';
            $priorityColor = match($priority) {
                'standard' => 'green',
                'elevated' => 'yellow',
                'urgent'   => 'red',
                default    => 'zinc',
            };
            $score = $dd['completeness_score'] ?? 0;
            $scoreColor = match(true) {
                $score >= 80 => 'text-green-600 dark:text-green-400',
                $score >= 60 => 'text-yellow-600 dark:text-yellow-400',
                default      => 'text-red-600 dark:text-red-400',
            };
            $barColor = match(true) {
                $score >= 80 => 'bg-green-500',
                $score >= 60 => 'bg-yellow-400',
                default      => 'bg-red-500',
            };
        @endphp

        <div
            x-data="{ expanded: false }"
            class="divide-y divide-zinc-100 dark:divide-zinc-800"
        >
            {{-- Collapsed summary --}}
            <button
                type="button"
                @click="expanded = !expanded"
                class="w-full flex items-center justify-between px-6 py-4 hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors"
            >
                <div class="flex items-center gap-3">
                    <flux:icon.shield-check class="size-5 text-zinc-400" />
                    <flux:heading size="lg">Due Diligence</flux:heading>
                    <flux:badge variant="solid" color="{{ $priorityColor }}" size="sm" rounded>
                        {{ ucfirst($priority) }} Priority
                    </flux:badge>
                </div>
                <div class="flex items-center gap-4">
                    <div class="text-right hidden sm:block">
                        <p class="text-xs text-zinc-400">Completeness</p>
                        <p class="text-sm font-bold tabular-nums {{ $scoreColor }}">{{ $score }}/100</p>
                    </div>
                    <div class="w-20 bg-zinc-100 dark:bg-zinc-700 rounded-full h-1.5">
                        <div class="h-1.5 rounded-full {{ $barColor }}" style="width: {{ $score }}%"></div>
                    </div>
                    <flux:icon.chevron-down class="size-4 text-zinc-400 transition-transform" x-bind:class="expanded && 'rotate-180'" />
                </div>
            </button>

            {{-- Expanded detail --}}
            <div x-show="expanded" x-collapse class="p-6 space-y-6">

                <div class="grid sm:grid-cols-2 gap-6">

                    <div>
                        <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-2">Web Presence</flux:text>
                        <p class="text-sm text-zinc-700 dark:text-zinc-300 leading-relaxed">{{ $dd['web_presence_summary'] }}</p>
                    </div>

                    <div>
                        <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-2">Identity Consistency</flux:text>
                        @php $ics = round(($dd['identity_consistency_score'] ?? 0) * 100); @endphp
                        <div class="flex items-center gap-2">
                            <div class="flex-1 bg-zinc-100 dark:bg-zinc-700 rounded-full h-2">
                                <div class="h-2 rounded-full {{ $ics >= 80 ? 'bg-green-500' : ($ics >= 60 ? 'bg-yellow-400' : 'bg-red-500') }}" style="width: {{ $ics }}%"></div>
                            </div>
                            <span class="text-sm font-bold tabular-nums {{ $ics >= 80 ? 'text-green-600 dark:text-green-400' : ($ics >= 60 ? 'text-yellow-600 dark:text-yellow-400' : 'text-red-600 dark:text-red-400') }}">{{ $ics }}%</span>
                        </div>
                    </div>
                </div>

                <flux:separator />

                <div class="grid sm:grid-cols-2 gap-6">

                    @if (!empty($dd['businessLegitimacyIndicators']) || !empty($dd['business_legitimacy_indicators']))
                        @php $indicators = $dd['business_legitimacy_indicators'] ?? $dd['businessLegitimacyIndicators'] ?? []; @endphp
                        <div>
                            <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-2">Legitimacy Indicators</flux:text>
                            <ul class="space-y-1.5">
                                @foreach ($indicators as $indicator)
                                    <li class="flex items-start gap-2 text-sm text-zinc-700 dark:text-zinc-300">
                                        <flux:icon.check-circle class="size-4 shrink-0 mt-0.5 text-green-500" />
                                        {{ $indicator }}
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="space-y-4">
                        @if (!empty($dd['immediate_red_flags']))
                            <div>
                                <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-2">Red Flags</flux:text>
                                <ul class="space-y-1.5">
                                    @foreach ($dd['immediate_red_flags'] as $flag)
                                        <li class="flex items-start gap-2 text-sm text-red-700 dark:text-red-400">
                                            <flux:icon.exclamation-triangle class="size-4 shrink-0 mt-0.5" />
                                            {{ $flag }}
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if (!empty($dd['inconsistencies']))
                            <div>
                                <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-2">Inconsistencies</flux:text>
                                <ul class="space-y-1.5">
                                    @foreach ($dd['inconsistencies'] as $item)
                                        <li class="flex items-start gap-2 text-sm text-amber-700 dark:text-amber-400">
                                            <flux:icon.exclamation-circle class="size-4 shrink-0 mt-0.5" />
                                            {{ $item }}
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

    @elseif ($business->status === 'pending')
        <div class="px-6 py-10 text-center">
            <flux:icon.clock class="size-10 mx-auto text-yellow-400 mb-3" />
            <flux:heading size="lg" class="mb-1">Pending Analysis</flux:heading>
            <flux:text class="text-zinc-500">The initial due diligence job is queued or running. The page will update automatically.</flux:text>
        </div>

    @else
        <div class="px-6 py-10 text-center">
            <flux:icon.shield-exclamation class="size-10 mx-auto text-zinc-300 dark:text-zinc-600 mb-3" />
            <flux:heading size="lg" class="mb-1">No Due Diligence Data</flux:heading>
            <flux:text class="text-zinc-500">Due diligence has not been completed for this account.</flux:text>
        </div>
    @endif
</div>
