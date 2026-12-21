<?php

namespace App\Filament\Resources\Programs\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ProgramForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TextInput::make('code')
                    ->label('Kode Program Keahlian')
                    ->placeholder('Contoh: TIK, OTO, AKL')
                    ->helperText('Singkatan resmi program keahlian (maks. 20 karakter).')
                    ->unique(ignoreRecord: true)
                    ->maxLength(20)
                    ->required(),
                TextInput::make('name')
                    ->label('Nama Program Keahlian')
                    ->placeholder('Contoh: Pengembangan Perangkat Lunak dan Gim')
                    ->maxLength(255)
                    ->required(),
            ]);
    }
}