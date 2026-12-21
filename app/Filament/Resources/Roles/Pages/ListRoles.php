<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Console\Output\BufferedOutput;
use Throwable;

class ListRoles extends ListRecords
{
    protected static string $resource = RoleResource::class;

    public string $terminalOutput = '';

    public bool $terminalSuccess = true;

    public function boot(): void
    {
        FilamentView::registerRenderHook(
            PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE,
            fn (): string => $this->renderTerminalBanner(),
            scopes: [static::class],
        );
    }

    public function clearTerminalOutput(): void
    {
        $this->terminalOutput = '';
    }

    public function renderTerminalBanner(): string
    {
        if ($this->terminalOutput === '') {
            return '';
        }

        $borderColor = $this->terminalSuccess ? '#10b981' : '#ef4444';
        $titleColor = $this->terminalSuccess ? '#34d399' : '#f87171';
        $titleText = $this->terminalSuccess
            ? '✅ BERHASIL GENERATE PERMISSIONS'
            : '❌ GAGAL GENERATE PERMISSIONS';

        return '<div style="margin-bottom:1.25rem;padding:1rem 1.25rem;background:#0f172a;border:2px solid ' . $borderColor . ';border-radius:0.875rem;color:#e2e8f0;box-shadow:0 10px 25px -5px rgba(0,0,0,0.25);">'
            . '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.65rem;">'
            . '<span style="font-weight:800;font-size:0.85rem;letter-spacing:0.03em;color:' . $titleColor . ';">' . $titleText . '</span>'
            . '<button type="button" wire:click="clearTerminalOutput" style="background:#1e293b;color:#cbd5e1;border:1px solid #334155;padding:0.25rem 0.65rem;border-radius:0.4rem;font-size:0.75rem;font-weight:700;cursor:pointer;">✕ Tutup Terminal</button>'
            . '</div>'
            . '<pre style="margin:0;font-family:monospace;font-size:0.8rem;line-height:1.5;white-space:pre-wrap;color:#38bdf8;max-height:240px;overflow-y:auto;">'
            . e($this->terminalOutput)
            . '</pre>'
            . '</div>';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generate_permissions')
                ->label('Generate Permissions')
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Generate Permissions Shield')
                ->modalDescription('Sistem akan memindai seluruh halaman, widget, dan resource baru secara otomatis.')
                ->action(function (): void {
                    try {
                        $buffer = new BufferedOutput();

                        $exitCode = Artisan::call('shield:generate', [
                            '--all' => true,
                            '--panel' => 'admin',
                            '--option' => 'permissions',
                            '--no-interaction' => true,
                        ], $buffer);

                        $rawOutput = trim($buffer->fetch() ?: Artisan::output());
                        $cleanOutput = preg_replace('/\e\[[0-9;]*m/', '', $rawOutput);

                        $this->terminalOutput = ($cleanOutput !== '' && $cleanOutput !== null)
                            ? $cleanOutput
                            : "Perintah selesai dijalankan (Exit Code: {$exitCode}).";
                        $this->terminalSuccess = ($exitCode === 0);
                    } catch (Throwable $e) {
                        $this->terminalOutput = $e->getMessage();
                        $this->terminalSuccess = false;
                    }
                }),
            CreateAction::make(),
        ];
    }
}