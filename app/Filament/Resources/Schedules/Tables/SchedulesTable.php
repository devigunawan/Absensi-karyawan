<?php

namespace App\Filament\Resources\Schedules\Tables;

use App\Filament\Resources\Schedules\Schemas\ScheduleForm;
use App\Models\Employee;
use App\Models\Schedule;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\CarbonPeriod;

class SchedulesTable
{
    public const DAYS = [1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'];

    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('work_date')
            ->columns([
                TextColumn::make('work_date')->label('Tanggal')->date('D, d M Y')->sortable(),
                TextColumn::make('employee.full_name')->label('Karyawan')->searchable()->sortable(),
                TextColumn::make('shift.workLocation.name')->label('Lokasi'),
                TextColumn::make('shift_id')->label('Shift')->badge()
                    ->formatStateUsing(fn ($state, Schedule $record) => $record->shift?->label() ?? 'Off')
                    ->default('Off')
                    ->description(fn (Schedule $record) => $record->is_auto ? 'otomatis' : 'manual')
                    ->color(fn (Schedule $record) => match ($record->shift?->name) { 'Pagi' => 'info', 'Siang' => 'warning', 'Malam' => 'primary', null => 'gray', default => 'success' }),
            ])
            ->filters([
                Filter::make('week')
                    ->schema([DatePicker::make('from')->label('Dari')->default(now()->startOfWeek()), DatePicker::make('until')->label('Sampai')->default(now()->endOfWeek())])
                    ->query(fn (Builder $q, array $data) => $q
                        ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('work_date', '>=', $d))
                        ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('work_date', '<=', $d))),
                SelectFilter::make('location')->label('Lokasi')
                    ->relationship('employee.primaryLocation', 'name'),
            ])
            ->headerActions([
                Action::make('bulkFill')
                    ->label('Isi banyak tanggal')
                    ->icon('heroicon-o-calendar')
                    ->schema([
                        Select::make('employees')->label('Karyawan')->multiple()->required()
                            ->options(fn () => Employee::where('is_active', true)->orderBy('full_name')->pluck('full_name', 'id')),
                        DatePicker::make('from')->label('Dari tanggal')->required(),
                        DatePicker::make('until')->label('Sampai tanggal')->required()->afterOrEqual('from'),
                        CheckboxList::make('days')->label('Hari')->options(self::DAYS)->default(array_keys(self::DAYS))->columns(7)->required(),
                        Select::make('shift_id')->label('Shift')->options(fn () => ScheduleForm::shiftOptions())->placeholder('Off / libur'),
                    ])
                    ->action(function (array $data) {
                        $count = 0;
                        foreach (CarbonPeriod::create($data['from'], $data['until']) as $date) {
                            if (! in_array($date->dayOfWeekIso, array_map('intval', $data['days']), true)) {
                                continue;
                            }
                            foreach ($data['employees'] as $employeeId) {
                                Schedule::updateOrCreate(
                                    ['employee_id' => $employeeId, 'work_date' => $date->toDateString()],
                                    ['shift_id' => $data['shift_id'] ?: null]
                                );
                                $count++;
                            }
                        }
                        Notification::make()->title("{$count} jadwal disimpan")->success()->send();
                    }),
                Action::make('copyWeek')
                    ->label('Salin minggu lalu')
                    ->icon('heroicon-o-document-duplicate')
                    ->schema([DatePicker::make('week')->label('Salin ke minggu yang berisi tanggal')->default(now()->addWeek()->startOfWeek())->required()])
                    ->action(function (array $data) {
                        $target = Carbon::parse($data['week'])->startOfWeek();
                        $source = $target->copy()->subWeek();
                        $rows = Schedule::whereDate('work_date', '>=', $source)->whereDate('work_date', '<=', $source->copy()->endOfWeek())->get();
                        foreach ($rows as $row) {
                            Schedule::updateOrCreate(
                                ['employee_id' => $row->employee_id, 'work_date' => $row->work_date->copy()->addWeek()->toDateString()],
                                ['shift_id' => $row->shift_id]
                            );
                        }
                        Notification::make()->title($rows->count().' jadwal disalin ke minggu '.$target->format('d M'))->success()->send();
                    }),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
