<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DamageEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'voucher_no',
        'employee_id',
        'entry_date',
        'notes',
        'total_qty',
    ];

    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
            'total_qty' => 'integer',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(DamageEntryItem::class);
    }
}
