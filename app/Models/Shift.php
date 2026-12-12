<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Shift extends Model
{
    protected $fillable = ['work_location_id', 'name', 'start_time', 'end_time', 'late_tolerance_minutes', 'checkin_open_minutes'];

    protected function casts(): array
    {
        return [
            'late_tolerance_minutes' => 'integer',
            'checkin_open_minutes' => 'integer',
        ];
    }

    public function workLocation(): BelongsTo
    {
        return $this->belongsTo(WorkLocation::class);
    }

    /** Shift melewati tengah malam (mis. 23.00–07.00). */
    public function crossesMidnight(): bool
    {
        return substr($this->end_time, 0, 5) <= substr($this->start_time, 0, 5);
    }

    public function label(): string
    {
        return sprintf('%s %s–%s', $this->name, str_replace(':', '.', substr($this->start_time, 0, 5)), str_replace(':', '.', substr($this->end_time, 0, 5)));
    }
}
