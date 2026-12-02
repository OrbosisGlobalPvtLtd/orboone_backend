<?php

namespace App\Services\HRMS\Leave;

use App\Models\HRMS\Leave\HolidayM;
use App\Models\HRMS\Leave\WeekoffRuleM;
use Carbon\Carbon;

class WeekoffHolidayService
{
    public function dayInfo(Carbon|string $date): array
    {
        $date = $date instanceof Carbon ? $date->copy()->timezone('Asia/Kolkata') : Carbon::parse($date, 'Asia/Kolkata');
        $holiday = HolidayM::whereDate('holiday_date', $date->toDateString())
            ->where('is_active', true)
            ->first();

        if ($holiday && $holiday->is_working_day_override) {
            return [
                'date' => $date->toDateString(),
                'is_working_day' => true,
                'is_weekoff' => false,
                'is_holiday' => false,
                'is_half_day_holiday' => false,
                'holiday_day_mode' => null,
                'holiday' => $holiday,
            ];
        }

        $weekoff = $this->weekoffRuleFor($date);
        $isWeekoff = $weekoff ? (bool) $weekoff->is_off : false;
        $dayMode = $holiday ? (string) ($holiday->day_mode ?? 'full_day') : null;
        $isHalfDayHoliday = $holiday && in_array($dayMode, ['first_half_off', 'second_half_off'], true);
        $isHoliday = (bool) $holiday && ! $isHalfDayHoliday;

        return [
            'date' => $date->toDateString(),
            'is_working_day' => ! $isHoliday && ! $isWeekoff,
            'is_weekoff' => $isWeekoff,
            'is_holiday' => $isHoliday,
            'is_half_day_holiday' => $isHalfDayHoliday,
            'holiday_day_mode' => $isHalfDayHoliday ? $dayMode : null,
            'holiday' => $holiday,
            'weekoff_rule' => $weekoff,
        ];
    }

    public function isWorkingDay(Carbon|string $date): bool
    {
        return (bool) $this->dayInfo($date)['is_working_day'];
    }

    private function weekoffRuleFor(Carbon $date): ?WeekoffRuleM
    {
        $weekday = (int) $date->isoWeekday();
        $weekNumber = (int) ceil($date->day / 7);

        return WeekoffRuleM::where('weekday', $weekday)
            ->where('is_active', true)
            ->where(function ($query) use ($date) {
                $query->whereNull('effective_from')->orWhereDate('effective_from', '<=', $date->toDateString());
            })
            ->where(function ($query) use ($date) {
                $query->whereNull('effective_to')->orWhereDate('effective_to', '>=', $date->toDateString());
            })
            ->where(function ($query) use ($weekNumber) {
                $query->whereNull('week_number')->orWhere('week_number', $weekNumber);
            })
            ->orderByRaw('CASE WHEN week_number IS NULL THEN 1 ELSE 0 END')
            ->first();
    }
}
