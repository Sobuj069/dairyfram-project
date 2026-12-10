<?php

namespace Tests\Unit;

use App\Support\NumberFormatterFallback;
use PHPUnit\Framework\TestCase;

class NumberFormatterFallbackTest extends TestCase
{
    public function test_formats_english_numbers_with_default_precision_fixed_precision_and_max_precision(): void
    {
        $this->assertSame('4', NumberFormatterFallback::format(4));
        $this->assertSame('1,234,567.89', NumberFormatterFallback::format(1234567.89));
        $this->assertSame('4.123', NumberFormatterFallback::format(4.1234));
        $this->assertSame('1,234.50', NumberFormatterFallback::format(1234.5, precision: 2));
        $this->assertSame('1,234.5', NumberFormatterFallback::format(1234.5, maxPrecision: 2));
        $this->assertSame('1,234.57', NumberFormatterFallback::format(1234.567, maxPrecision: 2));
        $this->assertSame('0.00', NumberFormatterFallback::format(-0.001, precision: 2));
        $this->assertSame('0', NumberFormatterFallback::format(-0.0001));
        $this->assertSame('∞', NumberFormatterFallback::format(INF));
        $this->assertSame('-∞', NumberFormatterFallback::format(-INF));
        $this->assertSame('NaN', NumberFormatterFallback::format(NAN));
    }

    public function test_formats_bangla_numbers_with_bengali_digits_and_south_asian_grouping(): void
    {
        $this->assertSame('৪', NumberFormatterFallback::format(4, locale: 'bn'));
        $this->assertSame('১২,৩৪৫', NumberFormatterFallback::format(12345, locale: 'bn'));
        $this->assertSame('১,২৩,৪৫৬', NumberFormatterFallback::format(123456, locale: 'bn'));
        $this->assertSame('১২,৩৪,৫৬৭.৮৯', NumberFormatterFallback::format(1234567.89, locale: 'bn_BD'));
        $this->assertSame('১,২৩৪.৫০', NumberFormatterFallback::format(1234.5, precision: 2, locale: 'bn'));
    }

    public function test_formats_currency_for_english_and_bangla_locales(): void
    {
        $this->assertSame("BDT\u{00A0}1,250.50", NumberFormatterFallback::currency(1250.5, 'bdt', 'en'));
        $this->assertSame("-BDT\u{00A0}1,250.50", NumberFormatterFallback::currency(-1250.5, 'BDT', 'en'));
        $this->assertSame("BDT\u{00A0}1,250", NumberFormatterFallback::currency(1250, 'BDT', 'en', 0));
        $this->assertSame("BDT\u{00A0}0.00", NumberFormatterFallback::currency(-0.001, 'BDT', 'en'));
        $this->assertSame('$1,250.50', NumberFormatterFallback::currency(1250.5, 'usd', 'en'));
        $this->assertSame('-$1,250.50', NumberFormatterFallback::currency(-1250.5, 'USD', 'en'));

        $this->assertSame('১,২৫০.৫০৳', NumberFormatterFallback::currency(1250.5, 'BDT', 'bn'));
        $this->assertSame('-১,২৫০.৫০৳', NumberFormatterFallback::currency(-1250.5, 'BDT', 'bn'));
        $this->assertSame("১,২৫০.৫০\u{00A0}US\$", NumberFormatterFallback::currency(1250.5, 'USD', 'bn'));
    }

    public function test_formats_percentages_and_parses_english_and_bangla_strings(): void
    {
        $this->assertSame('46%', NumberFormatterFallback::percentage(45.55, 0, locale: 'en'));
        $this->assertSame('45.55%', NumberFormatterFallback::percentage(45.55, 0, 2, 'en'));
        $this->assertSame('৪৫.৫%', NumberFormatterFallback::percentage(45.5, 1, locale: 'bn'));

        $this->assertSame(1234.56, NumberFormatterFallback::parse('1,234.56'));
        $this->assertSame(123456.78, NumberFormatterFallback::parse('১,২৩,৪৫৬.৭৮', NumberFormatterFallback::TYPE_DOUBLE, 'bn'));
        $this->assertSame(42, NumberFormatterFallback::parse('42.9', NumberFormatterFallback::TYPE_INT64));
        $this->assertFalse(NumberFormatterFallback::parse('not-a-number'));
    }

    public function test_formats_ordinals_and_spelled_numbers(): void
    {
        $this->assertSame('1st', NumberFormatterFallback::ordinal(1));
        $this->assertSame('2nd', NumberFormatterFallback::ordinal(2));
        $this->assertSame('3rd', NumberFormatterFallback::ordinal(3));
        $this->assertSame('11th', NumberFormatterFallback::ordinal(11));
        $this->assertSame('13th', NumberFormatterFallback::ordinal(13));
        $this->assertSame('21st', NumberFormatterFallback::ordinal(21));

        $this->assertSame('forty-two', NumberFormatterFallback::spell(42));
        $this->assertSame('10', NumberFormatterFallback::spell(10, after: 10));
        $this->assertSame('100', NumberFormatterFallback::spell(100, until: 100));
        $this->assertSame('third', NumberFormatterFallback::spellOrdinal(3));
        $this->assertSame('twenty-first', NumberFormatterFallback::spellOrdinal(21));
    }
}
