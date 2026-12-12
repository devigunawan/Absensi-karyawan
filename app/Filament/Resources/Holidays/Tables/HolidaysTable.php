<?php

namespace App\Filament\Resources\Holidays\Tables;

use App\Filament\Resources\Holidays\Schemas\HolidayForm;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class HolidaysTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('date')
            ->columns([
                TextColumn::make('date')->label('Tanggal')->date('l, d M Y')->sortable(),
                TextColumn::make('name')->label('Nama')->searchable(),
                TextColumn::make('type')->label('Jenis')->badge()->formatStateUsing(fn ($state) => HolidayForm::TYPES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) { 'nasional' => 'danger', 'cuti_bersama' => 'info', default => 'gray' }),
            ])
            ->filters([SelectFilter::make('type')->label('Jenis')->options(HolidayForm::TYPES)])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
