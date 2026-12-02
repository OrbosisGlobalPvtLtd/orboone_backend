<?php

namespace App\Http\Controllers\Web\HRMS\Leave;

use App\Http\Controllers\Controller;
use App\Models\Core\AccessM;
use App\Models\HRMS\Leave\HolidayM;
use App\Services\HRMS\Attendance\HolidayAttendanceSyncService;
use App\Services\HRMS\Notification\NotificationS;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class HolidayC extends Controller
{
    public function index(Request $request)
    {
        $currentYear = (int) date('Y');
        $selectedYear = $request->filled('year') ? (int) $request->year : $currentYear;

        $dbYears = HolidayM::selectRaw('DISTINCT YEAR(holiday_date) as y')
            ->pluck('y')
            ->filter()
            ->map(fn ($y) => (int) $y)
            ->toArray();

        $availableYears = array_unique(array_merge(
            $dbYears,
            [$currentYear - 1, $currentYear, $currentYear + 1, $currentYear + 2]
        ));
        sort($availableYears);

        $holidays = HolidayM::whereYear('holiday_date', $selectedYear)
            ->orderBy('holiday_date', 'asc')
            ->get();

        $holidaysByMonth = $holidays->groupBy(function ($h) {
            return (int) optional($h->holiday_date)->format('n');
        });

        $today = now()->toDateString();
        $nextHoliday = $holidays->first(fn ($h) => optional($h->holiday_date)->format('Y-m-d') >= $today);

        $accesses = $this->accesses();

        return view('hrms.leave.holidays.index', compact(
            'holidays',
            'selectedYear',
            'availableYears',
            'holidaysByMonth',
            'nextHoliday',
            'accesses'
        ))->with('active', 'leave_management');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:180',
            'holiday_date' => 'required|date',
            'holiday_type' => 'nullable|string|max:80',
            'day_mode' => 'nullable|in:full_day,first_half_off,second_half_off',
            'is_national' => 'nullable|boolean',
            'is_optional' => 'nullable|boolean',
            'is_working_day_override' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        $isWorkingOverride = $request->boolean('is_working_day_override');

        $holiday = HolidayM::updateOrCreate(
            ['holiday_date' => $data['holiday_date'], 'title' => $data['title']],
            array_merge($data, [
                'created_by_user_id' => Auth::id(),
                'day_mode' => $isWorkingOverride ? 'full_day' : ($data['day_mode'] ?? 'full_day'),
                'is_national' => $request->boolean('is_national'),
                'is_optional' => $request->boolean('is_optional'),
                'is_working_day_override' => $isWorkingOverride,
                'is_active' => $request->boolean('is_active', true),
            ])
        );

        if ($holiday->wasRecentlyCreated && $holiday->is_active && ! $holiday->is_working_day_override) {
            try {
                app(NotificationS::class)->notifyHolidayAdded($holiday);
            } catch (\Throwable $e) {
                Log::warning('Holiday added notification failed', [
                    'holiday_id' => $holiday->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $syncResult = app(HolidayAttendanceSyncService::class)->syncDateIfPastOrToday($data['holiday_date']);

        return $this->redirectWithSyncFeedback('Holiday saved successfully.', [$syncResult]);
    }

    public function update(Request $request, $id)
    {
        $holiday = HolidayM::findOrFail($id);
        $previousDate = optional($holiday->holiday_date)->format('Y-m-d');
        $previousTitle = $holiday->title;

        $data = $request->validate([
            'title' => 'required|string|max:180',
            'holiday_date' => 'required|date',
            'holiday_type' => 'nullable|string|max:80',
            'day_mode' => 'nullable|in:full_day,first_half_off,second_half_off',
            'is_national' => 'nullable|boolean',
            'is_optional' => 'nullable|boolean',
            'is_working_day_override' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        $isWorkingOverride = $request->boolean('is_working_day_override');

        $holiday->update([
            'title' => $data['title'],
            'holiday_date' => $data['holiday_date'],
            'holiday_type' => $data['holiday_type'] ?? 'company',
            'day_mode' => $isWorkingOverride ? 'full_day' : ($data['day_mode'] ?? 'full_day'),
            'is_national' => $request->boolean('is_national'),
            'is_optional' => $request->boolean('is_optional'),
            'is_working_day_override' => $isWorkingOverride,
            'is_active' => $request->boolean('is_active'),
        ]);

        try {
            app(NotificationS::class)->notifyHolidayUpdated($holiday, $previousDate, $previousTitle);
        } catch (\Throwable $e) {
            Log::warning('Holiday updated notification failed', [
                'holiday_id' => $holiday->id,
                'error' => $e->getMessage(),
            ]);
        }

        $syncService = app(HolidayAttendanceSyncService::class);
        $results = [$syncService->syncDateIfPastOrToday($data['holiday_date'])];
        if ($previousDate && $previousDate !== $data['holiday_date']) {
            $results[] = $syncService->syncDateIfPastOrToday($previousDate);
        }

        return $this->redirectWithSyncFeedback('Holiday updated successfully.', $results);
    }

    public function destroy($id)
    {
        $holiday = HolidayM::findOrFail($id);
        $holidaySnapshot = clone $holiday;
        $date = optional($holiday->holiday_date)->format('Y-m-d');
        $holiday->delete();

        try {
            app(NotificationS::class)->notifyHolidayDeleted($holidaySnapshot);
        } catch (\Throwable $e) {
            Log::warning('Holiday deleted notification failed', [
                'holiday_id' => $holidaySnapshot->id,
                'error' => $e->getMessage(),
            ]);
        }

        $results = $date ? [app(HolidayAttendanceSyncService::class)->syncDateIfPastOrToday($date)] : [];

        return $this->redirectWithSyncFeedback('Holiday removed successfully.', $results);
    }

    public function cloneYear(Request $request)
    {
        $request->validate([
            'source_year' => 'required|integer',
            'target_year' => 'required|integer|different:source_year',
        ]);

        $sourceYear = (int) $request->source_year;
        $targetYear = (int) $request->target_year;

        $sourceHolidays = HolidayM::whereYear('holiday_date', $sourceYear)->get();

        if ($sourceHolidays->isEmpty()) {
            return back()->with('error', "No holidays found in {$sourceYear} to copy.");
        }

        $created = 0;
        foreach ($sourceHolidays as $holiday) {
            $date = \Carbon\Carbon::parse($holiday->holiday_date);
            $newDate = $date->copy()->year($targetYear)->format('Y-m-d');

            $exists = HolidayM::where('holiday_date', $newDate)
                ->where('title', $holiday->title)
                ->exists();

            if (!$exists) {
                HolidayM::create([
                    'title' => $holiday->title,
                    'holiday_date' => $newDate,
                    'holiday_type' => $holiday->holiday_type,
                    'day_mode' => $holiday->day_mode ?? 'full_day',
                    'is_national' => (bool) $holiday->is_national,
                    'is_optional' => (bool) $holiday->is_optional,
                    'is_working_day_override' => (bool) $holiday->is_working_day_override,
                    'is_active' => (bool) $holiday->is_active,
                    'created_by_user_id' => Auth::id(),
                ]);
                $created++;
            }
        }

        return redirect()->route('hrms.holidays.index', ['year' => $targetYear])
            ->with('success', "Copied {$created} holidays from {$sourceYear} to {$targetYear}. You can now review and adjust festival dates.");
    }

    private function redirectWithSyncFeedback(string $baseMessage, array $syncResults)
    {
        $totalUpdated = 0;
        $lockedDates = [];

        foreach ($syncResults as $result) {
            $totalUpdated += (int) ($result['updated'] ?? 0);
            if (! empty($result['skipped_payroll_locked']) && ! empty($result['date'])) {
                $lockedDates[] = $result['date'];
            }
        }

        $message = $baseMessage;
        if ($totalUpdated > 0) {
            $message .= " Attendance auto-synced ({$totalUpdated} record(s) updated).";
        }
        if ($lockedDates !== []) {
            $message .= ' Payroll is locked for ' . implode(', ', array_unique($lockedDates)) . ', so attendance auto-sync was skipped for locked period.';
        }

        return back()->with('success', $message);
    }

    private function accesses()
    {
        $roleId = Auth::user()->role_id ?? Auth::user()->system_role_id ?? null;
        return $roleId ? AccessM::where('role_id', $roleId)->get() : collect();
    }
}
