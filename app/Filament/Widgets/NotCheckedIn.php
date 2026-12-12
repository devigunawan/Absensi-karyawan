<?php

namespace App\Filament\Widgets;

use App\Services\TodaySummary;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class NotCheckedIn extends TableWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Belum absen masuk')
            ->query(fn () => (new TodaySummary(auth()->user()?->visibleEmployeeIds()))->notCheckedInQuery()->with(['employee', 'shift.workLocation']))
            ->columns([
                TextColumn::make('employee.full_name')->label('Nama'),
                TextColumn::make('employee.phone')->label('No. HP'),
                TextColumn::make('shift.name')->label('Shift')->formatStateUsing(fn ($record) => $record->shift?->label()),
                TextColumn::make('shift.workLocation.name')->label('Lokasi'),
            ])
            ->emptyStateHeading('Semua yang terjadwal sudah absen')
            ->paginated([10, 25]);
    }
}
