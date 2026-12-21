<?php

namespace App\Filament\Pages;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;

class AboutAppPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-information-circle';
    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';
    protected static ?string $navigationLabel = 'Tentang Aplikasi';
    protected static ?string $title = 'Tentang Aplikasi SIMS SMK';
    protected static ?int $navigationSort = 99;
    protected string $view = 'filament.pages.about-app-page';

    public function getSystemInfo(): array
    {
        $school = Setting::getGroup('school_profile', []);
        $activeYear = AcademicYear::where('is_active', true)->first();

        return [
            'app_name'        => 'SIMS SMK (Sistem Informasi Manajemen Sekolah)',
            'app_version'     => 'v2.0.0-SMK',
            'release_year'    => '2026',
            'school_name'     => $school['name'] ?? 'SMKN 1 Bukittinggi',
            'school_npsn'     => $school['npsn'] ?? '10307532',
            'school_address'  => collect([
                $school['address'] ?? null,
                $school['district'] ?? null,
                $school['city'] ?? null,
                $school['province'] ?? null,
            ])->filter()->implode(', ') ?: 'Bukittinggi, Sumatera Barat',
            'active_year'     => $activeYear
                ? "{$activeYear->name} (" . ucfirst($activeYear->semester) . ')'
                : 'Belum diatur',
            'laravel_version' => app()->version(),
            'php_version'     => PHP_VERSION,
            'db_driver'       => strtoupper(DB::connection()->getDriverName()),
            'stats'           => [
                'students'   => Student::count(),
                'teachers'   => Teacher::count(),
                'classrooms' => Classroom::count(),
                'subjects'   => Subject::count(),
            ],
        ];
    }

    public function getDevelopedModules(): array
    {
        return [
            [
                'title' => 'Integrasi Web Service Dapodik (Pull & Push API)',
                'desc'  => 'Sinkronisasi profil sekolah, GTK, rombongan belajar, mata pelajaran, serta peserta didik lengkap dengan pembuatan akun otomatis dan dukungan Cloudflare Tunnel.',
                'badge' => 'Aktif',
                'color' => 'emerald',
            ],
            [
                'title' => 'Akademik, Kurikulum Merdeka & Penjadwalan',
                'desc'  => 'Pengelolaan Tahun Pelajaran, Program & Konsentrasi Keahlian, Rombel, Mata Pelajaran, serta Plotting Jadwal Mengajar berbasis ruang/bengkel.',
                'badge' => 'Aktif',
                'color' => 'indigo',
            ],
            [
                'title' => 'Portal Siswa Mobile-First (Inertia.js + React)',
                'desc'  => 'Antarmuka khusus smartphone siswa untuk presensi wajah & GPS Geofencing, jadwal pelajaran harian, ibadah, jurnal PKL, dan sesi ujian CBT.',
                'badge' => 'Aktif',
                'color' => 'blue',
            ],
            [
                'title' => 'Aturan Presensi Dinamis & Kalender Akademik',
                'desc'  => 'Pengaturan jam masuk, batas terlambat, jam pulang, filter kelas wajib absensi gerbang, hari libur, serta agenda non-teaching seperti Classmeeting.',
                'badge' => 'Aktif',
                'color' => 'amber',
            ],
            [
                'title' => 'Sarpras, Bengkel Praktik & Bimbingan Konseling',
                'desc'  => 'Inventarisasi alat dan bahan habis pakai bengkel, peminjaman peralatan praktik, master ruang & GPS, serta pencatatan poin pelanggaran dan pembinaan BK.',
                'badge' => 'Aktif',
                'color' => 'violet',
            ],
            [
                'title' => 'Manajemen RBAC & Keamanan Multi-Peran',
                'desc'  => 'Kontrol hak akses berbasis ULID dengan Spatie Permission & Filament Shield untuk 8 peran ekosistem SMK (Admin, Wakil, Guru, Siswa, Piket, Alumni, Ortu, DUDI).',
                'badge' => 'Aktif',
                'color' => 'rose',
            ],
        ];
    }

    public function getReleaseNotes(): array
    {
        return [
            [
                'version' => 'v2.0.0-SMK',
                'date'    => '21 Desember 2026',
                'tag'     => 'Terbaru',
                'title'   => 'Integrasi Dapodik Push/Pull API, Cloudflare Tunnel & RBAC Shield',
                'changes' => [
                    'Sinkronisasi Web Service Dapodik (Sekolah, GTK, Rombel, Mapel & Siswa) dengan pembuatan akun otomatis.',
                    'Kontrol Cloudflare Tunnel langsung dari panel Filament lengkap dengan generator skrip PowerShell.',
                    'Pengaturan jam presensi dinamis, filter kelas PKL, dan kalender kegiatan Non-Teaching (Classmeeting).',
                    'Manajemen 8 Role & Permission berbasis ULID melalui Filament Shield.',
                ],
            ],
            [
                'version' => 'v1.5.0-SMK',
                'date'    => 'Desember 2026',
                'tag'     => 'Portal Siswa',
                'title'   => 'Portal Siswa Mobile-First (Inertia.js + React) & Ujian CBT',
                'changes' => [
                    'Dashboard mobile siswa dengan presensi GPS Haversine Geofencing & kamera swafoto.',
                    'Modul Jurnal Harian PKL (Prakerin) dan ruang ujian CBT dengan auto-save jawaban.',
                ],
            ],
            [
                'version' => 'v1.0.0-SMK',
                'date'    => 'Desember 2026',
                'tag'     => 'Rilis Awal',
                'title'   => 'Fondasi Core Akademik, Sarpras Bengkel & Bimbingan Konseling',
                'changes' => [
                    'Arsitektur PostgreSQL ULID + Filament v5 untuk manajemen master kurikulum, jadwal, sarpras bengkel, dan BK.',
                ],
            ],
        ];
    }
}