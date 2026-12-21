<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\DailyAttendance;
use App\Models\SchoolCalendar;
use App\Models\Setting;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class KioskAttendanceController extends Controller
{
    public function index()
    {
        $school = Setting::getGroup('school_profile', []);
        $recentScans = $this->getRecentScans();

        return view('kiosk.index', [
            'schoolName'  => $school['name'] ?? 'SMKN 1 Bukittinggi',
            'recentScans' => $recentScans,
        ]);
    }

    public function scan(Request $request)
    {
        $validated = $request->validate([
            'code'        => 'required|string|max:50',
            'photo_base64'=> 'required|string',
        ]);

        $now = now('Asia/Jakarta');
        $todayStr = $now->toDateString();
        $nowTime = $now->format('H:i');

        // 1. Cek Kalender Libur Hari Ini
        $todayEvent = SchoolCalendar::whereDate('start_date', '<=', $todayStr)
            ->whereDate('end_date', '>=', $todayStr)
            ->first();

        if ($todayEvent && $todayEvent->type === 'holiday' && ! $todayEvent->require_gate_attendance) {
            return response()->json([
                'status'  => 'error',
                'title'   => 'Hari Libur Sekolah',
                'message' => "Hari ini tercatat libur ({$todayEvent->title}). Presensi gerbang ditutup.",
            ], 422);
        }

        // 2. Cari Siswa berdasarkan NISN / NIS / ID
        $code = trim($validated['code']);
        $student = Student::with('classroom')
            ->where('nisn', $code)
            ->orWhere('nis', $code)
            ->orWhere('id', $code)
            ->first();

        if (! $student) {
            return response()->json([
                'status'  => 'error',
                'title'   => 'Kartu Tidak Dikenal',
                'message' => "Kode / NISN '{$code}' tidak ditemukan dalam database siswa aktif.",
            ], 404);
        }

        // 3. Cek Aturan Jam & Filter Kelas
        $rules = Setting::getGroup('attendance_rules', [
            'gate_open_time'     => '06:00',
            'school_start_time'  => '07:15',
            'checkout_open_time' => '15:00',
        ]);

        if (! empty($rules['restrict_classrooms']) && ! in_array($student->classroom_id, $rules['allowed_classroom_ids'] ?? [])) {
            return response()->json([
                'status'  => 'error',
                'title'   => 'Kelas Dikecualikan',
                'message' => "{$student->full_name} ({$student->classroom?->name}) tidak dijadwalkan absen gerbang.",
            ], 422);
        }

        $activeYear = AcademicYear::where('is_active', true)->first();
        if (! $activeYear) {
            return response()->json([
                'status'  => 'error',
                'title'   => 'Tahun Pelajaran Nonaktif',
                'message' => 'Belum ada Tahun Pelajaran aktif di Pengaturan Admin.',
            ], 422);
        }

        // 4. Cek Presensi Hari Ini (Masuk vs Pulang)
        $attendance = DailyAttendance::where('student_id', $student->id)
            ->whereDate('date', $todayStr)
            ->where('type', 'sekolah')
            ->first();

        $checkoutOpen = $rules['checkout_open_time'] ?? '15:00';

        // Jika sudah absen masuk, proses sebagai Absen Pulang jika sudah masuk jam pulang
        if ($attendance && $attendance->check_in_time) {
            if ($attendance->check_out_time) {
                return response()->json([
                    'status'  => 'warning',
                    'title'   => 'Sudah Absen Lengkap',
                    'message' => "{$student->full_name} sudah mencatat Masuk ({$attendance->check_in_time}) dan Pulang ({$attendance->check_out_time}).",
                ], 200);
            }

            if ($nowTime < $checkoutOpen) {
                return response()->json([
                    'status'  => 'warning',
                    'title'   => 'Sudah Absen Masuk',
                    'message' => "{$student->full_name} sudah tercatat masuk pukul {$attendance->check_in_time} WIB. Absen pulang baru dibuka pukul {$checkoutOpen} WIB.",
                ], 200);
            }

            $photoPath = $this->saveBase64Photo($validated['photo_base64'], 'out');
            $attendance->update([
                'check_out_time'      => $now->format('H:i:s'),
                'checkout_photo_path' => $photoPath,
            ]);

            return response()->json([
                'status'       => 'success',
                'mode'         => 'PULANG',
                'title'        => 'Absen Pulang Berhasil',
                'student_name' => $student->full_name,
                'classroom'    => $student->classroom?->name ?? '-',
                'time'         => $now->format('H:i:s') . ' WIB',
                'photo_url'    => Storage::url($photoPath),
                'recent'       => $this->getRecentScans(),
            ]);
        }

        // Proses Absen Masuk
        $gateOpen = $rules['gate_open_time'] ?? '06:00';
        if ($nowTime < $gateOpen) {
            return response()->json([
                'status'  => 'error',
                'title'   => 'Gerbang Belum Dibuka',
                'message' => "Presensi masuk baru dibuka mulai pukul {$gateOpen} WIB.",
            ], 422);
        }

        $startTime = $rules['school_start_time'] ?? '07:15';
        $isLate = $nowTime > $startTime;
        $photoPath = $this->saveBase64Photo($validated['photo_base64'], 'in');

        DailyAttendance::create([
            'student_id'       => $student->id,
            'academic_year_id' => $activeYear->id,
            'date'             => $todayStr,
            'type'             => 'sekolah',
            'status'           => $isLate ? 'terlambat' : 'hadir',
            'check_in_time'    => $now->format('H:i:s'),
            'photo_path'       => $photoPath,
        ]);

        // Kirim notifikasi WA jika tersedia
        if ($student->parent_phone && class_exists(\App\Jobs\SendGatewayNotificationJob::class)) {
            $ket = $isLate ? 'TERLAMBAT' : 'TEPAT WAKTU';
            \App\Jobs\SendGatewayNotificationJob::dispatch(
                'whatsapp',
                $student->parent_phone,
                "*[PRESENSI KIOSK SMK]* Ananda *{$student->full_name}* ({$student->classroom?->name}) telah tiba di sekolah pukul {$now->format('H:i')} WIB ({$ket})."
            );
        }

        return response()->json([
            'status'       => 'success',
            'mode'         => $isLate ? 'TERLAMBAT' : 'HADIR',
            'title'        => $isLate ? 'Tercatat Terlambat' : 'Presensi Masuk Berhasil',
            'student_name' => $student->full_name,
            'classroom'    => $student->classroom?->name ?? '-',
            'time'         => $now->format('H:i:s') . ' WIB',
            'photo_url'    => Storage::url($photoPath),
            'recent'       => $this->getRecentScans(),
        ]);
    }

    private function saveBase64Photo(string $base64, string $prefix): string
    {
        $imageData = preg_replace('/^data:image\/\w+;base64,/', '', $base64);
        $decoded = base64_decode($imageData);
        $path = 'attendances/' . date('Y/m') . "/kiosk_{$prefix}_" . Str::ulid() . '.jpg';

        Storage::disk('public')->put($path, $decoded);

        return $path;
    }

    private function getRecentScans(): array
    {
        return DailyAttendance::with('student.classroom')
            ->whereDate('date', now('Asia/Jakarta')->toDateString())
            ->where('type', 'sekolah')
            ->latest('updated_at')
            ->limit(8)
            ->get()
            ->map(fn ($item) => [
                'name'      => $item->student?->full_name ?? '-',
                'classroom' => $item->student?->classroom?->name ?? '-',
                'status'    => strtoupper($item->status),
                'time'      => $item->check_out_time ?? $item->check_in_time,
                'photo'     => $item->photo_path ? Storage::url($item->photo_path) : null,
            ])
            ->toArray();
    }
}