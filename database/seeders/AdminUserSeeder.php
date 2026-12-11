<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::firstOrCreate(
            ['slug' => 'admin'],
            [
                'name' => 'Administrador',
                'description' => 'Propietario y administrador general del almacén de ropa',
            ]
        );

        User::firstOrCreate(
            ['email' => 'admin@almacenropa.local'],
            [
                'role_id' => $adminRole->id,
                'name' => 'Administrador Principal',
                'password' => Hash::make('Admin12345*'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}