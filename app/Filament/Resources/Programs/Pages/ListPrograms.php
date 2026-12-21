<?php

namespace App\Filament\Resources\Programs\Pages;

use App\Filament\Resources\Programs\ProgramResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPrograms extends ListRecords
{
    protected static string $resource = ProgramResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Program Keahlian')
                ->modalWidth('lg')
                ->modalHeading('Tambah Program Keahlian')
                ->modalDescription('Masukkan kode singkatan dan nama resmi program keahlian SMK.'),
        ];
    }
}