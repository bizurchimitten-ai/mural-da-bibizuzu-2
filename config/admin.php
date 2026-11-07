<?php

return [

    /*
    | Caminho da área administrativa (login fica em /{path}/login).
    | Um caminho não óbvio reduz o ruído de bots; não é a segurança em si.
    */
    'path' => env('ADMIN_PATH', 'painel'),

    /*
    | Credencial única do painel, criada/atualizada pelo AdminUserSeeder.
    | Para trocar a senha: altere ADMIN_PASSWORD e rode `php artisan db:seed --force`.
    */
    'name' => env('ADMIN_NAME', 'Admin'),
    'email' => env('ADMIN_EMAIL'),
    'password' => env('ADMIN_PASSWORD'),

];
