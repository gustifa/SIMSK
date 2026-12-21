<?php

namespace App\Filament\Resources\Subjects\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SubjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Mata Pelajaran Kurikulum Merdeka')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextInput::make('code')
                        ->label('Kode Mapel')
                        ->placeholder('Contoh: DPL-TKL')
                        ->maxLength(25)
                        ->required()
                        ->unique(ignoreRecord: true),
                    TextInput::make('name')
                        ->label('Nama Mata Pelajaran')
                        ->placeholder('Contoh: Dasar Program Keahlian TKL')
                        ->maxLength(255)
                        ->required(),
                    Select::make('category')
                        ->label('Kelompok Mapel')
                        ->options([
                            'umum' => 'Umum',
                            'kejuruan' => 'Kejuruan',
                            'pilihan' => 'Pilihan',
                            'p5' => 'P5',
                        ])
                        ->required(),
                    Select::make('major_id')
                        ->label('Khusus Jurusan (Opsional)')
                        ->relationship('major', 'name')
                        ->searchable()
                        ->preload()
                        ->placeholder('Semua Jurusan'),
                ]),
        ]);
    }
}