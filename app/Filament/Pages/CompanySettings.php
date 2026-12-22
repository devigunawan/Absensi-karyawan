<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\AdminOnly;
use App\Models\CompanySetting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/** Nama, logo, dan warna perusahaan untuk web admin dan aplikasi karyawan. */
class CompanySettings extends Page
{
    use AdminOnly;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Logo & Warna';

    protected static ?string $title = 'Logo & Warna';

    protected static ?string $slug = 'logo-warna';

    protected static ?int $navigationSort = 4;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(CompanySetting::current()->only(['name', 'logo_path', 'primary_color']));
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make()
                ->description('Berlaku di web admin dan aplikasi karyawan di HP.')
                ->columns(2)
                ->schema([
                    TextInput::make('name')->label('Nama perusahaan')->required()->maxLength(50)
                        ->helperText('Tampil di tempat logo selama logo belum diunggah.'),
                    ColorPicker::make('primary_color')->label('Warna utama')->required()->hex()
                        ->regex('/^#[0-9a-fA-F]{6}$/')
                        ->validationMessages(['regex' => 'Isi kode warna 6 digit, misalnya #000000.'])
                        ->helperText('Dipakai untuk tombol, tautan, dan menu aktif.'),
                    FileUpload::make('logo_path')->label('Logo')->columnSpanFull()
                        ->disk(CompanySetting::LOGO_DISK)->directory('merek')->visibility('private')
                        ->image()->extraAttributes(['class' => 'logo-upload'])->acceptedFileTypes(['image/png', 'image/jpeg'])->maxSize(2048)
                        ->helperText('PNG atau JPG, maksimal 2 MB. Logo tampil di latar putih, jadi pilih versi gelap, sebaiknya PNG transparan.'),
                ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Simpan')->submit('save')->keyBindings(['mod+s']),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $setting = CompanySetting::query()->firstOrNew();
        $setting->fill($this->form->getState())->save();

        Notification::make()->success()->title('Logo & warna disimpan')->send();

        // Muat ulang penuh supaya logo dan warna baru langsung terlihat di seluruh panel.
        $this->redirect(static::getUrl());
    }
}
