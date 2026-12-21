<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class StudentCardPdfController extends Controller
{
    public function download(Request $request)
    {
        $classroomId = $request->query('classroom_id');
        $search = trim((string) $request->query('search', ''));
        $qrEngine = (string) $request->query('qr_engine', 'server_svg');
        $likeOperator = config('database.default') === 'pgsql' ? 'ilike' : 'like';

        $students = Student::with(['classroom', 'user'])
            ->when($classroomId, fn ($q) => $q->where('classroom_id', $classroomId))
            ->when($search !== '', function ($q) use ($search, $likeOperator) {
                $term = '%' . $search . '%';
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
            ->limit(200)
            ->get();

        $qrSvgs = [];
        if (class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class)) {
            foreach ($students as $student) {
                $code = (string) ($student->nisn ?: $student->nis ?: $student->id);
                $qrSvgs[$student->id] = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
                    ->size(140)
                    ->margin(1)
                    ->generate($code);
            }
        }

        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('students.cards-pdf', [
                'students' => $students,
                'qrSvgs'   => $qrSvgs,
                'qrEngine' => $qrEngine,
            ])->setPaper('a4', 'portrait');

            return $pdf->download('kartu-pelajar-smk-' . now()->format('Ymd-His') . '.pdf');
        }

        return view('students.cards-pdf', [
            'students' => $students,
            'qrSvgs'   => $qrSvgs,
            'qrEngine' => $qrEngine,
        ]);
    }
}