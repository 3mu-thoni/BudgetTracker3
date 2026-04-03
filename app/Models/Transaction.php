<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'category_id', 'recurring_rule_id',
        'title', 'notes', 'amount', 'type', 'date', 'attachment',
    ];

    protected $casts = [
        'date'   => 'date',
        'amount' => 'decimal:2',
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

    public function recurringRule(): BelongsTo
    {
        return $this->belongsTo(RecurringRule::class);
    }

    /* ── Scopes ───────────────────────────────────────────── */

    public function scopeIncome($query)
{
    return $query->where('type', '=', 'income');
}

public function scopeExpense($query)
{
    return $query->where('type', '=', 'expense');
}

public function scopeForPeriod($query, string $start, string $end)
{
    return $query->whereBetween('date', [$start, $end]);
}

public function scopeForUser($query, int $userId)
{
    return $query->where('user_id', '=', $userId);
}


    /* ── Helpers ──────────────────────────────────────────── */

    public function getIsExpenseAttribute(): bool
    {
        return $this->type === 'expense';
    }

    public function getSignedAmountAttribute(): string
    {
        return ($this->type === 'expense' ? '-' : '+') . number_format($this->amount, 2);
    }
}
