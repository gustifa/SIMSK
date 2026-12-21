<?php

namespace App\Http\Controllers;

use App\Jobs\SendGatewayNotificationJob;
use App\Models\{
    AcademicYear,
    DailyAttendance,
    Exam,
    ExamSession,
    InternshipJournal,
    Room,
    Schedule,
    SchoolCalendar,
    Setting
};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class StudentPortalController extends Controller
{
    public function dashboard(Request $request)
    {
        $student = $request->user()->student()
            ->with(['classroom', 'major', 'activeInternship.industry'])
            ->firstOrFail();

        $activeYear = AcademicYear::where('is_active', true)->first();
        $schoolRoom = Room::where('type', 'kelas')->first();
        $mosqueRoom = Room::where('type', 'masjid')->first();

        // Ambil aturan jam & kelas absensi dari tabel settings
        $attendanceRules = Schema::hasTable('settings')
            ? Setting::getGroup('attendance_rules', [
                'gate_open_time' => '06:00',
                'school_start_time' => '07:15',
                'auto_absent_time' => '09:00',
                'checkout_open_time' => '15:00',
                'school_end_time' => '16:30',
                'restrict_classrooms' => false,
                'allowed_classroom_ids' => [],
            ])
            : [
                'gate_open_time' => '06:00',
                'school_start_time' => '07:15',
                'auto_absent_time' => '09:00',
                'checkout_open_time' => '15:00',
                'school_end_time' => '16:30',
                'restrict_classrooms' => false,
                'allowed_classroom_ids' => [],
            ];

        // Cek apakah hari ini ada agenda Kalender Sekolah (Libur / Classmeeting / Non-Teaching)
        $todayCalendar = null;
        if (Schema::hasTable('school_calendars')) {
            $todayCalendar = SchoolCalendar::whereDate('start_date', '<=', today())
                ->whereDate('end_date', '>=', today())
                ->get()
                ->first(function ($event) use ($student) {
                    // Jika classroom_ids kosong, berlaku untuk semua kelas
                    if (empty($event->classroom_ids)) {
                        return true;
                    }
                    return in_array($student->classroom_id, $event->classroom_ids);
                });
        }

        // Jadwal pelajaran hari ini (dikosongkan otomatis jika hari ini libur/non-teaching)
        $todaySchedules = collect();
        if (! $todayCalendar) {
            $todaySchedules = Schedule::with(['subject', 'teacher'])
                ->where('classroom_id', $student->classroom_id)
                ->where('day_of_week', now()->dayOfWeekIso)
                ->orderBy('start_time')
                ->get();
        }

        // Kueri adaptif mengikuti nama kolom aktual di tabel exams
        $examQuery = Exam::with('subject');
        if (Schema::hasColumn('exams', 'is_active')) {
            $examQuery->where('is_active', true);
        } elseif (Schema::hasColumn('exams', 'status')) {
            $examQuery->whereIn('status', ['active', 'published', 'ongoing']);
        }

        if (Schema::hasColumn('exams', 'start_at') && Schema::hasColumn('exams', 'end_at')) {
            $examQuery->where('start_at', '<=', now())->where('end_at', '>=', now());
        } elseif (Schema::hasColumn('exams', 'start_time') && Schema::hasColumn('exams', 'end_time')) {
            $examQuery->where('start_time', '<=', now())->where('end_time', '>=', now());
        }

        // Cek apakah kelas siswa diizinkan mengambil absensi gerbang
        $canGateCheckIn = true;
        if (! empty($attendanceRules['restrict_classrooms'])) {
            $canGateCheckIn = in_array($student->classroom_id, $attendanceRules['allowed_classroom_ids'] ?? []);
        }
        if ($todayCalendar && $todayCalendar->type === 'holiday' && ! $todayCalendar->require_gate_attendance) {
            $canGateCheckIn = false;
        }

        return Inertia::render('Student/Dashboard', [
            'student' => $student,
            'activeYear' => $activeYear,
            'attendanceRules' => $attendanceRules,
            'todayCalendar' => $todayCalendar,
            'canGateCheckIn' => $canGateCheckIn,
            'geofences' => [
                'sekolah' => $schoolRoom,
                'ibadah' => $mosqueRoom,
                'pkl' => $student->activeInternship?->industry,
            ],
            'todayAttendances' => DailyAttendance::where('student_id', $student->id)
                ->whereDate('date', today())
                ->get()
                ->keyBy('type'),
            'todaySchedules' => $todaySchedules,
            'activeExams' => $examQuery->get(),
        ]);
    }

    public function storeAttendance(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:sekolah,ibadah,pkl',
            'mode' => 'nullable|in:in,out', // 'in' = absen masuk, 'out' = absen pulang
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'photo' => 'required|image|max:4096',
        ]);

        $mode = $validated['mode'] ?? 'in';
        $nowTime = now()->format('H:i');

        $student = $request->user()->student;
        if (! $student) {
            return back()->withErrors(['gps' => 'Akun login ini tidak terhubung dengan profil siswa.']);
        }

        // 1. Ambil konfigurasi jam & aturan presensi dari tabel settings
        $rules = Schema::hasTable('settings')
            ? Setting::getGroup('attendance_rules', [
                'gate_open_time' => '06:00',
                'school_start_time' => '07:15',
                'checkout_open_time' => '15:00',
                'school_end_time' => '16:30',
                'restrict_classrooms' => false,
                'allowed_classroom_ids' => [],
            ])
            : [
                'gate_open_time' => '06:00',
                'school_start_time' => '07:15',
                'checkout_open_time' => '15:00',
                'school_end_time' => '16:30',
                'restrict_classrooms' => false,
                'allowed_classroom_ids' => [],
            ];

        // 2. Validasi Kalender Libur / Non-Teaching & Pembatasan Kelas (khusus absensi gerbang sekolah)
        if ($validated['type'] === 'sekolah') {
            if (Schema::hasTable('school_calendars')) {
                $todayCalendar = SchoolCalendar::whereDate('start_date', '<=', today())
                    ->whereDate('end_date', '>=', today())
                    ->get()
                    ->first(fn ($e) => empty($e->classroom_ids) || in_array($student->classroom_id, $e->classroom_ids));

                if ($todayCalendar && $todayCalendar->type === 'holiday' && ! $todayCalendar->require_gate_attendance) {
                    return back()->withErrors([
                        'gps' => "Hari ini adalah hari libur ({$todayCalendar->title}). Presensi gerbang tidak dibuka.",
                    ]);
                }
            }

            if (! empty($rules['restrict_classrooms'])) {
                if (! in_array($student->classroom_id, $rules['allowed_classroom_ids'] ?? [])) {
                    return back()->withErrors([
                        'gps' => 'Kelas Anda tidak dijadwalkan mengambil presensi gerbang sekolah (sedang PKL/agenda khusus).',
                    ]);
                }
            }

            // Validasi Jam Buka Absensi Masuk / Pulang
            if ($mode === 'in') {
                $openTime = $rules['gate_open_time'] ?? '06:00';
                if ($nowTime < $openTime) {
                    return back()->withErrors([
                        'gps' => "Presensi masuk baru dibuka pukul {$openTime} WIB.",
                    ]);
                }
            } else {
                $checkoutOpen = $rules['checkout_open_time'] ?? '15:00';
                $checkoutClose = $rules['school_end_time'] ?? '16:30';
                if ($nowTime < $checkoutOpen) {
                    return back()->withErrors([
                        'gps' => "Presensi pulang baru bisa diambil mulai pukul {$checkoutOpen} WIB.",
                    ]);
                }
                if ($nowTime > $checkoutClose) {
                    return back()->withErrors([
                        'gps' => "Batas waktu presensi pulang ({$checkoutClose} WIB) telah berakhir.",
                    ]);
                }
            }
        }

        // 3. Tentukan titik koordinat & radius target
        if ($validated['type'] === 'pkl') {
            $industry = $student->activeInternship?->industry;
            if (! $industry || ! $industry->latitude || ! $industry->longitude) {
                return back()->withErrors(['gps' => 'Data lokasi GPS DUDI/PKL Anda belum diatur oleh admin.']);
            }
            $targetLat = $industry->latitude;
            $targetLng = $industry->longitude;
            $maxRadius = $industry->radius_meters ?? 150;
        } else {
            $roomType = $validated['type'] === 'ibadah' ? 'masjid' : 'kelas';
            $target = Room::where('type', $roomType)->first();

            if (! $target || is_null($target->latitude) || is_null($target->longitude)) {
                return back()->withErrors([
                    'gps' => "Koordinat GPS ruang ({$roomType}) belum diatur di menu Master Ruang (/admin/rooms).",
                ]);
            }
            $targetLat = $target->latitude;
            $targetLng = $target->longitude;
            $maxRadius = $target->radius_meters ?? 150;
        }

        // 4. Validasi Haversine Geofencing Server-Side
        $distance = $this->calculateHaversine(
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            (float) $targetLat,
            (float) $targetLng
        );

        if ($distance > $maxRadius) {
            return back()->withErrors([
                'gps' => "Anda berada di luar radius ({$distance}m / maks {$maxRadius}m).",
            ]);
        }

        $activeYear = AcademicYear::where('is_active', true)->first();
        if (! $activeYear) {
            return back()->withErrors(['gps' => 'Belum ada Tahun Pelajaran aktif di Pengaturan.']);
        }

        try {
            $path = $request->file('photo')->store('attendances/' . date('Y/m'), 'public');

            // Jika mode pulang ('out'), update kolom check_out_time pada rekaman hari ini
            if ($mode === 'out') {
                $existing = DailyAttendance::where('student_id', $student->id)
                    ->whereDate('date', today())
                    ->where('type', $validated['type'])
                    ->first();

                if (! $existing) {
                    return back()->withErrors(['gps' => 'Anda belum mencatat presensi masuk hari ini.']);
                }

                $existing->update([
                    'check_out_time' => now()->format('H:i:s'),
                ]);

                if ($student->parent_phone && $validated['type'] === 'sekolah') {
                    SendGatewayNotificationJob::dispatch(
                        'whatsapp',
                        $student->parent_phone,
                        "*[PRESENSI PULANG SMK]* Ananda *{$student->full_name}* telah pulang dari sekolah pukul " . now()->format('H:i') . " WIB."
                    );
                }

                return back()->with('success', 'Presensi pulang berhasil dicatat!');
            }

            // Mode masuk ('in')
            $lateThreshold = $rules['school_start_time'] ?? '07:15';
            $isLate = $nowTime > $lateThreshold && $validated['type'] === 'sekolah';

            DailyAttendance::updateOrCreate(
                [
                    'student_id' => $student->id,
                    'date' => today()->toDateString(),
                    'type' => $validated['type'],
                ],
                [
                    'academic_year_id' => $activeYear->id,
                    'status' => $isLate ? 'terlambat' : 'hadir',
                    'check_in_time' => now()->format('H:i:s'),
                    'latitude' => $validated['latitude'],
                    'longitude' => $validated['longitude'],
                    'photo_path' => $path,
                ]
            );

            // Kirim Notifikasi Kehadiran ke Orang Tua via Queue
            if ($student->parent_phone && $validated['type'] === 'sekolah') {
                $statusText = $isLate ? 'TERLAMBAT' : 'TEPAT WAKTU';
                SendGatewayNotificationJob::dispatch(
                    'whatsapp',
                    $student->parent_phone,
                    "*[PRESENSI SMK]* Ananda *{$student->full_name}* telah tiba di sekolah pukul " . now()->format('H:i') . " WIB (*{$statusText}*)."
                );
            }

            return back()->with('success', 'Presensi masuk berhasil dicatat!');
        } catch (\Throwable $e) {
            return back()->withErrors(['gps' => 'Gagal menyimpan ke database: ' . $e->getMessage()]);
        }
    }

    private function calculateHaversine($lat1, $lon1, $lat2, $lon2): float
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return round($earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a)), 1);
    }
}