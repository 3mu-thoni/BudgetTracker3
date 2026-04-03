<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class RecurringRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'category_id', 'title', 'notes',
        'amount', 'type', 'frequency', 'start_date',
        'end_date', 'next_run_at', 'is_active',
    ];

    protected $casts = [
        'amount'      => 'decimal:2',
        'start_date'  => 'date',
        'end_date'    => 'date',
        'next_run_at' => 'date',
        'is_active'   => 'boolean',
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

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /* ── Helpers ──────────────────────────────────────────── */

    public function computeNextRun(): Carbon
    {
        $base = $this->next_run_at ?? Carbon::now();

        return match ($this->frequency) {
            'daily'   => $base->addDay(),
            'weekly'  => $base->addWeek(),
            'monthly' => $base->addMonth(),
            'yearly'  => $base->addYear(),
        };
    }

    /**
     * Fire the rule: create a transaction, advance next_run_at.
     */
    public function fire(): Transaction
    {
        $transaction = Transaction::create([
            'user_id'           => $this->user_id,
            'category_id'       => $this->category_id,
            'recurring_rule_id' => $this->id,
            'title'             => $this->title,
            'notes'             => $this->notes,
            'amount'            => $this->amount,
            'type'              => $this->type,
            'date'              => $this->next_run_at->toDateString(),
        ]);

        $next = $this->computeNextRun();

        $this->update([
            'next_run_at' => $next,
            'is_active'   => $this->end_date ? $next->lte($this->end_date) : true,
        ]);

        return $transaction;
    }

    /* ── Scopes ───────────────────────────────────────────── */

    public function scopeDue($query)
    {
        return $query->where('is_active', true)
                     ->whereDate('next_run_at', '<=', now());
    }
}
