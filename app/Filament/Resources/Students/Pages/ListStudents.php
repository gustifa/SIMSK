<?php

namespace App\Filament\Resources\Students\Pages;

use App\Filament\Actions\ExcelImportAction;
use App\Filament\Imports\StudentImporter;
use App\Filament\Resources\Students\StudentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListStudents extends ListRecords
{
    protected static string $resource = StudentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExcelImportAction::make()
                ->importer(StudentImporter::class)
                ->label('Import Siswa (Excel / CSV)')
                ->color('success')
                ->icon('heroicon-o-arrow-up-tray'),
            CreateAction::make(),
        ];
    }
}