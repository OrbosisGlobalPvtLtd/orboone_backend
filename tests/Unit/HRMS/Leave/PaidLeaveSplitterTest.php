<?php

declare(strict_types=1);

namespace Tests\Unit\HRMS\Leave;

use App\Enums\LeaveBucket;
use App\Services\HRMS\Leave\LeaveUnitPolicy;
use App\Services\HRMS\Leave\PaidLeaveSplitter;
use App\Models\HRMS\Leave\LeavePolicyM;
use PHPUnit\Framework\TestCase;

class PaidLeaveSplitterTest extends TestCase
{
    public function test_selected_pl_uses_other_paid_bucket_before_lop(): void
    {
        $splitter = new PaidLeaveSplitter(new LeaveUnitPolicy());
        $policy = new LeavePolicyM(['request_unit' => '0.50']);

        self::assertSame(['pl' => '5.000000', 'sl' => '0.000000', 'lop' => '0.000000'], $splitter->split(LeaveBucket::PL, '5', '6', '3', $policy));
        self::assertSame(['pl' => '1.000000', 'sl' => '2.000000', 'lop' => '0.000000'], $splitter->split(LeaveBucket::PL, '3', '1', '3', $policy));
        self::assertSame(['pl' => '1.000000', 'sl' => '0.500000', 'lop' => '1.500000'], $splitter->split(LeaveBucket::PL, '3', '1', '0.5', $policy));
    }

    public function test_split_is_symmetric_for_sl_selected_first(): void
    {
        $splitter = new PaidLeaveSplitter(new LeaveUnitPolicy());
        $policy = new LeavePolicyM(['request_unit' => '0.50']);

        self::assertSame(['pl' => '2.000000', 'sl' => '1.000000', 'lop' => '0.000000'], $splitter->split(LeaveBucket::SL, '3', '3', '1', $policy));
    }
}
