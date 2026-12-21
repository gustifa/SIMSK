<?php

namespace App\Filament\Resources\StudentViolations;

use App\Filament\Resources\StudentViolations\Pages\CreateStudentViolation;
use App\Filament\Resources\StudentViolations\Pages\EditStudentViolation;
use App\Filament\Resources\StudentViolations\Pages\ListStudentViolations;
use App\Filament\Resources\StudentViolations\Schemas\StudentViolationForm;
use App\Filament\Resources\StudentViolations\Tables\StudentViolationsTable;
use App\Models\StudentViolation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class StudentViolationResource extends Resource
{
    protected static ?string $model = StudentViolation::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Bimbingan Konseling';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shield-exclamation';
    protected static ?string $navigationLabel = 'Catatan Pelanggaran';
    protected static ?string $modelLabel = 'Pelanggaran';
    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return StudentViolationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StudentViolationsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudentViolations::route('/'),
            'create' => CreateStudentViolation::route('/create'),
            'edit' => EditStudentViolation::route('/{record}/edit'),
        ];
    }
}
