<?php

namespace App\Support;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

final class PersianFormat
{
    public static function number(int|float|string|null $value): string
    {
        if ($value === null || $value === '') return '۰';
        $formatted = str_replace(',', '٬', number_format((float) $value, 0, '.', ','));
        return self::digits($formatted);
    }

    public static function toman(int|float|string|null $value): string
    {
        return self::number($value).' تومان';
    }

    public static function date(DateTimeInterface|string|null $value): string
    {
        if ($value === null || $value === '') return 'ثبت نشده';
        $date = is_string($value) ? new DateTimeImmutable($value) : DateTimeImmutable::createFromInterface($value);
        $date = $date->setTimezone(new DateTimeZone('Asia/Tehran'));
        [$year, $month, $day] = self::gregorianToJalali(
            (int) $date->format('Y'),
            (int) $date->format('n'),
            (int) $date->format('j'),
        );

        return self::digits(sprintf('%04d/%02d/%02d', $year, $month, $day));
    }

    private static function digits(string $value): string
    {
        return strtr($value, [
            '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
            '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
        ]);
    }

    /** @return array{int, int, int} */
    private static function gregorianToJalali(int $gy, int $gm, int $gd): array
    {
        $monthDays = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        if ($gy > 1600) {
            $jy = 979;
            $gy -= 1600;
        } else {
            $jy = 0;
            $gy -= 621;
        }

        $gy2 = $gm > 2 ? $gy + 1 : $gy;
        $days = (365 * $gy) + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100)
            + intdiv($gy2 + 399, 400) - 80 + $gd + $monthDays[$gm - 1];
        $jy += 33 * intdiv($days, 12053);
        $days %= 12053;
        $jy += 4 * intdiv($days, 1461);
        $days %= 1461;

        if ($days > 365) {
            $jy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }

        if ($days < 186) {
            $jm = 1 + intdiv($days, 31);
            $jd = 1 + ($days % 31);
        } else {
            $jm = 7 + intdiv($days - 186, 30);
            $jd = 1 + (($days - 186) % 30);
        }

        return [$jy, $jm, $jd];
    }
}
