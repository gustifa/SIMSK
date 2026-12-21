<?php

namespace App\Providers\Filament;

use App\Models\Setting;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->profile()
            ->brandName(fn (): string => Setting::getGroup('app_info', [])['app_short_name'] ?? config('app.name', 'SIMS SMK'))
            ->brandLogo(function (): ?HtmlString {
                $appInfo = Setting::getGroup('app_info', []);
                $logo = $appInfo['favicon_path'] ?? null;
                $name = $appInfo['app_short_name'] ?? config('app.name', 'SIMS SMK');

                if (! $logo) {
                    return null;
                }

                $url = Storage::url($logo);

                return new HtmlString(
                    '<div style="display: inline-flex; flex-direction: column; align-items: center; gap: 0.45rem;" class="sims-brand-wrap">'
                    . '<img src="' . e($url) . '" alt="' . e($name) . '" style="height: 56px; width: auto; object-fit: contain;" class="sims-brand-img" />'
                    . '<span style="font-weight: 800; font-size: 1.05rem; letter-spacing: 0.02em; line-height: 1.1;" class="sims-brand-text">' . e($name) . '</span>'
                    . '</div>'
                );
            })
            ->brandLogoHeight('auto')
            ->favicon(function (): ?string {
                $logo = Setting::getGroup('app_info', [])['favicon_path'] ?? null;

                return $logo ? Storage::url($logo) : null;
            })
            ->font('Plus Jakarta Sans')
            ->colors([
                'primary' => Color::Indigo,
                'gray' => Color::Slate,
                'danger' => Color::Rose,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
            ])
            ->spa()
            ->sidebarCollapsibleOnDesktop()
            ->maxContentWidth('full')
            ->navigationGroups([
                NavigationGroup::make('Akademik & Kesiswaan')
                    ->icon('heroicon-o-academic-cap')
                    ->collapsed(),
                NavigationGroup::make('Sarpras & Bengkel')
                    ->icon('heroicon-o-wrench-screwdriver')
                    ->collapsed(),
                NavigationGroup::make('Bimbingan Konseling')
                    ->icon('heroicon-o-shield-exclamation')
                    ->collapsed(),
                NavigationGroup::make('Pengaturan')
                    ->icon('heroicon-o-cog-6-tooth')
                    ->collapsed(),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                \App\Filament\Widgets\SchoolOverviewBannerWidget::class,
            ])
            ->plugins([
                FilamentShieldPlugin::make(),
            ])
            ->bootUsing(function (): void {
                // Notifikasi saat berhasil login ke panel admin
                Event::listen(Login::class, function (Login $event): void {
                    if (request()->is('admin*') || request()->is('livewire*')) {
                        session()->flash('sims_auth_swal', [
                            'type'  => 'success',
                            'title' => 'Berhasil Login!',
                            'text'  => 'Selamat datang kembali, ' . ($event->user->name ?? 'Pengguna') . '.',
                        ]);
                    }
                });

                // Notifikasi saat gagal login (email/password salah)
                Event::listen(Failed::class, function (Failed $event): void {
                    if (request()->is('admin*') || request()->is('livewire*')) {
                        session()->flash('sims_auth_swal', [
                            'type'  => 'error',
                            'title' => 'Gagal Login!',
                            'text'  => 'Email atau kata sandi tidak sesuai. Silakan periksa kembali.',
                        ]);
                    }
                });
            })
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => Blade::render(<<<'HTML'
                    <style>
                        /* 1. Tampilkan Logo + SISFO horizontal di Topbar (tepat di samping tombol <) */
                        .fi-topbar .fi-logo {
                            display: inline-flex !important;
                            flex-direction: row !important;
                            align-items: center !important;
                            height: auto !important;
                            margin-right: 0.75rem !important;
                        }

                        .fi-topbar .sims-brand-wrap {
                            display: inline-flex !important;
                            flex-direction: row !important;
                            align-items: center !important;
                            gap: 0.55rem !important;
                        }

                        .fi-topbar .sims-brand-img {
                            height: 30px !important;
                            width: 30px !important;
                            max-height: 30px !important;
                            object-fit: contain !important;
                            border-radius: 0.35rem;
                        }

                        .fi-topbar .sims-brand-text {
                            font-size: 1.05rem !important;
                            font-weight: 800 !important;
                            line-height: 1 !important;
                            white-space: nowrap !important;
                        }

                        /* 2. Sembunyikan logo duplikat di dalam Sidebar agar tidak turun di bawah tombol (<) */
                        aside.fi-sidebar .fi-logo,
                        .fi-sidebar-nav-header {
                            display: none !important;
                        }

                        /* Merapatkan jarak vertikal menu & grup sidebar di Desktop */
                        .fi-sidebar-nav {
                            padding-top: 0.75rem !important;
                            padding-bottom: 1rem !important;
                        }
                        .fi-sidebar-nav-groups {
                            row-gap: 0.3rem !important;
                        }
                        .fi-sidebar-group {
                            margin-top: 0 !important;
                            row-gap: 0.15rem !important;
                        }
                        .fi-sidebar-group-btn,
                        .fi-sidebar-group-button {
                            padding-top: 0.42rem !important;
                            padding-bottom: 0.42rem !important;
                        }
                        .fi-sidebar-group-items {
                            row-gap: 0.12rem !important;
                            padding-top: 0.15rem !important;
                        }
                        .fi-sidebar-item-btn,
                        .fi-sidebar-item-button {
                            padding-top: 0.38rem !important;
                            padding-bottom: 0.38rem !important;
                        }

                        /* Topbar Desktop: Info Instansi, Aplikasi & Pintasan Cepat */
                        .sims-topbar-info {
                            display: none;
                        }
                        @media (min-width: 1024px) {
                            .sims-topbar-info {
                                display: flex;
                                align-items: center;
                                gap: 0.85rem;
                                margin-right: auto;
                            }
                        }
                        .sims-topbar-badge {
                            display: inline-flex;
                            align-items: center;
                            gap: 0.38rem;
                            padding: 0.25rem 0.65rem;
                            border-radius: 9999px;
                            background: #eef2ff;
                            color: #4338ca;
                            font-size: 0.72rem;
                            font-weight: 700;
                            border: 1px solid #c7d2fe;
                            white-space: nowrap;
                        }
                        .dark .sims-topbar-badge {
                            background: rgba(99, 102, 241, 0.15);
                            color: #a5b4fc;
                            border-color: rgba(99, 102, 241, 0.35);
                        }
                        .sims-topbar-school {
                            font-size: 0.82rem;
                            font-weight: 700;
                            color: #0f172a;
                            white-space: nowrap;
                        }
                        .dark .sims-topbar-school {
                            color: #f8fafc;
                        }
                        .sims-topbar-sub {
                            font-size: 0.68rem;
                            color: #64748b;
                            white-space: nowrap;
                        }
                        .dark .sims-topbar-sub {
                            color: #94a3b8;
                        }
                        .sims-topbar-divider {
                            height: 20px;
                            width: 1px;
                            background: #e2e8f0;
                        }
                        .dark .sims-topbar-divider {
                            background: #27272a;
                        }
                        .sims-topbar-chip {
                            display: inline-flex;
                            align-items: center;
                            gap: 0.35rem;
                            padding: 0.32rem 0.68rem;
                            border-radius: 0.6rem;
                            background: #f8fafc;
                            border: 1px solid #e2e8f0;
                            color: #334155;
                            font-size: 0.73rem;
                            font-weight: 600;
                            text-decoration: none;
                            white-space: nowrap;
                            transition: all 0.15s ease;
                        }
                        .sims-topbar-chip:hover {
                            background: #eef2ff;
                            border-color: #c7d2fe;
                            color: #4338ca;
                        }
                        .dark .sims-topbar-chip {
                            background: #18181b;
                            border-color: #27272a;
                            color: #cbd5e1;
                        }
                        .dark .sims-topbar-chip:hover {
                            background: rgba(99, 102, 241, 0.15);
                            border-color: rgba(99, 102, 241, 0.35);
                            color: #a5b4fc;
                        }

                        /* Kartu Profil & Logout di Sidebar Footer */
                        .sims-sidebar-footer {
                            padding: 0.75rem;
                            border-top: 1px solid #e2e8f0;
                            margin-top: auto;
                        }
                        .dark .sims-sidebar-footer {
                            border-top-color: #27272a;
                        }
                        .sims-sidebar-user-card {
                            display: flex;
                            align-items: center;
                            justify-content: space-between;
                            gap: 0.5rem;
                            padding: 0.55rem 0.65rem;
                            border-radius: 0.85rem;
                            background: #f8fafc;
                            border: 1px solid #e2e8f0;
                            transition: border-color 0.15s ease;
                        }
                        .sims-sidebar-user-card:hover {
                            border-color: #c7d2fe;
                        }
                        .dark .sims-sidebar-user-card {
                            background: #18181b;
                            border-color: #27272a;
                        }
                        .sims-sidebar-user-name {
                            font-size: 0.8rem;
                            font-weight: 700;
                            color: #0f172a;
                            white-space: nowrap;
                            overflow: hidden;
                            text-overflow: ellipsis;
                        }
                        .dark .sims-sidebar-user-name {
                            color: #f8fafc;
                        }
                        .sims-sidebar-user-role {
                            font-size: 0.7rem;
                            color: #64748b;
                            white-space: nowrap;
                            overflow: hidden;
                            text-overflow: ellipsis;
                        }
                        .dark .sims-sidebar-user-role {
                            color: #94a3b8;
                        }
                        .sims-sidebar-logout-btn {
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            width: 32px;
                            height: 32px;
                            border-radius: 0.6rem;
                            border: 1px solid #fecdd3;
                            background: #fff1f2;
                            color: #e11d48;
                            cursor: pointer;
                            transition: background-color 0.15s ease;
                        }
                        .sims-sidebar-logout-btn:hover {
                            background: #ffe4e6;
                        }
                        .dark .sims-sidebar-logout-btn {
                            background: rgba(225, 29, 72, 0.14);
                            border-color: rgba(225, 29, 72, 0.35);
                            color: #fb7185;
                        }
                        /* Sembunyikan isi teks kartu jika sidebar sedang mode mini/collapsed */
                        .fi-sidebar-close-collapse-sidebar-btn ~ * .sims-sidebar-hide-collapsed,
                        aside.fi-sidebar[style*="width: 4.5rem"] .sims-sidebar-hide-collapsed {
                            display: none !important;
                        }

                        .fi-section, .fi-wi-stats-overview-stat, .fi-ta-ctn, .fi-wi-account {
                            border-radius: 1rem !important;
                            box-shadow: 0 4px 20px -2px rgb(0 0 0 / 0.05) !important;
                        }
                        /* Cegah tabel terpotong di desktop & rapikan scroll horizontal */
                        .fi-main,
                        .fi-page,
                        .fi-ta {
                            min-width: 0 !important;
                            max-width: 100% !important;
                        }
                        .fi-ta-ctn,
                        .fi-ta-content {
                            max-width: 100% !important;
                            overflow-x: auto !important;
                            overflow-y: visible !important;
                            -webkit-overflow-scrolling: touch;
                        }
                        .fi-ta-table th,
                        .fi-ta-table td {
                            white-space: nowrap;
                        }
                        .fi-ta-table td.fi-ta-cell-wrap .fi-ta-text-item,
                        .fi-ta-cell .fi-ta-text-item-wrap {
                            white-space: normal !important;
                            word-break: break-word;
                        }
                        .fi-ta-record-actions,
                        .fi-dropdown-panel {
                            overflow: visible !important;
                        }
                        /* Sembunyikan toast bawaan Filament agar digantikan SweetAlert2 */
                        .fi-no {
                            display: none !important;
                        }
                        /* Sembunyikan mutlak di layar Desktop */
                        .sims-bottom-nav {
                            display: none !important;
                        }
                        .sims-bottom-nav svg {
                            width: 20px !important;
                            height: 20px !important;
                            max-width: 20px !important;
                            max-height: 20px !important;
                        }
                        /* Muncul otomatis hanya di Smartphone (< 768px): Tabel -> Card Rapat */
                        @media (max-width: 768px) {
                            .fi-main {
                                padding-bottom: 5.5rem !important;
                            }
                            .fi-btn {
                                min-height: 2.75rem;
                                border-radius: 0.75rem !important;
                            }
                            .fi-page,
                            .fi-page > div,
                            .fi-ta,
                            .fi-ta > div,
                            .fi-ta-ctn,
                            .fi-ta-content {
                                min-width: 0 !important;
                                max-width: 100% !important;
                                width: 100% !important;
                                overflow-x: visible !important;
                            }
                            .fi-ta-table {
                                width: 100% !important;
                                min-width: 0 !important;
                                display: block !important;
                            }
                            .fi-ta-table thead {
                                display: none !important;
                            }
                            .fi-ta-table tbody {
                                display: grid !important;
                                grid-template-columns: 1fr !important;
                                gap: 0.55rem !important;
                                padding: 0.45rem !important;
                            }
                            .fi-ta-table tbody tr {
                                display: flex !important;
                                flex-wrap: wrap !important;
                                align-items: center !important;
                                gap: 0.35rem 0.55rem !important;
                                padding: 0.72rem 0.85rem !important;
                                border: 1px solid #e2e8f0 !important;
                                border-radius: 0.85rem !important;
                                background: #ffffff !important;
                                box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04) !important;
                            }
                            .dark .fi-ta-table tbody tr {
                                background: #18181b !important;
                                border-color: #27272a !important;
                            }
                            .fi-ta-table tbody td:empty {
                                display: none !important;
                            }
                            .fi-ta-table tbody td {
                                display: inline-flex !important;
                                align-items: center !important;
                                width: auto !important;
                                min-height: 0 !important;
                                padding: 0 !important;
                                border: none !important;
                                white-space: normal !important;
                            }
                            .fi-ta-table tbody td.fi-ta-selection-cell {
                                order: -2;
                                margin-right: 0.15rem;
                            }
                            .fi-ta-table tbody td.fi-ta-actions-cell {
                                order: 99;
                                flex-basis: 100% !important;
                                justify-content: flex-end !important;
                                margin-top: 0.3rem !important;
                                padding-top: 0.42rem !important;
                                border-top: 1px dashed #e2e8f0 !important;
                            }
                            .dark .fi-ta-table tbody td.fi-ta-actions-cell {
                                border-top-color: #27272a !important;
                            }
                            .sims-bottom-nav {
                                display: flex !important;
                                position: fixed !important;
                                bottom: 0 !important;
                                left: 0 !important;
                                right: 0 !important;
                                z-index: 40 !important;
                                background: rgba(255, 255, 255, 0.96) !important;
                                backdrop-filter: blur(12px);
                                border-top: 1px solid #e2e8f0;
                                padding: 0.45rem 0.5rem;
                                justify-content: space-around;
                                align-items: center;
                                box-shadow: 0 -4px 16px rgba(0, 0, 0, 0.06);
                            }
                            .dark .sims-bottom-nav {
                                background: rgba(15, 23, 42, 0.96) !important;
                                border-top-color: #1e293b;
                            }
                            .sims-nav-item {
                                display: flex;
                                flex-direction: column;
                                align-items: center;
                                justify-content: center;
                                padding: 0.25rem 0.75rem;
                                border-radius: 0.75rem;
                                font-size: 0.72rem;
                                font-weight: 500;
                                color: #64748b;
                                text-decoration: none;
                                gap: 2px;
                            }
                            .sims-nav-item.active {
                                color: #4f46e5;
                                font-weight: 700;
                            }
                        }
                    </style>
                HTML)
            )
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
                fn (): string => Blade::render(<<<'HTML'
                    @auth
                    @php
                        $user = auth()->user();
                        $dapodik = \App\Models\Setting::getGroup('dapodik_config', []);
                        $schoolProfile = \App\Models\Setting::getGroup('school_profile', []);
                        $appInfo = \App\Models\Setting::getGroup('app_info', []);

                        $appName    = $appInfo['app_short_name'] ?? config('app.name', 'SIMS SMK');
                        $appVersion = $appInfo['version'] ?? config('app.version', 'v1.0');
                        $appTagline = $appInfo['tagline'] ?? 'Sistem Informasi Manajemen Sekolah Terpadu';
                        $schoolName = $dapodik['school_name'] ?? ($schoolProfile['name'] ?? 'SMK Negeri 1 Bukittinggi');
                        $npsn       = $dapodik['npsn'] ?? ($schoolProfile['npsn'] ?? '-');

                        $shortcuts = collect([
                            [
                                'label' => 'Scan Gerbang',
                                'url'   => url('/admin/gate-scanner-page'),
                                'show'  => $user?->hasAnyRole(['admin', 'super_admin', 'piket', 'wakil']),
                                'icon'  => 'M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 3.75 9.375v-4.5ZM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 0 1-1.125-1.125v-4.5ZM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 13.5 9.375v-4.5Z',
                            ],
                            [
                                'label' => 'Input Pelanggaran',
                                'url'   => url('/admin/student-violations'),
                                'show'  => $user?->hasRole('bk') && ! $user?->hasAnyRole(['admin', 'super_admin']),
                                'icon'  => 'M12 9v3.75m0-10.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.75c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.57-.598-3.75h-.152c-3.196 0-6.1-1.25-8.25-3.286Z',
                            ],
                            [
                                'label' => 'Tentang Aplikasi',
                                'url'   => url('/admin/about-app-page'),
                                'show'  => true,
                                'icon'  => 'm11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z',
                            ],
                        ])->filter(fn ($item) => $item['show']);
                    @endphp
                    <div class="sims-topbar-info">
                        <div style="display: flex; align-items: center; gap: 0.65rem;">
                            <span class="sims-topbar-badge">
                                <span style="width: 7px; height: 7px; border-radius: 9999px; background: #10b981;"></span>
                                {{ $appName }} {{ $appVersion }}
                            </span>
                            <div style="line-height: 1.2;">
                                <div class="sims-topbar-school">
                                    {{ $schoolName }}
                                </div>
                                <div class="sims-topbar-sub">
                                    NPSN: {{ $npsn }} • {{ $appTagline }}
                                </div>
                            </div>
                        </div>

                        @if($shortcuts->isNotEmpty())
                            <div class="sims-topbar-divider"></div>

                            <div style="display: flex; align-items: center; gap: 0.45rem;">
                                @foreach($shortcuts as $shortcut)
                                    <a href="{{ $shortcut['url'] }}" wire:navigate class="sims-topbar-chip">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $shortcut['icon'] }}"/>
                                        </svg>
                                        <span>{{ $shortcut['label'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    @endauth
                HTML)
            )
            ->renderHook(
                PanelsRenderHook::SIDEBAR_FOOTER,
                fn (): string => Blade::render(<<<'HTML'
                    @auth
                    @php
                        $user = auth()->user();
                        $initials = collect(explode(' ', trim($user->name ?? 'AS')))
                            ->filter()
                            ->map(fn ($word) => mb_substr($word, 0, 1))
                            ->take(2)
                            ->implode('');
                        $roleLabel = ucfirst($user->roles->first()?->name ?? 'Administrator');
                    @endphp
                    <div class="sims-sidebar-footer">
                        <div class="sims-sidebar-user-card">
                            <a href="{{ filament()->getProfileUrl() }}" wire:navigate title="Pengaturan Profil & Kata Sandi" style="display: flex; align-items: center; gap: 0.6rem; text-decoration: none; min-width: 0; flex: 1;">
                                <div style="width: 34px; height: 34px; border-radius: 9999px; background: linear-gradient(135deg, #4f46e5, #3730a3); color: #ffffff; font-weight: 700; font-size: 0.78rem; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                    {{ strtoupper($initials ?: 'AS') }}
                                </div>
                                <div class="sims-sidebar-hide-collapsed" style="min-width: 0; line-height: 1.25;">
                                    <div class="sims-sidebar-user-name">
                                        {{ $user->name }}
                                    </div>
                                    <div class="sims-sidebar-user-role">
                                        {{ $roleLabel }} • Profil
                                    </div>
                                </div>
                            </a>

                            <form method="POST" action="{{ filament()->getLogoutUrl() }}" class="sims-sidebar-hide-collapsed" style="margin: 0; flex-shrink: 0;">
                                @csrf
                                <button type="submit" title="Keluar (Logout)" class="sims-sidebar-logout-btn">
                                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9"/>
                                    </svg>
                                </button>
                            </form>
                        </div>
                    </div>
                    @endauth
                HTML)
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => Blade::render(<<<'HTML'
                    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
                    <script>
                        function translateAuthMessage(msg) {
                            if (!msg) return 'Email atau kata sandi tidak sesuai. Silakan periksa kembali.';
                            const lower = String(msg).toLowerCase();

                            if (lower.includes('credentials do not match')) {
                                return 'Email atau kata sandi tidak sesuai dengan data kami.';
                            }
                            if (lower.includes('too many login attempts')) {
                                return 'Terlalu banyak percobaan login. Silakan tunggu beberapa saat lagi.';
                            }
                            if (lower.includes('email field is required')) {
                                return 'Alamat email wajib diisi.';
                            }
                            if (lower.includes('valid email')) {
                                return 'Format alamat email tidak valid.';
                            }
                            if (lower.includes('password field is required')) {
                                return 'Kata sandi wajib diisi.';
                            }
                            return msg;
                        }

                        function showSimsSwal(payload) {
                            if (!payload || !payload.title || typeof Swal === 'undefined') return;

                            Swal.fire({
                                icon: payload.type || 'success',
                                title: payload.title,
                                text: payload.text || '',
                                timer: 2600,
                                timerProgressBar: true,
                                showConfirmButton: false,
                                customClass: {
                                    popup: 'rounded-2xl'
                                }
                            });
                        }

                        document.addEventListener('livewire:init', () => {
                            Livewire.on('swal:alert', (event) => {
                                const payload = Array.isArray(event) ? event[0] : (event?.detail?.[0] ?? event?.detail ?? event);
                                setTimeout(() => showSimsSwal(payload), 120);
                            });

                            // Tangkap gagal login / validasi form di halaman /admin/login dalam Bahasa Indonesia
                            Livewire.hook('commit', ({ component, succeed }) => {
                                succeed(() => {
                                    if (!window.location.pathname.endsWith('/admin/login')) return;
                                    const errors = component?.snapshot?.memo?.errors || {};
                                    if (Object.keys(errors).length > 0) {
                                        const rawMsg = Object.values(errors).flat()[0] || '';
                                        setTimeout(() => {
                                            showSimsSwal({
                                                type: 'error',
                                                title: 'Gagal Login!',
                                                text: translateAuthMessage(rawMsg),
                                            });
                                        }, 80);
                                    }
                                });
                            });
                        });

                        // Mode accordion: saat satu grup sidebar dibuka, grup lain yang tidak aktif ditutup
                        document.addEventListener('click', (e) => {
                            const btn = e.target.closest('.fi-sidebar-group-btn');
                            if (!btn) return;

                            const currentGroup = btn.closest('.fi-sidebar-group');
                            if (!currentGroup) return;

                            document.querySelectorAll('.fi-sidebar-group').forEach((group) => {
                                if (group === currentGroup) return;
                                if (group.querySelector('.fi-sidebar-item-active')) return;

                                const toggle = group.querySelector('.fi-sidebar-group-btn[aria-expanded="true"]');
                                if (toggle) toggle.click();
                            });
                        });
                    </script>

                    @if (session()->has('sims_auth_swal'))
                        <script>
                            (function () {
                                const authAlert = @json(session('sims_auth_swal'));
                                if (document.readyState === 'loading') {
                                    document.addEventListener('DOMContentLoaded', () => showSimsSwal(authAlert));
                                } else {
                                    showSimsSwal(authAlert);
                                }
                            })();
                        </script>
                    @endif

                    @auth
                    <nav class="sims-bottom-nav">
                        <a href="{{ url('/admin') }}" wire:navigate class="sims-nav-item {{ request()->is('admin') ? 'active' : '' }}">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/></svg>
                            <span>Beranda</span>
                        </a>
                        <a href="{{ url('/admin/students') }}" wire:navigate class="sims-nav-item {{ request()->is('admin/students*') ? 'active' : '' }}">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/></svg>
                            <span>Siswa</span>
                        </a>
                        <a href="{{ url('/admin/schedules') }}" wire:navigate class="sims-nav-item {{ request()->is('admin/schedules*') ? 'active' : '' }}">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg>
                            <span>Jadwal</span>
                        </a>
                        <a href="{{ url('/admin/student-violations') }}" wire:navigate class="sims-nav-item {{ request()->is('admin/student-violations*') ? 'active' : '' }}">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0-10.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.75c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.57-.598-3.75h-.152c-3.196 0-6.1-1.25-8.25-3.286Zm0 13.036h.008v.008H12v-.008Z"/></svg>
                            <span>BK</span>
                        </a>
                    </nav>
                    @endauth
                HTML)
            )
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}