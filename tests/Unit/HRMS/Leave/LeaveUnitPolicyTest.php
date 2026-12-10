<?php

declare(strict_types=1);

namespace Tests\Unit\HRMS\Leave;

use App\Services\HRMS\Leave\LeaveUnitPolicy;
use App\Models\HRMS\Leave\LeavePolicyM;
use PHPUnit\Framework\TestCase;

class LeaveUnitPolicyTest extends TestCase
{
    public function test_only_positive_half_day_increments_are_valid(): void
    {
        $policy = new LeaveUnitPolicy();

        $leavePolicy = new LeavePolicyM(['request_unit' => '0.50']);
        self::assertTrue($policy->isValidRequestAmount('0.5', $leavePolicy));
        self::assertTrue($policy->isValidRequestAmount('1', $leavePolicy));
        self::assertTrue($policy->isValidRequestAmount('1.5', $leavePolicy));
        self::assertFalse($policy->isValidRequestAmount('0.25', $leavePolicy));
        self::assertFalse($policy->isValidRequestAmount('1.25', $leavePolicy));
        self::assertFalse($policy->isValidRequestAmount('0', $leavePolicy));
        self::assertFalse($policy->isValidRequestAmount('-0.5', $leavePolicy));
    }

    public function test_available_balance_is_floored_to_usable_half_day_units(): void
    {
        $policy = new LeaveUnitPolicy();

        $leavePolicy = new LeavePolicyM(['request_unit' => '0.50']);
        self::assertSame('5.000000', $policy->usable('5.250000', $leavePolicy));
        self::assertSame('5.500000', $policy->usable('5.750000', $leavePolicy));
        self::assertSame('0.000000', $policy->usable('0.490000', $leavePolicy));
    }
}
