<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kartu Pelajar SMK (PDF)</title>
    <style>
        @page { size: A4 portrait; margin: 10mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; margin: 0; color: #0f172a; }
        .grid { width: 100%; border-collapse: separate; border-spacing: 5mm; }
        .card {
            width: 85.6mm;
            height: 54mm;
            border: 0.4mm solid #94a3b8;
            border-radius: 3mm;
            overflow: hidden;
            background: #ffffff;
            page-break-inside: avoid;
        }
        .head {
            background: #1e1b4b;
            color: #ffffff;
            padding: 2mm 3mm;
            font-size: 7pt;
            font-weight: 700;
        }
        .body-table { width: 100%; padding: 2.5mm 3mm; }
        .photo { width: 15mm; height: 20mm; object-fit: cover; border-radius: 1.5mm; background: #e2e8f0; }
        .meta { font-size: 6.8pt; line-height: 1.35; padding-left: 2mm; }
        .name { font-size: 8pt; font-weight: 700; text-transform: uppercase; margin-bottom: 1mm; }
        .qr-box { width: 17mm; height: 17mm; border: 0.3mm solid #cbd5e1; padding: 0.8mm; text-align: center; }
        .qr-box svg { width: 100%; height: 100%; }
        .foot {
            background: #f1f5f9;
            border-top: 0.3mm solid #e2e8f0;
            padding: 1.5mm 3mm;
            font-size: 6pt;
        }
    </style>
</head>
<body>
    @foreach ($students->chunk(2) as $row)
        <table class="grid">
            <tr>
                @foreach ($row as $student)
                    @php
                        $codeValue = (string) ($student->nisn ?: $student->nis ?: $student->id);
                        $avatarFile = ! empty($student->user?->avatar_url)
                            ? public_path('storage/' . ltrim($student->user->avatar_url, '/'))
                            : null;
                    @endphp
                    <td class="card">
                        <div class="head">KARTU PELAJAR SMK — RFID • QR • FACE</div>
                        <table class="body-table">
                            <tr>
                                <td style="width: 16mm; vertical-align: middle;">
                                    @if ($avatarFile && file_exists($avatarFile))
                                        <img src="{{ $avatarFile }}" class="photo" alt="Foto">
                                    @else
                                        <div class="photo"></div>
                                    @endif
                                </td>
                                <td class="meta" style="vertical-align: middle;">
                                    <div class="name">{{ $student->full_name }}</div>
                                    <div>Kelas: {{ $student->classroom?->name ?? '-' }}</div>
                                    <div>NIS: {{ $student->nis ?? '-' }}</div>
                                    <div>NISN: {{ $student->nisn ?? '-' }}</div>
                                </td>
                                <td style="width: 18mm; vertical-align: middle;">
                                    <div class="qr-box">
                                        @if (! empty($qrSvgs[$student->id]))
                                            {!! $qrSvgs[$student->id] !!}
                                        @else
                                            <span style="font-size: 5.5pt;">{{ $codeValue }}</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        </table>
                        <div class="foot">
                            RFID: {{ $student->rfid_uid ?: 'Belum ada' }} | Scan: {{ $codeValue }}
                        </div>
                    </td>
                @endforeach
                @if ($row->count() === 1)
                    <td style="width: 85.6mm;"></td>
                @endif
            </tr>
        </table>
    @endforeach
</body>
</html>