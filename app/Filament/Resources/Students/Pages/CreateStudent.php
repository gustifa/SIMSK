<?php

namespace App\Filament\Resources\Students\Pages;

use App\Filament\Resources\Students\StudentResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Hash;

class CreateStudent extends CreateRecord
{
    protected static string $resource = StudentResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $identifier = $data['nisn'] ?: $data['nis'];

        $user = User::create([
            'name' => $data['full_name'],
            'email' => "{$identifier}@siswa.smk.sch.id",
            'password' => Hash::make($identifier), // Password default = NISN
        ]);

        if (method_exists($user, 'assignRole')) {
            $user->assignRole('siswa');
        }

        $data['user_id'] = $user->id;

        return $data;
    }
}