<?php

namespace App\Filament\Resources\Programs\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProgramsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->badge()
                    ->sortable()
                    ->searchable(),
                TextColumn::make('name')
                    ->label('Program Keahlian')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('majors_count')
                    ->counts('majors')
                    ->label('Jumlah Jurusan')
                    ->badge()
                    ->color('info'),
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
                //
            ])
            ->recordActions([
                EditAction::make()
                    ->modalWidth('lg')
                    ->modalHeading('Ubah Program Keahlian')
                    ->modalDescription('Perbarui kode singkatan dan nama resmi program keahlian.'),
                DeleteAction::make()
                    ->before(function (DeleteAction $action, $record) {
                        if ($record->majors()->exists()) {
                            $action->failureNotificationTitle('Tidak dapat dihapus: Program Keahlian ini masih memiliki Jurusan aktif.');
                            $action->halt();
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}