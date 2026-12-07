<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class EmployeeLedger extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'entry_date',
        'type',
        'amount',
        'description',
        'reference_type',
        'reference_id',
    ];

    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeCredit(Builder $query): Builder
    {
        return $query->where('type', 'credit');
    }

    public function scopeDebit(Builder $query): Builder
    {
        return $query->where('type', 'debit');
    }

    public function getIsCreditAttribute(): bool
    {
        return $this->type === 'credit';
    }
}
