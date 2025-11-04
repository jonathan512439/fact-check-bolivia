<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\User;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'solizfernando41@gmail.com');

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name'       => 'Administrador',
                'password'   => Hash::make(env('ADMIN_PASSWORD', 'admin123')),
                'rol'        => 'admin',
                'rep_alpha'  => 2,
                'rep_beta'   => 2,
                'rep_score'  => 0.5,
                'remember_token' => Str::random(10),
            ]
        );
        if ($user->wasRecentlyCreated) {
            $this->command->info("Usuario administrador creado con el correo: {$email}");
        } else {
            $this->command->info("El usuario administrador con el correo: {$email} ya existe");
        }
        if ($user->rol !== 'admin') {
            $user->rol = 'admin';
            $user->save();
            $this->command->info("El usuario con el correo: {$email} ha sido actualizado a rol administrador");
        }

        // Actualiza el password si el .env ha cambiado
        $plain = env('ADMIN_PASSWORD');
        if (!empty($plain) && !Hash::check($plain, $user->password)) {
            $user->password = Hash::make($plain);
            $user->save();
            $this->command->info("Password del administrador actualizado desde .env");
        }
    }
}
