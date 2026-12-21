<?php

namespace App\Filament\Resources\InventoryLoans;

use App\Filament\Resources\InventoryLoans\Pages\ListInventoryLoans;
use App\Filament\Resources\InventoryLoans\Schemas\InventoryLoanForm;
use App\Filament\Resources\InventoryLoans\Tables\InventoryLoansTable;
use App\Models\InventoryLoan;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class InventoryLoanResource extends Resource
{
    protected static ?string $model = InventoryLoan::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';
    protected static string|\UnitEnum|null $navigationGroup = 'Sarpras & Bengkel';
    protected static ?string $navigationLabel = 'Peminjaman Alat';
    protected static ?string $modelLabel = 'Peminjaman Alat';
    protected static ?string $pluralModelLabel = 'Peminjaman Alat Bengkel';
    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return InventoryLoanForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return InventoryLoansTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInventoryLoans::route('/'),
        ];
    }
}