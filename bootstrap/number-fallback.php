<?php

namespace Illuminate\Support;

use App\Support\NumberFormatterFallback;
use Illuminate\Support\Traits\Macroable;
use InvalidArgumentException;

if (! extension_loaded('intl') && ! class_exists(Number::class, false)) {
    /**
     * Drop-in intl-free implementation of Illuminate\Support\Number loaded when ext-intl is missing.
     */
    class Number
    {
        use Macroable;

        /**
         * The current default locale.
         *
         * @var string
         */
        protected static $locale = 'en';

        /**
         * The current default currency.
         *
         * @var string
         */
        protected static $currency = 'USD';

        /**
         * Format the given number according to the current locale.
         */
        public static function format(int|float $number, ?int $precision = null, ?int $maxPrecision = null, ?string $locale = null): string|false
        {
            return NumberFormatterFallback::format($number, $precision, $maxPrecision, $locale ?? static::$locale);
        }

        /**
         * Parse the given string according to the specified format type.
         */
        public static function parse(string $string, ?int $type = NumberFormatterFallback::TYPE_DOUBLE, ?string $locale = null): int|float|false
        {
            return NumberFormatterFallback::parse($string, $type, $locale ?? static::$locale);
        }

        /**
         * Parse a string into an integer according to the specified locale.
         */
        public static function parseInt(string $string, ?string $locale = null): int|false
        {
            return self::parse($string, NumberFormatterFallback::TYPE_INT64, $locale);
        }

        /**
         * Parse a string into a float according to the specified locale.
         */
        public static function parseFloat(string $string, ?string $locale = null): float|false
        {
            return self::parse($string, NumberFormatterFallback::TYPE_DOUBLE, $locale);
        }

        /**
         * Spell out the given number in the given locale.
         */
        public static function spell(int|float $number, ?string $locale = null, ?int $after = null, ?int $until = null): string|false
        {
            return NumberFormatterFallback::spell($number, $locale ?? static::$locale, $after, $until);
        }

        /**
         * Convert the given number to ordinal form.
         */
        public static function ordinal(int|float $number, ?string $locale = null): string|false
        {
            return NumberFormatterFallback::ordinal($number, $locale ?? static::$locale);
        }

        /**
         * Spell out the given number in the given locale in ordinal form.
         */
        public static function spellOrdinal(int|float $number, ?string $locale = null): string|false
        {
            return NumberFormatterFallback::spellOrdinal($number, $locale ?? static::$locale);
        }

        /**
         * Convert the given number to its percentage equivalent.
         */
        public static function percentage(int|float $number, int $precision = 0, ?int $maxPrecision = null, ?string $locale = null): string|false
        {
            return NumberFormatterFallback::percentage($number, $precision, $maxPrecision, $locale ?? static::$locale);
        }

        /**
         * Convert the given number to its currency equivalent.
         */
        public static function currency(int|float $number, string $in = '', ?string $locale = null, ?int $precision = null): string|false
        {
            $currency = $in !== '' ? $in : static::$currency;

            return NumberFormatterFallback::currency($number, $currency, $locale ?? static::$locale, $precision);
        }

        /**
         * Convert the given number to its file size equivalent.
         */
        public static function fileSize(int|float $bytes, int $precision = 0, ?int $maxPrecision = null): string
        {
            if (! is_finite($bytes)) {
                return sprintf('%s B', static::format($bytes, $precision, $maxPrecision));
            }

            $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB'];
            $unitCount = count($units);

            for ($i = 0; (abs($bytes) / 1024) > 0.9 && ($i < $unitCount - 1); $i++) {
                $bytes /= 1024;
            }

            return sprintf('%s %s', static::format($bytes, $precision, $maxPrecision), $units[$i]);
        }

        /**
         * Convert the number to its human-readable equivalent.
         */
        public static function abbreviate(int|float $number, int $precision = 0, ?int $maxPrecision = null): string|false
        {
            return static::forHumans($number, $precision, $maxPrecision, abbreviate: true);
        }

        /**
         * Convert the number to its human-readable equivalent.
         */
        public static function forHumans(int|float $number, int $precision = 0, ?int $maxPrecision = null, bool $abbreviate = false): string|false
        {
            return static::summarize($number, $precision, $maxPrecision, $abbreviate ? [
                3 => 'K',
                6 => 'M',
                9 => 'B',
                12 => 'T',
                15 => 'Q',
            ] : [
                3 => ' thousand',
                6 => ' million',
                9 => ' billion',
                12 => ' trillion',
                15 => ' quadrillion',
            ]);
        }

        /**
         * Convert the number to its human-readable equivalent.
         *
         * @param  array<int, string>  $units
         */
        protected static function summarize(int|float $number, int $precision = 0, ?int $maxPrecision = null, array $units = []): string|false
        {
            if (! is_finite($number)) {
                return static::format($number, $precision, $maxPrecision);
            }

            if ($units === []) {
                $units = [
                    3 => 'K',
                    6 => 'M',
                    9 => 'B',
                    12 => 'T',
                    15 => 'Q',
                ];
            }

            switch (true) {
                case (float) $number === 0.0:
                    return $precision > 0 ? static::format(0, $precision, $maxPrecision) : '0';
                case $number < 0:
                    $summary = static::summarize(abs($number), $precision, $maxPrecision, $units);

                    return $summary === static::summarize(0, $precision, $maxPrecision, $units)
                        ? $summary
                        : sprintf('-%s', $summary);
                case $number >= 1e15:
                    return sprintf('%s'.end($units), static::summarize($number / 1e15, $precision, $maxPrecision, $units));
            }

            $numberExponent = floor(log10($number));
            $displayExponent = max(0, $numberExponent - ($numberExponent % 3));
            $number /= 10 ** $displayExponent;

            $formatted = static::format($number, $precision, $maxPrecision);

            if (static::parseFloat((string) $formatted) >= 1000 && isset($units[$displayExponent + 3])) {
                $number /= 1000;
                $displayExponent += 3;
                $formatted = static::format($number, $precision, $maxPrecision);
            }

            return trim(sprintf('%s%s', $formatted, $units[$displayExponent] ?? ''));
        }

        /**
         * Clamp the given number between the given minimum and maximum.
         */
        public static function clamp(int|float $number, int|float $min, int|float $max): int|float
        {
            return min(max($number, $min), $max);
        }

        /**
         * Split the given number into pairs of min/max values.
         *
         * @return list<array{int|float, int|float}>
         */
        public static function pairs(int|float $to, int|float $by, int|float $start = 0, int|float $offset = 1): array
        {
            if ($by == 0) {
                throw new InvalidArgumentException('The $by argument must not be zero.');
            }

            $by = abs($by);
            $output = [];

            for ($lower = $start; $lower < $to; $lower += $by) {
                $upper = $lower + $by - $offset;

                if ($upper > $to) {
                    $upper = $to;
                }

                $output[] = [$lower, $upper];
            }

            if ($output !== [] && $lower == $to && end($output)[1] < $to) {
                $output[] = [$lower, $to];
            }

            return $output;
        }

        /**
         * Remove any trailing zero digits after the decimal point of the given number.
         */
        public static function trim(int|float $number): int|float
        {
            if (is_infinite($number) || is_nan($number)) {
                return $number;
            }

            return json_decode(json_encode($number));
        }

        /**
         * Execute the given callback using the given locale.
         *
         * @template TReturn
         *
         * @param  callable(): TReturn  $callback
         * @return TReturn
         */
        public static function withLocale(string $locale, callable $callback): mixed
        {
            $previousLocale = static::$locale;

            static::useLocale($locale);

            try {
                return $callback();
            } finally {
                static::useLocale($previousLocale);
            }
        }

        /**
         * Execute the given callback using the given currency.
         *
         * @template TReturn
         *
         * @param  callable(): TReturn  $callback
         * @return TReturn
         */
        public static function withCurrency(string $currency, callable $callback): mixed
        {
            $previousCurrency = static::$currency;

            static::useCurrency($currency);

            try {
                return $callback();
            } finally {
                static::useCurrency($previousCurrency);
            }
        }

        /**
         * Set the default locale.
         */
        public static function useLocale(string $locale): void
        {
            static::$locale = $locale;
        }

        /**
         * Set the default currency.
         */
        public static function useCurrency(string $currency): void
        {
            static::$currency = $currency;
        }

        /**
         * Get the default locale.
         */
        public static function defaultLocale(): string
        {
            return static::$locale;
        }

        /**
         * Get the default currency.
         */
        public static function defaultCurrency(): string
        {
            return static::$currency;
        }
    }
}
