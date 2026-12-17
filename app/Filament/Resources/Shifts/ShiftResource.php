<?php

namespace App\Filament\Resources\Shifts;

use App\Filament\Resources\Shifts\Pages\ManageShifts;
use App\Models\Schedule;
use App\Models\Shift;
use App\Models\WorkLocation;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

/** Master data shift: jam kerja per lokasi (Pagi, Siang, Malam, dst.). */
class ShiftResource extends Resource
{
    use \App\Filament\Concerns\AdminOnly;

    protected static ?string $model = Shift::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'shift';

    protected static ?string $pluralModelLabel = 'Master shift';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('work_location_id')->label('Lokasi kerja')
                ->options(fn () => WorkLocation::orderBy('name')->pluck('name', 'id'))
                ->required()->searchable()->columnSpanFull(),
            TextInput::make('name')->label('Nama shift')->required()->maxLength(50)->placeholder('Pagi')
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, $get) => $rule->where('work_location_id', $get('work_location_id')))
                ->validationMessages(['unique' => 'Nama shift ini sudah ada di lokasi tersebut.'])
                ->columnSpanFull(),
            TimePicker::make('start_time')->label('Jam mulai')->required()->seconds(false)->native(true),
            TimePicker::make('end_time')->label('Jam selesai')->required()->seconds(false)->native(true)
                ->helperText('Boleh melewati tengah malam, misalnya 23.00–07.00.'),
            TextInput::make('late_tolerance_minutes')->label('Toleransi terlambat (menit)')->integer()->minValue(0)->maxValue(120)->default(10)->required(),
            TextInput::make('checkin_open_minutes')->label('Absen masuk dibuka (menit sebelum mulai)')->integer()->minValue(0)->maxValue(240)->default(60)->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->orderBy('work_location_id')->orderBy('start_time'))
            ->columns([
                TextColumn::make('workLocation.name')->label('Lokasi')->sortable()->searchable(),
                TextColumn::make('name')->label('Shift')->weight('bold')->searchable(),
                TextColumn::make('start_time')->label('Mulai')->formatStateUsing(fn ($state) => str_replace(':', '.', substr($state, 0, 5))),
                TextColumn::make('end_time')->label('Selesai')->formatStateUsing(fn ($state, Shift $record) => str_replace(':', '.', substr($state, 0, 5)).($record->crossesMidnight() ? ' (+1 hari)' : '')),
                TextColumn::make('late_tolerance_minutes')->label('Toleransi')->suffix(' mnt'),
                TextColumn::make('checkin_open_minutes')->label('Absen dibuka')->formatStateUsing(fn ($state) => "$state mnt sebelum"),
            ])
            ->filters([
                SelectFilter::make('work_location_id')->label('Lokasi')->relationship('workLocation', 'name'),
            ])
            ->recordActions([
                EditAction::make(),
                ReplicateAction::make()->label('Salin')
                    ->schema(fn (Schema $schema) => static::form($schema))
                    ->modalHeading('Salin shift ke lokasi lain'),
                DeleteAction::make()
                    ->before(function (Shift $record, DeleteAction $action) {
                        if (Schedule::where('shift_id', $record->id)->exists()) {
                            \Filament\Notifications\Notification::make()->danger()
                                ->title('Shift tidak bisa dihapus')
                                ->body('Shift ini sudah dipakai di jadwal karyawan. Ubah jadwalnya dulu, atau cukup ganti jam shift ini.')
                                ->send();
                            $action->cancel();
                        }
                    }),
            ])
            ->emptyStateHeading('Belum ada shift')
            ->emptyStateDescription('Tambahkan shift, misalnya Pagi 07.00–15.00, Siang 15.00–23.00 dan Malam 23.00–07.00, untuk setiap lokasi kerja.');
    }

    public static function getPages(): array
    {
        return ['index' => ManageShifts::route('/')];
    }
}
