<?php

namespace App\Filament\Resources\Teachers\Schemas;

use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TeacherForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Biodata Pendidik / GTK')
                    ->columns(2)
                    ->schema([
                        TextInput::make('full_name')
                            ->label('Nama Lengkap & Gelar')
                            ->required()
                            ->columnSpanFull(),
                        TextInput::make('nip')
                            ->label('NIP')
                            ->maxLength(18)
                            ->unique(ignoreRecord: true),
                        TextInput::make('nuptk')
                            ->label('NUPTK')
                            ->maxLength(16)
                            ->unique(ignoreRecord: true),
                        TextInput::make('email')
                            ->label('Email Login Akun Guru')
                            ->email()
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->visibleOn('create')
                            ->dehydrated(false) // Tidak disimpan ke tabel teachers, diproses di CreateTeacher
                            ->helperText('Password awal otomatis: guru1234'),
                        TextInput::make('phone')
                            ->label('No. WhatsApp')
                            ->tel(),
                    ]),

                Section::make('Tugas Tambahan Guru (TTU)')
                    ->schema([
                        CheckboxList::make('additional_tasks')
                            ->label('Jabatan / Tugas Tambahan')
                            ->options([
                                'wali_kelas' => 'Wali Kelas',
                                'kakomli' => 'Ketua Konsentrasi Keahlian (Kakomli)',
                                'pembimbing_pkl' => 'Guru Pembimbing PKL',
                                'guru_bk' => 'Guru Bimbingan Konseling (BK)',
                                'guru_piket' => 'Tim Guru Piket',
                                'kepala_bengkel' => 'Kepala Bengkel / Laboratorium',
                                'wakasek' => 'Wakil Kepala Sekolah',
                            ])
                            ->columns(2),
                    ]),
            ]);
    }
}