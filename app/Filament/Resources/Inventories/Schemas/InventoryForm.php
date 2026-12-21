<?php

namespace App\Filament\Resources\Inventories\Schemas;

use App\Models\Inventory;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class InventoryForm
{
    public static function generateCode(?string $category): string
    {
        $prefix = match ($category) {
            'alat_praktik'      => 'ALT',
            'bahan_habis_pakai' => 'BHN',
            'aset_ruang'        => 'AST',
            default             => 'INV',
        };

        $lastCode = Inventory::withTrashed()
            ->where('code', 'like', "{$prefix}-%")
            ->orderByDesc('code')
            ->value('code');

        $nextNumber = 1;
        if ($lastCode && preg_match('/-(\d+)$/', $lastCode, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        // Pastikan nomor urut belum terpakai
        do {
            $candidate = sprintf('%s-%04d', $prefix, $nextNumber);
            $nextNumber++;
        } while (Inventory::withTrashed()->where('code', $candidate)->exists());

        return $candidate;
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('code')
                    ->label('Kode Inventaris / Barcode')
                    ->default(fn (): string => self::generateCode('alat_praktik'))
                    ->required()
                    ->maxLength(40)
                    ->unique(ignoreRecord: true)
                    ->helperText('Otomatis sesuai kategori, atau ketik manual / scan barcode.')
                    ->suffixAction(
                        Action::make('regenerateCode')
                            ->icon('heroicon-m-arrow-path')
                            ->tooltip('Generate Kode Otomatis Sesuai Kategori')
                            ->action(function (Set $set, Get $get): void {
                                $set('code', self::generateCode($get('category')));
                            })
                    ),
                TextInput::make('name')
                    ->label('Nama Alat / Barang')
                    ->required()
                    ->maxLength(255),
                Select::make('room_id')
                    ->label('Ruang / Bengkel Penyimpanan')
                    ->relationship('room', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('category')
                    ->label('Kategori Inventaris')
                    ->options([
                        'alat_praktik'      => 'Alat Praktik / Bengkel',
                        'bahan_habis_pakai' => 'Bahan Habis Pakai',
                        'aset_ruang'        => 'Aset Ruang / Kelas',
                    ])
                    ->default('alat_praktik')
                    ->live()
                    ->afterStateUpdated(function (?string $state, Set $set, string $operation): void {
                        if ($operation === 'create') {
                            $set('code', self::generateCode($state));
                        }
                    })
                    ->required(),
                TextInput::make('stock')
                    ->label('Stok Tersedia')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->required(),
                TextInput::make('min_stock')
                    ->label('Batas Stok Minimum')
                    ->numeric()
                    ->minValue(0)
                    ->default(2)
                    ->required(),
                Select::make('funding_source')
                    ->label('Sumber Dana')
                    ->options([
                        'BOS'   => 'Dana BOS',
                        'DAK'   => 'Dana Alokasi Khusus (DAK)',
                        'APBD'  => 'APBD / Provinsi',
                        'HIBAH' => 'Hibah / Industri (DUDI)',
                    ])
                    ->searchable()
                    ->columnSpanFull(),
            ]);
    }
}