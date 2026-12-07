<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductionEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'voucher_no',
        'process_id',
        'employee_id',
        'entry_date',
        'notes',
        'total_std_qty',
        'total_plus_qty',
        'total_qty',
        'total_amount',
    ];

    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
            'total_std_qty' => 'integer',
            'total_plus_qty' => 'integer',
            'total_qty' => 'integer',
            'total_amount' => 'decimal:2',
        ];
    }

    public function process(): BelongsTo
    {
        return $this->belongsTo(Process::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ProductionEntryItem::class);
    }

    public function getIsRuffAttribute(): bool
    {
        return $this->process?->slug === 'ruff';
    }

    public function getProcessNameAttribute(): string
    {
        return $this->process?->name ?? '—';
    }
}
