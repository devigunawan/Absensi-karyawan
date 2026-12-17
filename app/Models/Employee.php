<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'join_date' => 'date',
            'contract_end_date' => 'date',
            'exit_date' => 'date',
            'is_active' => 'boolean',
            'work_days' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'supervisor_id');
    }

    public function subordinates(): HasMany
    {
        return $this->hasMany(Employee::class, 'supervisor_id');
    }

    public function defaultShift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'default_shift_id');
    }

    public function primaryLocation(): BelongsTo
    {
        return $this->belongsTo(WorkLocation::class, 'primary_location_id');
    }

    /** Lokasi lain yang diizinkan selain lokasi utama. */
    public function otherLocations(): BelongsToMany
    {
        return $this->belongsToMany(WorkLocation::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /** Semua lokasi tempat karyawan boleh absen (utama + lainnya), yang aktif. */
    public function allowedLocations()
    {
        $ids = $this->otherLocations()->pluck('work_locations.id')->push($this->primary_location_id)->filter()->unique();

        return WorkLocation::whereIn('id', $ids)->where('is_active', true)->get();
    }
}
