<?php

namespace App\Filament\Resources\InventoryLoans\Pages;

use App\Filament\Resources\InventoryLoans\InventoryLoanResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditInventoryLoan extends EditRecord
{
    protected static string $resource = InventoryLoanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
