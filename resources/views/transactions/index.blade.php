@extends('layouts.app')
@section('title', 'Transactions')

@section('content')

{{-- Filter bar --}}
<form method="GET" action="{{ route('transactions.index') }}" x-data class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4 mb-6">
    <div class="flex flex-wrap gap-3 items-end">

        {{-- Search --}}
        <div class="flex-1 min-w-[200px]">
            <label class="block text-xs font-medium text-slate-500 mb-1">Search</label>
            <input type="text" name="search" value="{{ request('search') }}"
                   placeholder="Transaction title…"
                   class="w-full text-sm border border-slate-200 rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-violet-400">
        </div>

        {{-- Type --}}
        <div class="w-36">
            <label class="block text-xs font-medium text-slate-500 mb-1">Type</label>
            <select name="type" class="w-full text-sm border border-slate-200 rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-violet-400">
                <option value="">All types</option>
                <option value="income"  {{ request('type') === 'income'  ? 'selected' : '' }}>Income</option>
                <option value="expense" {{ request('type') === 'expense' ? 'selected' : '' }}>Expense</option>
            </select>
        </div>

        {{-- Category --}}
        <div class="w-44">
            <label class="block text-xs font-medium text-slate-500 mb-1">Category</label>
            <select name="category_id" class="w-full text-sm border border-slate-200 rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-violet-400">
                <option value="">All categories</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>

        {{-- Date from --}}
        <div>
            <label class="block text-xs font-medium text-slate-500 mb-1">From</label>
            <input type="date" name="date_from" value="{{ request('date_from') }}"
                   class="text-sm border border-slate-200 rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-violet-400">
        </div>

        {{-- Date to --}}
        <div>
            <label class="block text-xs font-medium text-slate-500 mb-1">To</label>
            <input type="date" name="date_to" value="{{ request('date_to') }}"
                   class="text-sm border border-slate-200 rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-violet-400">
        </div>

        <button type="submit"
                class="px-5 py-2 rounded-xl text-sm font-semibold text-white transition hover:opacity-90"
                style="background: var(--brand)">
            Filter
        </button>

        @if (request()->hasAny(['search','type','category_id','date_from','date_to']))
            <a href="{{ route('transactions.index') }}" class="px-4 py-2 rounded-xl text-sm text-slate-500 border border-slate-200 hover:bg-slate-50 transition">
                Clear
            </a>
        @endif
    </div>
</form>

{{-- Table --}}
<div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
    <table class="w-full text-sm">
        <thead>
            <tr class="border-b border-slate-100 bg-slate-50/60">
                <th class="text-left px-5 py-3 text-xs font-semibold uppercase tracking-wide text-slate-400">Title</th>
                <th class="text-left px-5 py-3 text-xs font-semibold uppercase tracking-wide text-slate-400">Category</th>
                <th class="text-left px-5 py-3 text-xs font-semibold uppercase tracking-wide text-slate-400">Date</th>
                <th class="text-right px-5 py-3 text-xs font-semibold uppercase tracking-wide text-slate-400">Amount</th>
                <th class="px-5 py-3"></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transactions as $tx)
                <tr class="border-b border-slate-50 hover:bg-slate-50/50 transition group">
                    <td class="px-5 py-3.5">
                        <div class="flex items-center gap-3">
                            <span class="w-2 h-2 rounded-full flex-shrink-0" style="background: {{ $tx->category->color }}"></span>
                            <span class="font-medium text-slate-800">{{ $tx->title }}</span>
                            @if ($tx->recurring_rule_id)
                                <span class="text-xs px-1.5 py-0.5 bg-violet-50 text-violet-600 rounded font-medium">↻ recurring</span>
                            @endif
                        </div>
                        @if ($tx->notes)
                            <p class="text-xs text-slate-400 ml-5 mt-0.5 truncate max-w-xs">{{ $tx->notes }}</p>
                        @endif
                    </td>
                    <td class="px-5 py-3.5">
                        <span class="text-xs font-medium px-2.5 py-1 rounded-full"
                              style="background: {{ $tx->category->color }}20; color: {{ $tx->category->color }}">
                            {{ $tx->category->name }}
                        </span>
                    </td>
                    <td class="px-5 py-3.5 text-slate-500">{{ $tx->date->format('d M Y') }}</td>
                    <td class="px-5 py-3.5 text-right font-semibold tabular-nums {{ $tx->type === 'income' ? 'text-emerald-600' : 'text-rose-600' }}">
                        {{ $tx->signed_amount }}
                    </td>
                    <td class="px-5 py-3.5">
                        <div class="flex items-center justify-end gap-2 opacity-0 group-hover:opacity-100 transition">
                            <a href="{{ route('transactions.edit', $tx) }}"
                               class="p-1.5 rounded-lg text-slate-400 hover:text-violet-600 hover:bg-violet-50 transition">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                            </a>
                            <form method="POST" action="{{ route('transactions.destroy', $tx) }}"
                                  x-data
                                  @submit.prevent="if(confirm('Delete this transaction?')) $el.submit()">
                                @csrf @method('DELETE')
                                <button class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-5 py-12 text-center text-slate-400">
                        No transactions found.
                        <a href="{{ route('transactions.create') }}" class="underline" style="color:var(--brand)">Add one</a>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if ($transactions->hasPages())
        <div class="px-5 py-4 border-t border-slate-100">
            {{ $transactions->links() }}
        </div>
    @endif
</div>
@endsection
