<div class="px-4 py-8">

    {{-- Page header --}}
    <div class="flex items-center justify-between mb-8">
        <div>
            <flux:heading size="xl">KYC Applications</flux:heading>
            <flux:text class="mt-1 text-zinc-500">Review business onboarding applications and manage KYC compliance workflows.</flux:text>
        </div>
        <flux:button wire:click="newApplication" wire:loading.attr="disabled" variant="primary" icon="plus">
            <span wire:loading.remove wire:target="newApplication">New Application</span>
            <span wire:loading wire:target="newApplication">Creating…</span>
        </flux:button>
    </div>

    {{-- Summary stats --}}
    @php
        $pending   = $businesses->where('status', 'pending')->count();
        $reviewing = $businesses->where('status', 'reviewing')->count();
        $approved  = $businesses->where('status', 'approved')->count();
        $flagged   = $businesses->where('status', 'flagged')->count();
    @endphp

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-8">
        <div class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 p-4">
            <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-1">Total</flux:text>
            <p class="text-2xl font-bold text-zinc-900 dark:text-white tabular-nums">{{ $businesses->count() }}</p>
        </div>
        <div class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 p-4">
            <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-1">Reviewing</flux:text>
            <p class="text-2xl font-bold {{ $reviewing > 0 ? 'text-blue-600 dark:text-blue-400' : 'text-zinc-900 dark:text-white' }} tabular-nums">{{ $reviewing }}</p>
        </div>
        <div class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 p-4">
            <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-1">Approved</flux:text>
            <p class="text-2xl font-bold {{ $approved > 0 ? 'text-green-600 dark:text-green-400' : 'text-zinc-900 dark:text-white' }} tabular-nums">{{ $approved }}</p>
        </div>
        <div class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 p-4">
            <flux:text class="text-xs font-semibold text-zinc-400 uppercase tracking-widest mb-1">Flagged</flux:text>
            <p class="text-2xl font-bold {{ $flagged > 0 ? 'text-amber-500 dark:text-amber-400' : 'text-zinc-900 dark:text-white' }} tabular-nums">{{ $flagged }}</p>
        </div>
    </div>

    {{-- Applications table --}}
    <div class="bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700 overflow-hidden">
        <table class="min-w-full">
            <thead>
                <tr class="border-b border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-800/50">
                    <th class="px-5 py-3 text-left text-xs font-semibold text-zinc-500 uppercase tracking-widest">Business</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-zinc-500 uppercase tracking-widest">Industry</th>
                    <th class="px-5 py-3 text-center text-xs font-semibold text-zinc-500 uppercase tracking-widest">Status</th>
                    <th class="px-5 py-3 text-center text-xs font-semibold text-zinc-500 uppercase tracking-widest">KYC Progress</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-zinc-500 uppercase tracking-widest">Submitted</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-zinc-500 uppercase tracking-widest">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                @foreach ($businesses as $business)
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
                        $rowHighlight = match($business->status) {
                            'flagged'  => 'bg-amber-50/30 dark:bg-amber-950/10',
                            'rejected' => 'bg-red-50/30 dark:bg-red-950/10',
                            default    => '',
                        };
                        $step1 = $business->ai_due_diligence !== null;
                        $step2 = $business->ai_business_validation !== null;
                        $step3 = $business->ai_kyc_assessment !== null;
                    @endphp
                    <tr wire:key="row-{{ $business->id }}" class="group transition-colors hover:bg-zinc-50 dark:hover:bg-zinc-800/50 {{ $rowHighlight }}">

                        {{-- Business --}}
                        <td class="px-5 py-4 whitespace-nowrap">
                            <a href="{{ route('kyc.detail', $business) }}" wire:navigate class="flex items-center gap-3 group/link">
                                <flux:avatar
                                    name="{{ $app->company_name }}"
                                    color="auto"
                                    color:seed="{{ $business->id }}"
                                    size="sm"
                                    circle
                                />
                                <div>
                                    <p class="text-sm font-semibold text-zinc-900 dark:text-white group-hover/link:text-indigo-600 dark:group-hover/link:text-indigo-400 transition-colors">
                                        {{ $app->company_name }}
                                    </p>
                                    <p class="text-xs text-zinc-400">{{ $app->contact_name }}</p>
                                </div>
                            </a>
                        </td>

                        {{-- Industry --}}
                        <td class="px-5 py-4 whitespace-nowrap">
                            <flux:text class="text-sm text-zinc-600 dark:text-zinc-400">{{ $app->industry }}</flux:text>
                        </td>

                        {{-- Status --}}
                        <td class="px-5 py-4 whitespace-nowrap text-center">
                            <flux:badge variant="solid" color="{{ $statusColor }}" size="sm" rounded>
                                {{ ucfirst($business->status) }}
                            </flux:badge>
                        </td>

                        {{-- KYC Progress dots --}}
                        <td class="px-5 py-4 whitespace-nowrap text-center">
                            <div class="flex items-center justify-center gap-1.5">
                                <div class="relative group/tip">
                                    <div class="size-2.5 rounded-full {{ $step1 ? 'bg-green-500' : 'bg-zinc-300 dark:bg-zinc-600' }}"></div>
                                </div>
                                <div class="w-4 h-px {{ $step1 ? 'bg-green-400' : 'bg-zinc-200 dark:bg-zinc-700' }}"></div>
                                <div class="size-2.5 rounded-full {{ $step2 ? 'bg-green-500' : 'bg-zinc-300 dark:bg-zinc-600' }}"></div>
                                <div class="w-4 h-px {{ $step2 ? 'bg-green-400' : 'bg-zinc-200 dark:bg-zinc-700' }}"></div>
                                <div class="size-2.5 rounded-full {{ $step3 ? 'bg-green-500' : 'bg-zinc-300 dark:bg-zinc-600' }}"></div>
                            </div>
                            <p class="text-xs text-zinc-400 mt-1">
                                {{ collect([$step1, $step2, $step3])->filter()->count() }}/3 steps
                            </p>
                        </td>

                        {{-- Submitted --}}
                        <td class="px-5 py-4 whitespace-nowrap text-right">
                            <flux:text class="text-xs text-zinc-400">{{ $business->created_at->diffForHumans() }}</flux:text>
                        </td>

                        {{-- Actions --}}
                        <td class="px-5 py-4 whitespace-nowrap text-right">
                            <flux:button
                                href="{{ route('kyc.detail', $business) }}"
                                wire:navigate
                                size="xs"
                                variant="ghost"
                                icon="arrow-right"
                                tooltip="Review application"
                            />
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
