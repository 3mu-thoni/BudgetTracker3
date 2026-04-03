@extends('layouts.app')
@section('title', isset($transaction) ? 'Edit Transaction' : 'Add Transaction')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-8">

        <div class="mb-6">
            <h2 class="font-display text-lg font-bold text-slate-900">
                {{ isset($transaction) ? 'Edit Transaction' : 'New Transaction' }}
            </h2>
            <p class="text-sm text-slate-400 mt-1">
                {{ isset($transaction) ? 'Update the details below.' : 'Record an income or expense.' }}
            </p>
        </div>

        <form method="POST"
              action="{{ isset($transaction) ? route('transactions.update', $transaction) : route('transactions.store') }}"
              enctype="multipart/form-data"
              x-data="{ type: '{{ old('type', $transaction->type ?? 'expense') }}' }">
            @csrf
            @if (isset($transaction)) @method('PUT') @endif

            {{-- Type toggle --}}
            <div class="mb-6">
                <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-2">Type</label>
                <div class="inline-flex rounded-xl border border-slate-200 p-1 bg-slate-50">
                    <button type="button"
                            @click="type = 'expense'"
                            :class="type === 'expense' ? 'bg-rose-500 text-white shadow-sm' : 'text-slate-500 hover:text-slate-700'"
                            class="px-5 py-2 rounded-lg text-sm font-semibold transition-all">
                        Expense
                    </button>
                    <button type="button"
                            @click="type = 'income'"
                            :class="type === 'income' ? 'bg-emerald-500 text-white shadow-sm' : 'text-slate-500 hover:text-slate-700'"
                            class="px-5 py-2 rounded-lg text-sm font-semibold transition-all">
                        Income
                    </button>
                </div>
                <input type="hidden" name="type" :value="type">
            </div>

            {{-- Title + Amount --}}
            <div class="grid grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1.5">Title *</label>
                    <input type="text" name="title" value="{{ old('title', $transaction->title ?? '') }}"
                           placeholder="e.g. Grocery shopping"
                           class="w-full text-sm border border-slate-200 rounded-xl px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-violet-400 @error('title') border-rose-400 @enderror">
                    @error('title') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1.5">Amount (KES) *</label>
                    <div class="relative">
                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm">KES</span>
                        <input type="number" name="amount" value="{{ old('amount', $transaction->amount ?? '') }}"
                               placeholder="0.00" step="0.01" min="0.01"
                               class="w-full text-sm border border-slate-200 rounded-xl pl-12 pr-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-violet-400 @error('amount') border-rose-400 @enderror">
                    </div>
                    @error('amount') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Category + Date --}}
            <div class="grid grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1.5">Category *</label>
                    <select name="category_id"
                            class="w-full text-sm border border-slate-200 rounded-xl px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-violet-400 @error('category_id') border-rose-400 @enderror">
                        <option value="">Select a category</option>
                        @foreach ($categories->groupBy('type') as $type => $group)
                            <optgroup label="{{ ucfirst($type) }}">
                                @foreach ($group as $cat)
                                    <option value="{{ $cat->id }}" {{ old('category_id', $transaction->category_id ?? '') == $cat->id ? 'selected' : '' }}>
                                        {{ $cat->name }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @error('category_id') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1.5">Date *</label>
                    <input type="date" name="date"
                           value="{{ old('date', isset($transaction) ? $transaction->date->toDateString() : now()->toDateString()) }}"
                           class="w-full text-sm border border-slate-200 rounded-xl px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-violet-400 @error('date') border-rose-400 @enderror">
                    @error('date') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Notes --}}
            <div class="mb-4">
                <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1.5">Notes</label>
                <textarea name="notes" rows="3" placeholder="Optional description…"
                          class="w-full text-sm border border-slate-200 rounded-xl px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-violet-400 resize-none">{{ old('notes', $transaction->notes ?? '') }}</textarea>
            </div>

            {{-- Attachment (create only) --}}
            @unless(isset($transaction))
            <div class="mb-6">
                <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1.5">Attachment</label>
                <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.pdf"
                       class="text-sm text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-violet-50 file:text-violet-700 hover:file:bg-violet-100 transition">
                <p class="text-xs text-slate-400 mt-1">JPG, PNG or PDF, max 5MB</p>
            </div>
            @endunless

            {{-- Actions --}}
            <div class="flex items-center gap-3 pt-2">
                <button type="submit"
                        class="flex-1 py-2.5 rounded-xl text-sm font-semibold text-white transition hover:opacity-90"
                        style="background: var(--brand)">
                    {{ isset($transaction) ? 'Save Changes' : 'Add Transaction' }}
                </button>
                <a href="{{ route('transactions.index') }}"
                   class="flex-1 py-2.5 rounded-xl text-sm font-semibold text-slate-600 border border-slate-200 text-center hover:bg-slate-50 transition">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
