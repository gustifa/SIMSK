<?php

namespace App\Filament\Resources\Inventories\Tables;

use App\Models\Inventory;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class InventoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->badge()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama Alat / Barang')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('room.name')
                    ->label('Ruang / Bengkel')
                    ->badge()
                    ->color('info')
                    ->searchable(),
                TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'alat_praktik'      => 'Alat Praktik',
                        'bahan_habis_pakai' => 'Bahan Habis Pakai',
                        'aset_ruang'        => 'Aset Ruang',
                        default             => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'alat_praktik'      => 'primary',
                        'bahan_habis_pakai' => 'warning',
                        'aset_ruang'        => 'info',
                        default             => 'gray',
                    })
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('stock')
                    ->label('Stok')
                    ->badge()
                    ->color(fn (Inventory $record): string => $record->stock <= $record->min_stock ? 'danger' : 'success')
                    ->description(fn (Inventory $record): string => "Min: {$record->min_stock}"),
                TextColumn::make('funding_source')
                    ->label('Sumber Dana')
                    ->placeholder('-')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('Kategori')
                    ->options([
                        'alat_praktik'      => 'Alat Praktik',
                        'bahan_habis_pakai' => 'Bahan Habis Pakai',
                        'aset_ruang'        => 'Aset Ruang',
                    ]),
                SelectFilter::make('room_id')
                    ->label('Ruang / Bengkel')
                    ->relationship('room', 'name'),
            ])
            ->recordActions([
                EditAction::make()
                    ->modalWidth('2xl')
                    ->modalHeading('Ubah Data Inventaris'),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}