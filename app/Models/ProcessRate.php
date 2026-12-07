<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProcessRate extends Model
{
    use HasFactory;

    protected $fillable = [
        'article_id',
        'process_id',
        'rate_std',
        'rate_plus',
    ];

    protected function casts(): array
    {
        return [
            'rate_std' => 'decimal:2',
            'rate_plus' => 'decimal:2',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function process(): BelongsTo
    {
        return $this->belongsTo(Process::class);
    }
}
