<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\BudgetAlert;
use App\Models\Category;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BudgetController extends Controller

{     use AuthorizesRequests;

    public function index(Request $request)
    {
        $user = $request->user();

$budgets = Budget::where('user_id', $user->id)
        ->with(['category', 'alerts'])
        ->get()
        ->map(function (Budget $b) {
            return [
                'id'       => $b->id,
                'category' => $b->category->name,
                'color'    => $b->category->color ?? '#6C47FF',
                'icon'     => $b->category->icon ?? 'circle',
                'limit'    => (float) $b->limit_amount,
                'spent'    => $b->spent_amount,
                'percent'  => $b->percent_used,
                'remaining'=> $b->remaining,
                'status'   => $b->status,
                'period'   => $b->period,
            ];
            })
        ->values();
       // ->toArray();

    $categories = Category::forUser($user->id)
        ->where('type', 'expense')
        ->orderBy('name')
        ->get();
        

        return view('budgets.index', compact('budgets', 'categories'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category_id'  => ['required', Rule::exists('categories', 'id')->where('user_id', $request->user()->id)],
            'limit_amount' => 'required|numeric|min:1',
            'period'       => 'required|in:weekly,monthly,yearly',
        ]);

        $data['user_id'] = $request->user()->id;

        Budget::updateOrCreate(
            ['user_id' => $data['user_id'], 'category_id' => $data['category_id'], 'period' => $data['period']],
            ['limit_amount' => $data['limit_amount'], 'is_active' => true]
        );

        return back()->with('success', 'Budget saved.');
    }

    public function update(Request $request, Budget $budget)
    {
        $this->authorize('update', $budget);

        $data = $request->validate([
            'limit_amount' => 'required|numeric|min:1',
            'period'       => 'required|in:weekly,monthly,yearly',
        ]);

        $budget->update($data);
        return back()->with('success', 'Budget updated.');
    }

    public function destroy(Budget $budget)
    {
        $this->authorize('delete', $budget);
        $budget->delete();
        return back()->with('success', 'Budget removed.');
    }
}
