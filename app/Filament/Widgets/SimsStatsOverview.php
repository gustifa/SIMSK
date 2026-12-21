<?php

namespace App\Filament\Widgets;

use App\Models\{DailyAttendance, InventoryLoan, Student, StudentViolation};
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SimsStatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $totalStudents = Student::where('status', 'aktif')->count();
        $presentToday = DailyAttendance::whereDate('date', today())
            ->where('type', 'sekolah')
            ->whereIn('status', ['hadir', 'terlambat'])
            ->count();
        $activeLoans = InventoryLoan::where('status', 'dipinjam')->count();
        $monthlyViolations = StudentViolation::whereMonth('incident_date', now()->month)
            ->whereYear('incident_date', now()->year)
            ->count();

        return [
            Stat::make('Siswa Aktif', number_format($totalStudents))
                ->description('Terdaftar pada rombel aktif')
                ->descriptionIcon('heroicon-m-users')
                ->color('primary'),

            Stat::make('Hadir Hari Ini', "{$presentToday} / {$totalStudents}")
                ->description('Presensi gerbang sekolah')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success'),

            Stat::make('Alat Bengkel Dipinjam', number_format($activeLoans))
                ->description('Belum dikembalikan')
                ->descriptionIcon('heroicon-m-wrench-screwdriver')
                ->color('warning'),

            Stat::make('Pelanggaran Bulan Ini', number_format($monthlyViolations))
                ->description('Catatan Bimbingan Konseling')
                ->descriptionIcon('heroicon-m-shield-exclamation')
                ->color('danger'),
        ];
    }
}