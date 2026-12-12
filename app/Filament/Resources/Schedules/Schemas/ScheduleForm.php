<?php

namespace App\Filament\Resources\Schedules\Schemas;

use App\Models\Employee;
use App\Models\Shift;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;

class ScheduleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('employee_id')->label('Karyawan')->relationship('employee', 'full_name')->searchable()->preload()->required()->live(),
                DatePicker::make('work_date')->label('Tanggal')->required(),
                Select::make('shift_id')->label('Shift')
                    ->options(fn ($get) => self::shiftOptions($get('employee_id')))
                    ->placeholder('Off / libur')
                    ->helperText('Kosongkan untuk hari off.'),
            ]);
    }

    /** Shift dari semua lokasi tempat karyawan diizinkan bekerja. */
    public static function shiftOptions(?int $employeeId = null): array
    {
        $query = Shift::with('workLocation')->orderBy('work_location_id')->orderBy('start_time');
        if ($employeeId && $employee = Employee::find($employeeId)) {
            $query->whereIn('work_location_id', $employee->allowedLocations()->pluck('id'));
        }

        return $query->get()->mapWithKeys(fn (Shift $s) => [$s->id => $s->workLocation->name.' · '.$s->label()])->all();
    }
}
