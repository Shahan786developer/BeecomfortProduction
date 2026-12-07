<?php

namespace App\Services;

use App\Models\VoucherSequence;

class VoucherNumberService
{
    public function next(string $key, string $prefix): string
    {
        $sequence = VoucherSequence::where('key', $key)->lockForUpdate()->first();

        if (! $sequence) {
            VoucherSequence::create([
                'key' => $key,
                'next_number' => 2,
            ]);

            return sprintf('%s-%05d', $prefix, 1);
        }

        $number = $sequence->next_number;
        $sequence->update(['next_number' => $number + 1]);

        return sprintf('%s-%05d', $prefix, $number);
    }
}
