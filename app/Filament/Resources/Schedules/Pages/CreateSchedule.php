<?php

namespace App\Filament\Resources\Schedules\Pages;

use App\Filament\Resources\Schedules\ScheduleResource;
use App\Filament\Resources\Schedules\Tables\SchedulesTable;
use App\Models\Schedule;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class CreateSchedule extends CreateRecord
{
    protected static string $resource = ScheduleResource::class;

    /** Tanggal yang sudah punya jadwal (mis. dari shift tetap) diganti, bukan dibuat dobel. */
    protected function handleRecordCreation(array $data): Model
    {
        $date = Carbon::parse($data['work_date'])->toDateString();
        SchedulesTable::put((int) $data['employee_id'], $date, $data['shift_id'] ?? null);

        return Schedule::where('employee_id', $data['employee_id'])->whereDate('work_date', $date)->first();
    }
}
