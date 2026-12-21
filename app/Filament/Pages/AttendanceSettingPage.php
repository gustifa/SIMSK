<?php

namespace App\Filament\Pages;

use App\Models\Classroom;
use App\Models\Setting;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AttendanceSettingPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clock';
    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';
    protected static ?string $navigationLabel = 'Jam & Aturan Presensi';
    protected static ?string $title = 'Pengaturan Jam & Aturan Presensi';
    protected static ?int $navigationSort = 4;
    protected string $view = 'filament.pages.attendance-setting-page';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(Setting::getGroup('attendance_rules', [
            'gate_open_time' => '06:00',
            'school_start_time' => '07:15',
            'auto_absent_time' => '09:00',
            'checkout_open_time' => '15:00',
            'school_end_time' => '17:00',
            'restrict_classrooms' => false,
            'allowed_classroom_ids' => [],
        ]));
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Jadwal Jam Presensi Gerbang')
                    ->description('Tentukan rentang waktu pengambilan absensi masuk dan pulang siswa.')
                    ->columns(3)
                    ->schema([
                        TextInput::make('gate_open_time')
                            ->label('Mulai Buka Absen Masuk')
                            ->type('time')
                            ->required(),
                        TextInput::make('school_start_time')
                            ->label('Jam Masuk (Batas Terlambat)')
                            ->type('time')
                            ->required(),
                        TextInput::make('auto_absent_time')
                            ->label('Batas Akhir / Auto-Alpa')
                            ->type('time')
                            ->required(),
                        TextInput::make('checkout_open_time')
                            ->label('Mulai Buka Absen Pulang')
                            ->type('time')
                            ->required(),
                        TextInput::make('school_end_time')
                            ->label('Batas Tutup Absen Pulang')
                            ->type('time')
                            ->required(),
                    ]),

                Section::make('Kelas Peserta Absensi Gerbang')
                    ->description('Aktifkan jika ada kelas yang sedang PKL di industri sehingga dikecualikan dari absen gerbang.')
                    ->schema([
                        Toggle::make('restrict_classrooms')
                            ->label('Batasi Hanya Kelas Tertentu yang Wajib Absen Gerbang')
                            ->live(),
                        CheckboxList::make('allowed_classroom_ids')
                            ->label('Pilih Kelas Aktif Sekolah')
                            ->options(fn () => Classroom::orderBy('name')->pluck('name', 'id'))
                            ->columns(3)
                            ->bulkToggleable()
                            ->visible(fn ($get) => (bool) $get('restrict_classrooms')),
                    ]),
            ]);
    }

    public function save(): void
    {
        Setting::setGroup('attendance_rules', $this->form->getState(), 'attendance');

        Notification::make()
            ->title('Pengaturan presensi berhasil disimpan!')
            ->success()
            ->send();
    }
}