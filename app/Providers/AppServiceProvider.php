<?php

namespace App\Providers;

use App\Models\Budget;
use App\Models\Category;
use App\Models\RecurringRule;
use App\Models\Transaction;
use App\Policies\BudgetPolicy;
use App\Policies\CategoryPolicy;
use App\Policies\RecurringRulePolicy;
use App\Policies\TransactionPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Gate::policy(Transaction::class,   TransactionPolicy::class);
        Gate::policy(Budget::class,        BudgetPolicy::class);
        Gate::policy(Category::class,      CategoryPolicy::class);
        Gate::policy(RecurringRule::class, RecurringRulePolicy::class);
    }
}