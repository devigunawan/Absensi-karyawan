<?php

namespace App\Exports;

use App\Services\AttendanceReport;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class AttendanceRecapExport implements Export, WithMultipleSheets
{
    public function __construct(private AttendanceReport $report) {}

    public function sheets(): array
    {
        return [
            new ReportSheet('Rekap', AttendanceReport::summaryHeadings(), $this->report->summaryRows()),
            new ReportSheet('Detail harian', AttendanceReport::detailHeadings(), $this->report->detailRows()),
        ];
    }
}
