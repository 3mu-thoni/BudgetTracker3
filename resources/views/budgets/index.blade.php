@extends('layouts.app')
@section('title', 'Budgets')

@section('content')
<div class="grid grid-cols-3 gap-6">

    {{-- ── Budget list (2/3) ──────────────────────────────── --}}
    <div class="col-span-2 space-y-4">
        @forelse ($budgets as $budget)
            @php
                $pct       = min($budget['percent'], 100);
                $statusBg  = match($budget['status']) { 'over' => 'bg-rose-50 border-rose-200', 'warning' => 'bg-amber-50 border-amber-200', default => 'bg-white border-slate-100' };
                $barColor  = match($budget['status']) { 'over' => 'bg-rose-500', 'warning' => 'bg-amber-400', default => 'bg-emerald-400' };
                $badge     = match($budget['status']) { 'over' => ['Over budget', 'bg-rose-100 text-rose-700'], 'warning' => ['Nearing limit', 'bg-amber-100 text-amber-700'], default => ['On track', 'bg-emerald-100 text-emerald-700'] };
            @endphp

            <div class="rounded-2xl border p-5 {{ $statusBg }} shadow-sm">
                <div class="flex items-start justify-between mb-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center"
                             style="background: {{ $budget['color']  ?? '#6c47FF' }}20">
                            <span class="text-lg" style="color: {{ $budget['color'] ?? '#6C47FF'}}">●</span>
                        </div>
                        <div>
                            <h3 class="font-semibold text-slate-800">{{ $budget['category'] }}</h3>
                            <p class="text-xs text-slate-400 capitalize">{{ $budget['period'] }} budget</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $badge[1] }}">
                            {{ $badge[0] }}
                        </span>
                        <form method="POST" action="{{ route('budgets.destroy', $budget['id']) }}"
                              x-data @submit.prevent="if(confirm('Remove this budget?')) $el.submit()">
                            @csrf @method('DELETE')
                            <button class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>

                {{-- Progress bar --}}
                <div class="h-3 bg-white/70 rounded-full overflow-hidden mb-2 border border-slate-100">
                    <div class="h-full {{ $barColor }} rounded-full transition-all duration-700"
                         style="width: {{ $pct }}%"></div>
                </div>

                <div class="flex items-center justify-between text-sm">
                    <span class="text-slate-600">
                        <span class="font-bold">KES {{ number_format($budget['spent'], 2) }}</span>
                        <span class="text-slate-400"> of KES {{ number_format($budget['limit'], 2) }}</span>
                    </span>
                    <span class="text-slate-500 text-xs font-medium">
                        {{ $budget['status'] === 'over'
                            ? 'KES ' . number_format(abs($budget['remaining']), 2) . ' over limit'
                            : 'KES ' . number_format($budget['remaining'], 2) . ' remaining' }}
                    </span>
                    <span class="font-bold text-slate-700">{{ $budget['percent'] }}%</span>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-100 p-12 text-center shadow-sm">
                <div class="w-12 h-12 rounded-2xl mx-auto mb-4 flex items-center justify-center" style="background: var(--brand)20">
                    <svg class="w-6 h-6" style="color: var(--brand)" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                </div>
                <p class="font-semibold text-slate-700">No budgets yet</p>
                <p class="text-sm text-slate-400 mt-1">Set spending limits by category using the form.</p>
            </div>
        @endforelse
    </div>

    {{-- ── Create budget form (1/3) ───────────────────────── --}}
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5 h-fit sticky top-24">
        <h3 class="font-semibold text-slate-800 mb-4">Set a Budget</h3>

        <form method="POST" action="{{ route('budgets.store') }}" class="space-y-4">
            @csrf

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1.5">Category</label>
                <select name="category_id" required
                        class="w-full text-sm border border-slate-200 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-violet-400 @error('category_id') border-rose-400 @enderror">
                    <option value="">Choose category</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
                @error('category_id') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1.5">Spending Limit (KES)</label>
                <div class="relative">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm">KES</span>
                    <input type="number" name="limit_amount" value="{{ old('limit_amount') }}"
                           placeholder="0.00" step="0.01" min="1" required
                           class="w-full text-sm border border-slate-200 rounded-xl pl-11 pr-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-violet-400 @error('limit_amount') border-rose-400 @enderror">
                </div>
                @error('limit_amount') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1.5">Period</label>
                <div class="grid grid-cols-3 gap-2" x-data="{ period: '{{ old('period', 'monthly') }}' }">
                    @foreach (['weekly', 'monthly', 'yearly'] as $p)
                        <label class="cursor-pointer">
                            <input type="radio" name="period" value="{{ $p }}" x-model="period" class="sr-only peer" {{ old('period', 'monthly') === $p ? 'checked' : '' }}>
                            <span class="block text-center text-xs font-semibold py-2 rounded-lg border transition
                                         peer-checked:border-violet-500 peer-checked:text-violet-700 peer-checked:bg-violet-50
                                         border-slate-200 text-slate-500 hover:border-slate-300 capitalize">
                                {{ $p }}
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('period') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <button type="submit"
                    class="w-full py-2.5 rounded-xl text-sm font-semibold text-white transition hover:opacity-90"
                    style="background: var(--brand)">
                Save Budget
            </button>
        </form>
    </div>

</div>
@endsection
