<x-filament-panels::page>
    @php
        $info = $this->getSystemInfo();
        $modules = $this->getDevelopedModules();
        $releases = $this->getReleaseNotes();
    @endphp

    <style>
        .about-wrap { display: flex; flex-direction: column; gap: 1.5rem; }
        .about-hero {
            background: linear-gradient(135deg, #312e81 0%, #4338ca 50%, #1d4ed8 100%);
            color: #ffffff;
            border-radius: 1.25rem;
            padding: 1.75rem 2rem;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 1.5rem;
            box-shadow: 0 12px 28px -6px rgba(67, 56, 202, 0.35);
            position: relative;
            overflow: hidden;
        }
        .about-hero::after {
            content: "";
            position: absolute;
            right: -40px;
            top: -40px;
            width: 200px;
            height: 200px;
            border-radius: 9999px;
            background: rgba(255, 255, 255, 0.08);
            pointer-events: none;
        }
        .about-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(255, 255, 255, 0.16);
            border: 1px solid rgba(255, 255, 255, 0.25);
            padding: 0.25rem 0.85rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.02em;
        }
        .about-school-box {
            background: rgba(15, 23, 42, 0.28);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 1rem;
            padding: 1rem 1.25rem;
            min-width: 250px;
            font-size: 0.8rem;
            line-height: 1.5;
        }
        .about-stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1rem;
        }
        @media (max-width: 900px) {
            .about-stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        .about-stat-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 1rem;
            padding: 1.25rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        }
        .dark .about-stat-card { background: #18181b; border-color: #27272a; }
        .about-stat-icon {
            width: 3rem;
            height: 3rem;
            border-radius: 0.875rem;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .about-modules-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
        }
        @media (max-width: 820px) {
            .about-modules-grid { grid-template-columns: 1fr; }
        }
        .about-mod-card {
            border: 1px solid #e2e8f0;
            border-radius: 0.875rem;
            padding: 1.1rem 1.25rem;
            background: #f8fafc;
            transition: transform 0.15s ease, border-color 0.15s ease;
        }
        .about-mod-card:hover { border-color: #6366f1; transform: translateY(-2px); }
        .dark .about-mod-card { background: rgba(255, 255, 255, 0.03); border-color: #27272a; }
        .about-tech-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.875rem;
        }
        @media (max-width: 820px) {
            .about-tech-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        .about-tech-item {
            padding: 0.9rem 1rem;
            border-radius: 0.875rem;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
        }
        .dark .about-tech-item { background: rgba(255, 255, 255, 0.03); border-color: #27272a; }
        .about-donate-card {
            background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
            border: 1px solid #fde68a;
            border-radius: 1.25rem;
            padding: 1.5rem 1.75rem;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 1.25rem;
        }
        .dark .about-donate-card {
            background: linear-gradient(135deg, rgba(120, 53, 15, 0.25) 0%, rgba(146, 64, 14, 0.2) 100%);
            border-color: rgba(245, 158, 11, 0.35);
        }
        .about-donate-box {
            background: #ffffff;
            border: 1px solid #fcd34d;
            border-radius: 1rem;
            padding: 1rem 1.25rem;
            min-width: 260px;
            box-shadow: 0 4px 12px rgba(217, 119, 6, 0.08);
        }
        .dark .about-donate-box {
            background: #18181b;
            border-color: rgba(245, 158, 11, 0.4);
        }
    </style>

    <div class="about-wrap">
        {{-- 1. Hero Banner Gradien Indigo --}}
        <div class="about-hero">
            <div style="max-width: 640px;">
                <div class="about-badge">
                    <span>{{ $info['app_version'] }}</span>
                    <span>•</span>
                    <span>Rilis {{ $info['release_year'] }}</span>
                    <span>•</span>
                    <span>Production Ready</span>
                </div>
                <h2 style="font-size: 1.65rem; font-weight: 800; margin-top: 0.75rem; line-height: 1.25;">
                    {{ $info['app_name'] }}
                </h2>
                <p style="font-size: 0.875rem; color: #e0e7ff; margin-top: 0.5rem; line-height: 1.6;">
                    Ekosistem digital terpadu untuk pengelolaan akademik Kurikulum Merdeka, presensi mandiri GPS &amp; kamera wajah, inventaris bengkel praktik, bimbingan konseling, CBT ujian, serta sinkronisasi Web Service Dapodik.
                </p>
            </div>

            <div class="about-school-box">
                <div style="font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.06em; color: #a5b4fc; font-weight: 700;">
                    Instansi Terdaftar
                </div>
                <div style="font-size: 1rem; font-weight: 800; margin-top: 0.2rem;">
                    {{ $info['school_name'] }}
                </div>
                <div style="color: #e0e7ff; margin-top: 0.25rem;">
                    NPSN: <strong>{{ $info['school_npsn'] }}</strong>
                </div>
                <div style="color: #e0e7ff;">
                    Tahun Pelajaran: <strong>{{ $info['active_year'] }}</strong>
                </div>
            </div>
        </div>

        {{-- 2. Kartu Statistik 4 Kolom Sejajar --}}
        <div class="about-stats-grid">
            <div class="about-stat-card">
                <div class="about-stat-icon" style="background: #eef2ff; color: #4f46e5;">
                    <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/></svg>
                </div>
                <div>
                    <div style="font-size: 0.75rem; color: #64748b; font-weight: 600;">Peserta Didik</div>
                    <div style="font-size: 1.5rem; font-weight: 800; color: #4f46e5;">
                        {{ number_format($info['stats']['students']) }}
                    </div>
                </div>
            </div>

            <div class="about-stat-card">
                <div class="about-stat-icon" style="background: #ecfdf5; color: #059669;">
                    <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342M6.75 15a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Zm0 0v-3.675A55.378 55.378 0 0 1 12 8.443m-7.007 11.55A5.981 5.981 0 0 0 6.75 15.75v-1.5"/></svg>
                </div>
                <div>
                    <div style="font-size: 0.75rem; color: #64748b; font-weight: 600;">Guru &amp; Tendik</div>
                    <div style="font-size: 1.5rem; font-weight: 800; color: #059669;">
                        {{ number_format($info['stats']['teachers']) }}
                    </div>
                </div>
            </div>

            <div class="about-stat-card">
                <div class="about-stat-icon" style="background: #fffbeb; color: #d97706;">
                    <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Z"/></svg>
                </div>
                <div>
                    <div style="font-size: 0.75rem; color: #64748b; font-weight: 600;">Rombongan Belajar</div>
                    <div style="font-size: 1.5rem; font-weight: 800; color: #d97706;">
                        {{ number_format($info['stats']['classrooms']) }}
                    </div>
                </div>
            </div>

            <div class="about-stat-card">
                <div class="about-stat-icon" style="background: #eff6ff; color: #2563eb;">
                    <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/></svg>
                </div>
                <div>
                    <div style="font-size: 0.75rem; color: #64748b; font-weight: 600;">Mata Pelajaran</div>
                    <div style="font-size: 1.5rem; font-weight: 800; color: #2563eb;">
                        {{ number_format($info['stats']['subjects']) }}
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. Daftar Modul Terintegrasi --}}
        <x-filament::section
            heading="Modul &amp; Subsistem Terintegrasi"
            description="Seluruh fitur utama yang telah dikembangkan dan terhubung dalam ekosistem SIMS SMK."
        >
            <div class="about-modules-grid">
                @foreach ($modules as $mod)
                    <div class="about-mod-card">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.75rem;">
                            <div style="font-size: 0.875rem; font-weight: 700;">
                                {{ $mod['title'] }}
                            </div>
                            <span style="background: #dcfce7; color: #15803d; font-size: 0.7rem; font-weight: 700; padding: 0.15rem 0.6rem; border-radius: 9999px; flex-shrink: 0;">
                                {{ $mod['badge'] }}
                            </span>
                        </div>
                        <p style="font-size: 0.78rem; color: #64748b; margin-top: 0.45rem; line-height: 1.55;">
                            {{ $mod['desc'] }}
                        </p>
                    </div>
                @endforeach
            </div>
        </x-filament::section>

        {{-- 4. Spesifikasi Teknis & Runtime --}}
        <x-filament::section
            heading="Arsitektur &amp; Spesifikasi Teknis"
            description="Stack teknologi inti yang menopang performa dan keamanan data sekolah."
        >
            <div class="about-tech-grid">
                <div class="about-tech-item">
                    <div style="font-size: 0.72rem; color: #64748b;">Backend Framework</div>
                    <div style="font-size: 0.875rem; font-weight: 700; margin-top: 0.2rem;">Laravel v{{ $info['laravel_version'] }}</div>
                </div>
                <div class="about-tech-item">
                    <div style="font-size: 0.72rem; color: #64748b;">Admin &amp; Mobile UI</div>
                    <div style="font-size: 0.875rem; font-weight: 700; margin-top: 0.2rem;">Filament v5 + Inertia React</div>
                </div>
                <div class="about-tech-item">
                    <div style="font-size: 0.72rem; color: #64748b;">Runtime Server</div>
                    <div style="font-size: 0.875rem; font-weight: 700; margin-top: 0.2rem;">PHP {{ $info['php_version'] }}</div>
                </div>
                <div class="about-tech-item">
                    <div style="font-size: 0.72rem; color: #64748b;">Database Engine</div>
                    <div style="font-size: 0.875rem; font-weight: 700; margin-top: 0.2rem;">{{ $info['db_driver'] }} (ULID)</div>
                </div>
            </div>
        </x-filament::section>

        {{-- 5. Riwayat Rilis & Pembaruan Aplikasi --}}
        <x-filament::section
            heading="Riwayat Rilis &amp; Pembaruan Aplikasi"
            description="Catatan pengembangan versi dan peningkatan fitur sistem SIMS SMK."
        >
            <div style="display: flex; flex-direction: column; gap: 1rem;">
                @foreach ($releases as $rel)
                    <div class="about-mod-card">
                        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 0.5rem;">
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <span style="background: #eef2ff; color: #4338ca; font-size: 0.72rem; font-weight: 800; padding: 0.2rem 0.65rem; border-radius: 9999px;">
                                    {{ $rel['version'] }}
                                </span>
                                <span style="font-size: 0.875rem; font-weight: 700;">
                                    {{ $rel['title'] }}
                                </span>
                            </div>
                            <span style="font-size: 0.72rem; color: #64748b; font-weight: 600;">
                                {{ $rel['date'] }}
                            </span>
                        </div>
                        <ul style="margin-top: 0.6rem; padding-left: 1.25rem; list-style-type: disc; font-size: 0.78rem; color: #64748b; line-height: 1.6;">
                            @foreach ($rel['changes'] as $item)
                                <li>{{ $item }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </x-filament::section>

        {{-- 6. Dukungan & Donasi Pengembangan --}}
        <div class="about-donate-card" x-data="{ copiedDonate: false }">
            <div style="max-width: 560px;">
                <div style="display: inline-flex; align-items: center; gap: 0.4rem; background: #fef08a; color: #854d0e; font-size: 0.72rem; font-weight: 800; padding: 0.2rem 0.75rem; border-radius: 9999px;">
                    <span>☕</span>
                    <span>Dukungan Pengembangan Aplikasi</span>
                </div>
                <h3 style="font-size: 1.05rem; font-weight: 800; color: #92400e; margin-top: 0.55rem;">
                    Traktir Kopi untuk Pengembang SIMS SMK
                </h3>
                <p style="font-size: 0.8rem; color: #78350f; margin-top: 0.3rem; line-height: 1.55;">
                    Aplikasi ini dikembangkan untuk mendukung digitalisasi sekolah secara berkelanjutan. Dukungan Anda sangat berarti untuk pemeliharaan fitur, pembaruan modul, dan pengembangan berikutnya.
                </p>
                <div style="display: flex; flex-wrap: wrap; gap: 0.4rem; margin-top: 0.65rem;">
                    @foreach (['DANA', 'GoPay', 'OVO', 'ShopeePay', 'LinkAja'] as $wallet)
                        <span style="background: #ffffff; border: 1px solid #fcd34d; color: #92400e; font-size: 0.68rem; font-weight: 700; padding: 0.15rem 0.55rem; border-radius: 0.5rem;">
                            {{ $wallet }}
                        </span>
                    @endforeach
                </div>
            </div>

            <div class="about-donate-box">
                <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #b45309;">
                    E-Wallet / Nomor Tujuan
                </div>
                <div style="font-size: 1.25rem; font-weight: 800; font-family: monospace; margin-top: 0.2rem;">
                    085274817886
                </div>
                <div style="font-size: 0.8rem; font-weight: 700; color: #64748b; margin-bottom: 0.75rem;">
                    a.n. Fauzan
                </div>
                <button
                    type="button"
                    x-on:click="navigator.clipboard.writeText('085274817886'); copiedDonate = true; setTimeout(() => copiedDonate = false, 2000)"
                    style="
                        width: 100%;
                        background: #d97706;
                        color: #ffffff;
                        border: none;
                        border-radius: 0.65rem;
                        padding: 0.55rem 1rem;
                        font-size: 0.78rem;
                        font-weight: 700;
                        cursor: pointer;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        gap: 0.4rem;
                    "
                >
                    <span x-text="copiedDonate ? '✓ Nomor Berhasil Disalin!' : 'Salin Nomor (085274817886)'"></span>
                </button>
            </div>
        </div>
    </div>
</x-filament-panels::page>