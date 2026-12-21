<?php

namespace App\Providers\Filament;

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
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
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
            ->brandName('SIMS SMK')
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
                    ->icon('heroicon-o-academic-cap'),
                NavigationGroup::make('Sarpras & Bengkel')
                    ->icon('heroicon-o-wrench-screwdriver'),
                NavigationGroup::make('Bimbingan Konseling')
                    ->icon('heroicon-o-shield-exclamation'),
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
                // AccountWidget::class,
            ])
            ->plugins([
                FilamentShieldPlugin::make(),
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => Blade::render(<<<'HTML'
                    <style>
                        .fi-section, .fi-wi-stats-overview-stat, .fi-ta-ctn, .fi-wi-account {
                            border-radius: 1rem !important;
                            box-shadow: 0 4px 20px -2px rgb(0 0 0 / 0.05) !important;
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
                        /* Muncul otomatis hanya di Smartphone (< 768px) */
                        @media (max-width: 768px) {
                            .fi-main {
                                padding-bottom: 5.5rem !important;
                            }
                            .fi-btn {
                                min-height: 2.75rem;
                                border-radius: 0.75rem !important;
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
                PanelsRenderHook::BODY_END,
                fn (): string => Blade::render(<<<'HTML'
                    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
                    <script>
                        document.addEventListener('livewire:init', () => {
                            Livewire.on('swal:alert', (event) => {
                                const payload = Array.isArray(event) ? event[0] : (event?.detail?.[0] ?? event?.detail ?? event);
                                if (!payload?.title) return;

                                setTimeout(() => {
                                    Swal.fire({
                                        icon: payload.type || 'success',
                                        title: payload.title,
                                        text: payload.text || '',
                                        timer: 2500,
                                        timerProgressBar: true,
                                        showConfirmButton: false,
                                        customClass: {
                                            popup: 'rounded-2xl'
                                        }
                                    });
                                }, 120);
                            });
                        });
                    </script>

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