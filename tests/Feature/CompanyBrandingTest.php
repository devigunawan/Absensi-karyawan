<?php

namespace Tests\Feature;

use App\Filament\Pages\CompanySettings;
use App\Filament\Resources\WorkLocations\Pages\CreateWorkLocation;
use App\Models\CompanySetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CompanyBrandingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-14 06:55');
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function actingAsEmail(string $email): void
    {
        $this->actingAs(User::where('email', $email)->first());
    }

    private function saveWithLogo(string $file = 'logo.png'): CompanySetting
    {
        $this->actingAsEmail('admin@contoh.test');
        Livewire::test(CompanySettings::class)
            ->set('data.logo_path', [])
            ->fillForm(['name' => 'Hysses', 'primary_color' => '#36573b', 'logo_path' => UploadedFile::fake()->image($file, 300, 100)])
            ->call('save')->assertHasNoFormErrors();

        return CompanySetting::sole();
    }

    public function test_defaults_work_before_anything_is_saved(): void
    {
        $this->get('/masuk')->assertOk()->assertSee('--brand:#000000', false)->assertSee('Absensi Karyawan');
        $this->get('/merek/logo')->assertNotFound();
        $this->get('/merek/ikon-192')->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    public function test_admin_saves_logo_and_color_used_in_admin_and_mobile(): void
    {
        $setting = $this->saveWithLogo();
        Storage::disk('local')->assertExists($setting->logo_path);
        $logo = e($setting->logoUrl());

        $this->get('/admin')->assertOk()->assertSee($logo, false);
        $this->get('/admin/logo-warna')->assertOk();

        $this->actingAsEmail('budi@contoh.test');
        foreach (['/app', '/app/absen/masuk', '/app/absen/pulang'] as $url) {
            $this->get($url)->assertOk()->assertSee($logo, false)->assertSee('--brand:#36573b', false);
        }
    }

    public function test_logo_icon_and_manifest_are_public(): void
    {
        $this->saveWithLogo();
        auth()->logout();

        $this->get('/merek/logo')->assertOk()->assertHeader('Content-Type', 'image/png');
        $size = getimagesizefromstring($this->get('/merek/ikon-512')->assertOk()->getContent());
        $this->assertSame([512, 512], [$size[0], $size[1]]);
        $this->get('/manifest.webmanifest')->assertOk()->assertJsonPath('name', 'Hysses')->assertJsonPath('start_url', '/app');
    }

    public function test_replacing_logo_deletes_the_old_file(): void
    {
        $old = $this->saveWithLogo()->logo_path;
        $new = $this->saveWithLogo('baru.png')->logo_path;

        $this->assertNotSame($old, $new);
        Storage::disk('local')->assertMissing($old);
        Storage::disk('local')->assertExists($new);
    }

    public function test_saving_without_changing_logo_keeps_it(): void
    {
        $path = $this->saveWithLogo()->logo_path;
        Livewire::test(CompanySettings::class)->fillForm(['name' => 'PT Lain'])->call('save')->assertHasNoFormErrors();

        $this->assertSame(['PT Lain', $path], array_values(CompanySetting::sole()->only(['name', 'logo_path'])));
        Storage::disk('local')->assertExists($path);
    }

    public function test_svg_and_invalid_color_are_rejected(): void
    {
        $this->actingAsEmail('admin@contoh.test');
        Livewire::test(CompanySettings::class)
            ->fillForm(['name' => 'X', 'primary_color' => 'red;}', 'logo_path' => UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>')])
            ->call('save')->assertHasFormErrors(['primary_color', 'logo_path']);
        $this->assertDatabaseCount('company_settings', 0);
    }

    public function test_supervisor_cannot_open_settings(): void
    {
        $this->actingAsEmail('rina@contoh.test');
        $this->get('/admin/logo-warna')->assertForbidden();
    }

    public function test_menu_labels_and_shift_hours_only_edited_in_one_place(): void
    {
        $this->actingAsEmail('admin@contoh.test');
        $this->get('/admin/work-locations/1/edit')->assertOk()->assertDontSee('Jam shift di lokasi ini');
        $this->get('/admin/work-locations')->assertOk()->assertSee('3 shift');

        Livewire::test(CreateWorkLocation::class)
            ->fillForm(['name' => 'Toko', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_m' => 100])
            ->call('create')->assertHasNoFormErrors()->assertNotified('Lokasi disimpan');
    }
}
