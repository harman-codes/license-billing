<?php

namespace App\Enums;

use Carbon\CarbonInterface;

enum LicenseValidity: string
{
    case OneDay = 'one_day';
    case ThreeDays = 'three_days';
    case SevenDays = 'seven_days';
    case FifteenDays = 'fifteen_days';
    case ThirtyDays = 'thirty_days';
    case HalfYearly = 'half_yearly';
    case OneYear = 'one_year';
    case Custom = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::OneDay => '1 day',
            self::ThreeDays => '3 days',
            self::SevenDays => '7 days',
            self::FifteenDays => '15 days',
            self::ThirtyDays => '30 days',
            self::HalfYearly => 'Half-yearly',
            self::OneYear => '1 year',
            self::Custom => 'Custom',
        };
    }

    public function expiresAt(CarbonInterface $startsAt): ?CarbonInterface
    {
        $expiry = $startsAt->toImmutable();

        return match ($this) {
            self::OneDay => $expiry->addDay(),
            self::ThreeDays => $expiry->addDays(3),
            self::SevenDays => $expiry->addDays(7),
            self::FifteenDays => $expiry->addDays(15),
            self::ThirtyDays => $expiry->addDays(30),
            self::HalfYearly => $expiry->addMonthsNoOverflow(6),
            self::OneYear => $expiry->addYearNoOverflow(),
            self::Custom => null,
        };
    }
}