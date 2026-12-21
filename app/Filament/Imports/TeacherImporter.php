<?php

namespace App\Filament\Imports;

use App\Models\Teacher;
use App\Models\User;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Facades\Hash;

class TeacherImporter extends Importer
{
    protected static ?string $model = Teacher::class;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('full_name')
                ->label('Nama Lengkap & Gelar')
                ->requiredMapping()
                ->rules(['required', 'max:255'])
                ->example('Drs. Hendra Wijaya, M.Pd'),
            ImportColumn::make('email')
                ->label('Email Login')
                ->rules(['nullable', 'email'])
                ->fillRecordUsing(fn () => null)
                ->example('hendra.wijaya@guru.smk.sch.id'),
            ImportColumn::make('nip')
                ->label('NIP')
                ->rules(['nullable', 'max:18'])
                ->example('198005122005011004'),
            ImportColumn::make('nuptk')
                ->label('NUPTK')
                ->rules(['nullable', 'max:16'])
                ->example('8844758660200012'),
            ImportColumn::make('phone')
                ->label('No. WhatsApp')
                ->example('081363001122'),
        ];
    }

    public function resolveRecord(): ?Teacher
    {
        $rawEmail = trim((string) ($this->data['email'] ?? ''));
        $nip = trim((string) ($this->data['nip'] ?? ''));
        $nuptk = trim((string) ($this->data['nuptk'] ?? ''));

        $fallbackId = $nip ?: ($nuptk ?: strtolower(str()->random(6)));
        $email = $rawEmail !== '' ? $rawEmail : "{$fallbackId}@guru.smk.sch.id";

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $this->data['full_name'],
                'password' => Hash::make('guru1234'),
            ]
        );

        if (method_exists($user, 'assignRole') && ! $user->hasRole('guru')) {
            $user->assignRole('guru');
        }

        return Teacher::firstOrNew(['user_id' => $user->id]);
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'Import data guru selesai: ' . number_format($import->successful_rows) . ' baris berhasil.';

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' baris gagal.';
        }

        return $body;
    }
}