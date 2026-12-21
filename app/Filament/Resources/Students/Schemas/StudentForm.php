<?php

namespace App\Filament\Resources\Students\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class StudentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Akademik Siswa')
                    ->columns(2)
                    ->schema([
                        TextInput::make('nis')
                            ->label('NIS')
                            ->required()
                            ->unique(ignoreRecord: true),
                        TextInput::make('nisn')
                            ->label('NISN')
                            ->maxLength(10)
                            ->required()
                            ->unique(ignoreRecord: true),
                        TextInput::make('nik')
                            ->label('NIK')
                            ->maxLength(16),
                        TextInput::make('full_name')
                            ->label('Nama Lengkap')
                            ->required(),
                        Select::make('major_id')
                            ->label('Konsentrasi Keahlian (Jurusan)')
                            ->relationship('major', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('classroom_id')
                            ->label('Rombel / Kelas')
                            ->relationship('classroom', 'name')
                            ->searchable()
                            ->preload(),
                        Select::make('gender')
                            ->label('Jenis Kelamin')
                            ->options([
                                'L' => 'Laki-laki',
                                'P' => 'Perempuan',
                            ])
                            ->required(),
                        Select::make('status')
                            ->label('Status Siswa')
                            ->options([
                                'aktif' => 'Aktif',
                                'pkl' => 'Sedang PKL',
                                'lulus' => 'Lulus',
                                'pindah' => 'Pindah / Keluar',
                            ])
                            ->default('aktif')
                            ->required(),
                    ]),

                Section::make('Data Orang Tua / Wali (Notifikasi WA)')
                    ->columns(2)
                    ->schema([
                        TextInput::make('parent_name')
                            ->label('Nama Orang Tua / Wali'),
                        TextInput::make('parent_phone')
                            ->label('No. WhatsApp Orang Tua')
                            ->tel()
                            ->helperText('Otomatis menerima notifikasi kehadiran & BK.'),
                    ]),
            ]);
    }
}