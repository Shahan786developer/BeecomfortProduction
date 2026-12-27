<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Color extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'hex_code',
        'text_color',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function productionItems(): HasMany
    {
        return $this->hasMany(ProductionEntryItem::class);
    }

    public function damageItems(): HasMany
    {
        return $this->hasMany(DamageEntryItem::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function getBadgeStyleAttribute(): string
    {
        return "background-color: {$this->hex_code}; color: {$this->text_color};";
    }
}
