<?php

namespace App\Filament\Resources\Rooms\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ViewField;
use Filament\Schemas\Schema;

class RoomForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('code')
                    ->label('Kode Ruang')
                    ->placeholder('Contoh: R-KELAS, R-MASJID')
                    ->unique(ignoreRecord: true)
                    ->required(),
                TextInput::make('name')
                    ->label('Nama Ruang / Area')
                    ->placeholder('Contoh: Area Utama Sekolah / Masjid SMK')
                    ->required(),
                Select::make('type')
                    ->label('Tipe Area Geofencing')
                    ->options([
                        'kelas' => 'Sekolah / Ruang Kelas (Absen Gerbang)',
                        'masjid' => 'Masjid / Musholla (Absen Ibadah)',
                        'bengkel' => 'Bengkel / Workshop',
                        'labor' => 'Laboratorium',
                    ])
                    ->default('kelas')
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('latitude')
                    ->label('Latitude GPS')
                    ->placeholder('Contoh: -0.947112')
                    ->numeric()
                    ->required(),
                TextInput::make('longitude')
                    ->label('Longitude GPS')
                    ->placeholder('Contoh: 100.417181')
                    ->numeric()
                    ->required(),
                ViewField::make('map_picker')
                    ->view('filament.forms.components.location-picker')
                    ->dehydrated(false)
                    ->columnSpanFull(),
                TextInput::make('radius_meters')
                    ->label('Radius Toleransi (Meter)')
                    ->numeric()
                    ->default(150)
                    ->suffix('meter')
                    ->required()
                    ->columnSpanFull(),
            ]);
    }
}