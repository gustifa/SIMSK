<?php

namespace App\Filament\Pages;

use App\Models\AcademicYear;
use App\Models\DailyAttendance;
use App\Models\SchoolCalendar;
use App\Models\Setting;
use App\Models\Student;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Filament\Notifications\Notification;

class GateScannerPage extends Page
{
    use HasPageShield;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-qr-code';

    protected static ?string $navigationLabel = 'Scan Presensi Gerbang';

    protected static string | \UnitEnum | null $navigationGroup = 'Akademik & Kesiswaan';

    protected static ?string $title = 'Anjungan Scan Presensi Gerbang (Wajah & Kartu)';

    protected static ?int $navigationSort = 6;

    protected string $view = 'filament.pages.gate-scanner-page';

    public string $scanCode = '';

    public ?array $lastResult = null;

    public function getRegisteredFacesProperty(): array
    {
        return Student::with('classroom')
            ->whereNotNull('face_descriptor')
            ->get(['id', 'nisn', 'full_name', 'classroom_id', 'face_descriptor'])
            ->filter(fn ($s) => is_array($s->face_descriptor) && count($s->face_descriptor) > 0)
            ->values()
            ->map(fn ($s) => [
                'id'         => $s->id,
                'nisn'       => $s->nisn,
                'name'       => $s->full_name,
                'classroom'  => $s->classroom?->name ?? '-',
                'descriptor' => $s->face_descriptor,
            ])
            ->toArray();
    }

    public function enrollStudentFace(string $nisn, array $descriptor): void
    {
        $code = trim($nisn ?: $this->scanCode);

        if ($code === '') {
            $this->lastResult = [
                'status'  => 'warning',
                'title'   => 'Masukkan NISN Terlebih Dahulu',
                'message' => 'Ketik atau scan NISN siswa pada kolom input, hadapkan wajah ke kamera, lalu klik Daftar Wajah.',
            ];
            return;
        }

        $student = Student::with('classroom')
            ->where('nisn', $code)
            ->orWhere('nis', $code)
            ->first();

        if (! $student) {
            $this->lastResult = [
                'status'  => 'danger',
                'title'   => 'Siswa Tidak Dikenal',
                'message' => "Kode / NISN '{$code}' tidak ditemukan dalam data siswa.",
            ];
            return;
        }

        $student->update([
            'face_descriptor' => $descriptor,
        ]);

        $this->scanCode = '';
        $this->lastResult = [
            'status'  => 'success',
            'title'   => 'Wajah Berhasil Didaftarkan',
            'message' => "Biometrik wajah {$student->full_name} ({$student->classroom?->name}) tersimpan. Siswa kini dapat absen cukup dengan menatap kamera.",
        ];
    }

    public function processFaceMatch(string $nisn, string $photoBase64 = ''): void
    {
        $this->scanCode = $nisn;
        $this->processScan($photoBase64);
    }

    public function processScan(string $photoBase64 = ''): void
    {
        $code = trim($this->scanCode);
        $this->scanCode = '';

        if ($code === '') {
            return;
        }

        $now = now('Asia/Jakarta');
        $todayStr = $now->toDateString();
        $nowTime = $now->format('H:i');

        // 1. Cek Kalender Libur Hari Ini
        $todayEvent = SchoolCalendar::whereDate('start_date', '<=', $todayStr)
            ->whereDate('end_date', '>=', $todayStr)
            ->first();

        if ($todayEvent && ($todayEvent->type ?? '') === 'holiday' && ! ($todayEvent->require_gate_attendance ?? false)) {
            $this->lastResult = [
                'status'  => 'danger',
                'title'   => 'Hari Libur Sekolah',
                'message' => "Hari ini tercatat libur ({$todayEvent->title}). Presensi gerbang ditutup.",
            ];
            return;
        }

        // 2. Cari Siswa berdasarkan NISN / NIS
        $student = Student::with(['classroom', 'user'])
            ->where('nisn', $code)
            ->orWhere('nis', $code)
            ->first();

        if (! $student) {
            $this->lastResult = [
                'status'  => 'danger',
                'title'   => 'NISN / Kartu Tidak Dikenal',
                'message' => "Kode '{$code}' tidak ditemukan di data siswa aktif.",
            ];
            return;
        }

        // 3. Cek Aturan Jam & Filter Kelas
        $rules = Setting::getGroup('attendance_rules', [
            'gate_open_time'     => '06:00',
            'school_start_time'  => '07:15',
            'checkout_open_time' => '15:00',
        ]);

        if (! empty($rules['restrict_classrooms']) && ! in_array($student->classroom_id, $rules['allowed_classroom_ids'] ?? [])) {
            $this->lastResult = [
                'status'  => 'warning',
                'title'   => 'Kelas Dikecualikan',
                'message' => "{$student->full_name} ({$student->classroom?->name}) tidak wajib absen gerbang.",
            ];
            return;
        }

        $activeYear = AcademicYear::where('is_active', true)->first();
        if (! $activeYear) {
            $this->lastResult = [
                'status'  => 'danger',
                'title'   => 'Tahun Pelajaran Nonaktif',
                'message' => 'Aktifkan Tahun Pelajaran terlebih dahulu di menu Pengaturan.',
            ];
            return;
        }

        // 4. Cek Apakah Sudah Absen Masuk Hari Ini (Masuk vs Pulang)
        $attendance = DailyAttendance::where('student_id', $student->id)
            ->whereDate('date', $todayStr)
            ->where('type', 'sekolah')
            ->first();

        $checkoutOpen = $rules['checkout_open_time'] ?? '15:00';
        $profileUrl = ! empty($student->user?->avatar_url)
            ? Storage::url($student->user->avatar_url)
            : null;

        if ($attendance && $attendance->check_in_time) {
            if ($attendance->check_out_time) {
                $this->lastResult = [
                    'status'  => 'warning',
                    'title'   => 'Sudah Absen Lengkap',
                    'message' => "{$student->full_name} sudah mencatat Masuk ({$attendance->check_in_time}) dan Pulang ({$attendance->check_out_time}).",
                ];
                return;
            }

            if ($nowTime < $checkoutOpen) {
                $this->lastResult = [
                    'status'  => 'warning',
                    'title'   => 'Sudah Tercatat Masuk',
                    'message' => "{$student->full_name} sudah masuk pukul {$attendance->check_in_time} WIB. Absen pulang dibuka pukul {$checkoutOpen} WIB.",
                ];
                return;
            }

            $photoPath = $this->savePhoto($photoBase64, 'out');
            $attendance->update([
                'check_out_time'      => $now->format('H:i:s'),
                // 'checkout_photo_path' => $photoPath,
            ]);

            $this->lastResult = [
                'status'      => 'success',
                'title'       => 'Absen Pulang Berhasil',
                'message'     => "{$student->full_name} ({$student->classroom?->name}) pulang pukul {$now->format('H:i:s')} WIB.",
                'photo_url'   => $photoPath ? Storage::url($photoPath) : null,
                'profile_url' => $profileUrl,
            ];
            return;
        }

        // Proses Absen Masuk
        $gateOpen = $rules['gate_open_time'] ?? '06:00';
        if ($nowTime < $gateOpen) {
            $this->lastResult = [
                'status'  => 'danger',
                'title'   => 'Gerbang Belum Dibuka',
                'message' => "Presensi masuk baru dibuka mulai pukul {$gateOpen} WIB.",
            ];
            return;
        }

        $startTime = $rules['school_start_time'] ?? '07:15';
        $isLate = $nowTime > $startTime;
        $photoPath = $this->savePhoto($photoBase64, 'in');

        DailyAttendance::create([
            'student_id'       => $student->id,
            'academic_year_id' => $activeYear->id,
            'date'             => $todayStr,
            'type'             => 'sekolah',
            'status'           => $isLate ? 'terlambat' : 'hadir',
            'check_in_time'    => $now->format('H:i:s'),
            'photo_path'       => $photoPath,
        ]);

        if ($student->parent_phone && class_exists(\App\Jobs\SendGatewayNotificationJob::class)) {
            $ket = $isLate ? 'TERLAMBAT' : 'TEPAT WAKTU';
            \App\Jobs\SendGatewayNotificationJob::dispatch(
                'whatsapp',
                $student->parent_phone,
                "*[PRESENSI GERBANG SMK]* Ananda *{$student->full_name}* ({$student->classroom?->name}) tiba di sekolah pukul {$now->format('H:i')} WIB ({$ket})."
            );
        }

        $this->lastResult = [
            'status'      => $isLate ? 'warning' : 'success',
            'title'       => $isLate ? 'Tercatat Terlambat' : 'Presensi Masuk Berhasil',
            'message'     => "{$student->full_name} ({$student->classroom?->name}) tercatat pukul {$now->format('H:i:s')} WIB.",
            'photo_url'   => $photoPath ? Storage::url($photoPath) : null,
            'profile_url' => $profileUrl,
        ];
    }

    public function getTodayScansProperty()
    {
        return DailyAttendance::with('student.classroom')
            ->whereDate('date', now('Asia/Jakarta')->toDateString())
            ->where('type', 'sekolah')
            ->latest('updated_at')
            ->limit(10)
            ->get();
    }

    private function savePhoto(string $base64, string $prefix): ?string
    {
        if (! str_starts_with($base64, 'data:image')) {
            return null;
        }

        $imageData = preg_replace('/^data:image\/\w+;base64,/', '', $base64);
        $decoded = base64_decode($imageData);
        $path = 'attendances/' . date('Y/m') . "/gate_{$prefix}_" . Str::ulid() . '.jpg';

        Storage::disk('public')->put($path, $decoded);

        return $path;
    }

    private function sendFeedbackToast(): void
    {
        if (! $this->lastResult) {
            return;
        }

        $notification = Notification::make()
            ->title($this->lastResult['title'])
            ->body($this->lastResult['message'])
            ->duration(4500);

        match ($this->lastResult['status'] ?? 'info') {
            'success' => $notification->success(),
            'warning' => $notification->warning(),
            'danger'  => $notification->danger(),
            default   => $notification->info(),
        };

        $notification->send();
    }
}