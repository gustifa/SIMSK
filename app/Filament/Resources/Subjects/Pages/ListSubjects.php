<?php

namespace App\Filament\Resources\Subjects\Pages;

use App\Filament\Resources\Subjects\SubjectResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSubjects extends ListRecords
{
    protected static string $resource = SubjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Mata Pelajaran')
                ->modalWidth('lg')
                ->modalHeading('Tambah Mata Pelajaran')
                ->modalDescription('Masukkan kode, nama mata pelajaran, kelompok, dan jurusan terkait.'),
        ];
    }
}