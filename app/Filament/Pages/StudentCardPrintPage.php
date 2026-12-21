<?php

namespace App\Filament\Pages;

use App\Models\Classroom;
use App\Models\Student;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class StudentCardPrintPage extends Page
{
    use HasPageShield;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationLabel = 'Cetak Kartu Siswa';

    protected static string | \UnitEnum | null $navigationGroup = 'Akademik & Kesiswaan';

    protected static ?string $title = 'Cetak Kartu Pelajar (QR, RFID, NIS & NISN)';

    protected static ?int $navigationSort = 7;

    protected string $view = 'filament.pages.student-card-print-page';

    public ?string $classroomId = null;

    public string $search = '';

    public string $qrEngine = 'browser_offline'; // browser_offline | server_svg | filament_plugin

    public string $printMode = 'browser'; // browser | server_pdf

    public ?string $editingStudentId = null;

    public string $rfidInput = '';

    public function getHasSimpleQrProperty(): bool
    {
        return class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class);
    }

    public function getHasDomPdfProperty(): bool
    {
        return class_exists(\Barryvdh\DomPDF\Facade\Pdf::class);
    }

    public function getClassroomsProperty(): Collection
    {
        return Classroom::orderBy('name')->get(['id', 'name']);
    }

    public function getStudentsProperty(): Collection
    {
        $likeOperator = config('database.default') === 'pgsql' ? 'ilike' : 'like';

        return Student::with(['classroom', 'user'])
            ->when($this->classroomId, fn ($q) => $q->where('classroom_id', $this->classroomId))
            ->when(trim($this->search) !== '', function ($q) use ($likeOperator) {
                $term = '%' . trim($this->search) . '%';
                $q->where(function ($sub) use ($term, $likeOperator) {
                    $sub->where('full_name', $likeOperator, $term)
                        ->orWhere('nis', $likeOperator, $term)
                        ->orWhere('nisn', $likeOperator, $term);

                    if (Schema::hasColumn('students', 'rfid_uid')) {
                        $sub->orWhere('rfid_uid', $likeOperator, $term);
                    }
                });
            })
            ->orderBy('full_name')
            ->limit(60)
            ->get();
    }

    public function getServerQrSvgsProperty(): array
    {
        if (! $this->hasSimpleQr) {
            return [];
        }

        $result = [];
        foreach ($this->students as $student) {
            $code = (string) ($student->nisn ?: $student->nis ?: $student->id);
            $result[$student->id] = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
                ->size(120)
                ->margin(1)
                ->generate($code);
        }

        return $result;
    }

    public function getPdfDownloadUrlProperty(): string
    {
        return route('admin.students.cards.pdf', [
            'classroom_id' => $this->classroomId,
            'search'       => $this->search,
            'qr_engine'    => $this->qrEngine,
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download_pdf_server')
                ->label('Download PDF Server')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->url(fn (): string => $this->pdfDownloadUrl)
                ->openUrlInNewTab(),
        ];
    }

    public function openRfidModal(string $studentId): void
    {
        $student = Student::find($studentId);
        if (! $student) {
            return;
        }

        $this->editingStudentId = $student->id;
        $this->rfidInput = (string) ($student->rfid_uid ?? '');
    }

    public function closeRfidModal(): void
    {
        $this->editingStudentId = null;
        $this->rfidInput = '';
    }

    public function saveRfid(): void
    {
        if (! $this->editingStudentId) {
            return;
        }

        if (! Schema::hasColumn('students', 'rfid_uid')) {
            Notification::make()
                ->title('Kolom rfid_uid belum ada')
                ->body('Jalankan migrasi penambahan kolom rfid_uid pada tabel students terlebih dahulu.')
                ->danger()
                ->send();

            return;
        }

        $student = Student::find($this->editingStudentId);
        if (! $student) {
            return;
        }

        $uid = trim($this->rfidInput);
        $uid = $uid !== '' ? $uid : null;

        if ($uid !== null) {
            $duplicate = Student::where('rfid_uid', $uid)
                ->where('id', '!=', $student->id)
                ->exists();

            if ($duplicate) {
                Notification::make()
                    ->title('UID RFID Sudah Digunakan')
                    ->body("UID '{$uid}' sudah terdaftar pada siswa lain.")
                    ->danger()
                    ->send();

                return;
            }
        }

        $student->update(['rfid_uid' => $uid]);

        Notification::make()
            ->title('RFID Berhasil Disimpan')
            ->body($uid ? "Kartu {$student->full_name} terhubung ke UID {$uid}." : "RFID {$student->full_name} dikosongkan.")
            ->success()
            ->send();

        $this->closeRfidModal();
        $this->dispatch('cards-updated');
    }
}