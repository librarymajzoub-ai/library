@php
    $statementRows = $balanceFlow->reverse()->values();
    $statementClosingBalance = (float) ($statementRows->last()['balance_after'] ?? $statementOpeningBalance);
@endphp
<h3>Account Statement</h3>
<p>From <strong>{{ $from ?: 'Beginning' }}</strong> to <strong>{{ $to ?: now()->toDateString() }}</strong> &middot; Currency: USD</p>
<table aria-label="Account Statement">
    <thead>
        <tr>
            <th scope="col">Date</th>
            <th scope="col">Type</th>
            <th scope="col" class="text-end">Debit</th>
            <th scope="col" class="text-end">Credit</th>
            <th scope="col" class="text-end">Balance</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>{{ $from ?: '-' }}</td>
            <td>Opening Balance</td>
            <td class="text-end">-</td>
            <td class="text-end">-</td>
            <td class="text-end">{{ number_format($statementOpeningBalance, 3) }}</td>
        </tr>
        @forelse($statementRows as $event)
            <tr>
                <td style="white-space:nowrap">{{ \Carbon\Carbon::parse($event['date'])->format('Y-m-d') }}</td>
                <td style="overflow-wrap:anywhere">
                    <div>{{ $event['action'] }}</div>
                    @if(filled($event['reference'] ?? null))
                        <div style="margin-top:1mm;white-space:pre-line">{{ $event['reference'] }}</div>
                    @endif
                    @if(filled($event['remarks'] ?? null))
                        <div style="margin-top:1mm;white-space:pre-line">{{ $event['remarks'] }}</div>
                    @endif
                </td>
                <td class="text-end">{{ number_format($event['debit'], 3) }}</td>
                <td class="text-end">{{ number_format($event['credit'], 3) }}</td>
                <td class="text-end">{{ number_format($event['balance_after'], 3) }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center">No activity in the selected date range.</td></tr>
        @endforelse
        <tr style="border-top:2px solid #000;font-weight:bold">
            <td>{{ $to ?: now()->toDateString() }}</td>
            <td>Totals / Closing Balance</td>
            <td class="text-end">{{ number_format($statementRows->sum('debit'), 3) }}</td>
            <td class="text-end">{{ number_format($statementRows->sum('credit'), 3) }}</td>
            <td class="text-end">{{ number_format($statementClosingBalance, 3) }}</td>
        </tr>
    </tbody>
</table>
