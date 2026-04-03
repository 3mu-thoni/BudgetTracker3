@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')

{{-- ── Stat cards ─────────────────────────────────────────── --}}
<div class="grid grid-cols-2 xl:grid-cols-4 gap-4 mb-6">

    @php
        $cards = [
            [
                'label'   => 'Total Income',
                'value'   => number_format($summary['income'], 2),
                'prefix'  => 'KES',
                'sub'     => $summary['period_label'],
                'color'   => 'from-emerald-500 to-teal-500',
                'bg'      => 'bg-emerald-50',
                'text'    => 'text-emerald-700',
                'icon'    => 'M7 11l5-5m0 0l5 5m-5-5v12',
            ],
            [
                'label'   => 'Total Expenses',
                'value'   => number_format($summary['expense'], 2),
                'prefix'  => 'KES',
                'sub'     => ($summary['expense_trend'] > 0 ? '▲ ' : ($summary['expense_trend'] < 0 ? '▼ ' : '')) . abs($summary['expense_trend']) . '% vs last month',
                'color'   => 'from-rose-500 to-pink-500',
                'bg'      => 'bg-rose-50',
                'text'    => 'text-rose-700',
                'icon'    => 'M17 13l-5 5m0 0l-5-5m5 5V6',
            ],
            [
                'label'   => 'Net Balance',
                'value'   => number_format(abs($summary['balance']), 2),
                'prefix'  => ($summary['balance'] >= 0 ? '+' : '-') . ' KES',
                'sub'     => 'Income minus expenses',
                'color'   => $summary['balance'] >= 0 ? 'from-violet-500 to-purple-600' : 'from-orange-400 to-rose-500',
                'bg'      => $summary['balance'] >= 0 ? 'bg-violet-50' : 'bg-orange-50',
                'text'    => $summary['balance'] >= 0 ? 'text-violet-700' : 'text-orange-700',
                'icon'    => 'M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3',
            ],
            [
                'label'   => 'Savings Rate',
                'value'   => $summary['savings_rate'] . '%',
                'prefix'  => '',
                'sub'     => 'Of income saved this month',
                'color'   => 'from-sky-500 to-blue-600',
                'bg'      => 'bg-sky-50',
                'text'    => 'text-sky-700',
                'icon'    => 'M13 7h8m0 0v8m0-8l-8 8-4-4-6 6',
            ],
        ];
    @endphp

    @foreach ($cards as $card)
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm hover:shadow-md transition">
            <div class="flex items-start justify-between mb-3">
                <p class="text-xs font-semibold uppercase tracking-widest text-slate-400">{{ $card['label'] }}</p>
                <div class="w-9 h-9 rounded-xl bg-gradient-to-br {{ $card['color'] }} flex items-center justify-center flex-shrink-0">
                    <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $card['icon'] }}"/>
                    </svg>
                </div>
            </div>
            <p class="text-2xl font-display font-bold text-slate-900">
                <span class="text-sm font-medium text-slate-400 mr-1">{{ $card['prefix'] }}</span>{{ $card['value'] }}
            </p>
            <p class="text-xs {{ $card['text'] }} mt-1.5 font-medium">{{ $card['sub'] }}</p>
        </div>
    @endforeach
</div>

{{-- ── Charts row ──────────────────────────────────────────── --}}
<div class="grid grid-cols-3 gap-4 mb-6">

    {{-- Spending trend (line chart) - 2/3 width --}}
    <div class="col-span-2 bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-semibold text-slate-800">Spending Trend <span class="text-xs text-slate-400 font-normal ml-1">— last 30 days</span></h2>
            <div class="flex items-center gap-3 text-xs text-slate-500">
                <span class="flex items-center gap-1"><span class="w-3 h-1 rounded bg-emerald-400 inline-block"></span>Income</span>
                <span class="flex items-center gap-1"><span class="w-3 h-1 rounded bg-rose-400 inline-block"></span>Expenses</span>
            </div>
        </div>
        <canvas id="trendChart" height="100"></canvas>
    </div>

    {{-- Category breakdown (doughnut) - 1/3 width --}}
    <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
        <h2 class="font-semibold text-slate-800 mb-4">By Category</h2>
        @if ($categoryBreakdown->isEmpty())
            <div class="flex items-center justify-center h-40 text-slate-400 text-sm">No expenses this month</div>
        @else
            <canvas id="categoryChart" height="160"></canvas>
            <ul class="mt-4 space-y-1.5">
                @foreach ($categoryBreakdown->take(5) as $item)
                    <li class="flex items-center justify-between text-xs">
                        <span class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full inline-block" style="background: {{ $item['color'] }}"></span>
                            {{ $item['category'] }}
                        </span>
                        <span class="font-semibold text-slate-700">KES {{ number_format($item['total'], 0) }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>

{{-- ── Budget progress + Recent transactions ──────────────── --}}
<div class="grid grid-cols-3 gap-4">

    {{-- Budget progress bars - 1/3 --}}
    <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-semibold text-slate-800">Budget Status</h2>
            <a href="{{ route('budgets.index') }}" class="text-xs font-medium" style="color:var(--brand)">Manage →</a>
        </div>

        @forelse ($budgets as $budget)
            @php
                $barColor = match($budget['status']) {
                    'over'    => 'bg-rose-500',
                    'warning' => 'bg-amber-400',
                    default   => 'bg-emerald-400',
                };
                $pct = min($budget['percent'], 100);
            @endphp
            <div class="mb-4 last:mb-0">
                <div class="flex items-center justify-between mb-1">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full" style="background: {{ $budget['color'] }}"></span>
                        <span class="text-sm font-medium text-slate-700">{{ $budget['category'] }}</span>
                    </div>
                    <span class="text-xs text-slate-400">
                        KES {{ number_format($budget['spent'], 0) }} / {{ number_format($budget['limit'], 0) }}
                    </span>
                </div>
                <div class="h-2 bg-slate-100 rounded-full overflow-hidden">
                    <div class="h-full {{ $barColor }} rounded-full transition-all duration-500"
                         style="width: {{ $pct }}%"></div>
                </div>
                <p class="text-xs text-slate-400 mt-0.5 text-right">{{ $budget['percent'] }}% used</p>
            </div>
        @empty
            <p class="text-sm text-slate-400 text-center py-6">
                No budgets set.
                <a href="{{ route('budgets.index') }}" class="underline" style="color:var(--brand)">Add one</a>
            </p>
        @endforelse
    </div>

    {{-- Recent transactions - 2/3 --}}
    <div class="col-span-2 bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-semibold text-slate-800">Recent Transactions</h2>
            <a href="{{ route('transactions.index') }}" class="text-xs font-medium" style="color:var(--brand)">View all →</a>
        </div>

        @forelse ($recentTransactions as $tx)
            <div class="flex items-center gap-4 py-3 border-b border-slate-50 last:border-0">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center text-sm flex-shrink-0"
                     style="background: {{ $tx->category->color }}20">
                    <span style="color: {{ $tx->category->color }}">●</span>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-slate-800 truncate">{{ $tx->title }}</p>
                    <p class="text-xs text-slate-400">{{ $tx->category->name }} · {{ $tx->date->format('d M Y') }}</p>
                </div>
                <span class="font-semibold text-sm flex-shrink-0 {{ $tx->type === 'income' ? 'text-emerald-600' : 'text-rose-600' }}">
                    {{ $tx->signed_amount }}
                </span>
            </div>
        @empty
            <p class="text-sm text-slate-400 text-center py-6">No transactions yet.</p>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
const daily    = @json($dailyTotals);
const catData  = @json($categoryBreakdown);
const brand    = '#6C47FF';

/* Trend line chart */
new Chart(document.getElementById('trendChart'), {
    type: 'line',
    data: {
        labels: daily.map(d => {
            const dt = new Date(d.date);
            return dt.toLocaleDateString('en-GB', { day: 'numeric', month: 'short' });
        }),
        datasets: [
            {
                label: 'Income',
                data: daily.map(d => d.income),
                borderColor: '#34d399',
                backgroundColor: 'rgba(52,211,153,0.08)',
                borderWidth: 2,
                pointRadius: 0,
                pointHoverRadius: 5,
                tension: 0.4,
                fill: true,
            },
            {
                label: 'Expenses',
                data: daily.map(d => d.expense),
                borderColor: '#fb7185',
                backgroundColor: 'rgba(251,113,133,0.08)',
                borderWidth: 2,
                pointRadius: 0,
                pointHoverRadius: 5,
                tension: 0.4,
                fill: true,
            },
        ],
    },
    options: {
        responsive: true,
        interaction: { mode: 'index', intersect: false },
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { display: false }, ticks: { font: { size: 10 }, maxTicksLimit: 10 } },
            y: { grid: { color: '#f1f5f9' }, ticks: { font: { size: 10 }, callback: v => 'KES ' + v.toLocaleString() } },
        },
    },
});

/* Category doughnut */
if (catData.length > 0) {
    new Chart(document.getElementById('categoryChart'), {
        type: 'doughnut',
        data: {
            labels: catData.map(c => c.category),
            datasets: [{
                data: catData.map(c => c.total),
                backgroundColor: catData.map(c => c.color),
                borderWidth: 0,
                hoverOffset: 4,
            }],
        },
        options: {
            responsive: true,
            cutout: '70%',
            plugins: { legend: { display: false } },
        },
    });
}
</script>
@endpush
