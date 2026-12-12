<?php

namespace App\Filament\Resources\Attendances\Tables;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Forms\Components\DatePicker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\URL;

class AttendancesTable
{
    public const FLAG_LABELS = [
        'akurasi_tidak_wajar' => 'Akurasi GPS tidak wajar',
        'koordinat_berulang' => 'Koordinat persis sama berulang',
        'lompatan_lokasi' => 'Lompatan lokasi tidak masuk akal',
    ];

    public static function photoUrl(Attendance $a, string $kind): ?string
    {
        $path = $kind === 'masuk' ? $a->check_in_photo : $a->check_out_photo;

        return $path ? URL::temporarySignedRoute('absensi.foto', now()->addMinutes(30), ['attendance' => $a->id, 'kind' => $kind]) : null;
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('work_date', 'desc')
            ->columns([
                TextColumn::make('work_date')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('employee.full_name')->label('Nama')->searchable()->sortable()->weight('bold'),
                TextColumn::make('shift.name')->label('Shift'),
                TextColumn::make('check_in_at')->label('Masuk')->dateTime('H.i')
                    ->description(fn (Attendance $r) => $r->check_in_at ? $r->checkInLocation?->name.' · '.$r->check_in_distance_m.' m' : null),
                TextColumn::make('check_out_at')->label('Pulang')->dateTime('H.i')->placeholder('—')
                    ->description(fn (Attendance $r) => $r->check_out_at ? $r->checkOutLocation?->name.' · '.$r->check_out_distance_m.' m' : null),
                TextColumn::make('late_minutes')->label('Status')->badge()
                    ->formatStateUsing(fn ($state, Attendance $r) => $r->statusLabel())
                    ->color(fn (Attendance $r) => $r->late_minutes > 0 ? 'warning' : 'success'),
                TextColumn::make('flags')->label('Tanda')->badge()->color('danger')
                    ->formatStateUsing(fn ($state) => self::FLAG_LABELS[$state] ?? $state)->placeholder('—'),
            ])
            ->filters([
                Filter::make('date')
                    ->schema([DatePicker::make('date')->label('Tanggal')->default(now())])
                    ->query(fn (Builder $q, array $data) => $q->when($data['date'] ?? null, fn ($q, $d) => $q->whereDate('work_date', $d))),
                SelectFilter::make('check_in_location_id')->label('Lokasi')->relationship('checkInLocation', 'name'),
                Filter::make('late')->label('Hanya yang terlambat')->query(fn (Builder $q) => $q->where('late_minutes', '>', 0)),
                Filter::make('flagged')->label('Hanya yang ditandai')->query(fn (Builder $q) => $q->whereNotNull('flags')),
            ])
            ->recordActions([
                Action::make('detail')
                    ->label('Detail')
                    ->icon('heroicon-o-eye')
                    ->modalSubmitAction(false)
                    ->schema(fn (Attendance $record) => [
                        Grid::make(2)->schema([
                            ImageEntry::make('in')->label('Selfie masuk')->state(self::photoUrl($record, 'masuk'))->imageHeight(260),
                            ImageEntry::make('out')->label('Selfie pulang')->state(self::photoUrl($record, 'pulang'))->imageHeight(260),
                            TextEntry::make('in_info')->hiddenLabel()->state($record->check_in_at ? sprintf('Masuk %s · %d m · akurasi %d m', $record->check_in_at->format('H.i'), $record->check_in_distance_m, $record->check_in_accuracy_m) : 'Belum absen masuk'),
                            TextEntry::make('out_info')->hiddenLabel()->state($record->check_out_at ? sprintf('Pulang %s · %d m · akurasi %d m', $record->check_out_at->format('H.i'), $record->check_out_distance_m, $record->check_out_accuracy_m) : 'Belum absen pulang'),
                        ]),
                    ]),
                Action::make('correct')
                    ->label('Koreksi')
                    ->visible(fn () => auth()->user()?->isAdmin())
                    ->icon('heroicon-o-pencil-square')
                    ->color('warning')
                    ->fillForm(fn (Attendance $record) => ['check_in_at' => $record->check_in_at, 'check_out_at' => $record->check_out_at])
                    ->schema([
                        DateTimePicker::make('check_in_at')->label('Jam masuk')->seconds(false),
                        DateTimePicker::make('check_out_at')->label('Jam pulang')->seconds(false)->afterOrEqual('check_in_at'),
                        Textarea::make('reason')->label('Alasan koreksi')->required()->rows(2),
                    ])
                    ->action(function (Attendance $record, array $data) {
                        $before = $record->only(['check_in_at', 'check_out_at', 'late_minutes']);
                        $record->check_in_at = $data['check_in_at'];
                        $record->check_out_at = $data['check_out_at'];
                        if ($record->shift && $record->check_in_at) {
                            $start = $record->work_date->copy()->setTimeFromTimeString($record->shift->start_time);
                            $record->late_minutes = app(\App\Services\AttendanceService::class)->lateMinutes($start, $record->check_in_at, $record->shift->late_tolerance_minutes);
                        }
                        $record->save();
                        AttendanceCorrection::create([
                            'attendance_id' => $record->id,
                            'corrected_by' => auth()->id(),
                            'before' => $before,
                            'after' => $record->only(['check_in_at', 'check_out_at', 'late_minutes']),
                            'reason' => $data['reason'],
                        ]);
                        Notification::make()->title('Koreksi disimpan dan tercatat')->success()->send();
                    }),
            ]);
    }
}
