<?php

namespace App\Support;

/**
 * Pure-PHP fallback for Laravel's Number formatting when ext-intl is unavailable.
 */
class NumberFormatterFallback
{
    public const int TYPE_DEFAULT = 0;

    public const int TYPE_INT32 = 1;

    public const int TYPE_INT64 = 2;

    public const int TYPE_DOUBLE = 3;

    /**
     * @var array<string, string>
     */
    private const array BENGALI_DIGITS = [
        '0' => '০',
        '1' => '১',
        '2' => '২',
        '3' => '৩',
        '4' => '৪',
        '5' => '৫',
        '6' => '৬',
        '7' => '৭',
        '8' => '৮',
        '9' => '৯',
    ];

    /**
     * @var array<string, string>
     */
    private const array CURRENCY_SYMBOLS = [
        'USD' => '$',
        'EUR' => '€',
        'GBP' => '£',
        'JPY' => '¥',
        'INR' => '₹',
    ];

    /**
     * Format the given number according to the requested locale and precision.
     */
    public static function format(
        int|float $number,
        ?int $precision = null,
        ?int $maxPrecision = null,
        string $locale = 'en',
    ): string|false {
        if (is_nan($number)) {
            return 'NaN';
        }

        if (is_infinite($number)) {
            return $number < 0 ? '-∞' : '∞';
        }

        $isNegative = $number < 0;
        $raw = self::formatUnsignedDecimal(abs((float) $number), $precision, $maxPrecision);

        return self::formatDecimalString($raw, $isNegative, $locale);
    }

    /**
     * Parse a formatted numeric string into an int or float.
     */
    public static function parse(string $string, ?int $type = self::TYPE_DOUBLE, string $locale = 'en'): int|float|false
    {
        $asciiDigits = array_flip(self::BENGALI_DIGITS);
        $normalized = strtr(trim($string), $asciiDigits);
        $normalized = str_replace(["\u{2212}", "\u{2013}"], '-', $normalized);
        $normalized = str_replace([',', ' ', "\u{00A0}", "\u{202F}"], '', $normalized);

        if (preg_match('/^[-+]?(?:\d+\.?\d*|\.\d+)$/', $normalized) !== 1) {
            return false;
        }

        if ($type === self::TYPE_INT32 || $type === self::TYPE_INT64) {
            return (int) $normalized;
        }

        return (float) $normalized;
    }

    /**
     * Convert the given number to its currency representation.
     */
    public static function currency(
        int|float $number,
        string $currency = 'USD',
        string $locale = 'en',
        ?int $precision = null,
    ): string|false {
        if (is_nan($number) || is_infinite($number)) {
            return self::format($number, locale: $locale);
        }

        $decimals = $precision !== null ? max(0, $precision) : 2;
        $code = strtoupper($currency !== '' ? $currency : 'USD');

        $isNegative = $number < 0;
        $raw = number_format(abs((float) $number), $decimals, '.', '');
        if (preg_match('/^0(?:\.0+)?$/', $raw) === 1) {
            $isNegative = false;
        }

        $formattedAmount = self::formatDecimalString($raw, false, $locale);
        $prefix = $isNegative ? '-' : '';

        if (self::isBanglaLocale($locale)) {
            if ($code === 'BDT') {
                return $prefix.$formattedAmount.'৳';
            }

            $banglaSymbol = $code === 'USD' ? 'US$' : (self::CURRENCY_SYMBOLS[$code] ?? $code);

            return $prefix.$formattedAmount."\u{00A0}".$banglaSymbol;
        }

        if (isset(self::CURRENCY_SYMBOLS[$code])) {
            return $prefix.self::CURRENCY_SYMBOLS[$code].$formattedAmount;
        }

        return $prefix.$code."\u{00A0}".$formattedAmount;
    }

    /**
     * Convert the given number to its percentage representation.
     */
    public static function percentage(
        int|float $number,
        int $precision = 0,
        ?int $maxPrecision = null,
        string $locale = 'en',
    ): string|false {
        $formatted = self::format($number, $precision, $maxPrecision, $locale);

        if ($formatted === false) {
            return false;
        }

        return $formatted.'%';
    }

    /**
     * Convert the given number to ordinal form.
     */
    public static function ordinal(int|float $number, string $locale = 'en'): string|false
    {
        if (! is_finite((float) $number)) {
            return self::format($number, locale: $locale);
        }

        $intValue = (int) $number;

        if (self::isBanglaLocale($locale)) {
            return self::format($intValue, locale: $locale);
        }

        $absMod100 = abs($intValue) % 100;
        if ($absMod100 >= 11 && $absMod100 <= 13) {
            $suffix = 'th';
        } else {
            $suffix = match (abs($intValue) % 10) {
                1 => 'st',
                2 => 'nd',
                3 => 'rd',
                default => 'th',
            };
        }

        return $intValue.$suffix;
    }

    /**
     * Spell out the given number in words.
     */
    public static function spell(
        int|float $number,
        string $locale = 'en',
        ?int $after = null,
        ?int $until = null,
    ): string|false {
        if ($after !== null && $number <= $after) {
            return self::format($number, locale: $locale);
        }

        if ($until !== null && $number >= $until) {
            return self::format($number, locale: $locale);
        }

        if (! is_finite((float) $number)) {
            return self::format($number, locale: $locale);
        }

        if (self::isBanglaLocale($locale)) {
            return self::format($number, locale: $locale);
        }

        $plain = is_float($number)
            ? self::trimTrailingDecimalZeros(number_format($number, 10, '.', ''))
            : (string) $number;
        $parts = explode('.', $plain, 2);
        $words = self::spellInteger((int) $parts[0]);

        if (isset($parts[1]) && $parts[1] !== '') {
            $digitWords = [];
            foreach (str_split($parts[1]) as $digit) {
                $digitWords[] = self::spellInteger((int) $digit);
            }

            $words .= ' point '.implode(' ', $digitWords);
        }

        return $words;
    }

    /**
     * Spell out the given number in ordinal words.
     */
    public static function spellOrdinal(int|float $number, string $locale = 'en'): string|false
    {
        if (! is_finite((float) $number)) {
            return self::format($number, locale: $locale);
        }

        if (self::isBanglaLocale($locale)) {
            return self::format($number, locale: $locale);
        }

        $intValue = (int) $number;
        $cardinal = self::spellInteger($intValue);

        $irregular = [
            'one' => 'first',
            'two' => 'second',
            'three' => 'third',
            'five' => 'fifth',
            'eight' => 'eighth',
            'nine' => 'ninth',
            'twelve' => 'twelfth',
        ];

        $spacePos = strrpos($cardinal, ' ');
        $hyphenPos = strrpos($cardinal, '-');
        $lastDelimiterPos = max(
            $spacePos !== false ? $spacePos : -1,
            $hyphenPos !== false ? $hyphenPos : -1,
        );

        if ($lastDelimiterPos >= 0) {
            $prefix = substr($cardinal, 0, $lastDelimiterPos + 1);
            $lastWord = substr($cardinal, $lastDelimiterPos + 1);
        } else {
            $prefix = '';
            $lastWord = $cardinal;
        }

        if (isset($irregular[$lastWord])) {
            return $prefix.$irregular[$lastWord];
        }

        if (str_ends_with($lastWord, 'y')) {
            return $prefix.substr($lastWord, 0, -1).'ieth';
        }

        return $prefix.$lastWord.'th';
    }

    private static function formatDecimalString(string $raw, bool $isNegative, string $locale): string
    {
        if (preg_match('/^0(?:\.0+)?$/', $raw) === 1) {
            $isNegative = false;
        }

        $parts = explode('.', $raw, 2);
        $integerPart = self::groupDigits($parts[0], $locale);
        $formatted = isset($parts[1]) && $parts[1] !== ''
            ? $integerPart.'.'.$parts[1]
            : $integerPart;

        if ($isNegative) {
            $formatted = '-'.$formatted;
        }

        return self::isBanglaLocale($locale)
            ? strtr($formatted, self::BENGALI_DIGITS)
            : $formatted;
    }

    private static function formatUnsignedDecimal(float $absNumber, ?int $precision, ?int $maxPrecision): string
    {
        if ($maxPrecision !== null) {
            $formatted = number_format($absNumber, max(0, $maxPrecision), '.', '');

            return self::trimTrailingDecimalZeros($formatted);
        }

        if ($precision !== null) {
            return number_format($absNumber, max(0, $precision), '.', '');
        }

        // Match ICU's default decimal formatter behavior (up to 3 fractional digits without trailing zeros).
        return self::trimTrailingDecimalZeros(number_format($absNumber, 3, '.', ''));
    }

    private static function trimTrailingDecimalZeros(string $value): string
    {
        if (! str_contains($value, '.')) {
            return $value;
        }

        return rtrim(rtrim($value, '0'), '.');
    }

    private static function groupDigits(string $digits, string $locale): string
    {
        if (strlen($digits) <= 3) {
            return $digits;
        }

        if (self::isBanglaLocale($locale)) {
            $lastThree = substr($digits, -3);
            $leading = substr($digits, 0, -3);
            $groupedLeading = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $leading) ?? $leading;

            return $groupedLeading.','.$lastThree;
        }

        return preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $digits) ?? $digits;
    }

    private static function isBanglaLocale(string $locale): bool
    {
        $normalized = strtolower($locale);

        return $normalized === 'bn'
            || str_starts_with($normalized, 'bn_')
            || str_starts_with($normalized, 'bn-');
    }

    private static function spellInteger(int $number): string
    {
        if ($number === 0) {
            return 'zero';
        }

        if ($number < 0) {
            return 'minus '.self::spellInteger(abs($number));
        }

        $ones = [
            0 => '', 1 => 'one', 2 => 'two', 3 => 'three', 4 => 'four',
            5 => 'five', 6 => 'six', 7 => 'seven', 8 => 'eight', 9 => 'nine',
            10 => 'ten', 11 => 'eleven', 12 => 'twelve', 13 => 'thirteen',
            14 => 'fourteen', 15 => 'fifteen', 16 => 'sixteen',
            17 => 'seventeen', 18 => 'eighteen', 19 => 'nineteen',
        ];

        $tens = [
            2 => 'twenty', 3 => 'thirty', 4 => 'forty', 5 => 'fifty',
            6 => 'sixty', 7 => 'seventy', 8 => 'eighty', 9 => 'ninety',
        ];

        $scales = [
            1000000000000 => 'trillion',
            1000000000 => 'billion',
            1000000 => 'million',
            1000 => 'thousand',
        ];

        $parts = [];

        foreach ($scales as $value => $label) {
            if ($number >= $value) {
                $chunk = intdiv($number, $value);
                $number %= $value;
                $parts[] = self::spellInteger($chunk).' '.$label;
            }
        }

        if ($number >= 100) {
            $parts[] = $ones[intdiv($number, 100)].' hundred';
            $number %= 100;
        }

        if ($number >= 20) {
            $tenWord = $tens[intdiv($number, 10)];
            $unit = $number % 10;
            $parts[] = $unit > 0 ? $tenWord.'-'.$ones[$unit] : $tenWord;
        } elseif ($number > 0) {
            $parts[] = $ones[$number];
        }

        return implode(' ', $parts);
    }
}
