<?php

use App\Libraries\BillingPlan;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Money and dates of an order: annual price without VAT + VAT on top, renewal periods, upgrade difference.
 *
 * @internal
 */
final class BillingPlanTest extends CIUnitTestCase
{
    public function testVatRateWrittenEitherWay(): void
    {
        $this->assertSame(21.0, BillingPlan::vatPercent(21));
        $this->assertSame(21.0, BillingPlan::vatPercent('21.00'));
        $this->assertSame(21.0, BillingPlan::vatPercent(0.21));
        $this->assertSame(0.0, BillingPlan::vatPercent('0.00'));
        $this->assertSame(0.0, BillingPlan::vatPercent(-5));
    }

    public function testVatIsAddedOnTop(): void
    {
        $this->assertSame(['net' => 828.0, 'vat' => 0.0, 'gross' => 828.0], BillingPlan::amounts(BillingPlan::annualNet(69), 0));
        $this->assertSame(['net' => 828.0, 'vat' => 173.88, 'gross' => 1001.88], BillingPlan::amounts(828, 21));
        $this->assertSame(['net' => 468.0, 'vat' => 98.28, 'gross' => 566.28], BillingPlan::amounts(468, 0.21));
    }

    public function testActiveLicenseRenewsAfterItsEnd(): void
    {
        $this->assertSame(['2027-03-10', '2028-03-09'], BillingPlan::renewalPeriod('2027-03-09', '2027-02-20'));
        $this->assertSame(['2027-03-10', '2028-03-09'], BillingPlan::renewalPeriod('2027-03-09', '2027-03-09'),
                          'paid on the last day: still from the end date');
    }

    public function testExpiredLicenseRenewsFromThePayment(): void
    {
        $this->assertSame(['2027-04-02', '2028-04-01'], BillingPlan::renewalPeriod('2027-03-09', '2027-04-02'));
        $this->assertSame(['2027-04-02', '2028-04-01'], BillingPlan::renewalPeriod(null, '2027-04-02'));
    }

    public function testTrialPaysFromThePaymentEvenWithDaysLeft(): void
    {
        $this->assertSame(['2026-12-01', '2027-11-30'], BillingPlan::renewalPeriod('2026-12-20', '2026-12-01', true));
    }

    public function testLeapDay(): void
    {
        $this->assertSame(['2028-02-29', '2029-02-28'], BillingPlan::renewalPeriod(null, '2028-02-29'));
        $this->assertSame(['2028-02-29', '2029-02-28'], BillingPlan::renewalPeriod('2028-02-28', '2028-01-10'));
        $this->assertSame(['2028-03-01', '2029-02-28'], BillingPlan::renewalPeriod('2028-02-29', '2028-01-10'));
    }

    public function testDaysLeftIncludeBothEnds(): void
    {
        $this->assertSame(1, BillingPlan::daysLeft('2027-03-09', '2027-03-09'));
        $this->assertSame(200, BillingPlan::daysLeft('2027-03-09', '2026-08-22'));
        $this->assertSame(0, BillingPlan::daysLeft('2027-03-09', '2027-03-10'));
    }

    public function testUpgradeDifferenceForTheDaysLeft(): void
    {
        // START (39) -> BUSINESS (69): 360 a year more; 200 days left -> 360 * 200 / 365
        $this->assertSame(197.26, BillingPlan::upgradeNet(39, 69, '2027-03-09', '2026-08-22'));
        $this->assertSame(360.0, BillingPlan::upgradeNet(39, 69, '2027-08-22', '2026-08-22'), 'never more than a year');
        $this->assertSame(0.0, BillingPlan::upgradeNet(69, 39, '2027-03-09', '2026-08-22'), 'smaller plan: only at renewal');
        $this->assertSame(0.0, BillingPlan::upgradeNet(39, 69, '2026-08-21', '2026-08-22'), 'nothing left');
    }

    public function testBadDateIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        BillingPlan::date('10.03.2027');
    }
}
