<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Cetak Kartu Siswa</title>
    <style>
        @page { size: A4 portrait; margin: 10mm; }
        body { font-family: Arial, sans-serif; margin: 0; background: #f1f5f9; }
        .sheet {
            display: grid;
            grid-template-columns: repeat(2, 85.6mm);
            gap: 8mm;
            justify-content: center;
        }
        .card {
            width: 85.6mm;
            height: 54mm;
            box-sizing: border-box;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 3.2mm;
            padding: 3.5mm;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
            page-break-inside: avoid;
        }
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 0.6mm solid #4f46e5;
            padding-bottom: 1.5mm;
        }
        .school-name { font-size: 8.5pt; font-weight: 800; color: #0f172a; }
        .card-tag { font-size: 6.5pt; font-weight: 700; color: #4f46e5; text-transform: uppercase; }
        .card-body { display: flex; gap: 3mm; align-items: center; margin-top: 1.5mm; }
        .photo {
            width: 17mm;
            height: 22mm;
            object-fit: cover;
            border-radius: 1.5mm;
            border: 0.4mm solid #94a3b8;
            background: #e2e8f0;
            flex-shrink: 0;
        }
        .meta { flex: 1; min-width: 0; font-size: 7.5pt; line-height: 1.35; }
        .name { font-size: 9pt; font-weight: 800; color: #0f172a; margin-bottom: 1mm; }
        .qr-box {
            width: 19mm;
            height: 19mm;
            border: 0.4mm solid #cbd5e1;
            border-radius: 1.5mm;
            padding: 1mm;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .qr-box svg { width: 100%; height: 100%; }
        .card-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 6.5pt;
            color: #475569;
            border-top: 0.3mm dashed #cbd5e1;
            padding-top: 1.2mm;
        }
        .rfid-badge { font-weight: 700; color: #0f172a; }
        @media print {
            body { background: #fff; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="text-align:center;padding:10px;">
        <button onclick="window.print()" style="padding:8px 16px;font-weight:700;cursor:pointer;">Cetak Kartu</button>
    </div>

    <div class="sheet">
        @foreach ($students as $student)
            @php
                $codeValue = $student->nisn ?: $student->nis;
                $avatar = $student->user?->avatar_url
                    ? \Illuminate\Support\Facades\Storage::url($student->user->avatar_url)
                    : null;
            @endphp
            <div class="card">
                <div class="card-header">
                    <div class="school-name">SIMS SMK — KARTU PELAJAR</div>
                    <div class="card-tag">RFID • QR • FACE</div>
                </div>

                <div class="card-body">
                    @if ($avatar)
                        <img src="{{ $avatar }}" class="photo" alt="Foto Siswa">
                    @else
                        <div class="photo"></div>
                    @endif

                    <div class="meta">
                        <div class="name">{{ $student->full_name }}</div>
                        <div><strong>Kelas:</strong> {{ $student->classroom?->name ?? '-' }}</div>
                        <div><strong>NIS:</strong> {{ $student->nis ?? '-' }}</div>
                        <div><strong>NISN:</strong> {{ $student->nisn ?? '-' }}</div>
                    </div>

                    <div class="qr-box">
                        {{-- Ganti dengan generator QR SVG Anda, misal: QrCode::format('svg')->generate($codeValue) --}}
                        <span style="font-size:6pt;text-align:center;word-break:break-all;">{{ $codeValue }}</span>
                    </div>
                </div>

                <div class="card-footer">
                    <span class="rfid-badge">
                        RFID: {{ $student->rfid_uid ? $student->rfid_uid : 'Belum terhubung' }}
                    </span>
                    <span>Scan: {{ $codeValue }}</span>
                </div>
            </div>
        @endforeach
    </div>
</body>
</html>