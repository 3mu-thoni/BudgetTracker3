<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\RecurringRule;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RecurringRuleController extends Controller
{
    public function index(Request $request)
    {
        $rules = RecurringRule::where('user_id', $request->user()->id)
            ->with('category')
            ->orderByDesc('is_active')
            ->orderBy('next_run_at')
            ->get();

        $categories = Category::forUser($request->user()->id)
            ->orderBy('name')
            ->get();

        return view('recurring.index', compact('rules', 'categories'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'       => 'required|string|max:255',
            'amount'      => 'required|numeric|min:0.01',
            'type'        => 'required|in:income,expense',
            'category_id' => [
                'required',
                Rule::exists('categories', 'id')->where('user_id', $request->user()->id),
            ],
            'frequency'  => 'required|in:daily,weekly,monthly,yearly',
            'start_date' => 'required|date',
            'end_date'   => 'nullable|date|after:start_date',
            'notes'      => 'nullable|string|max:1000',
        ]);

        $data['user_id']     = $request->user()->id;
        $data['next_run_at'] = $data['start_date'];

        RecurringRule::create($data);

        return back()->with('success', 'Recurring rule created.');
    }

    public function toggle(RecurringRule $rule)
    {
        $this->authorize('update', $rule);
        $rule->update(['is_active' => ! $rule->is_active]);
        return back()->with('success', $rule->is_active ? 'Rule activated.' : 'Rule paused.');
    }

    public function destroy(RecurringRule $rule)
    {
        $this->authorize('delete', $rule);
        $rule->delete();
        return back()->with('success', 'Recurring rule deleted.');
    }
}