<?php

namespace App\Filament\Resources\Students\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class StudentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nis')
                    ->label('NIS')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('nisn')
                    ->label('NISN')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('full_name')
                    ->label('Nama Siswa')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('classroom.name')
                    ->label('Kelas')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                TextColumn::make('major.name')
                    ->label('Jurusan')
                    ->toggleable(),
                TextColumn::make('user.email')
                    ->label('Akun Login')
                    ->copyable()
                    ->icon('heroicon-m-user-circle'),
                TextColumn::make('parent_phone')
                    ->label('WA Orang Tua')
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'aktif' => 'success',
                        'pkl' => 'warning',
                        'lulus' => 'info',
                        default => 'danger',
                    }),
            ])
            ->filters([
                SelectFilter::make('classroom_id')
                    ->label('Filter Kelas')
                    ->relationship('classroom', 'name'),
                SelectFilter::make('major_id')
                    ->label('Filter Jurusan')
                    ->relationship('major', 'name'),
                SelectFilter::make('status')
                    ->options([
                        'aktif' => 'Aktif',
                        'pkl' => 'Sedang PKL',
                        'lulus' => 'Lulus',
                        'pindah' => 'Pindah / Keluar',
                    ]),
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