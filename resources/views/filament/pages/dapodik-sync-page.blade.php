<x-filament-panels::page>
    <form wire:submit="saveConfig" class="space-y-6">
        {{ $this->form }}

        <div class="flex justify-end">
            <x-filament::button type="submit" color="success">
                Simpan Konfigurasi & Token
            </x-filament::button>
        </div>
    </form>

    @php($tunnel = $this->getTunnelStatus())
    @if ($tunnel['running'] && $tunnel['push_url'])
        <x-filament::section
            heading="Informasi Endpoint Cloudflare Tunnel (Aktif)"
            description="Salin Endpoint Push API atau seluruh skrip PowerShell di bawah ini untuk dijalankan di PC Server Dapodik (IP 127.0.0.1)."
        >
            <div class="space-y-4" x-data="{ copiedUrl: false, copiedScript: false }">
                {{-- Kotak Endpoint URL + Tombol Copy --}}
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
                        Endpoint Push API (HTTPS Publik Sementara)
                    </label>
                    <div class="flex items-center gap-2">
                        <input
                            type="text"
                            readonly
                            value="{{ $tunnel['push_url'] }}"
                            onclick="this.select()"
                            class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 font-mono text-xs text-emerald-600 dark:text-emerald-400"
                        />
                        <x-filament::button
                            type="button"
                            color="gray"
                            icon="heroicon-o-clipboard-document"
                            x-on:click="navigator.clipboard.writeText('{{ $tunnel['push_url'] }}'); copiedUrl = true; setTimeout(() => copiedUrl = false, 2000)"
                        >
                            <span x-text="copiedUrl ? 'Tersalin!' : 'Copy URL'"></span>
                        </x-filament::button>
                    </div>
                </div>

                {{-- Kotak Skrip PowerShell + Tombol Copy --}}
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">
                            Skrip PowerShell (Simpan sebagai sync-dapodik.ps1 di Server Dapodik)
                        </label>
                        <x-filament::button
                            type="button"
                            size="sm"
                            color="primary"
                            icon="heroicon-o-clipboard-document-check"
                            x-on:click="navigator.clipboard.writeText($refs.psScript.value); copiedScript = true; setTimeout(() => copiedScript = false, 2000)"
                        >
                            <span x-text="copiedScript ? 'Skrip Tersalin!' : 'Copy Skrip PowerShell'"></span>
                        </x-filament::button>
                    </div>
                    <textarea
                        x-ref="psScript"
                        readonly
                        rows="14"
                        onclick="this.select()"
                        class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 font-mono text-xs"
                    >{{ $this->powerShellScript }}</textarea>
                </div>
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>