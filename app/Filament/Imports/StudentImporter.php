<?php

namespace App\Filament\Imports;

use App\Models\Classroom;
use App\Models\Major;
use App\Models\Student;
use App\Models\User;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Facades\Hash;

class StudentImporter extends Importer
{
    protected static ?string $model = Student::class;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('nis')
                ->label('NIS')
                ->requiredMapping()
                ->rules(['required', 'max:30'])
                ->example('2026001'),
            ImportColumn::make('nisn')
                ->label('NISN')
                ->requiredMapping()
                ->rules(['required', 'max:10'])
                ->example('0081234567'),
            ImportColumn::make('nik')
                ->label('NIK')
                ->rules(['nullable', 'max:16'])
                ->example('1371012345670001'),
            ImportColumn::make('full_name')
                ->label('Nama Lengkap')
                ->requiredMapping()
                ->rules(['required', 'max:255'])
                ->example('Ahmad Fauzan'),
            ImportColumn::make('gender')
                ->label('Jenis Kelamin (L/P)')
                ->requiredMapping()
                ->rules(['required', 'in:L,P,l,p'])
                ->example('L'),
            ImportColumn::make('major_code')
                ->label('Kode Jurusan (Contoh: RPL / TKJ)')
                ->requiredMapping()
                ->fillRecordUsing(fn () => null)
                ->example('RPL'),
            ImportColumn::make('classroom_name')
                ->label('Nama Kelas (Contoh: X RPL)')
                ->fillRecordUsing(fn () => null)
                ->example('X RPL'),
            ImportColumn::make('parent_name')
                ->label('Nama Orang Tua')
                ->example('Budi Santoso'),
            ImportColumn::make('parent_phone')
                ->label('No. WA Orang Tua')
                ->example('081234567890'),
        ];
    }

    public function resolveRecord(): ?Student
    {
        $nisn = trim((string) $this->data['nisn']);
        $nis = trim((string) $this->data['nis']);
        $identifier = $nisn ?: $nis;

        $user = User::firstOrCreate(
            ['email' => "{$identifier}@siswa.smk.sch.id"],
            [
                'name' => $this->data['full_name'],
                'password' => Hash::make($identifier),
            ]
        );

        if (method_exists($user, 'assignRole') && ! $user->hasRole('siswa')) {
            $user->assignRole('siswa');
        }

        $major = Major::where('code', strtoupper(trim((string) ($this->data['major_code'] ?? ''))))->first()
            ?? Major::first();

        $classroom = ! empty($this->data['classroom_name'])
            ? Classroom::where('name', trim((string) $this->data['classroom_name']))->first()
            : null;

        $student = Student::firstOrNew(['nisn' => $nisn]);
        $student->user_id = $user->id;
        $student->major_id = $major?->id;
        $student->classroom_id = $classroom?->id;
        $student->gender = strtoupper(trim((string) $this->data['gender']));
        $student->status = $student->status ?: 'aktif';

        return $student;
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'Import data siswa selesai: ' . number_format($import->successful_rows) . ' baris berhasil.';

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' baris gagal.';
        }

        return $body;
    }
}