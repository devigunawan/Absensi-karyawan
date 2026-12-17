<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Schedule extends Model
{
    protected $fillable = ['employee_id', 'work_date', 'shift_id', 'is_auto'];

    protected static function booted(): void
    {
        // Jadwal otomatis yang diubah HR menjadi jadwal manual, sehingga tidak ditimpa lagi.
        static::updating(function (Schedule $s) {
            if ($s->isDirty('shift_id') && ! $s->isDirty('is_auto')) {
                $s->is_auto = false;
            }
        });
    }

    protected function casts(): array
    {
        return ['work_date' => 'date', 'is_auto' => 'boolean'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function isOff(): bool
    {
        return $this->shift_id === null;
    }
}
