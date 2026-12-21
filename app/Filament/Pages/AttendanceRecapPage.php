<?php

namespace App\Filament\Pages;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\DailyAttendance;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

class AttendanceRecapPage extends Page
{
    use HasPageShield;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?string $navigationLabel = 'Rekap Absensi';

    protected static string | \UnitEnum | null $navigationGroup = 'Akademik & Kesiswaan';

    protected static ?string $title = 'Rekap Presensi Siswa (Live / AJAX)';

    protected static ?int $navigationSort = 8;

    protected string $view = 'filament.pages.attendance-recap-page';

    public string $dateFrom = '';

    public string $dateTo = '';

    public ?string $classroomId = null;

    public string $statusFilter = '';

    public function mount(): void
    {
        $today = now('Asia/Jakarta')->toDateString();
        $this->dateFrom = now('Asia/Jakarta')->startOfMonth()->toDateString();
        $this->dateTo = $today;
    }

    public function getClassroomsProperty(): Collection
    {
        return Classroom::orderBy('name')->get(['id', 'name']);
    }

    public function getAttendancesProperty(): Collection
    {
        return DailyAttendance::with(['student.classroom'])
            ->where('type', 'sekolah')
            ->when($this->dateFrom, fn ($q) => $q->whereDate('date', '>=', $this->dateFrom))
            ->when($this->dateTo, fn ($q) => $q->whereDate('date', '<=', $this->dateTo))
            ->when($this->classroomId, function ($q) {
                $q->whereHas('student', fn ($s) => $s->where('classroom_id', $this->classroomId));
            })
            ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
            ->latest('date')
            ->latest('check_in_time')
            ->limit(200)
            ->get();
    }

    public function getSummaryProperty(): array
    {
        $rows = $this->attendances;

        return [
            'total'     => $rows->count(),
            'hadir'     => $rows->where('status', 'hadir')->count(),
            'terlambat' => $rows->where('status', 'terlambat')->count(),
            'izin_sakit'=> $rows->whereIn('status', ['izin', 'sakit'])->count(),
            'alpha'     => $rows->where('status', 'alpha')->count(),
        ];
    }

    public function updateStatus(string $attendanceId, string $newStatus): void
    {
        $allowed = ['hadir', 'terlambat', 'izin', 'sakit', 'alpha'];
        if (! in_array($newStatus, $allowed, true)) {
            $this->dispatch('swal:alert', [
                'type'  => 'error',
                'title' => 'Status Tidak Valid',
                'text'  => 'Pilihan status presensi tidak dikenali.',
            ]);
            return;
        }

        $record = DailyAttendance::with('student')->find($attendanceId);
        if (! $record) {
            $this->dispatch('swal:alert', [
                'type'  => 'error',
                'title' => 'Data Tidak Ditemukan',
                'text'  => 'Record presensi sudah tidak tersedia.',
            ]);
            return;
        }

        $record->update(['status' => $newStatus]);

        $this->dispatch('swal:alert', [
            'type'  => 'success',
            'title' => 'Status Diperbarui',
            'text'  => ($record->student?->full_name ?? 'Siswa') . ' diubah menjadi ' . strtoupper($newStatus) . '.',
        ]);
    }

    public function exportCsv()
    {
        $rows = $this->attendances;
        $filename = 'rekap-absensi-' . now('Asia/Jakarta')->format('Ymd-His') . '.csv';

        $this->dispatch('swal:alert', [
            'type'  => 'success',
            'title' => 'Export Siap',
            'text'  => "Mengunduh {$rows->count()} baris rekap presensi.",
        ]);

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Tanggal', 'NISN', 'NIS', 'Nama Siswa', 'Kelas', 'Masuk', 'Pulang', 'Status']);

            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->date,
                    $r->student?->nisn,
                    $r->student?->nis,
                    $r->student?->full_name,
                    $r->student?->classroom?->name,
                    $r->check_in_time,
                    $r->check_out_time,
                    $r->status,
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}