<?php

namespace App\Http\Controllers\App;

use App\Exceptions\AttendanceException;
use App\Http\Controllers\Controller;
use App\Services\AttendanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AttendanceController extends Controller
{
    public function show(Request $request, string $type)
    {
        return view('app.absen', ['type' => $type, 'employee' => $request->attributes->get('employee')]);
    }

    /** Pratinjau: apakah posisi sekarang ada di dalam radius lokasi yang diizinkan. */
    public function check(Request $request, AttendanceService $service)
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);
        $place = $service->nearestLocation($request->attributes->get('employee'), (float) $data['lat'], (float) $data['lng']);

        return response()->json([
            'location' => $place['location']?->name,
            'radius' => $place['location']?->radius_m,
            'distance' => $place['distance'] !== null ? (int) round($place['distance']) : null,
            'inside' => $place['inside'],
            'server_time' => Carbon::now()->format('H.i'),
        ]);
    }

    public function store(Request $request, AttendanceService $service, string $type)
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['required', 'numeric', 'min:0'],
            'device_id' => ['required', 'string', 'max:64'],
            'photo' => ['required', 'file', 'mimetypes:image/jpeg', 'max:3072'],
        ]);

        $employee = $request->attributes->get('employee');
        $args = [$employee, (float) $data['lat'], (float) $data['lng'], (int) round($data['accuracy']), $request->file('photo')->get(), $data['device_id']];

        try {
            $attendance = $type === 'masuk' ? $service->checkIn(...$args) : $service->checkOut(...$args);
        } catch (AttendanceException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $time = ($type === 'masuk' ? $attendance->check_in_at : $attendance->check_out_at)->format('H.i');
        $location = ($type === 'masuk' ? $attendance->checkInLocation : $attendance->checkOutLocation)->name;
        $message = "Absen {$type} {$time}, {$location}";
        if ($type === 'masuk' && $attendance->late_minutes > 0) {
            $message .= " (terlambat {$attendance->late_minutes} menit)";
        }

        return response()->json(['message' => $message, 'redirect' => route('app.home')]);
    }
}
