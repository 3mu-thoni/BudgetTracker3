@extends('layouts.app')
@section('title', 'Recurring Transactions')

@section('content')
<div class="grid grid-cols-3 gap-6">

    {{-- ── Rules list (2/3) ───────────────────────────────── --}}
    <div class="col-span-2 space-y-3">
        @forelse ($rules as $rule)
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4 flex items-center gap-4
                        {{ !$rule->is_active ? 'opacity-60' : '' }}">

                {{-- Icon dot --}}
                <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0"
                     style="background: {{ $rule->category->color }}20">
                    <span style="color: {{ $rule->category->color }}" class="font-bold text-sm">
                        {{ strtoupper(substr($rule->category->name, 0, 2)) }}
                    </span>
                </div>

                {{-- Info --}}
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2">
                        <h3 class="font-semibold text-slate-800 truncate">{{ $rule->title }}</h3>
                        <span class="text-xs px-2 py-0.5 rounded-full capitalize
                                     {{ $rule->type === 'income' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                            {{ $rule->type }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-400 mt-0.5">
                        {{ $rule->category->name }} ·
                        <span class="capitalize">{{ $rule->frequency }}</span> ·
                        Next: {{ $rule->next_run_at->format('d M Y') }}
                        @if ($rule->end_date)
                            · Until {{ $rule->end_date->format('d M Y') }}
                        @endif
                    </p>
                </div>

                {{-- Amount --}}
                <span class="font-bold text-sm flex-shrink-0 {{ $rule->type === 'income' ? 'text-emerald-600' : 'text-rose-600' }}">
                    {{ $rule->type === 'income' ? '+' : '-' }} KES {{ number_format($rule->amount, 2) }}
                </span>

                {{-- Actions --}}
                <div class="flex items-center gap-1 flex-shrink-0">
                    {{-- Toggle --}}
                    <form method="POST" action="{{ route('recurring.toggle', $rule) }}">
                        @csrf @method('PATCH')
                        <button type="submit"
                                title="{{ $rule->is_active ? 'Pause' : 'Activate' }}"
                                class="p-1.5 rounded-lg transition {{ $rule->is_active ? 'text-amber-500 hover:bg-amber-50' : 'text-emerald-500 hover:bg-emerald-50' }}">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                @if ($rule->is_active)
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                @else
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                @endif
                            </svg>
                        </button>
                    </form>

                    {{-- Delete --}}
                    <form method="POST" action="{{ route('recurring.destroy', $rule) }}"
                          x-data @submit.prevent="if(confirm('Delete this recurring rule?')) $el.submit()">
                        @csrf @method('DELETE')
                        <button class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-100 p-12 text-center shadow-sm">
                <p class="font-semibold text-slate-700">No recurring rules yet</p>
                <p class="text-sm text-slate-400 mt-1">Create one using the form to automate regular transactions.</p>
            </div>
        @endforelse
    </div>

    {{-- ── Create rule form (1/3) ─────────────────────────── --}}
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5 h-fit sticky top-24">
        <h3 class="font-semibold text-slate-800 mb-4">New Recurring Rule</h3>

        <form method="POST" action="{{ route('recurring.store') }}" class="space-y-4">
            @csrf

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1.5">Title *</label>
                <input type="text" name="title" value="{{ old('title') }}" placeholder="e.g. Netflix Subscription" required
                       class="w-full text-sm border border-slate-200 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-violet-400">
                @error('title') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1.5">Amount</label>
                    <input type="number" name="amount" value="{{ old('amount') }}" placeholder="0.00" step="0.01" min="0.01" required
                           class="w-full text-sm border border-slate-200 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-violet-400">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1.5">Type</label>
                    <select name="type" required class="w-full text-sm border border-slate-200 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-violet-400">
                        <option value="expense" {{ old('type') === 'expense' ? 'selected' : '' }}>Expense</option>
                        <option value="income"  {{ old('type') === 'income'  ? 'selected' : '' }}>Income</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1.5">Category</label>
                <select name="category_id" required class="w-full text-sm border border-slate-200 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-violet-400">
                    <option value="">Choose category</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1.5">Frequency</label>
                <div class="grid grid-cols-2 gap-2" x-data="{ freq: '{{ old('frequency', 'monthly') }}' }">
                    @foreach (['daily', 'weekly', 'monthly', 'yearly'] as $f)
                        <label class="cursor-pointer">
                            <input type="radio" name="frequency" value="{{ $f }}" x-model="freq" class="sr-only peer" {{ old('frequency', 'monthly') === $f ? 'checked' : '' }}>
                            <span class="block text-center text-xs font-semibold py-2 rounded-lg border transition
                                         peer-checked:border-violet-500 peer-checked:text-violet-700 peer-checked:bg-violet-50
                                         border-slate-200 text-slate-500 hover:border-slate-300 capitalize">
                                {{ $f }}
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1.5">Start Date</label>
                    <input type="date" name="start_date" value="{{ old('start_date', now()->toDateString()) }}" required
                           class="w-full text-sm border border-slate-200 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-violet-400">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1.5">End Date</label>
                    <input type="date" name="end_date" value="{{ old('end_date') }}"
                           class="w-full text-sm border border-slate-200 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-violet-400">
                    <p class="text-xs text-slate-400 mt-1">Optional</p>
                </div>
            </div>

            <button type="submit"
                    class="w-full py-2.5 rounded-xl text-sm font-semibold text-white transition hover:opacity-90"
                    style="background: var(--brand)">
                Create Rule
            </button>
        </form>
    </div>
</div>
@endsection
