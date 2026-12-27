<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DamageEntryItem extends Model
{
    use HasFactory;

    public const SIZES = ProductionEntryItem::SIZES;

    public const STD_SIZES = ProductionEntryItem::STD_SIZES;

    public const PLUS_SIZES = ProductionEntryItem::PLUS_SIZES;

    protected $fillable = [
        'damage_entry_id',
        'article_id',
        'color_id',
        'size_32',
        'size_34',
        'size_36',
        'size_38',
        'size_40',
        'size_42',
        'size_44',
        'size_46',
        'size_48',
        'size_50',
        'total_qty',
    ];

    protected function casts(): array
    {
        return [
            'size_32' => 'integer',
            'size_34' => 'integer',
            'size_36' => 'integer',
            'size_38' => 'integer',
            'size_40' => 'integer',
            'size_42' => 'integer',
            'size_44' => 'integer',
            'size_46' => 'integer',
            'size_48' => 'integer',
            'size_50' => 'integer',
            'total_qty' => 'integer',
        ];
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(DamageEntry::class, 'damage_entry_id');
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function color(): BelongsTo
    {
        return $this->belongsTo(Color::class);
    }
}
