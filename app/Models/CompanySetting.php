<?php

namespace App\Models;

use App\Support\BrandColor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Identitas perusahaan pemakai aplikasi: nama, logo, dan warna.
 * Satu instalasi melayani satu perusahaan, jadi tabel ini hanya berisi satu baris.
 */
class CompanySetting extends Model
{
    public const LOGO_DISK = 'local';

    protected $fillable = ['name', 'logo_path', 'primary_color'];

    protected $attributes = [
        'name' => 'Absensi Karyawan',
        'primary_color' => '#000000',
    ];

    /** Pengaturan yang berlaku; nilai bawaan dipakai selama belum pernah disimpan. Dibaca sekali per permintaan. */
    public static function current(): self
    {
        if (! app()->bound(self::class)) {
            app()->scoped(self::class, fn () => self::query()->first() ?? new self);
        }

        return app(self::class);
    }

    protected static function booted(): void
    {
        static::saved(fn () => app()->forgetInstance(self::class));
        static::updated(function (self $setting) {
            $old = $setting->getOriginal('logo_path');
            if ($old && $old !== $setting->logo_path) {
                Storage::disk(self::LOGO_DISK)->delete($old);
            }
        });
    }

    public function color(): BrandColor
    {
        return new BrandColor($this->primary_color);
    }

    public function hasLogo(): bool
    {
        return filled($this->logo_path) && Storage::disk(self::LOGO_DISK)->exists($this->logo_path);
    }

    public function logoUrl(): ?string
    {
        return $this->hasLogo() ? route('merek.logo', ['v' => $this->version()]) : null;
    }

    public function iconUrl(int $size): string
    {
        return route('merek.ikon', ['size' => $size, 'v' => $this->version()]);
    }

    /** Berubah setiap kali logo diganti, supaya HP tidak menampilkan logo lama dari cache. */
    private function version(): string
    {
        return substr(md5((string) $this->logo_path), 0, 8);
    }
}
