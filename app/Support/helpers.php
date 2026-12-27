<?php

use Carbon\Carbon;
use Illuminate\Http\Request;

if (! function_exists('money')) {
    function money(float|int|string|null $amount, bool $withSymbol = true): string
    {
        $value = number_format((float) $amount, 2);

        return $withSymbol ? 'Rs '.$value : $value;
    }
}

if (! function_exists('format_qty')) {
    function format_qty(float|int|string|null $qty): string
    {
        return number_format((float) $qty);
    }
}

if (! function_exists('format_dozen')) {
    /**
     * Format a dozens value (e.g. 2 or 0.8333) without trailing zeroes.
     */
    function format_dozen(float|int|string|null $value): string
    {
        $formatted = rtrim(rtrim(number_format((float) $value, 4, '.', ''), '0'), '.');

        return $formatted === '' || $formatted === '-0' ? '0' : $formatted;
    }
}

if (! function_exists('resolve_date_filter')) {
    /**
     * Resolve the index-page date filter.
     *
     * With no date parameters the default window is the last 7 days
     * (today - 6 days through today). Passing ?all=1 or clearing both
     * dates shows all records.
     *
     * @return array{from: ?string, to: ?string, all: bool, is_default: bool}
     */
    function resolve_date_filter(Request $request, ?string $defaultFrom = null, ?string $defaultTo = null): array
    {
        $today = Carbon::today();
        $defaultFrom ??= $today->copy()->subDays(6)->toDateString();
        $defaultTo ??= $today->toDateString();

        $from = $request->filled('from') ? (string) $request->query('from') : null;
        $to = $request->filled('to') ? (string) $request->query('to') : null;

        if ($from || $to) {
            return ['from' => $from, 'to' => $to, 'all' => false, 'is_default' => false];
        }

        if ($request->boolean('all') || $request->query->has('from') || $request->query->has('to')) {
            return ['from' => null, 'to' => null, 'all' => true, 'is_default' => false];
        }

        return ['from' => $defaultFrom, 'to' => $defaultTo, 'all' => false, 'is_default' => true];
    }
}

if (! function_exists('apply_date_filter')) {
    function apply_date_filter($query, string $column, ?string $from, ?string $to): void
    {
        if ($from) {
            $query->whereDate($column, '>=', $from);
        }

        if ($to) {
            $query->whereDate($column, '<=', $to);
        }
    }
}

if (! function_exists('display_date')) {
    function display_date($date, string $format = 'd M Y'): string
    {
        if (! $date) {
            return '—';
        }

        return Carbon::parse($date)->format($format);
    }
}

if (! function_exists('initials')) {
    function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $first = $parts[0] ?? '';
        $last = count($parts) > 1 ? end($parts) : '';

        return strtoupper(substr($first, 0, 1).substr($last, 0, 1));
    }
}

if (! function_exists('amount_in_words')) {
    function amount_in_words(float|int|string|null $amount): string
    {
        $amount = round((float) $amount, 2);
        $rupees = (int) floor($amount);
        $paisa = (int) round(($amount - $rupees) * 100);

        $words = number_to_words_pk($rupees).' Rupees';

        if ($paisa > 0) {
            $words .= ' and '.number_to_words_pk($paisa).' Paisa';
        }

        return $words.' Only';
    }
}

if (! function_exists('number_to_words_pk')) {
    function number_to_words_pk(int $number): string
    {
        $ones = [
            0 => 'Zero', 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four',
            5 => 'Five', 6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine',
            10 => 'Ten', 11 => 'Eleven', 12 => 'Twelve', 13 => 'Thirteen',
            14 => 'Fourteen', 15 => 'Fifteen', 16 => 'Sixteen',
            17 => 'Seventeen', 18 => 'Eighteen', 19 => 'Nineteen',
        ];

        $tens = [
            2 => 'Twenty', 3 => 'Thirty', 4 => 'Forty', 5 => 'Fifty',
            6 => 'Sixty', 7 => 'Seventy', 8 => 'Eighty', 9 => 'Ninety',
        ];

        $twoDigits = function (int $n) use ($ones, $tens): string {
            if ($n < 20) {
                return $ones[$n];
            }

            $t = intdiv($n, 10);
            $r = $n % 10;

            return $tens[$t].($r > 0 ? ' '.$ones[$r] : '');
        };

        if ($number < 0) {
            return 'Minus '.number_to_words_pk(abs($number));
        }

        if ($number === 0) {
            return 'Zero';
        }

        if ($number >= 10000000) {
            $crore = intdiv($number, 10000000);
            $remainder = $number % 10000000;

            return number_to_words_pk($crore).' Crore'.($remainder > 0 ? ' '.number_to_words_pk($remainder) : '');
        }

        if ($number >= 100000) {
            $lakh = intdiv($number, 100000);
            $remainder = $number % 100000;

            return number_to_words_pk($lakh).' Lakh'.($remainder > 0 ? ' '.number_to_words_pk($remainder) : '');
        }

        if ($number >= 1000) {
            $thousand = intdiv($number, 1000);
            $remainder = $number % 1000;

            return number_to_words_pk($thousand).' Thousand'.($remainder > 0 ? ' '.number_to_words_pk($remainder) : '');
        }

        if ($number >= 100) {
            $hundred = intdiv($number, 100);
            $remainder = $number % 100;

            return number_to_words_pk($hundred).' Hundred'.($remainder > 0 ? ' '.$twoDigits($remainder) : '');
        }

        return $twoDigits($number);
    }
}
