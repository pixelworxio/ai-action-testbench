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

    {{-- Header --}}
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
    @endphp

    <div class="flex flex-wrap items-start justify-between gap-4 mb-8">
        <div class="flex items-center gap-4">
            <flux:avatar
                name="{{ $app->company_name }}"
                color="auto"
                color:seed="{{ $business->id }}"
                size="lg"
                circle
            />
            <div>
                <div class="flex items-center gap-3">
                    <flux:heading size="xl">{{ $app->company_name }}</flux:heading>
                    <flux:badge variant="solid" color="{{ $statusColor }}" rounded>
                        {{ ucfirst($business->status) }}
                    </flux:badge>
                </div>
                <div class="flex items-center gap-2 mt-1.5 flex-wrap">
                    <flux:text class="text-sm text-zinc-500">{{ $app->industry }}</flux:text>
                    @if ($app->website)
                        <flux:separator vertical class="h-3" />
                        <a href="{{ $app->website }}" target="_blank" class="text-sm text-indigo-600 dark:text-indigo-400 hover:underline">{{ $app->website }}</a>
                    @endif
                    <flux:separator vertical class="h-3" />
                    <flux:text class="text-sm text-zinc-400">{{ $app->city }}, {{ $app->state }}</flux:text>
                </div>
            </div>
        </div>

        {{-- Ops decision buttons — only shown after KYC assessment complete --}}
        @if ($business->ai_kyc_assessment && ! in_array($business->status, ['approved', 'rejected']))
            <div class="flex items-center gap-2">
                <flux:button wire:click="approve" wire:confirm="Approve this application?" variant="primary" size="sm" icon="check">
                    Approve
                </flux:button>
                <flux:button wire:click="flag" wire:confirm="Flag this application for review?" size="sm" icon="flag" variant="filled">
                    Flag
                </flux:button>
                <flux:button wire:click="reject" wire:confirm="Reject this application?" size="sm" icon="x-mark" variant="danger">
                    Reject
                </flux:button>
            </div>
        @elseif (in_array($business->status, ['approved', 'rejected', 'flagged']) && $business->reviewed_by)
            <div class="text-right">
                <flux:text class="text-xs text-zinc-400">Decision by {{ $business->reviewed_by }}</flux:text>
                <flux:text class="text-xs text-zinc-400">{{ $business->reviewed_at?->diffForHumans() }}</flux:text>
            </div>
        @endif
    </div>

    {{-- Application info cards --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-8">
        <div class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 p-4">
            <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-1">Contact</flux:text>
            <p class="text-sm font-semibold text-zinc-900 dark:text-white">{{ $app->contact_name }}</p>
            <p class="text-xs text-zinc-400 truncate">{{ $app->contact_email }}</p>
        </div>
        <div class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 p-4">
            <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-1">License</flux:text>
            @if ($app->business_license_number)
                <p class="text-sm font-semibold text-zinc-900 dark:text-white font-mono">{{ $app->business_license_number }}</p>
            @else
                <flux:badge color="zinc" size="sm" rounded>Not provided</flux:badge>
            @endif
        </div>
        <div class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 p-4">
            <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-1">Insurance</flux:text>
            @if ($app->insurance_provider)
                <p class="text-sm font-semibold text-zinc-900 dark:text-white">{{ $app->insurance_provider }}</p>
            @else
                <flux:badge color="zinc" size="sm" rounded>Not provided</flux:badge>
            @endif
        </div>
        <div class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 p-4">
            <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-1">Submitted</flux:text>
            <p class="text-sm font-semibold text-zinc-900 dark:text-white">{{ $business->created_at->format('M j, Y') }}</p>
            <p class="text-xs text-zinc-400">{{ $business->created_at->diffForHumans() }}</p>
        </div>
    </div>

    {{-- KYC Step Indicators --}}
    <div class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 p-5 mb-8">
        <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-4">KYC Workflow</flux:text>
        <div class="flex items-center gap-0 flex-wrap sm:flex-nowrap">

            {{-- Step 1: Due Diligence --}}
            @php
                $step1Done = $business->ai_due_diligence !== null;
                $step1Pending = $business->status === 'pending' && !$step1Done;
            @endphp
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-3 p-3 rounded-lg {{ $step1Done ? 'bg-green-50 dark:bg-green-950/30' : ($step1Pending ? 'bg-yellow-50 dark:bg-yellow-950/20' : 'bg-zinc-50 dark:bg-zinc-800/50') }}">
                    <div class="size-8 rounded-full flex items-center justify-center shrink-0 {{ $step1Done ? 'bg-green-500' : ($step1Pending ? 'bg-yellow-400' : 'bg-zinc-300 dark:bg-zinc-600') }}">
                        @if ($step1Done)
                            <flux:icon.check class="size-4 text-white" />
                        @elseif ($step1Pending)
                            <flux:icon.clock class="size-4 text-white" />
                        @else
                            <span class="text-xs font-bold text-white">1</span>
                        @endif
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-zinc-900 dark:text-white truncate">Due Diligence</p>
                        <p class="text-xs text-zinc-400">{{ $step1Done ? 'Complete' : ($step1Pending ? 'Queued / Running' : 'Pending') }}</p>
                    </div>
                </div>
            </div>

            <div class="w-6 shrink-0 flex items-center justify-center">
                <div class="w-full h-px {{ $step1Done ? 'bg-green-400' : 'bg-zinc-200 dark:bg-zinc-700' }}"></div>
            </div>

            {{-- Step 2: Business Validation --}}
            @php
                $step2Done = $business->ai_business_validation !== null;
                $step2Locked = !$step1Done;
            @endphp
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-3 p-3 rounded-lg {{ $step2Done ? 'bg-green-50 dark:bg-green-950/30' : ($step2Locked ? 'bg-zinc-50/50 dark:bg-zinc-800/30 opacity-50' : 'bg-zinc-50 dark:bg-zinc-800/50') }}">
                    <div class="size-8 rounded-full flex items-center justify-center shrink-0 {{ $step2Done ? 'bg-green-500' : 'bg-zinc-300 dark:bg-zinc-600' }}">
                        @if ($step2Done)
                            <flux:icon.check class="size-4 text-white" />
                        @elseif (!$step2Locked)
                            <flux:icon.play class="size-4 text-zinc-600 dark:text-zinc-300" />
                        @else
                            <flux:icon.lock-closed class="size-4 text-zinc-400" />
                        @endif
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-zinc-900 dark:text-white truncate">Validation</p>
                        <p class="text-xs text-zinc-400">{{ $step2Done ? 'Complete' : ($step2Locked ? 'Locked' : 'Ready') }}</p>
                    </div>
                    @if (!$step2Done && !$step2Locked && !$runningValidation)
                        <flux:button wire:click="runBusinessValidation" size="xs" variant="ghost" icon="sparkles" class="ml-auto shrink-0">
                            Run
                        </flux:button>
                    @elseif ($runningValidation)
                        <div class="ml-auto shrink-0">
                            <flux:icon.arrow-path class="size-4 text-blue-500 animate-spin" />
                        </div>
                    @endif
                </div>
            </div>

            <div class="w-6 shrink-0 flex items-center justify-center">
                <div class="w-full h-px {{ $step2Done ? 'bg-green-400' : 'bg-zinc-200 dark:bg-zinc-700' }}"></div>
            </div>

            {{-- Step 3: KYC Risk Assessment --}}
            @php
                $step3Done = $business->ai_kyc_assessment !== null;
                $step3Locked = !$step2Done;
            @endphp
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-3 p-3 rounded-lg {{ $step3Done ? 'bg-green-50 dark:bg-green-950/30' : ($step3Locked ? 'bg-zinc-50/50 dark:bg-zinc-800/30 opacity-50' : 'bg-zinc-50 dark:bg-zinc-800/50') }}">
                    <div class="size-8 rounded-full flex items-center justify-center shrink-0 {{ $step3Done ? 'bg-green-500' : 'bg-zinc-300 dark:bg-zinc-600' }}">
                        @if ($step3Done)
                            <flux:icon.check class="size-4 text-white" />
                        @elseif (!$step3Locked)
                            <flux:icon.play class="size-4 text-zinc-600 dark:text-zinc-300" />
                        @else
                            <flux:icon.lock-closed class="size-4 text-zinc-400" />
                        @endif
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-zinc-900 dark:text-white truncate">Risk Assessment</p>
                        <p class="text-xs text-zinc-400">{{ $step3Done ? 'Complete' : ($step3Locked ? 'Locked' : 'Ready') }}</p>
                    </div>
                    @if (!$step3Done && !$step3Locked && !$runningAssessment)
                        <flux:button wire:click="runKycAssessment" size="xs" variant="ghost" icon="sparkles" class="ml-auto shrink-0">
                            Run
                        </flux:button>
                    @elseif ($runningAssessment)
                        <div class="ml-auto shrink-0">
                            <flux:icon.arrow-path class="size-4 text-blue-500 animate-spin" />
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- AI Action Panels --}}
    <div class="space-y-6">

        @island('due-diligence-{{ $business->id }}')
            <livewire:kyc.panels.due-diligence-panel :business="$business" :key="'ddp-'.$business->id" />
        @endisland

        @island('business-validation-{{ $business->id }}')
            <livewire:kyc.panels.business-validation-panel :business="$business" :key="'bvp-'.$business->id" />
        @endisland

        @island('kyc-assessment-{{ $business->id }}')
            <livewire:kyc.panels.kyc-assessment-panel :business="$business" :key="'kap-'.$business->id" />
        @endisland

        {{-- Usage Analysis --}}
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
