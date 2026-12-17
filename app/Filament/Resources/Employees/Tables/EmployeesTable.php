<?php

namespace App\Filament\Resources\Employees\Tables;

use App\Filament\Resources\Employees\Schemas\EmployeeForm;
use App\Services\ScheduleGenerator;
use Filament\Actions\BulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class EmployeesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('full_name')
            ->columns([
                TextColumn::make('employee_number')->label('No. induk')->searchable()->sortable(),
                TextColumn::make('full_name')->label('Nama')->searchable()->sortable()->weight('bold'),
                TextColumn::make('position.name')->label('Jabatan')->description(fn ($record) => $record->department?->name),
                TextColumn::make('primaryLocation.name')->label('Lokasi utama'),
                TextColumn::make('employment_status')->label('Status')->badge()
                    ->formatStateUsing(fn ($state, $record) => (EmployeeForm::STATUSES[$state] ?? $state).($record->contract_end_date ? ' · s.d. '.$record->contract_end_date->format('d M Y') : ''))
                    ->color(fn ($record) => $record->contract_end_date && $record->contract_end_date->lte(now()->addDays(30)) ? 'warning' : 'gray'),
                TextColumn::make('supervisor.full_name')->label('Atasan'),
                TextColumn::make('defaultShift.name')->label('Shift tetap')->placeholder('Manual')
                    ->formatStateUsing(fn ($state, $record) => $record->defaultShift?->label()),
            ])
            ->filters([
                SelectFilter::make('primary_location_id')->label('Lokasi')->relationship('primaryLocation', 'name'),
                SelectFilter::make('employment_status')->label('Status')->options(EmployeeForm::STATUSES),
                TernaryFilter::make('is_active')->label('Aktif')->default(true),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([
                BulkAction::make('setWorkPattern')
                    ->label('Atur shift tetap')
                    ->icon('heroicon-o-clock')
                    ->modalSubmitActionLabel('Simpan')
                    ->modalDescription('Shift dan hari kerja ini berlaku untuk semua karyawan yang dipilih. Jadwal harian dibuat otomatis; jadwal yang sudah diubah manual tidak ditimpa.')
                    ->schema(EmployeeForm::workPatternFields(forBulk: true))
                    ->action(function (Collection $records, array $data) {
                        $generator = app(ScheduleGenerator::class);
                        foreach ($records as $employee) {
                            $employee->update(['default_shift_id' => $data['default_shift_id'], 'work_days' => array_map('intval', $data['work_days'])]);
                            $generator->regenerate($employee);
                        }
                        Notification::make()->success()->title('Shift tetap diatur untuk '.$records->count().' karyawan')->send();
                    })
                    ->deselectRecordsAfterCompletion(),
            ]);
    }
}
