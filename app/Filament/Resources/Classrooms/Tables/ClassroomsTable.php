<?php

namespace App\Filament\Resources\Classrooms\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ClassroomsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Kelas')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('grade_level')
                    ->label('Tingkat')
                    ->formatStateUsing(fn (string|int $state): string => "Kelas {$state}")
                    ->badge()
                    ->sortable(),
                TextColumn::make('major.name')
                    ->label('Jurusan')
                    ->badge()
                    ->color('info')
                    ->searchable(),
                TextColumn::make('homeroomTeacher.full_name')
                    ->label('Wali Kelas')
                    ->searchable()
                    ->placeholder('Belum ditentukan'),
                TextColumn::make('academicYear.name')
                    ->label('Tahun Ajaran')
                    ->sortable(),
                TextColumn::make('students_count')
                    ->counts('students')
                    ->label('Jumlah Siswa')
                    ->badge()
                    ->color('success'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('major_id')
                    ->label('Filter Jurusan')
                    ->relationship('major', 'name'),
                SelectFilter::make('grade_level')
                    ->label('Filter Tingkat')
                    ->options([
                        '10' => 'Kelas 10',
                        '11' => 'Kelas 11',
                        '12' => 'Kelas 12',
                        '13' => 'Kelas 13',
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