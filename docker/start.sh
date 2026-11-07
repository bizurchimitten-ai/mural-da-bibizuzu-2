#!/bin/sh
# Inicialização do container em produção.
set -e

cd /app

# Banco SQLite no disco persistente (montado em /var/data pelo Render)
DB_FILE="${DB_DATABASE:-/var/data/database.sqlite}"
mkdir -p "$(dirname "$DB_FILE")"
[ -f "$DB_FILE" ] || touch "$DB_FILE"

# Estrutura do banco e usuário admin (idempotente: roda a cada deploy;
# trocar ADMIN_PASSWORD no Render + reiniciar troca a senha do painel)
php artisan migrate --force
php artisan db:seed --force

# Cache de config, rotas, views e eventos (mais rápido em produção)
php artisan optimize

# Agendador (expira Pix vencidos a cada minuto, backup diário).
# Roda em segundo plano e é reiniciado se cair.
(
    while true; do
        php artisan schedule:work || true
        echo "schedule:work parou; reiniciando em 5s" >&2
        sleep 5
    done
) &

# Servidor web em primeiro plano (exec: recebe os sinais de parada do Render)
exec frankenphp run --config /etc/caddy/Caddyfile
