<?php

namespace App\Filament\Resources\InventoryLoans\Tables;

use App\Models\InventoryLoan;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class InventoryLoansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('inventory.name')
                    ->label('Nama Alat')
                    ->description(fn (InventoryLoan $record): string => $record->inventory?->code ?? '-')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('borrower.name')
                    ->label('Peminjam')
                    ->searchable(),
                TextColumn::make('quantity')
                    ->label('Jml')
                    ->badge()
                    ->color('info'),
                TextColumn::make('borrowed_at')
                    ->label('Waktu Pinjam')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
                TextColumn::make('expected_return_at')
                    ->label('Batas Kembali')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'dipinjam'     => 'Dipinjam',
                        'dikembalikan' => 'Dikembalikan',
                        'hilang'       => 'Hilang / Rusak',
                        default        => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'dipinjam'     => 'warning',
                        'dikembalikan' => 'success',
                        'hilang'       => 'danger',
                        default        => 'gray',
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Status Peminjaman')
                    ->options([
                        'dipinjam'     => 'Sedang Dipinjam',
                        'dikembalikan' => 'Sudah Dikembalikan',
                        'hilang'       => 'Hilang / Rusak',
                    ]),
            ])
            ->recordActions([
                Action::make('returnItem')
                    ->label('Kembalikan')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Konfirmasi Pengembalian Alat')
                    ->modalDescription('Tandai alat ini telah dikembalikan dan tambahkan kembali ke stok tersedia?')
                    ->visible(fn (InventoryLoan $record): bool => $record->status === 'dipinjam')
                    ->action(function (InventoryLoan $record): void {
                        $record->update([
                            'status'      => 'dikembalikan',
                            'returned_at' => now(),
                        ]);

                        $record->inventory?->increment('stock', $record->quantity);

                        Notification::make()
                            ->title('Alat Berhasil Dikembalikan')
                            ->body("Stok {$record->inventory?->name} bertambah +{$record->quantity}.")
                            ->success()
                            ->send();
                    }),
                EditAction::make()
                    ->modalWidth('2xl')
                    ->modalHeading('Ubah Data Peminjaman'),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}