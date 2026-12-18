<?php

namespace App\Libraries;

/**
 * The money and the dates of a BackupBot order, without the database (unit tested: tests/unit/BillingPlanTest.php).
 *
 * - Prices are monthly and WITHOUT VAT (products_info.price); a license is sold and renewed for one year = 12 x.
 * - The VAT rate (invoices_nomenclator.invoice_tva: 0 now, 21 later; a fraction such as 0.21 is read the same) is
 *   added on top: the customers are companies.
 * - Renewal: an active license gets one more year after its end date; an expired license or a trial gets one year
 *   from the payment date (a trial that pays wants the full plan from now on).
 * - Upgrade during the year: the difference between the two annual prices for the days left, the end date stays.
 *   A smaller plan only at renewal (no refunds).
 *
 * Dates are calendar dates (Y-m-d), a license is valid through its end date.
 */
class BillingPlan
{
    public const MONTHS_PER_YEAR = 12;

    /** 21, "21.00" and 0.21 all mean 21 % */
    public static function vatPercent($rate): float
    {
        $rate = (float)$rate;
        if ($rate < 0) {
            return 0.0;
        }
        return round($rate > 1 ? $rate : $rate * 100, 2);
    }

    public static function annualNet(float $monthlyPrice): float
    {
        return round($monthlyPrice * self::MONTHS_PER_YEAR, 2);
    }

    /** ['net', 'vat', 'gross'] of a net amount */
    public static function amounts(float $net, $vatRate): array
    {
        $net = round($net, 2);
        $vat = round($net * self::vatPercent($vatRate) / 100, 2);
        return ['net' => $net, 'vat' => $vat, 'gross' => round($net + $vat, 2)];
    }

    /**
     * The year a renewal paid on $paidOn buys: [start, end].
     * Active license (end date today or later): the day after its end date. Expired, never set or trial: $paidOn.
     */
    public static function renewalPeriod(?string $licenseEnd, string $paidOn, bool $isTrial = false): array
    {
        $paid = self::date($paidOn);
        $end = $licenseEnd ? self::date($licenseEnd) : null;
        $start = (!$isTrial && $end !== null && $end >= $paid) ? $end->modify('+1 day') : $paid;
        // +1 year -1 day: 29 Feb 2028 -> 1 Mar 2029 -> 28 Feb 2029 (a whole year, never a day less)
        return [$start->format('Y-m-d'), $start->modify('+1 year')->modify('-1 day')->format('Y-m-d')];
    }

    /** Days the license is still valid on $on, that day included (0 when it has ended) */
    public static function daysLeft(string $licenseEnd, string $on): int
    {
        $end = self::date($licenseEnd);
        $day = self::date($on);
        return $end < $day ? 0 : (int)$day->diff($end)->days + 1;
    }

    /**
     * Net price of moving to a bigger plan on $on until $licenseEnd: the difference of the annual prices for the days
     * left (a year = 365 days). 0 when the new plan is not more expensive or nothing is left.
     */
    public static function upgradeNet(float $oldMonthly, float $newMonthly, string $licenseEnd, string $on): float
    {
        $diff = self::annualNet($newMonthly) - self::annualNet($oldMonthly);
        $days = min(365, self::daysLeft($licenseEnd, $on));
        if ($diff <= 0 || $days <= 0) {
            return 0.0;
        }
        return round($diff * $days / 365, 2);
    }

    public static function date(string $ymd): \DateTimeImmutable
    {
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', substr(trim($ymd), 0, 10), new \DateTimeZone('Europe/Bucharest'));
        if ($d === false) {
            throw new \InvalidArgumentException('Invalid date: ' . $ymd);
        }
        return $d;
    }
}
