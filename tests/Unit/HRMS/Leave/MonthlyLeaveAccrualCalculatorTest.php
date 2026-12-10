<?php

declare(strict_types=1);

namespace Tests\Unit\HRMS\Leave;

use App\Services\HRMS\Leave\MonthlyLeaveAccrualCalculator;
use PHPUnit\Framework\TestCase;

class MonthlyLeaveAccrualCalculatorTest extends TestCase
{
    public function test_sl_monthly_credits_sum_exactly_to_seven(): void
    {
        $calculator = new MonthlyLeaveAccrualCalculator();
        $credits = [];
        for ($month = 1; $month <= 12; $month++) {
            $credits[] = $calculator->creditForMonth('7.000000', $month);
        }

        self::assertSame([
            '0.583333', '0.583333', '0.583334', '0.583333',
            '0.583333', '0.583334', '0.583333', '0.583333',
            '0.583334', '0.583333', '0.583333', '0.583334',
        ], $credits);
        self::assertSame('7.000000', array_reduce($credits, fn (string $sum, string $credit): string => bcadd($sum, $credit, 6), '0.000000'));
    }

    public function test_pl_and_sl_monthly_accrual_from_august_to_december(): void
    {
        $calculator = new MonthlyLeaveAccrualCalculator();
        $pl = '0.000000';
        $sl = '0.000000';
        foreach (range(1, 5) as $eligibleMonth) {
            $pl = bcadd($pl, $calculator->creditForMonth('18.000000', $eligibleMonth), 6);
            $sl = bcadd($sl, $calculator->creditForMonth('7.000000', $eligibleMonth), 6);
        }

        self::assertSame('7.500000', $pl);
        self::assertSame('2.916666', $sl);
    }

    public function test_july_to_october_pl_credits_total_six_days(): void
    {
        $calculator = new MonthlyLeaveAccrualCalculator();
        $total = '0.000000';
        foreach (range(1, 4) as $eligibleMonth) {
            $total = bcadd($total, $calculator->creditForMonth('18', $eligibleMonth), 6);
        }

        self::assertSame('6.000000', $total);
    }
}
