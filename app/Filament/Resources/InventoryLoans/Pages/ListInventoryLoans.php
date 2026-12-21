<?php

namespace App\Filament\Resources\InventoryLoans\Pages;

use App\Filament\Resources\InventoryLoans\InventoryLoanResource;
use App\Models\Inventory;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListInventoryLoans extends ListRecords
{
    protected static string $resource = InventoryLoanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Catat Peminjaman Alat')
                ->modalWidth('2xl')
                ->modalHeading('Form Peminjaman Alat Praktik / Bengkel')
                ->after(function ($record): void {
                    if ($record->status === 'dipinjam') {
                        Inventory::where('id', $record->inventory_id)
                            ->decrement('stock', $record->quantity);
                    }
                }),
        ];
    }
}