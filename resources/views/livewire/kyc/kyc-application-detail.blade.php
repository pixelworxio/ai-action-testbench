<div
    class="px-4 py-8"
    x-data
    x-init="
        Echo.channel('business.{{ $business->id }}')
            .listen('.BusinessUpdated', () => {
                $wire.handleBusinessUpdated()
            })
    "
>
    {{-- Back link --}}
    <div class="mb-6">
        <flux:button href="{{ route('kyc.index') }}" wire:navigate variant="ghost" size="sm" icon="arrow-left">
            All Applications
        </flux:button>
    </div>

    @php
        $app = $business->businessApplication;
        $statusColor = match($business->status) {
            'pending'   => 'yellow',
            'reviewing' => 'sky',
            'approved'  => 'green',
            'flagged'   => 'amber',
            'rejected'  => 'red',
            default     => 'zinc',
        };
        $step1Done = $business->ai_due_diligence !== null;
        $step2Done = $business->ai_business_validation !== null;
        $step3Done = $business->ai_kyc_assessment !== null;
        $step1Pending = $business->status === 'pending' && ! $step1Done;
        $step2Locked = ! $step1Done;
        $step3Locked = ! $step2Done;
    @endphp

    <div class="lg:grid lg:grid-cols-[300px_1fr] lg:gap-8 lg:items-start">

        {{-- ── Left sidebar ── --}}
        <div class="lg:sticky lg:top-6 space-y-4 mb-8 lg:mb-0">

            {{-- Identity card --}}
            <div class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 p-5">
                <div class="flex items-center gap-3 mb-4">
                    <flux:avatar
                        name="{{ $app->company_name }}"
                        color="auto"
                        color:seed="{{ $business->id }}"
                        size="lg"
                        circle
                    />
                    <div class="min-w-0">
                        <flux:heading size="lg" class="truncate">{{ $app->company_name }}</flux:heading>
                        <flux:badge variant="solid" color="{{ $statusColor }}" size="sm" rounded class="mt-1">
                            {{ ucfirst($business->status) }}
                        </flux:badge>
                    </div>
                </div>

                <div class="space-y-3 text-sm">
                    <div>
                        <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest">Industry</flux:text>
                        <p class="text-zinc-700 dark:text-zinc-300 mt-0.5">{{ $app->industry }}</p>
                    </div>
                    @if ($app->website)
                        <div>
                            <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest">Website</flux:text>
                            <a href="{{ $app->website }}" target="_blank" class="block text-indigo-600 dark:text-indigo-400 hover:underline truncate mt-0.5">{{ $app->website }}</a>
                        </div>
                    @endif
                    <div>
                        <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest">Location</flux:text>
                        <p class="text-zinc-700 dark:text-zinc-300 mt-0.5">{{ $app->city }}, {{ $app->state }}</p>
                    </div>
                    <div>
                        <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest">Contact</flux:text>
                        <p class="text-zinc-800 dark:text-zinc-200 font-medium mt-0.5">{{ $app->contact_name }}</p>
                        <p class="text-zinc-400 text-xs truncate">{{ $app->contact_email }}</p>
                    </div>
                    <flux:separator />
                    <div>
                        <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest">License</flux:text>
                        @if ($app->business_license_number)
                            <p class="text-zinc-800 dark:text-zinc-200 font-mono text-xs mt-0.5">{{ $app->business_license_number }}</p>
                        @else
                            <flux:badge color="zinc" size="sm" rounded class="mt-0.5">Not provided</flux:badge>
                        @endif
                    </div>
                    <div>
                        <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest">Insurance</flux:text>
                        @if ($app->insurance_provider)
                            <p class="text-zinc-700 dark:text-zinc-300 mt-0.5">{{ $app->insurance_provider }}</p>
                        @else
                            <flux:badge color="zinc" size="sm" rounded class="mt-0.5">Not provided</flux:badge>
                        @endif
                    </div>
                    <flux:separator />
                    <div>
                        <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest">Submitted</flux:text>
                        <p class="text-zinc-800 dark:text-zinc-200 font-medium mt-0.5">{{ $business->created_at->format('M j, Y') }}</p>
                        <p class="text-zinc-400 text-xs">{{ $business->created_at->diffForHumans() }}</p>
                    </div>
                </div>
            </div>

            {{-- KYC Workflow steps --}}
            <div class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 p-5">
                <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-4">KYC Workflow</flux:text>
                <div class="space-y-2">

                    {{-- Step 1: Due Diligence --}}
                    <div class="flex items-center gap-3 p-3 rounded-lg {{ $step1Done ? 'bg-green-50 dark:bg-green-950/30' : ($step1Pending ? 'bg-yellow-50 dark:bg-yellow-950/20' : 'bg-zinc-50 dark:bg-zinc-800/50') }}">
                        <div class="size-7 rounded-full flex items-center justify-center shrink-0 {{ $step1Done ? 'bg-green-500' : ($step1Pending ? 'bg-yellow-400' : 'bg-zinc-300 dark:bg-zinc-600') }}">
                            @if ($step1Done)
                                <flux:icon.check class="size-3.5 text-white" />
                            @elseif ($step1Pending)
                                <flux:icon.clock class="size-3.5 text-white" />
                            @else
                                <span class="text-xs font-bold text-white">1</span>
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-zinc-900 dark:text-white">Due Diligence</p>
                            <p class="text-xs text-zinc-400">{{ $step1Done ? 'Complete' : ($step1Pending ? 'Running…' : 'Pending') }}</p>
                        </div>
                    </div>

                    {{-- Connector --}}
                    <div class="ml-3.5 w-px h-3 {{ $step1Done ? 'bg-green-400' : 'bg-zinc-200 dark:bg-zinc-700' }}"></div>

                    {{-- Step 2: Business Validation --}}
                    <div class="flex items-center gap-3 p-3 rounded-lg {{ $step2Done ? 'bg-green-50 dark:bg-green-950/30' : ($step2Locked ? 'bg-zinc-50/50 dark:bg-zinc-800/30 opacity-50' : 'bg-zinc-50 dark:bg-zinc-800/50') }}">
                        <div class="size-7 rounded-full flex items-center justify-center shrink-0 {{ $step2Done ? 'bg-green-500' : 'bg-zinc-300 dark:bg-zinc-600' }}">
                            @if ($step2Done)
                                <flux:icon.check class="size-3.5 text-white" />
                            @elseif (! $step2Locked)
                                <flux:icon.play class="size-3.5 text-zinc-600 dark:text-zinc-300" />
                            @else
                                <flux:icon.lock-closed class="size-3.5 text-zinc-400" />
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-zinc-900 dark:text-white">Validation</p>
                            <p class="text-xs text-zinc-400">{{ $step2Done ? 'Complete' : ($step2Locked ? 'Locked' : 'Ready') }}</p>
                        </div>
                        @if (! $step2Done && ! $step2Locked && ! $runningValidation)
                            <flux:button wire:click="runBusinessValidation" size="xs" variant="ghost" icon="sparkles" class="shrink-0" />
                        @elseif ($runningValidation)
                            <flux:icon.arrow-path class="size-4 text-blue-500 animate-spin shrink-0" />
                        @endif
                    </div>

                    {{-- Connector --}}
                    <div class="ml-3.5 w-px h-3 {{ $step2Done ? 'bg-green-400' : 'bg-zinc-200 dark:bg-zinc-700' }}"></div>

                    {{-- Step 3: KYC Risk Assessment --}}
                    <div class="flex items-center gap-3 p-3 rounded-lg {{ $step3Done ? 'bg-green-50 dark:bg-green-950/30' : ($step3Locked ? 'bg-zinc-50/50 dark:bg-zinc-800/30 opacity-50' : 'bg-zinc-50 dark:bg-zinc-800/50') }}">
                        <div class="size-7 rounded-full flex items-center justify-center shrink-0 {{ $step3Done ? 'bg-green-500' : 'bg-zinc-300 dark:bg-zinc-600' }}">
                            @if ($step3Done)
                                <flux:icon.check class="size-3.5 text-white" />
                            @elseif (! $step3Locked)
                                <flux:icon.play class="size-3.5 text-zinc-600 dark:text-zinc-300" />
                            @else
                                <flux:icon.lock-closed class="size-3.5 text-zinc-400" />
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-zinc-900 dark:text-white">Risk Assessment</p>
                            <p class="text-xs text-zinc-400">{{ $step3Done ? 'Complete' : ($step3Locked ? 'Locked' : 'Ready') }}</p>
                        </div>
                        @if (! $step3Done && ! $step3Locked && ! $runningAssessment)
                            <flux:button wire:click="runKycAssessment" size="xs" variant="ghost" icon="sparkles" class="shrink-0" />
                        @elseif ($runningAssessment)
                            <flux:icon.arrow-path class="size-4 text-blue-500 animate-spin shrink-0" />
                        @endif
                    </div>

                </div>
            </div>

            {{-- Decision buttons / reviewer info --}}
            @if ($business->ai_kyc_assessment && ! in_array($business->status, ['approved', 'rejected']))
                <div class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 p-5">
                    <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-3">Decision</flux:text>
                    <div class="space-y-2">
                        <flux:button wire:click="approve" wire:confirm="Approve this application?" variant="primary" class="w-full" icon="check">
                            Approve
                        </flux:button>
                        <flux:button wire:click="flag" wire:confirm="Flag this application for review?" variant="filled" class="w-full" icon="flag">
                            Flag for Review
                        </flux:button>
                        <flux:button wire:click="reject" wire:confirm="Reject this application?" variant="danger" class="w-full" icon="x-mark">
                            Reject
                        </flux:button>
                    </div>
                </div>
            @elseif (in_array($business->status, ['approved', 'rejected', 'flagged']) && $business->reviewed_by)
                <div class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 p-5">
                    <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-1">Decision by</flux:text>
                    <p class="text-sm font-medium text-zinc-800 dark:text-zinc-200">{{ $business->reviewed_by }}</p>
                    <p class="text-xs text-zinc-400 mt-0.5">{{ $business->reviewed_at?->diffForHumans() }}</p>
                </div>
            @endif
        </div>

        {{-- ── Right column: AI panels ── --}}
        <div class="space-y-4">

            {{-- AI analysis panels share a single card with divided sections --}}
            <div class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 overflow-hidden divide-y divide-zinc-100 dark:divide-zinc-800">

                @island('due-diligence-{{ $business->id }}')
                    <livewire:kyc.panels.due-diligence-panel :business="$business" :key="'ddp-'.$business->id" />
                @endisland

                @island('business-validation-{{ $business->id }}')
                    <livewire:kyc.panels.business-validation-panel :business="$business" :key="'bvp-'.$business->id" />
                @endisland

                @island('kyc-assessment-{{ $business->id }}')
                    <livewire:kyc.panels.kyc-assessment-panel :business="$business" :key="'kap-'.$business->id" />
                @endisland

            </div>

            {{-- Usage Analysis — separate card, on-demand --}}
            <div class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 overflow-hidden">
                <div class="flex items-center justify-between px-6 py-4 border-b border-zinc-100 dark:border-zinc-800">
                    <div class="flex items-center gap-2">
                        <flux:icon.chart-bar class="size-5 text-zinc-400" />
                        <flux:heading size="lg">Usage Analysis</flux:heading>
                        <flux:badge color="zinc" size="sm" rounded>On-demand</flux:badge>
                    </div>
                    <flux:button
                        wire:click="runUsageAnalysis"
                        wire:loading.attr="disabled"
                        wire:target="runUsageAnalysis"
                        size="sm"
                        variant="{{ $business->ai_usage_analysis ? 'ghost' : 'primary' }}"
                        icon="{{ $business->ai_usage_analysis ? 'arrow-path' : 'sparkles' }}"
                    >
                        <span wire:loading.remove wire:target="runUsageAnalysis">
                            {{ $business->ai_usage_analysis ? 'Re-analyze' : 'Analyze Usage' }}
                        </span>
                        <span wire:loading wire:target="runUsageAnalysis">Analyzing…</span>
                    </flux:button>
                </div>

                <div wire:loading wire:target="runUsageAnalysis" class="p-6">
                    <div class="animate-pulse space-y-4">
                        <div class="h-4 bg-zinc-200 dark:bg-zinc-700 rounded w-1/3"></div>
                        <div class="h-3 bg-zinc-100 dark:bg-zinc-800 rounded w-full"></div>
                        <div class="h-3 bg-zinc-100 dark:bg-zinc-800 rounded w-3/4"></div>
                        <div class="h-3 bg-zinc-100 dark:bg-zinc-800 rounded w-2/3"></div>
                    </div>
                </div>

                @island('usage-analysis-{{ $business->id }}')
                    <livewire:kyc.panels.usage-analysis-panel :business="$business" :key="'uap-'.$business->id" />
                @endisland
            </div>

        </div>
    </div>
</div>
