<?php

namespace App\Filament\Pages;

use App\Exports\AttendanceRecapExport;
use App\Models\WorkLocation;
use App\Services\AttendanceReport;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;

class Reports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected static ?string $navigationLabel = 'Laporan';

    protected static ?string $title = 'Laporan';

    protected static ?string $slug = 'laporan';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.reports';

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    /** 12 bulan terakhir, terbaru di atas. */
    public static function monthOptions(): array
    {
        return collect(range(0, 11))
            ->mapWithKeys(fn ($i) => [($m = now()->startOfMonth()->subMonths($i))->format('Y-m') => $m->translatedFormat('F Y')])
            ->all();
    }

    public function attendanceRecapAction(): Action
    {
        return Action::make('attendanceRecap')
            ->label('Unduh rekap kehadiran')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->modalHeading('Rekap kehadiran bulanan')
            ->modalSubmitActionLabel('Unduh Excel')
            ->schema([
                Select::make('month')->label('Bulan')->options(self::monthOptions())->default(now()->format('Y-m'))->required(),
                Select::make('location')->label('Lokasi utama karyawan')->options(WorkLocation::pluck('name', 'id'))->placeholder('Semua lokasi'),
            ])
            ->action(function (array $data) {
                $report = AttendanceReport::forMonth($data['month'], $data['location'] ? (int) $data['location'] : null);
                $file = 'rekap-kehadiran-'.$data['month'].'.xlsx';

                return Excel::download(new AttendanceRecapExport($report), $file);
            });
    }
}
