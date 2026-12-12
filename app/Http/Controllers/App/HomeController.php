<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Schedule;
use App\Services\AttendanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class HomeController extends Controller
{
    public function home(Request $request, AttendanceService $service)
    {
        $employee = $request->attributes->get('employee');
        $now = Carbon::now();

        $active = $service->activeShift($employee, $now, forCheckout: true);
        $schedule = $active['schedule'] ?? Schedule::with('shift.workLocation')
            ->where('employee_id', $employee->id)->whereDate('work_date', $now->toDateString())->first();
        $attendance = $schedule
            ? Attendance::where('employee_id', $employee->id)->whereDate('work_date', $schedule->work_date)->first()
            : null;

        $next = Schedule::with('shift.workLocation')->where('employee_id', $employee->id)
            ->whereDate('work_date', '>', $now->toDateString())->whereNotNull('shift_id')->orderBy('work_date')->first();

        $canCheckIn = $service->activeShift($employee, $now) !== null && ! $attendance?->check_in_at;
        $missed = ! $canCheckIn && $schedule?->shift && ! $attendance?->check_in_at
            && $now->gt($service->shiftWindow($schedule)[1]);

        return view('app.home', [
            'employee' => $employee,
            'schedule' => $schedule,
            'attendance' => $attendance,
            'canCheckIn' => $canCheckIn,
            'missed' => $missed,
            'canCheckOut' => $active && $attendance?->check_in_at && ! $attendance?->check_out_at,
            'next' => $next,
        ]);
    }

    public function history(Request $request)
    {
        $employee = $request->attributes->get('employee');
        $month = Carbon::parse($request->query('bulan', now()->format('Y-m')).'-01');

        $attendances = Attendance::with(['shift', 'checkInLocation', 'checkOutLocation'])
            ->where('employee_id', $employee->id)
            ->whereBetween('work_date', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
            ->orderByDesc('work_date')->get();

        return view('app.history', [
            'month' => $month,
            'attendances' => $attendances,
            'summary' => [
                'hadir' => $attendances->whereNotNull('check_in_at')->count(),
                'terlambat' => $attendances->where('late_minutes', '>', 0)->count(),
            ],
        ]);
    }

    public function profile(Request $request)
    {
        return view('app.profile', ['employee' => $request->attributes->get('employee')->load(['position', 'department', 'primaryLocation', 'supervisor'])]);
    }
}
