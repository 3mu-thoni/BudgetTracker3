<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudgetAlert extends Model
{
    protected $fillable = ['budget_id', 'threshold_percent', 'notified', 'notified_at'];

    protected $casts = [
        'notified'     => 'boolean',
        'notified_at'  => 'datetime',
    ];

    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }
}
