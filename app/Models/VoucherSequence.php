<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VoucherSequence extends Model
{
    protected $fillable = [
        'key',
        'next_number',
    ];

    protected function casts(): array
    {
        return [
            'next_number' => 'integer',
        ];
    }
}
