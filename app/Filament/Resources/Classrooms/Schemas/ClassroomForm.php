<?php

namespace App\Filament\Resources\Classrooms\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ClassroomForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data Rombongan Belajar')
                    ->columns(2)
                    ->schema([
                        Select::make('academic_year_id')
                            ->label('Tahun Ajaran')
                            ->relationship('academicYear', 'name')
                            ->preload()
                            ->required(),
                        Select::make('major_id')
                            ->label('Konsentrasi Keahlian (Jurusan)')
                            ->relationship('major', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('grade_level')
                            ->label('Tingkat')
                            ->options([
                                '10' => 'Kelas X',
                                '11' => 'Kelas XI',
                                '12' => 'Kelas XII',
                                '13' => 'Kelas XIII',
                            ])
                            ->required(),
                        TextInput::make('name')
                            ->label('Nama Kelas (Contoh: XI TKJ 1)')
                            ->required(),
                        Select::make('homeroom_teacher_id')
                            ->label('Wali Kelas')
                            ->relationship('homeroomTeacher', 'full_name')
                            ->searchable()
                            ->preload()
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}