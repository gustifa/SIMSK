<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\SchoolCalendars\Schemas\SchoolCalendarForm;
use App\Models\AcademicYear;
use App\Models\SchoolCalendar;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Guava\Calendar\Filament\Actions\EditAction;
use Guava\Calendar\Filament\CalendarWidget;
use Guava\Calendar\ValueObjects\CalendarEvent;
use Guava\Calendar\ValueObjects\DateClickInfo;
use Guava\Calendar\ValueObjects\FetchInfo;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

class SchoolCalendarWidget extends CalendarWidget implements HasForms
{
    use InteractsWithForms;

    protected HtmlString|string|bool|null $heading = 'Visual Kalender Akademik & Libur SMK';
    protected bool $dateClickEnabled = true;
    protected bool $eventClickEnabled = true;
    protected static bool $isDiscovered = false;

    public ?array $calendarFormData = [];

    public function getEvents(FetchInfo $info): Collection|array
    {
        return SchoolCalendar::query()
            ->whereDate('end_date', '>=', $info->start)
            ->whereDate('start_date', '<=', $info->end)
            ->get()
            ->map(function (SchoolCalendar $agenda) {
                return CalendarEvent::make($agenda)
                    ->title($agenda->title)
                    ->start($agenda->start_date)
                    ->end($agenda->end_date->addDay())
                    ->allDay()
                    ->backgroundColor($agenda->type === 'holiday' ? '#e11d48' : '#d97706')
                    ->textColor('#ffffff');
            });
    }

    public function getSchema(?string $model = null): ?Schema
    {
        return SchoolCalendarForm::configure(
            Schema::make($this)->model($model ?? SchoolCalendar::class)
        );
    }

    public function createCalendarForm(Schema $schema): Schema
    {
        return SchoolCalendarForm::configure(
            $schema->model(SchoolCalendar::class)
        )->statePath('calendarFormData');
    }

    protected function onDateClick(DateClickInfo $info): void
    {
        $date = $info->date->toDateString();

        $this->createCalendarForm->fill([
            'academic_year_id' => AcademicYear::where('is_active', true)->value('id'),
            'start_date' => $date,
            'end_date' => $date,
            'type' => 'non_teaching',
            'require_gate_attendance' => true,
            'classroom_ids' => [],
            'title' => '',
            'description' => '',
        ]);

        $this->dispatch('open-modal', id: 'calendar-date-create-modal');
    }

    public function saveCalendarModal(): void
    {
        $data = $this->createCalendarForm->getState();
        $data['academic_year_id'] ??= AcademicYear::where('is_active', true)->value('id');

        SchoolCalendar::create($data);

        $this->dispatch('close-modal', id: 'calendar-date-create-modal');
        $this->refreshRecords();

        Notification::make()
            ->title('Agenda kalender berhasil disimpan!')
            ->success()
            ->send();
    }

    public function editAction(): EditAction
    {
        return parent::editAction()
            ->modalWidth('2xl')
            ->modalHeading('Ubah Agenda Kalender')
            ->after(fn () => $this->refreshRecords());
    }

    public function defaultEventClickAction(): ?string
    {
        return EditAction::class;
    }
}