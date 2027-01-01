<?php

namespace Tests\Unit;

use App\Support\PersianFormat;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class PersianFormatTest extends TestCase
{
    public function test_it_formats_numbers_with_persian_digits_and_separator(): void
    {
        $this->assertSame('۱٬۲۳۴٬۵۶۷', PersianFormat::number(1234567));
        $this->assertSame('۲۵٬۰۰۰ تومان', PersianFormat::toman(25000));
    }

    public function test_it_converts_iran_local_dates_to_jalali(): void
    {
        $date = new DateTimeImmutable('2021-03-20T20:30:00Z');
        $this->assertSame('۱۴۰۰/۰۱/۰۱', PersianFormat::date($date));
    }

    public function test_it_handles_missing_dates(): void
    {
        $this->assertSame('ثبت نشده', PersianFormat::date(null));
    }
}
