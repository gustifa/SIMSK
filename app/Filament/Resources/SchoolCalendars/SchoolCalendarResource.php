<?php

namespace App\Filament\Resources\SchoolCalendars;

use App\Filament\Resources\SchoolCalendars\Pages\ListSchoolCalendars;
use App\Filament\Resources\SchoolCalendars\Schemas\SchoolCalendarForm;
use App\Filament\Resources\SchoolCalendars\Tables\SchoolCalendarsTable;
use App\Models\SchoolCalendar;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class SchoolCalendarResource extends Resource
{
    protected static ?string $model = SchoolCalendar::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;
    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';
    protected static ?string $navigationLabel = 'Kalender Libur & Agenda';
    protected static ?string $modelLabel = 'Agenda Kalender';
    protected static ?string $pluralModelLabel = 'Kalender Libur & Agenda';
    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return SchoolCalendarForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SchoolCalendarsTable::configure($table);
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
            'index' => ListSchoolCalendars::route('/'),
        ];
    }
}