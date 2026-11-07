<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    /**
     * Cria (ou atualiza) o usuário do painel a partir do .env.
     * Rodar de novo com outra ADMIN_PASSWORD troca a senha.
     */
    public function run(): void
    {
        $email = config('admin.email');
        $password = config('admin.password');

        if (blank($email) || blank($password)) {
            throw new RuntimeException('Defina ADMIN_EMAIL e ADMIN_PASSWORD no .env antes de rodar o seeder.');
        }

        if (app()->isProduction() && strlen($password) < 16) {
            throw new RuntimeException('Em produção, ADMIN_PASSWORD precisa ter pelo menos 16 caracteres.');
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => config('admin.name'),
                'password' => $password, // o cast 'hashed' do model User gera o hash
            ],
        );

        $this->command?->info("Admin pronto: {$email}");
    }
}
