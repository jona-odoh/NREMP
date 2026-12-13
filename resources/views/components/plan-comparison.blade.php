@php
    $comparisonRows = [
        ['Users', '5', '20', '50', '200'],
        ['Communities', '100', '5,000', 'Unlimited', 'Unlimited'],
        ['States', '1', '1', '1', '37 (All + FCT)'],
        ['Public Reporting', 'Yes', 'Yes', 'Yes', 'Yes'],
        ['Verification Queue', 'Yes', 'Yes', 'Yes', 'Yes'],
        ['GIS Map', 'No', 'Yes', 'Yes', 'Yes'],
        ['Assessment & FRD', 'Yes', 'Yes', 'Yes', 'Yes'],
        ['Recommendations & Costing', 'No', 'Yes', 'Yes', 'Yes'],
        ['Prioritisation & Equity', 'No', 'No', 'Yes', 'Yes'],
        ['Investment Plans', 'No', 'No', 'Yes', 'Yes'],
        ['PDF & Excel Reports', 'No', 'No', 'Yes', 'Yes'],
        ['State Comparison', 'No', 'No', 'Yes', 'Yes'],
        ['Partner API', 'No', 'No', 'No', 'Yes'],
        ['Support', 'Self-serve', 'Email', 'Priority', 'Dedicated + SLA'],
    ];
@endphp

<x-card class="overflow-hidden p-0 rounded-2xl">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-border text-sm">
            <thead class="bg-power-50 text-left text-xs font-semibold uppercase tracking-wider text-power-800 dark:bg-night-800 dark:text-power-100">
                <tr>
                    <th class="sticky left-0 bg-power-50 px-4 py-3 dark:bg-night-800">Feature</th>
                    <th class="px-4 py-3 text-center">Free Trial</th>
                    <th class="px-4 py-3 text-center">State Basic</th>
                    <th class="px-4 py-3 text-center">State Pro</th>
                    <th class="px-4 py-3 text-center">Federal Enterprise</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border bg-card dark:bg-night-900">
                @foreach($comparisonRows as $row)
                    <tr>
                        <td class="sticky left-0 bg-card px-4 py-3 font-medium text-ink dark:bg-night-900 dark:text-white">{{ $row[0] }}</td>
                        @foreach(array_slice($row, 1) as $cell)
                            <td class="px-4 py-3 text-center text-xs">
                                @if($cell === 'Yes')
                                    <svg class="mx-auto h-4 w-4 text-power-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-label="Included">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                @elseif($cell === 'No')
                                    <span class="text-muted">&mdash;</span>
                                @else
                                    <span class="font-display font-semibold text-ink dark:text-white">{{ $cell }}</span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-card>
