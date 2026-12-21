<?php

namespace App\Filament\Resources\Schedules\Pages;

use App\Filament\Resources\Schedules\ScheduleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSchedules extends ListRecords
{
    protected static string $resource = ScheduleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Jadwal')
                ->modalWidth('2xl')
                ->modalHeading('Tambah Jadwal Pelajaran')
                ->modalDescription('Tentukan hari, kelas, mata pelajaran, guru pengampu, dan ruang/bengkel.'),
        ];
    }
}