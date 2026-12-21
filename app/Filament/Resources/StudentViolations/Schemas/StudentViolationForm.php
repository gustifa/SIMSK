<?php

namespace App\Filament\Resources\StudentViolations\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class StudentViolationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Catatan Pelanggaran & Poin BK')
                    ->columns(2)
                    ->schema([
                        Select::make('student_id')
                            ->label('Nama Siswa')
                            ->relationship('student', 'full_name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        DatePicker::make('incident_date')
                            ->label('Tanggal Kejadian')
                            ->default(now())
                            ->required(),
                        TextInput::make('violation_type')
                            ->label('Jenis Pelanggaran')
                            ->placeholder('Contoh: Terlambat > 15 menit / Atribut tidak lengkap')
                            ->required(),
                        TextInput::make('points')
                            ->label('Poin Pelanggaran')
                            ->numeric()
                            ->default(5)
                            ->required(),
                        Textarea::make('description')
                            ->label('Kronologi & Tindak Lanjut BK')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}