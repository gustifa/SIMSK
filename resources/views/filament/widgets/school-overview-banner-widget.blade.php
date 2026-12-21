<x-filament-widgets::widget>
    @php($d = $this->getBannerData())

    <style>
        .dash-banner {
            background: linear-gradient(135deg, #1e1b4b 0%, #3730a3 55%, #1d4ed8 100%);
            color: #ffffff;
            border-radius: 1.25rem;
            padding: 1.5rem 1.75rem;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 1.25rem;
            box-shadow: 0 12px 26px -6px rgba(55, 48, 163, 0.35);
            position: relative;
            overflow: hidden;
        }
        .dash-banner::before {
            content: "";
            position: absolute;
            right: -30px;
            bottom: -50px;
            width: 210px;
            height: 210px;
            border-radius: 9999px;
            background: rgba(255, 255, 255, 0.07);
            pointer-events: none;
        }
        .dash-quick-links {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-top: 1rem;
        }
        .dash-quick-btn {
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.22);
            color: #ffffff;
            font-size: 0.75rem;
            font-weight: 600;
            padding: 0.4rem 0.85rem;
            border-radius: 0.65rem;
            text-decoration: none;
            transition: background 0.15s ease;
        }
        .dash-quick-btn:hover {
            background: rgba(255, 255, 255, 0.25);
        }
        .dash-status-panel {
            background: rgba(15, 23, 42, 0.32);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 1rem;
            padding: 1rem 1.25rem;
            min-width: 270px;
            display: flex;
            flex-direction: column;
            gap: 0.45rem;
        }
    </style>

    <div class="dash-banner" x-data="{ clock: '' }" x-init="
        const updateClock = () => {
            clock = new Date().toLocaleTimeString('id-ID', { timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', second: '2-digit' }) + ' WIB';
        };
        updateClock();
        setInterval(updateClock, 1000);
    ">
        <div>
            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; font-size: 0.75rem; color: #c7d2fe; font-weight: 600;">
                <span>{{ $d['school_name'] }}</span>
                <span>•</span>
                <span>NPSN: {{ $d['school_npsn'] }}</span>
                <span>•</span>
                <span style="background: rgba(255,255,255,0.16); color: #fff; padding: 0.15rem 0.6rem; border-radius: 9999px;">
                    {{ $d['active_year'] }}
                </span>
            </div>

            <h2 style="font-size: 1.4rem; font-weight: 800; margin-top: 0.45rem; line-height: 1.3;">
                Selamat Datang, {{ $d['user_name'] }} 👋
            </h2>
            <p style="font-size: 0.82rem; color: #e0e7ff; margin-top: 0.2rem;">
                Panel Kendali Akademik, Presensi &amp; Operasional Sekolah ({{ $d['role_name'] }})
            </p>

            <div class="dash-quick-links">
                <a href="{{ url('/admin/dapodik-sync-page') }}" wire:navigate class="dash-quick-btn">🔄 Sinkronisasi Dapodik</a>
                <a href="{{ url('/admin/students') }}" wire:navigate class="dash-quick-btn">👨‍🎓 Data Siswa</a>
                <a href="{{ url('/admin/schedules') }}" wire:navigate class="dash-quick-btn">📅 Jadwal Mengajar</a>
                <a href="{{ url('/admin/holidays') }}" wire:navigate class="dash-quick-btn">🗓️ Kalender &amp; Agenda</a>
            </div>
        </div>

        <div class="dash-status-panel">
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.75rem;">
                <span style="font-size: 0.75rem; color: #c7d2fe; font-weight: 600;">{{ $d['today_date'] }}</span>
                <span x-text="clock" style="font-family: monospace; font-size: 0.82rem; font-weight: 800; color: #fde047;"></span>
            </div>

            <div style="
                background: {{ $d['status_bg'] }};
                color: {{ $d['status_fg'] }};
                font-size: 0.75rem;
                font-weight: 700;
                padding: 0.45rem 0.75rem;
                border-radius: 0.6rem;
                margin-top: 0.2rem;
            ">
                {{ $d['status_label'] }}
            </div>
        </div>
    </div>
</x-filament-widgets::widget>