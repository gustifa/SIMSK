<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use RuntimeException;

class CloudflareTunnelService
{
    protected string $binaryPath;
    protected string $logPath;
    protected string $pidPath;

    public function __construct()
    {
        $this->binaryPath = storage_path('app/bin/cloudflared.exe');
        $this->logPath    = storage_path('logs/cloudflared.log');
        $this->pidPath    = storage_path('framework/cache/cloudflared.pid');
    }

    public function start(int $localPort = 8000): string
    {
        if (! File::exists($this->binaryPath)) {
            throw new RuntimeException(
                "File cloudflared.exe belum ditemukan di: {$this->binaryPath}. " .
                "Silakan unduh cloudflared-windows-amd64.exe dan simpan dengan nama cloudflared.exe di folder tersebut."
            );
        }

        if ($this->isRunning() && ($existingUrl = $this->getPublicUrl())) {
            return $existingUrl;
        }

        $this->stop();
        File::put($this->logPath, '');

        $cmd = sprintf(
            'powershell -NoProfile -Command "$p = Start-Process -FilePath \'%s\' -ArgumentList \'tunnel\',\'--url\',\'http://localhost:%d\',\'--logfile\',\'%s\' -WindowStyle Hidden -PassThru; Set-Content -Path \'%s\' -Value $p.Id"',
            $this->binaryPath,
            $localPort,
            $this->logPath,
            $this->pidPath
        );

        exec($cmd);

        // Tunggu hingga URL *.trycloudflare.com muncul di log (maksimal 12 detik)
        for ($i = 0; $i < 24; $i++) {
            usleep(500000);
            $url = $this->getPublicUrl();
            if ($url !== null) {
                return $url;
            }
        }

        throw new RuntimeException('Tunnel berjalan, tetapi URL publik belum muncul. Cek storage/logs/cloudflared.log.');
    }

    public function stop(): void
    {
        if (File::exists($this->pidPath)) {
            $pid = (int) trim(File::get($this->pidPath));
            if ($pid > 0) {
                exec("taskkill /F /PID {$pid} 2>NUL");
            }
            File::delete($this->pidPath);
        }
    }

    public function isRunning(): bool
    {
        if (! File::exists($this->pidPath)) {
            return false;
        }

        $pid = (int) trim(File::get($this->pidPath));
        if ($pid <= 0) {
            return false;
        }

        $output = shell_exec("tasklist /FI \"PID eq {$pid}\" 2>NUL");
        return is_string($output) && str_contains($output, (string) $pid);
    }

    public function getPublicUrl(): ?string
    {
        if (! File::exists($this->logPath)) {
            return null;
        }

        $content = File::get($this->logPath);
        if (preg_match('/https:\/\/[a-zA-Z0-9-]+\.trycloudflare\.com/', $content, $matches)) {
            return $matches[0];
        }

        return null;
    }
}