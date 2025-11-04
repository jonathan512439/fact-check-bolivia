<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;

class UserPromote extends Command
{
    protected $signature = 'user:promote {email} {role=admin}';
    protected $description = 'Asigna un rol (admin|moderator|user) a un usuario por email';

    public function handle(): int
    {
        $email = (string)$this->argument('email');
        $role  = (string)$this->argument('role');
        if (!in_array($role, ['user','moderator','admin'], true)) {
            $this->error('Rol inválido. Use: user|moderator|admin');
            return self::INVALID;
        }
        $user = User::where('email', $email)->first();
        if (!$user) {
            $this->error("No existe usuario con email: {$email}");
            return self::FAILURE;
        }
        $user->rol = $role;
        $user->save();
        $this->info("Usuario {$email} actualizado a rol {$role}");
        return self::SUCCESS;
    }
}

