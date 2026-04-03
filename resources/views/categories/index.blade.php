@extends('layouts.app')
@section('title', 'Categories')

@section('content')

@if (session('error'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
         class="mb-4 flex items-center gap-3 px-4 py-3 bg-rose-50 border border-rose-200 rounded-xl text-sm text-rose-800">
        <svg class="w-4 h-4 text-rose-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        {{ session('error') }}
    </div>
@endif

<div class="grid grid-cols-3 gap-6">

    <div class="col-span-2">
        @foreach (['expense' => 'Expense Categories', 'income' => 'Income Categories'] as $type => $label)
            <h2 class="text-xs font-bold uppercase tracking-widest text-slate-400 mb-3 {{ $loop->first ? '' : 'mt-6' }}">
                {{ $label }}
            </h2>
            <div class="grid grid-cols-2 gap-3">
                @php $filtered = $categories->where('type', $type); @endphp
                @forelse ($filtered as $cat)
                    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4 flex items-center justify-between group">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl flex items-center justify-center"
                                 style="background: {{ $cat->color }}22">
                                <span class="w-3 h-3 rounded-full" style="background: {{ $cat->color }}"></span>
                            </div>
                            <div>
                                <p class="font-semibold text-slate-800 text-sm">{{ $cat->name }}</p>
                                <p class="text-xs text-slate-400">{{ $cat->transactions_count }} transaction{{ $cat->transactions_count !== 1 ? 's' : '' }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-1 opacity-0 group-hover:opacity-100 transition">
                            <a href="{{ route('categories.edit', $cat) }}"
                               class="p-1.5 rounded-lg text-slate-400 hover:text-violet-600 hover:bg-violet-50 transition" title="Edit">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                            </a>
                            @if (!$cat->is_default)
                                <form method="POST" action="{{ route('categories.destroy', $cat) }}"
                                      x-data @submit.prevent="if(confirm('Delete this category?')) $el.submit()">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition" title="Delete">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    </button>
                                </form>
                            @else
                                <span class="px-2 py-1 text-xs text-slate-300 italic">default</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="col-span-2 bg-white rounded-2xl border border-slate-100 p-6 text-center text-sm text-slate-400">
                        No {{ $type }} categories yet.
                    </div>
                @endforelse
            </div>
        @endforeach
    </div>

    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5 h-fit sticky top-24">
        <h3 class="font-semibold text-slate-800 mb-4">New Category</h3>
        <form method="POST" action="{{ route('categories.store') }}" class="space-y-4"
              x-data="{ color: '{{ old('color', '#6C47FF') }}' }">
            @csrf
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1.5">Name *</label>
                <input type="text" name="name" value="{{ old('name') }}" placeholder="e.g. Groceries" required
                       class="w-full text-sm border border-slate-200 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-violet-400">
                @error('name') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1.5">Type</label>
                <div class="grid grid-cols-2 gap-2" x-data="{ t: '{{ old('type', 'expense') }}' }">
                    <label class="cursor-pointer">
                        <input type="radio" name="type" value="expense" x-model="t" class="sr-only peer" {{ old('type','expense')==='expense'?'checked':'' }}>
                        <span class="block text-center text-xs font-semibold py-2 rounded-lg border transition peer-checked:border-rose-400 peer-checked:text-rose-700 peer-checked:bg-rose-50 border-slate-200 text-slate-500">Expense</span>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="type" value="income" x-model="t" class="sr-only peer" {{ old('type')==='income'?'checked':'' }}>
                        <span class="block text-center text-xs font-semibold py-2 rounded-lg border transition peer-checked:border-emerald-400 peer-checked:text-emerald-700 peer-checked:bg-emerald-50 border-slate-200 text-slate-500">Income</span>
                    </label>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1.5">Color</label>
                <div class="flex items-center gap-3">
                    <input type="color" x-model="color" class="w-10 h-10 rounded-xl border border-slate-200 cursor-pointer p-0.5">
                    <div class="flex-1 grid grid-cols-6 gap-1.5">
                        @foreach (['#6C47FF','#10b981','#f43f5e','#f59e0b','#3b82f6','#ec4899','#14b8a6','#8b5cf6','#ef4444','#06b6d4','#84cc16','#f97316'] as $c)
                            <button type="button" @click="color = '{{ $c }}'"
                                    :class="color === '{{ $c }}' ? 'border-slate-600 scale-110' : 'border-transparent'"
                                    class="w-6 h-6 rounded-full border-2 transition hover:scale-110"
                                    style="background: {{ $c }}"></button>
                        @endforeach
                    </div>
                </div>
                <input type="hidden" name="color" :value="color">
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl text-sm font-semibold text-white transition hover:opacity-90" style="background: var(--brand)">
                Create Category
            </button>
        </form>
    </div>
</div>
@endsection