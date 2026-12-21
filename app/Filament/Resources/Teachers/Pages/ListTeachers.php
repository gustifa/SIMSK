<?php

namespace App\Filament\Resources\Teachers\Pages;

use App\Filament\Actions\ExcelImportAction;
use App\Filament\Imports\TeacherImporter;
use App\Filament\Resources\Teachers\TeacherResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTeachers extends ListRecords
{
    protected static string $resource = TeacherResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExcelImportAction::make()
                ->importer(TeacherImporter::class)
                ->label('Import Guru (Excel / CSV)')
                ->color('success')
                ->icon('heroicon-o-arrow-up-tray'),
            CreateAction::make(),
        ];
    }
}