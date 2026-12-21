<?php

namespace App\Filament\Resources\InventoryLoans\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class InventoryLoanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('inventory_id')
                    ->required(),
                TextInput::make('borrower_id')
                    ->required(),
                TextInput::make('schedule_id'),
                TextInput::make('quantity')
                    ->required()
                    ->numeric(),
                DateTimePicker::make('borrowed_at')
                    ->required(),
                DateTimePicker::make('expected_return_at')
                    ->required(),
                DateTimePicker::make('returned_at'),
                TextInput::make('status')
                    ->required()
                    ->default('dipinjam'),
            ]);
    }
}
