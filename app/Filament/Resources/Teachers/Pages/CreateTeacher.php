<?php

namespace App\Filament\Resources\Teachers\Pages;

use App\Filament\Resources\Teachers\TeacherResource;
use App\Models\Teacher;
use App\Models\User;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class CreateTeacher extends CreateRecord
{
    protected static string $resource = TeacherResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $rawEmail = trim((string) ($this->data['email'] ?? ''));
        $email = $rawEmail !== '' ? $rawEmail : ('guru_' . strtolower(str()->random(6)) . '@guru.smk.sch.id');

        // Cek apakah email sudah dipakai akun lain
        $existingUser = User::where('email', $email)->first();

        if ($existingUser) {
            if (Teacher::where('user_id', $existingUser->id)->exists()) {
                throw ValidationException::withMessages([
                    'data.email' => 'Email ini sudah terhubung dengan data guru lain.',
                ]);
            }

            $user = $existingUser;
        } else {
            $user = User::create([
                'name' => $data['full_name'],
                'email' => $email,
                'password' => Hash::make('guru1234'),
            ]);
        }

        if (method_exists($user, 'assignRole') && ! $user->hasRole('guru')) {
            $user->assignRole('guru');
        }

        $data['user_id'] = $user->id;

        return $data;
    }

    protected function getCreatedNotification(): ?Notification
    {
        return null; // Matikan toast bawaan Filament, diganti SweetAlert2
    }

    protected function afterCreate(): void
    {
        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Data Guru Tersimpan!',
            'text' => 'Akun login guru berhasil dibuat dan ditautkan.',
        ]);
    }
}