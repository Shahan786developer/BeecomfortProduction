<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'cnic',
        'phone',
        'age',
        'designation',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'age' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function productionEntries(): HasMany
    {
        return $this->hasMany(ProductionEntry::class);
    }

    public function cashPayments(): HasMany
    {
        return $this->hasMany(CashPayment::class);
    }

    public function damageEntries(): HasMany
    {
        return $this->hasMany(DamageEntry::class);
    }

    public function ledgers(): HasMany
    {
        return $this->hasMany(EmployeeLedger::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function getInitialsAttribute(): string
    {
        return initials($this->name);
    }
}
