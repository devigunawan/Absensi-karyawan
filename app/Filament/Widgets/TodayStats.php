<?php

namespace App\Filament\Widgets;

use App\Services\TodaySummary;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TodayStats extends StatsOverviewWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    protected function getHeading(): ?string
    {
        return 'Kehadiran hari ini, '.now()->translatedFormat('l, j F Y');
    }

    protected function getStats(): array
    {
        $c = (new TodaySummary(auth()->user()?->visibleEmployeeIds()))->counts();

        return [
            Stat::make('Terjadwal masuk', $c['scheduled']),
            Stat::make('Sudah absen masuk', $c['present'])->color('success'),
            Stat::make('Terlambat', $c['late'])->color($c['late'] ? 'warning' : 'gray'),
            Stat::make('Belum absen', $c['absent'])->description('Shift sudah mulai')->color($c['absent'] ? 'danger' : 'gray'),
            Stat::make('Perlu dicek', $c['flagged'])->description('Lokasi mencurigakan')->color($c['flagged'] ? 'danger' : 'gray'),
        ];
    }
}
