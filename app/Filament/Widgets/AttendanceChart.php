<?php

namespace App\Filament\Widgets;

use App\Models\DailyAttendance;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class AttendanceChart extends ChartWidget
{
    protected ?string $heading = 'Grafik Kehadiran Siswa (7 Hari Terakhir)';
    protected static ?int $sort = 2;
    protected int|string|array $columnSpan = 'full';
    protected ?string $maxHeight = '280px';

    protected function getData(): array
    {
        $days = collect(range(6, 0))->map(fn ($i) => Carbon::today()->subDays($i));

        $hadirData = [];
        $terlambatData = [];
        $labels = [];

        foreach ($days as $day) {
            $labels[] = $day->translatedFormat('d M');
            $hadirData[] = DailyAttendance::whereDate('date', $day)
                ->where('type', 'sekolah')
                ->where('status', 'hadir')
                ->count();
            $terlambatData[] = DailyAttendance::whereDate('date', $day)
                ->where('type', 'sekolah')
                ->whereIn('status', ['terlambat', 'alpa'])
                ->count();
        }

        return [
            'datasets' => [
                [
                    'label' => 'Hadir Tepat Waktu',
                    'data' => $hadirData,
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.15)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
                [
                    'label' => 'Terlambat / Alpa',
                    'data' => $terlambatData,
                    'borderColor' => '#f43f5e',
                    'backgroundColor' => 'rgba(244, 63, 94, 0.12)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}