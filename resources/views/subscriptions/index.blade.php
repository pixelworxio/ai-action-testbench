<x-layouts::app :title="__('Subscriptions')">
    <div class="max-w-5xl mx-auto px-4 py-8">
        <h1 class="text-2xl font-bold text-gray-900 mb-6">Subscriptions</h1>

        <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Company</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Plan</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">MRR</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Risk Level</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach ($subscriptions as $subscription)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <a href="{{ route('subscriptions.show', $subscription) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
                                    {{ $subscription->company_name }}
                                </a>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span @class([
                                    'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                                    'bg-blue-100 text-blue-800' => $subscription->plan === 'starter',
                                    'bg-purple-100 text-purple-800' => $subscription->plan === 'growth',
                                    'bg-amber-100 text-amber-800' => $subscription->plan === 'enterprise',
                                ])>
                                    {{ ucfirst($subscription->plan) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                ${{ number_format($subscription->mrr, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if ($subscription->ai_risk_assessment)
                                    <span @class([
                                        'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                                        'bg-green-100 text-green-800' => $subscription->ai_risk_assessment['risk_level'] === 'low',
                                        'bg-yellow-100 text-yellow-800' => $subscription->ai_risk_assessment['risk_level'] === 'medium',
                                        'bg-orange-100 text-orange-800' => $subscription->ai_risk_assessment['risk_level'] === 'high',
                                        'bg-red-100 text-red-800' => $subscription->ai_risk_assessment['risk_level'] === 'critical',
                                    ])>
                                        {{ ucfirst($subscription->ai_risk_assessment['risk_level']) }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-500">
                                        Not assessed
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-layouts::app>
