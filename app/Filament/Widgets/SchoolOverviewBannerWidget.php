<?php

namespace App\Filament\Widgets;

use App\Models\AcademicYear;
use App\Models\SchoolCalendar;
use App\Models\Setting;
use Filament\Widgets\Widget;

class SchoolOverviewBannerWidget extends Widget
{
    protected string $view = 'filament.widgets.school-overview-banner-widget';

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = -3;

    public function getBannerData(): array
    {
        $school = Setting::getGroup('school_profile', []);
        $attendanceRule = Setting::getGroup('attendance_rules', []);
        $activeYear = AcademicYear::where('is_active', true)->first();

        $today = now('Asia/Jakarta');
        $todayStr = $today->toDateString();

        $calendarEvent = SchoolCalendar::whereDate('start_date', '<=', $todayStr)
            ->whereDate('end_date', '>=', $todayStr)
            ->first();

        if ($calendarEvent) {
            $statusLabel = 'Agenda / Libur: ' . ($calendarEvent->title ?? $calendarEvent->name ?? 'Kegiatan Khusus');
            $statusColor = '#fde68a';
            $statusText  = '#78350f';
        } elseif ($today->isSunday()) {
            $statusLabel = 'Akhir Pekan (Hari Minggu)';
            $statusColor = '#fecdd3';
            $statusText  = '#881337';
        } else {
            $deadline = $attendanceRule['check_in_deadline'] ?? '07:15';
            $checkout = $attendanceRule['check_out_start'] ?? '15:00';
            $statusLabel = "Hari Efektif KBM ({$deadline} - {$checkout} WIB)";
            $statusColor = '#bbf7d0';
            $statusText  = '#14532d';
        }

        return [
            'user_name'    => auth()->user()?->name ?? 'Administrator SIMS',
            'role_name'    => ucfirst(auth()->user()?->roles->first()?->name ?? 'Admin'),
            'school_name'  => $school['name'] ?? 'SMKN 1 Bukittinggi',
            'school_npsn'  => $school['npsn'] ?? '10307532',
            'active_year'  => $activeYear
                ? "{$activeYear->name} • Sem " . ucfirst($activeYear->semester)
                : 'Tahun Pelajaran Belum Aktif',
            'today_date'   => $today->translatedFormat('l, d F Y'),
            'status_label' => $statusLabel,
            'status_bg'    => $statusColor,
            'status_fg'    => $statusText,
        ];
    }
}