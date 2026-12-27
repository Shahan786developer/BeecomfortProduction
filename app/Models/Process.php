<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Process extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function productionEntries(): HasMany
    {
        return $this->hasMany(ProductionEntry::class);
    }

    public function rates(): HasMany
    {
        return $this->hasMany(ProcessRate::class);
    }

    public function getPrefixAttribute(): string
    {
        return match ($this->slug) {
            'cutting' => 'CUT',
            'ruff' => 'RUF',
            'complete' => 'CMP',
            'packing' => 'PKG',
            default => strtoupper(substr($this->slug, 0, 3)),
        };
    }
}
