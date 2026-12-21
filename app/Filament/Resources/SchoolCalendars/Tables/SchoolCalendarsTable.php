<?php

namespace App\Filament\Resources\SchoolCalendars\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SchoolCalendarsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Nama Agenda / Libur')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'holiday' => 'Hari Libur',
                        'non_teaching' => 'Non-Teaching',
                        default => $state,
                    })
                    ->color(fn (string $state): string => $state === 'holiday' ? 'danger' : 'warning'),
                TextColumn::make('start_date')
                    ->label('Mulai')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('end_date')
                    ->label('Selesai')
                    ->date('d M Y')
                    ->sortable(),
                IconColumn::make('require_gate_attendance')
                    ->label('Absen Gerbang')
                    ->boolean(),
                TextColumn::make('academicYear.name')
                    ->label('Tahun Ajaran')
                    ->toggleable(),
            ])
            ->defaultSort('start_date', 'desc')
            ->recordActions([
                EditAction::make()
                    ->modalWidth('2xl')
                    ->modalHeading('Ubah Agenda Kalender'),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}