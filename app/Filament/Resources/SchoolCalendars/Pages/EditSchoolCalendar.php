<?php

namespace App\Filament\Resources\SchoolCalendars\Pages;

use App\Filament\Resources\SchoolCalendars\SchoolCalendarResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSchoolCalendar extends EditRecord
{
    protected static string $resource = SchoolCalendarResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
