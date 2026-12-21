<x-filament-panels::page>
    @php $summary = $this->summary; @endphp

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:0.75rem;margin-bottom:1.25rem;">
        <x-filament::section>
            <div style="font-size:0.75rem;color:#64748b;">Total Record</div>
            <div style="font-size:1.5rem;font-weight:800;">{{ $summary['total'] }}</div>
        </x-filament::section>
        <x-filament::section>
            <div style="font-size:0.75rem;color:#059669;">Hadir</div>
            <div style="font-size:1.5rem;font-weight:800;color:#059669;">{{ $summary['hadir'] }}</div>
        </x-filament::section>
        <x-filament::section>
            <div style="font-size:0.75rem;color:#d97706;">Terlambat</div>
            <div style="font-size:1.5rem;font-weight:800;color:#d97706;">{{ $summary['terlambat'] }}</div>
        </x-filament::section>
        <x-filament::section>
            <div style="font-size:0.75rem;color:#4f46e5;">Izin / Sakit</div>
            <div style="font-size:1.5rem;font-weight:800;color:#4f46e5;">{{ $summary['izin_sakit'] }}</div>
        </x-filament::section>
        <x-filament::section>
            <div style="font-size:0.75rem;color:#e11d48;">Alpha</div>
            <div style="font-size:1.5rem;font-weight:800;color:#e11d48;">{{ $summary['alpha'] }}</div>
        </x-filament::section>
    </div>

    <x-filament::section style="margin-bottom:1.25rem;">
        <div style="display:flex;flex-wrap:wrap;gap:0.75rem;align-items:end;">
            <div>
                <label style="display:block;font-size:0.75rem;font-weight:600;margin-bottom:0.25rem;">Dari Tanggal</label>
                <input type="date" wire:model.live="dateFrom" style="padding:0.5rem 0.75rem;border:1px solid #cbd5e1;border-radius:0.6rem;">
            </div>
            <div>
                <label style="display:block;font-size:0.75rem;font-weight:600;margin-bottom:0.25rem;">Sampai Tanggal</label>
                <input type="date" wire:model.live="dateTo" style="padding:0.5rem 0.75rem;border:1px solid #cbd5e1;border-radius:0.6rem;">
            </div>
            <div>
                <label style="display:block;font-size:0.75rem;font-weight:600;margin-bottom:0.25rem;">Kelas</label>
                <select wire:model.live="classroomId" style="padding:0.5rem 0.75rem;border:1px solid #cbd5e1;border-radius:0.6rem;min-width:170px;">
                    <option value="">Semua Kelas</option>
                    @foreach ($this->classrooms as $classroom)
                        <option value="{{ $classroom->id }}">{{ $classroom->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label style="display:block;font-size:0.75rem;font-weight:600;margin-bottom:0.25rem;">Status</label>
                <select wire:model.live="statusFilter" style="padding:0.5rem 0.75rem;border:1px solid #cbd5e1;border-radius:0.6rem;">
                    <option value="">Semua Status</option>
                    <option value="hadir">Hadir</option>
                    <option value="terlambat">Terlambat</option>
                    <option value="izin">Izin</option>
                    <option value="sakit">Sakit</option>
                    <option value="alpha">Alpha</option>
                </select>
            </div>

            <x-filament::button
                type="button"
                color="success"
                icon="heroicon-o-arrow-down-tray"
                wire:click="exportCsv"
                wire:loading.attr="disabled"
            >
                <span wire:loading.remove wire:target="exportCsv">Export CSV</span>
                <span wire:loading wire:target="exportCsv">Menyiapkan...</span>
            </x-filament::button>
        </div>
    </x-filament::section>

    <x-filament::section>
        <div style="overflow-x:auto;" wire:loading.class="opacity-60">
            <table style="width:100%;border-collapse:collapse;font-size:0.85rem;">
                <thead>
                    <tr style="border-bottom:1px solid #e2e8f0;text-align:left;">
                        <th style="padding:0.6rem;">Tanggal</th>
                        <th style="padding:0.6rem;">Siswa</th>
                        <th style="padding:0.6rem;">Kelas</th>
                        <th style="padding:0.6rem;">Masuk</th>
                        <th style="padding:0.6rem;">Pulang</th>
                        <th style="padding:0.6rem;">Ubah Status (AJAX/Livewire)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($this->attendances as $row)
                        <tr style="border-bottom:1px solid #f1f5f9;">
                            <td style="padding:0.6rem;white-space:nowrap;">{{ $row->date }}</td>
                            <td style="padding:0.6rem;font-weight:600;">{{ $row->student?->full_name ?? '-' }}</td>
                            <td style="padding:0.6rem;">{{ $row->student?->classroom?->name ?? '-' }}</td>
                            <td style="padding:0.6rem;">{{ $row->check_in_time ?? '-' }}</td>
                            <td style="padding:0.6rem;">{{ $row->check_out_time ?? '-' }}</td>
                            <td style="padding:0.6rem;">
                                <select
                                    wire:change="updateStatus('{{ $row->id }}', $event.target.value)"
                                    style="padding:0.35rem 0.6rem;border:1px solid #cbd5e1;border-radius:0.5rem;font-size:0.8rem;"
                                >
                                    @foreach (['hadir', 'terlambat', 'izin', 'sakit', 'alpha'] as $st)
                                        <option value="{{ $st }}" @selected($row->status === $st)>{{ strtoupper($st) }}</option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="padding:2rem;text-align:center;color:#64748b;">
                                Tidak ada data presensi pada rentang filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>