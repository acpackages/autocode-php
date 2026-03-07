<?php

namespace AcExtensions;

trait AcDateTimeExtensions
{
    public static function format(int|string|\DateTime $dateTime, string $format = 'Y-m-d H:i:s'): string
    {
        if ($dateTime instanceof \DateTime) {
            return $dateTime->format($format);
        }
        if (is_string($dateTime)) {
            $dateTime = strtotime($dateTime);
        }
        return date($format, $dateTime);
    }

    public static function isToday(int|string|\DateTime $dateTime): bool
    {
        return self::format($dateTime, 'Y-m-d') === date('Y-m-d');
    }

    public static function isYesterday(int|string|\DateTime $dateTime): bool
    {
        return self::format($dateTime, 'Y-m-d') === date('Y-m-d', strtotime('yesterday'));
    }

    public static function isTomorrow(int|string|\DateTime $dateTime): bool
    {
        return self::format($dateTime, 'Y-m-d') === date('Y-m-d', strtotime('tomorrow'));
    }

    public static function addDays(int|string|\DateTime $dateTime, int $days): \DateTime
    {
        $dt = self::toDateTime($dateTime);
        $dt->modify("+$days days");
        return $dt;
    }

    public static function subDays(int|string|\DateTime $dateTime, int $days): \DateTime
    {
        $dt = self::toDateTime($dateTime);
        $dt->modify("-$days days");
        return $dt;
    }

    private static function toDateTime(int|string|\DateTime $dateTime): \DateTime
    {
        if ($dateTime instanceof \DateTime) {
            return clone $dateTime;
        }
        if (is_int($dateTime)) {
            $dt = new \DateTime();
            $dt->setTimestamp($dateTime);
            return $dt;
        }
        return new \DateTime($dateTime);
    }
}
