<?php

namespace App\Filament\Resources\Schedules\Schemas;

use App\Models\AcademicYear;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class ScheduleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Plotting Jadwal Mengajar')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    Select::make('academic_year_id')
                        ->label('Tahun Ajaran (Aktif)')
                        ->relationship(
                            name: 'academicYear',
                            titleAttribute: 'name',
                            modifyQueryUsing: fn (Builder $query) => $query->where('is_active', true)
                        )
                        ->getOptionLabelFromRecordUsing(fn (AcademicYear $record) => "{$record->name} - Sem " . ucfirst($record->semester))
                        ->default(fn () => AcademicYear::where('is_active', true)->value('id'))
                        ->disabled()
                        ->dehydrated()
                        ->required(),
                    Select::make('day_of_week')
                        ->label('Hari')
                        ->options([
                            1 => 'Senin',
                            2 => 'Selasa',
                            3 => 'Rabu',
                            4 => 'Kamis',
                            5 => 'Jumat',
                            6 => 'Sabtu',
                        ])
                        ->required(),
                    Select::make('classroom_id')
                        ->label('Kelas')
                        ->relationship('classroom', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('subject_id')
                        ->label('Mata Pelajaran')
                        ->relationship('subject', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('teacher_id')
                        ->label('Guru Pengampu')
                        ->relationship('teacher', 'full_name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('room_id')
                        ->label('Ruang / Bengkel Praktik')
                        ->relationship('room', 'name')
                        ->searchable()
                        ->preload()
                        ->placeholder('Pilih Ruang / Lab (Opsional)'),
                    TextInput::make('start_time')
                        ->label('Jam Mulai')
                        ->type('time')
                        ->required(),
                    TextInput::make('end_time')
                        ->label('Jam Selesai')
                        ->type('time')
                        ->required(),
                ]),
        ]);
    }
}