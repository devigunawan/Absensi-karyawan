<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AttendancePhotoController extends Controller
{
    public function __invoke(Request $request, Attendance $attendance, string $kind)
    {
        $user = $request->user();
        $isOwnTeam = $user->employee && $attendance->employee->supervisor_id === $user->employee->id;
        abort_unless($user->isAdmin() || $isOwnTeam, 403);

        $path = $kind === 'masuk' ? $attendance->check_in_photo : $attendance->check_out_photo;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, max-age=1800']);
    }
}
