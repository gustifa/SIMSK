<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;

class AppSettingPage extends Page implements HasForms
{
    use HasPageShield;
    use InteractsWithForms;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-adjustments-horizontal';
    protected static string | \UnitEnum | null $navigationGroup = 'Pengaturan';
    protected static ?string $navigationLabel = 'Identitas & Info Aplikasi';
    protected static ?string $title = 'Pengaturan Identitas Sekolah & Aplikasi';
    protected static ?int $navigationSort = 8;

    protected string $view = 'filament.pages.app-setting-page';

    public ?array $data = [];

    public function mount(): void
    {
        $appInfo = Setting::getGroup('app_info', []);
        $dapodik = Setting::getGroup('dapodik_config', []);
        $school  = Setting::getGroup('school_profile', []);

        $this->form->fill([
            'app_short_name' => $appInfo['app_short_name'] ?? config('app.name', 'SIMS SMK'),
            'version'        => $appInfo['version'] ?? 'v2.0.0-SMK',
            'tagline'        => $appInfo['tagline'] ?? 'Sistem Informasi Manajemen Sekolah Terpadu',
            'favicon_path'   => $appInfo['favicon_path'] ?? null,
            'school_name'    => $dapodik['school_name'] ?? ($school['name'] ?? 'SMK Negeri 1 Bukittinggi'),
            'npsn'           => $dapodik['npsn'] ?? ($school['npsn'] ?? ''),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Identitas Aplikasi (Sidebar & Topbar)')
                    ->description('Tampil langsung di pojok kiri atas sidebar, badge topbar, favicon tab browser, dan halaman Tentang Aplikasi.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('app_short_name')
                            ->label('Nama Singkat Aplikasi')
                            ->placeholder('Contoh: SIMS SMK')
                            ->required()
                            ->maxLength(30),
                        TextInput::make('version')
                            ->label('Versi Aplikasi')
                            ->placeholder('Contoh: v2.0.0-SMK')
                            ->required()
                            ->maxLength(25),
                        TextInput::make('tagline')
                            ->label('Tagline / Subjudul Topbar')
                            ->placeholder('Sistem Informasi Manajemen Sekolah Terpadu')
                            ->columnSpanFull()
                            ->maxLength(120),
                        FileUpload::make('favicon_path')
                            ->label('Logo / Favicon Tab Browser')
                            ->helperText('Format PNG/SVG/JPG/ICO persegi (disarankan 128x128 px). Otomatis tampil sebagai ikon tab browser.')
                            ->image()
                            ->disk('public')
                            ->directory('branding')
                            ->maxSize(1024)
                            ->columnSpanFull(),
                    ]),

                Section::make('Identitas Instansi Sekolah')
                    ->description('Otomatis terisi saat sinkronisasi Dapodik, namun tetap dapat disesuaikan secara manual.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('school_name')
                            ->label('Nama Sekolah')
                            ->required()
                            ->maxLength(150),
                        TextInput::make('npsn')
                            ->label('NPSN')
                            ->required()
                            ->maxLength(12),
                    ]),
            ]);
    }

    public function save(): void
    {
        $oldAppInfo = Setting::getGroup('app_info', []);
        $state = $this->form->getState();

        // Hapus file favicon lama di storage jika user mengganti atau menghapus gambar
        $oldFavicon = $oldAppInfo['favicon_path'] ?? null;
        $newFavicon = $state['favicon_path'] ?? null;
        if ($oldFavicon && $oldFavicon !== $newFavicon && Storage::disk('public')->exists($oldFavicon)) {
            Storage::disk('public')->delete($oldFavicon);
        }

        Setting::setGroup('app_info', [
            'app_short_name' => $state['app_short_name'],
            'version'        => $state['version'],
            'tagline'        => $state['tagline'],
            'favicon_path'   => $newFavicon,
        ]);

        // Perbarui juga profil sekolah agar sinkron dengan Topbar, Banner & AboutAppPage
        $dapodik = Setting::getGroup('dapodik_config', []);
        Setting::setGroup('dapodik_config', array_merge($dapodik, [
            'school_name' => $state['school_name'],
            'npsn'        => $state['npsn'],
        ]));

        Setting::setGroup('school_profile', array_merge(Setting::getGroup('school_profile', []), [
            'name' => $state['school_name'],
            'npsn' => $state['npsn'],
        ]));

        Notification::make()
            ->title('Pengaturan Aplikasi Disimpan')
            ->body('Identitas aplikasi, favicon, dan sekolah telah diperbarui.')
            ->success()
            ->send();

        $this->dispatch(
            'swal:alert',
            type: 'success',
            title: 'Tersimpan!',
            text: 'Identitas aplikasi, logo favicon, dan sekolah berhasil diperbarui.'
        );
    }
}