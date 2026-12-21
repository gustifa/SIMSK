<?php

namespace App\Filament\Resources\SchoolCalendars\Pages;

use App\Filament\Resources\SchoolCalendars\SchoolCalendarResource;
use App\Filament\Widgets\SchoolCalendarWidget;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSchoolCalendars extends ListRecords
{
    protected static string $resource = SchoolCalendarResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Agenda / Libur')
                ->modalWidth('2xl')
                ->modalHeading('Tambah Hari Libur / Kegiatan Non-Teaching')
                ->modalDescription('Atur tanggal libur atau agenda seperti Classmeeting agar jadwal & absensi menyesuaikan otomatis.'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            SchoolCalendarWidget::class,
        ];
    }
}