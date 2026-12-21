<?php

namespace App\Filament\Resources\Majors\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MajorForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Konsentrasi Keahlian / Jurusan')
                    ->columns(2)
                    ->schema([
                        Select::make('program_id')
                            ->label('Program Keahlian')
                            ->relationship('program', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->columnSpanFull(),
                        TextInput::make('code')
                            ->label('Kode Singkatan Jurusan')
                            ->placeholder('Contoh: RPL, TKJ, TKR')
                            ->maxLength(20)
                            ->required(),
                        TextInput::make('name')
                            ->label('Nama Lengkap Konsentrasi Keahlian')
                            ->placeholder('Contoh: Rekayasa Perangkat Lunak')
                            ->maxLength(255)
                            ->required(),
                    ]),
            ]);
    }
}