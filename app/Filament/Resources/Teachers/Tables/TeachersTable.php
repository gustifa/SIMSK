<?php

namespace App\Filament\Resources\Teachers\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TeachersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('full_name')
                    ->label('Nama Lengkap & Gelar')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('user.email')
                    ->label('Akun Login')
                    ->searchable()
                    ->copyable()
                    ->icon('heroicon-m-envelope'),
                TextColumn::make('nip')
                    ->label('NIP')
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('nuptk')
                    ->label('NUPTK')
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('phone')
                    ->label('No. WhatsApp')
                    ->searchable(),
                TextColumn::make('additional_tasks')
                    ->label('Tugas Tambahan')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'wali_kelas' => 'Wali Kelas',
                        'kakomli' => 'Kakomli',
                        'pembimbing_pkl' => 'Pembimbing PKL',
                        'guru_bk' => 'Guru BK',
                        'guru_piket' => 'Guru Piket',
                        'kepala_bengkel' => 'Kepala Bengkel',
                        'wakasek' => 'Wakasek',
                        default => $state,
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}