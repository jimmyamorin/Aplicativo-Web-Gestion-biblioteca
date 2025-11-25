<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UsuarioSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Secretaria General',
            'email' => 'secretaria@colegio.edu',
            'password' => Hash::make('12345678'),
            'rol' => 'secretaria',
        ]);

        User::create([
            'name' => 'Encargado Biblioteca',
            'email' => 'encargado@colegio.edu',
            'password' => Hash::make('12345678'),
            'rol' => 'encargado',
        ]);
    }
}
