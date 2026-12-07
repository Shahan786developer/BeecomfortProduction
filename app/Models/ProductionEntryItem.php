<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionEntryItem extends Model
{
    use HasFactory;

    public const SIZES = ['32', '34', '36', '38', '40', '42', '44', '46', '48', '50'];

    public const STD_SIZES = ['32', '34', '36', '38', '40', '42'];

    public const PLUS_SIZES = ['44', '46', '48', '50'];

    protected $fillable = [
        'production_entry_id',
        'article_id',
        'color_id',
        'rate_std',
        'rate_plus',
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
        'std_qty',
        'plus_qty',
        'total_qty',
        'amount',
    ];

    protected function casts(): array
    {
        return [
            'rate_std' => 'decimal:2',
            'rate_plus' => 'decimal:2',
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
            'std_qty' => 'integer',
            'plus_qty' => 'integer',
            'total_qty' => 'integer',
            'amount' => 'decimal:2',
        ];
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(ProductionEntry::class, 'production_entry_id');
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
