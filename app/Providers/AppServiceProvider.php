<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;
use Livewire\Component;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::unguard();

        // Mencegat seluruh notifikasi Filament (JSON string / array / object) & meneruskannya ke SweetAlert2
        Livewire::listen('dehydrate', function (Component $component) {
            $notifications = session()->pull('filament.notifications', []);

            if (! is_iterable($notifications)) {
                return;
            }

            foreach ($notifications as $notification) {
                $data = match (true) {
                    is_string($notification) => json_decode($notification, true) ?? [],
                    is_array($notification) => $notification,
                    is_object($notification) && method_exists($notification, 'toArray') => $notification->toArray(),
                    default => [],
                };

                if (empty($data)) {
                    continue;
                }

                $status = $data['status'] ?? 'success';
                $type = match ($status) {
                    'danger' => 'error',
                    'warning' => 'warning',
                    'info' => 'info',
                    default => 'success',
                };

                $component->dispatch('swal:alert', [
                    'type' => $type,
                    'title' => $data['title'] ?? 'Berhasil',
                    'text' => $data['body'] ?? '',
                ]);
            }
        });
    }
}