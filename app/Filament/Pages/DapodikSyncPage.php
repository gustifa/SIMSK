<?php

namespace App\Filament\Pages;

use App\Models\AcademicYear;
use App\Models\Setting;
use App\Services\CloudflareTunnelService;
use App\Services\DapodikSyncService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use RuntimeException;
use Throwable;

class DapodikSyncPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-path-rounded-square';
    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';
    protected static ?string $navigationLabel = 'Sinkronisasi Dapodik';
    protected static ?string $title = 'Integrasi Web Service Lokal Dapodik';
    protected static ?int $navigationSort = 8;
    protected string $view = 'filament.pages.dapodik-sync-page';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('admin') ?? false;
    }

    public function mount(): void
    {
        $saved = Setting::getGroup('dapodik_config', [
            'base_url' => 'http://114.4.104.227:5726',
            'npsn'     => '10307532',
            'token'    => '',
            'timeout'  => 120,
        ]);

        $this->form->fill($saved);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Konfigurasi Koneksi Web Service Dapodik')
                    ->description('Masukkan URL server Dapodik (port default 5774 atau port aktif sekolah seperti 5726), NPSN, dan Bearer Token dari menu Pengaturan → Web Service di Aplikasi Dapodik.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('base_url')
                            ->label('URL Server Dapodik')
                            ->placeholder('http://114.4.104.227:5726')
                            ->url()
                            ->required()
                            ->helperText('Tanpa garis miring di akhir atau /#Pengaturan (contoh: http://114.4.104.227:5726).'),
                        TextInput::make('npsn')
                            ->label('NPSN Sekolah')
                            ->placeholder('Contoh: 10307532')
                            ->maxLength(16)
                            ->required(),
                        TextInput::make('token')
                            ->label('Bearer Token Web Service')
                            ->password()
                            ->revealable()
                            ->required()
                            ->columnSpanFull()
                            ->helperText('Token disimpan dinamis di database sehingga mudah diganti setiap semester.'),
                        TextInput::make('timeout')
                            ->label('Batas Waktu Koneksi (Detik)')
                            ->numeric()
                            ->default(120)
                            ->minValue(5)
                            ->maxValue(300)
                            ->required(),
                    ]),
            ]);
    }

    protected function notifyUser(string $type, string $title, string $message): void
    {
        $notif = Notification::make()->title($title)->body($message);
        $type === 'success' ? $notif->success() : $notif->danger()->persistent();
        $notif->send();

        $this->dispatch('swal:alert', type: $type, title: $title, text: $message);
    }

    protected function persistConfig(): array
    {
        $state = $this->form->getState();
        $state['base_url'] = rtrim(trim((string) $state['base_url']), '/');
        $state['npsn']     = trim((string) $state['npsn']);
        $state['token']    = trim((string) $state['token']);
        $state['timeout']  = (int) ($state['timeout'] ?? 120);

        Setting::setGroup('dapodik_config', $state, 'dapodik');

        return $state;
    }

    public function saveConfig(): void
    {
        $this->persistConfig();
        $this->notifyUser('success', 'Tersimpan!', 'Konfigurasi & Token Dapodik berhasil disimpan ke database.');
    }

    public function getTunnelStatus(): array
    {
        $tunnel = app(CloudflareTunnelService::class);
        $running = $tunnel->isRunning();
        $url = $running ? $tunnel->getPublicUrl() : null;

        return [
            'running'  => $running,
            'url'      => $url,
            'push_url' => $url ? "{$url}/api/dapodik/push" : null,
        ];
    }

    public function getPowerShellScriptProperty(): string
    {
        $state = $this->form->getState();
        $status = $this->getTunnelStatus();
        $pushUrl = $status['push_url'] ?? 'https://AKTIFKAN-TUNNEL-DULU/api/dapodik/push';
        $token = trim((string) ($state['token'] ?? 'el4Jy4vZCa2kSlx'));
        $npsn = trim((string) ($state['npsn'] ?? '10307532'));

        return <<<PS1
\$DapodikUrl = "http://127.0.0.1:5726"
\$SimUrl     = "{$pushUrl}"
\$Token      = "{$token}"
\$Npsn       = "{$npsn}"

\$Headers = @{
    "Authorization" = "Bearer \$Token"
    "Accept"        = "application/json"
}

try {
    Write-Host "1. Mengambil data Sekolah, GTK, Rombel & Siswa dari API Dapodik (127.0.0.1)..." -ForegroundColor Cyan
    \$sekolah = (Invoke-RestMethod -Uri "\$DapodikUrl/WebService/getSekolah?npsn=\$Npsn" -Headers \$Headers).rows
    \$gtk     = (Invoke-RestMethod -Uri "\$DapodikUrl/WebService/getGtk?npsn=\$Npsn" -Headers \$Headers).rows
    \$rombel  = (Invoke-RestMethod -Uri "\$DapodikUrl/WebService/getRombonganBelajar?npsn=\$Npsn" -Headers \$Headers).rows
    \$siswa   = (Invoke-RestMethod -Uri "\$DapodikUrl/WebService/getPesertaDidik?npsn=\$Npsn" -Headers \$Headers).rows

    Write-Host "2. Mengirim ke API SIMS SMK..." -ForegroundColor Yellow
    \$Payload = @{
        sekolah = \$sekolah
        gtk     = \$gtk
        rombel  = \$rombel
        siswa   = \$siswa
    } | ConvertTo-Json -Depth 10 -Compress

    \$Utf8Bytes = [System.Text.Encoding]::UTF8.GetBytes(\$Payload)
    \$Res = Invoke-RestMethod -Uri \$SimUrl -Method Post -Headers \$Headers -ContentType "application/json; charset=utf-8" -Body \$Utf8Bytes

    Write-Host "BERHASIL! Data masuk:" (\$Res.summary | ConvertTo-Json -Compress) -ForegroundColor Green
} catch {
    Write-Host "ERROR:" \$_.Exception.Message -ForegroundColor Red
    if (\$_.ErrorDetails.Message) {
        Write-Host "Detail:" \$_.ErrorDetails.Message -ForegroundColor Yellow
    }
}
Pause
PS1;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('startTunnel')
                ->label(fn (): string => app(CloudflareTunnelService::class)->isRunning() ? 'Tunnel Aktif' : 'Aktifkan Tunnel')
                ->icon('heroicon-o-globe-alt')
                ->color(fn (): string => app(CloudflareTunnelService::class)->isRunning() ? 'success' : 'warning')
                ->action(function (): void {
                    $this->persistConfig();

                    try {
                        $url = app(CloudflareTunnelService::class)->start(8000);
                        $this->notifyUser(
                            'success',
                            'Cloudflare Tunnel Aktif!',
                            "Endpoint Push API: {$url}/api/dapodik/push"
                        );
                    } catch (Throwable $e) {
                        report($e);
                        $this->notifyUser(
                            'error',
                            'Gagal Menjalankan Tunnel',
                            $e->getMessage() . "\n\n[" . basename($e->getFile()) . ':' . $e->getLine() . ']'
                        );
                    }
                }),

            Action::make('stopTunnel')
                ->label('Matikan Tunnel')
                ->icon('heroicon-o-stop-circle')
                ->color('danger')
                ->visible(fn (): bool => app(CloudflareTunnelService::class)->isRunning())
                ->action(function (): void {
                    app(CloudflareTunnelService::class)->stop();
                    $this->notifyUser('success', 'Tunnel Dimatikan', 'Akses publik sementara telah ditutup.');
                }),

            Action::make('testConnection')
                ->label('Tes Koneksi')
                ->icon('heroicon-o-signal')
                ->color('gray')
                ->action(function (): void {
                    $this->persistConfig();

                    try {
                        $sekolah = app(DapodikSyncService::class)->testConnection();
                        $namaSekolah = $sekolah['nama'] ?? 'Sekolah Terdeteksi';
                        $npsn = $sekolah['npsn'] ?? '-';

                        $this->notifyUser(
                            'success',
                            'Koneksi Dapodik Berhasil!',
                            "Berhasil terhubung dengan: {$namaSekolah} (NPSN: {$npsn})"
                        );
                    } catch (Throwable $e) {
                        report($e);
                        $this->notifyUser(
                            'error',
                            'Koneksi Dapodik Gagal',
                            $e->getMessage() . "\n\n[" . basename($e->getFile()) . ':' . $e->getLine() . ']'
                        );
                    }
                }),

            Action::make('syncDapodik')
                ->label('Sinkronisasi Dapodik')
                ->icon('heroicon-o-arrow-path')
                ->color('primary')
                ->modalHeading('Tarik Data dari Aplikasi Dapodik')
                ->modalDescription('Pilih jenis data yang akan disinkronkan. Akun login Guru dan Siswa baru akan dibuatkan secara otomatis.')
                ->modalWidth('md')
                ->form([
                    Select::make('target')
                        ->label('Target Sinkronisasi')
                        ->options([
                            'all'        => 'Semua Data (Guru, Kelas, Mapel & Siswa)',
                            'teachers'   => 'Hanya Data Guru / PTK',
                            'classrooms' => 'Hanya Kelas / Rombel & Mata Pelajaran',
                            'students'   => 'Hanya Data Peserta Didik (Siswa)',
                        ])
                        ->default('all')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    set_time_limit(0);
                    $this->persistConfig();

                    try {
                        $service = app(DapodikSyncService::class);
                        $summary = match ($data['target']) {
                            'teachers' => 'Guru & Tendik tersinkron: ' . $service->syncTeachers() . ' data.',
                            'classrooms' => (function () use ($service) {
                                $year = AcademicYear::where('is_active', true)->first();
                                if (! $year) {
                                    throw new RuntimeException('Belum ada Tahun Pelajaran aktif. Aktifkan terlebih dahulu di menu Tahun Pelajaran.');
                                }
                                $res = $service->syncClassroomsAndSubjects($year);
                                return "Kelas: {$res['classrooms']}, Mapel: {$res['subjects']}.";
                            })(),
                            'students' => 'Siswa tersinkron: ' . $service->syncStudents() . ' data.',
                            default => (function () use ($service) {
                                $res = $service->syncAll();
                                return "Guru: {$res['teachers']} | Kelas: {$res['classrooms']['classrooms']} | Mapel: {$res['classrooms']['subjects']} | Siswa: {$res['students']}.";
                            })(),
                        };

                        $this->notifyUser('success', 'Sinkronisasi Selesai!', $summary);
                    } catch (Throwable $e) {
                        report($e);
                        $this->notifyUser(
                            'error',
                            'Sinkronisasi Gagal',
                            $e->getMessage() . "\n\n[" . basename($e->getFile()) . ':' . $e->getLine() . ']'
                        );
                    }
                }),
        ];
    }
}