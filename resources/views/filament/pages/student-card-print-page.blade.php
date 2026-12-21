<x-filament-panels::page>
    <style>
        .card-toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 0.65rem;
            align-items: center;
            margin-bottom: 1.25rem;
        }
        .card-control {
            padding: 0.58rem 0.8rem;
            border-radius: 0.65rem;
            border: 1px solid #cbd5e1;
            font-size: 0.85rem;
            background: #ffffff;
            color: #0f172a;
        }
        .dark .card-control {
            background: #18181b;
            color: #ffffff;
            border-color: #3f3f46;
        }
        .card-sheet {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(85.6mm, 1fr));
            gap: 6mm;
        }
        .student-id-card {
            width: 85.6mm;
            height: 54mm;
            box-sizing: border-box;
            background: linear-gradient(160deg, #ffffff 0%, #f8fafc 100%);
            color: #0f172a;
            border: 1px solid #cbd5e1;
            border-radius: 3.2mm;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.08);
            page-break-inside: avoid;
        }
        .id-head {
            background: linear-gradient(90deg, #1e1b4b 0%, #4338ca 100%);
            color: #ffffff;
            padding: 2.2mm 3.5mm;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 7.2pt;
            font-weight: 800;
        }
        .id-tag {
            background: rgba(255, 255, 255, 0.16);
            padding: 0.6mm 1.8mm;
            border-radius: 999px;
            font-size: 5.8pt;
        }
        .id-body {
            display: flex;
            gap: 2.6mm;
            align-items: center;
            padding: 2.2mm 3.5mm 1.5mm;
            flex: 1;
        }
        .id-photo {
            width: 16.5mm;
            height: 22mm;
            object-fit: cover;
            border-radius: 1.8mm;
            border: 0.5mm solid #cbd5e1;
            background: #e0e7ff;
            color: #3730a3;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 11pt;
            flex-shrink: 0;
        }
        .id-meta { flex: 1; min-width: 0; font-size: 6.9pt; line-height: 1.38; }
        .id-name {
            font-size: 8.6pt;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 0.8mm;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            text-transform: uppercase;
        }
        .id-qr-wrap {
            width: 18.5mm;
            height: 18.5mm;
            border: 0.4mm solid #cbd5e1;
            border-radius: 1.8mm;
            background: #ffffff;
            padding: 1mm;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .id-qr-wrap img,
        .id-qr-wrap canvas,
        .id-qr-wrap svg {
            width: 100% !important;
            height: 100% !important;
            display: block;
        }
        .id-foot {
            background: #f1f5f9;
            border-top: 0.35mm solid #e2e8f0;
            padding: 1.6mm 3.5mm;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 6.1pt;
            color: #334155;
        }
        .rfid-badge-ok { color: #065f46; background: #d1fae5; padding: 0.3mm 1.5mm; border-radius: 1mm; font-weight: 700; }
        .rfid-badge-empty { color: #92400e; background: #fef3c7; padding: 0.3mm 1.5mm; border-radius: 1mm; font-weight: 700; }
        .card-actions-bar { display: flex; justify-content: space-between; align-items: center; margin-top: 0.35rem; font-size: 0.75rem; }
        .rfid-modal-backdrop {
            position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6);
            display: flex; align-items: center; justify-content: center; z-index: 60; padding: 1rem;
        }
        .rfid-modal-box {
            width: 100%; max-width: 26rem; background: #ffffff; color: #0f172a;
            border-radius: 0.9rem; padding: 1.25rem; border: 1px solid #cbd5e1;
        }
        .dark .rfid-modal-box { background: #18181b; color: #f8fafc; border-color: #3f3f46; }
        @media print {
            .fi-sidebar, .fi-topbar, .fi-header, .card-toolbar, .card-actions-bar, .rfid-modal-backdrop, .no-print {
                display: none !important;
            }
            .fi-main { padding: 0 !important; margin: 0 !important; }
            .student-id-card { box-shadow: none; }
            .card-sheet { grid-template-columns: repeat(2, 85.6mm); gap: 6mm; }
        }
    </style>

    @if ($qrEngine === 'browser_offline')
        @php
            $qrLocalPath = public_path('js/qrcode.min.js');
            $qrScriptUrl = file_exists($qrLocalPath)
                ? asset('js/qrcode.min.js')
                : 'https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js';
        @endphp
        <script src="{{ $qrScriptUrl }}"></script>
    @endif

    <div class="card-toolbar">
        <select wire:model.live="classroomId" class="card-control">
            <option value="">Semua Kelas</option>
            @foreach ($this->classrooms as $classroom)
                <option value="{{ $classroom->id }}">{{ $classroom->name }}</option>
            @endforeach
        </select>

        <input
            type="text"
            wire:model.live.debounce.300ms="search"
            placeholder="Cari nama, NIS, NISN, atau RFID..."
            class="card-control"
            style="min-width: 220px;"
        >

        <select wire:model.live="qrEngine" class="card-control">
            <option value="browser_offline">QR: Browser Offline (qrcode.min.js)</option>
            <option value="server_svg">QR: Server SVG (simple-qrcode)</option>
            <option value="filament_plugin">QR: Mode Plugin / Komponen Filament</option>
        </select>

        <select wire:model.live="printMode" class="card-control">
            <option value="browser">Cetak: Browser / Save as PDF</option>
            <option value="server_pdf">Cetak: Download PDF Server</option>
        </select>

        @if ($printMode === 'server_pdf')
            <a
                href="{{ $this->pdfDownloadUrl }}"
                target="_blank"
                class="fi-btn fi-color-success fi-btn-size-md inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-sm font-semibold text-white"
                style="background:#16a34a;"
            >
                Download PDF
            </a>
        @else
            <x-filament::button
                type="button"
                icon="heroicon-o-printer"
                onclick="window.print()"
            >
                Cetak Kartu
            </x-filament::button>
        @endif
    </div>

    @php $serverSvgs = $this->serverQrSvgs; @endphp

    <div class="card-sheet" wire:key="cards-sheet-{{ md5($classroomId . '|' . $search . '|' . $qrEngine . '|' . $editingStudentId) }}">
        @forelse ($this->students as $student)
            @php
                $codeValue = (string) ($student->nisn ?: $student->nis ?: $student->id);
                $avatar = ! empty($student->user?->avatar_url)
                    ? \Illuminate\Support\Facades\Storage::url($student->user->avatar_url)
                    : null;
                $initials = collect(explode(' ', trim($student->full_name)))
                    ->filter()
                    ->take(2)
                    ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                    ->implode('');
                $rfidUid = $student->rfid_uid ?? null;
            @endphp

            <div style="display: flex; flex-direction: column; gap: 0.35rem;">
                <div class="student-id-card">
                    <div class="id-head">
                        <span>KARTU PELAJAR SMK</span>
                        <span class="id-tag">RFID • QR • FACE</span>
                    </div>

                    <div class="id-body">
                        @if ($avatar)
                            <img src="{{ $avatar }}" class="id-photo" alt="Foto {{ $student->full_name }}">
                        @else
                            <div class="id-photo">{{ $initials ?: 'S' }}</div>
                        @endif

                        <div class="id-meta">
                            <div class="id-name" title="{{ $student->full_name }}">{{ $student->full_name }}</div>
                            <div><strong>Kelas:</strong> {{ $student->classroom?->name ?? '-' }}</div>
                            <div><strong>NIS:</strong> {{ $student->nis ?? '-' }}</div>
                            <div><strong>NISN:</strong> {{ $student->nisn ?? '-' }}</div>
                        </div>

                        @if ($qrEngine === 'server_svg' && ! empty($serverSvgs[$student->id]))
                            <div class="id-qr-wrap">{!! $serverSvgs[$student->id] !!}</div>
                        @elseif ($qrEngine === 'filament_plugin')
                            <div class="id-qr-wrap" style="flex-direction:column;font-size:5.5pt;color:#475569;">
                                <span>{{ $codeValue }}</span>
                                <span style="font-size:4.8pt;">(Plugin QR)</span>
                            </div>
                        @else
                            <div
                                class="id-qr-wrap"
                                id="qr-card-{{ $student->id }}"
                                data-qr-code="{{ $codeValue }}"
                                wire:ignore
                            ></div>
                        @endif
                    </div>

                    <div class="id-foot">
                        @if ($rfidUid)
                            <span class="rfid-badge-ok">RFID: {{ $rfidUid }}</span>
                        @else
                            <span class="rfid-badge-empty">RFID: Belum ada</span>
                        @endif
                        <span>Scan: {{ $codeValue }}</span>
                    </div>
                </div>

                <div class="card-actions-bar">
                    <span style="color: #64748b;">{{ $student->classroom?->name ?? '-' }}</span>
                    <button
                        type="button"
                        wire:click="openRfidModal('{{ $student->id }}')"
                        style="color: #4f46e5; font-weight: 700; cursor: pointer; background: none; border: none;"
                    >
                        {{ $rfidUid ? 'Ubah RFID' : '+ Hubungkan RFID' }}
                    </button>
                </div>
            </div>
        @empty
            <div style="padding: 2rem; color: #64748b;">
                Tidak ada data siswa yang cocok dengan filter.
            </div>
        @endforelse
    </div>

    @if ($editingStudentId)
        <div class="rfid-modal-backdrop">
            <div class="rfid-modal-box">
                <div style="font-weight: 800; font-size: 1rem; margin-bottom: 0.35rem;">
                    Hubungkan UID RFID Kartu
                </div>
                <div style="font-size: 0.8rem; color: #64748b; margin-bottom: 0.9rem;">
                    Tap kartu RFID ke reader USB HID, lalu simpan. Kosongkan untuk melepas UID.
                </div>

                <input
                    type="text"
                    wire:model.defer="rfidInput"
                    wire:keydown.enter.prevent="saveRfid"
                    placeholder="Contoh: 04A1B2C3D4"
                    autofocus
                    class="card-control"
                    style="width: 100%; margin-bottom: 1rem;"
                >

                <div style="display: flex; justify-content: flex-end; gap: 0.5rem;">
                    <x-filament::button type="button" color="gray" wire:click="closeRfidModal">
                        Batal
                    </x-filament::button>
                    <x-filament::button type="button" wire:click="saveRfid">
                        Simpan RFID
                    </x-filament::button>
                </div>
            </div>
        </div>
    @endif

    <script>
        function renderAllStudentQrCodes() {
            if (typeof QRCode === 'undefined') return;

            document.querySelectorAll('[data-qr-code]').forEach((el) => {
                const code = (el.getAttribute('data-qr-code') || '').trim();
                if (!code) return;

                if (el.getAttribute('data-qr-rendered') === code && el.childElementCount > 0) {
                    return;
                }

                el.innerHTML = '';
                new QRCode(el, {
                    text: code,
                    width: 96,
                    height: 96,
                    correctLevel: QRCode.CorrectLevel.M,
                });
                el.setAttribute('data-qr-rendered', code);
            });
        }

        document.addEventListener('DOMContentLoaded', renderAllStudentQrCodes);
        document.addEventListener('livewire:navigated', renderAllStudentQrCodes);
        document.addEventListener('livewire:init', () => {
            Livewire.hook('morph.updated', () => setTimeout(renderAllStudentQrCodes, 40));
        });
        window.addEventListener('cards-updated', () => setTimeout(renderAllStudentQrCodes, 40));
    </script>
</x-filament-panels::page>