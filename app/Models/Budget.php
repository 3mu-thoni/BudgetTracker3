<?php

namespace App\Models;

use App\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class Budget extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'category_id', 'limit_amount', 'period', 'is_active',
    ];

    protected $casts = [
        'limit_amount' => 'decimal:2',
        'is_active'    => 'boolean',
    ];

    /* ── Relationships ────────────────────────────────────── */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(BudgetAlert::class);
    }

    /* ── Computed helpers ─────────────────────────────────── */

    public function getPeriodDatesAttribute(): array
    {
        $now = Carbon::now();

        return match ($this->period) {
            'weekly'  => [$now->startOfWeek()->toDateString(), $now->endOfWeek()->toDateString()],
            'monthly' => [$now->startOfMonth()->toDateString(), $now->endOfMonth()->toDateString()],
            'yearly'  => [$now->startOfYear()->toDateString(), $now->endOfYear()->toDateString()],
        };
    }

    public function getSpentAmountAttribute(): float
    {
        [$start, $end] = $this->period_dates;

        return (float) Transaction::forUser($this->user_id)
            ->expense()
            ->where('category_id', $this->category_id)
            ->forPeriod($start, $end)
            ->sum('amount');
    }

    public function getPercentUsedAttribute(): float
    {
        if ($this->limit_amount == 0) return 0;
        return round(($this->spent_amount / $this->limit_amount) * 100, 1);
    }

    public function getRemainingAttribute(): float
    {
        return max(0, $this->limit_amount - $this->spent_amount);
    }

    public function getStatusAttribute(): string
    {
        return match (true) {
            $this->percent_used >= 100 => 'over',
            $this->percent_used >= 80  => 'warning',
            default                    => 'ok',
        };
    }
}
