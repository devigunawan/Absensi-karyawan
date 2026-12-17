<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    protected static function booted(): void
    {
        // Libur baru: jadwal otomatis di tanggal itu menjadi Off (jadwal manual tidak disentuh).
        static::saved(fn (Holiday $h) => Schedule::where('is_auto', true)->whereDate('work_date', $h->date)->update(['shift_id' => null]));
    }

    protected $fillable = ['date', 'name', 'type'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }
}
