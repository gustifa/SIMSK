<?php

namespace App\Filament\Resources\InventoryLoans\Schemas;

use App\Models\Inventory;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class InventoryLoanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('inventory_id')
                    ->label('Alat / Barang Bengkel')
                    ->options(fn () => Inventory::with('room')
                        ->where('stock', '>', 0)
                        ->orderByRaw("CASE WHEN category = 'alat_praktik' THEN 0 ELSE 1 END")
                        ->orderBy('name')
                        ->get()
                        ->mapWithKeys(function (Inventory $item): array {
                            $roomName = $item->room?->name ?? 'Umum';
                            return [
                                $item->id => "[{$item->code}] {$item->name} — {$roomName} (Stok: {$item->stock})",
                            ];
                        }))
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->required()
                    ->columnSpanFull(),

                // Catatan: Jika FK borrower_id mengarah ke `users`, gunakan ->relationship('borrower', 'name')
                // Jika FK borrower_id mengarah ke `students`, gunakan ->relationship('student', 'full_name')
                Select::make('borrower_id')
                    ->label('Peminjam (Siswa / Guru)')
                    ->relationship('borrower', 'name')
                    ->searchable()
                    ->preload()
                    ->native(false)
                    ->required(),

                TextInput::make('quantity')
                    ->label('Jumlah Dipinjam')
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(fn ($get): ?int => Inventory::find($get('inventory_id'))?->stock)
                    ->default(1)
                    ->required(),

                DateTimePicker::make('borrowed_at')
                    ->label('Waktu Pinjam')
                    ->seconds(false)
                    ->default(now())
                    ->required(),

                DateTimePicker::make('expected_return_at')
                    ->label('Batas Waktu Kembali')
                    ->seconds(false)
                    ->default(now()->addHours(3))
                    ->afterOrEqual('borrowed_at')
                    ->required(),

                Select::make('status')
                    ->label('Status')
                    ->options([
                        'dipinjam'     => 'Sedang Dipinjam',
                        'dikembalikan' => 'Sudah Dikembalikan',
                        'hilang'       => 'Hilang / Rusak',
                    ])
                    ->default('dipinjam')
                    ->native(false)
                    ->required()
                    ->columnSpanFull(),
            ]);
    }
}