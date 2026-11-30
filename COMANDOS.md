# Comandos do projeto

Referência rápida. Rode tudo na raiz do projeto.

## Desenvolvimento

```bash
composer dev
```

Sobe tudo num terminal só (**Ctrl+C** para tudo):

| Processo    | O que é                                                   |
|-------------|-----------------------------------------------------------|
| `server`    | `php artisan serve` → http://localhost:8000               |
| `vite`      | `npm run dev` (CSS/JS com recarga automática)             |
| `scheduler` | `php artisan schedule:work` (expira Pix vencidos a cada minuto) |

Painel: http://localhost:8000/painel/login (credencial do `.env`: `ADMIN_EMAIL` / `ADMIN_PASSWORD`).

### Primeira vez / depois de um `git pull`

```bash
composer install
npm install
php artisan migrate
php artisan db:seed        # cria/atualiza o admin a partir do .env
```

## Dados de demonstração (só local, bloqueados em produção)

```bash
php artisan raffle:demo              # cria 40 compras fictícias (grade com números vendidos/reservados)
php artisan raffle:demo 150          # ou outra quantidade
php artisan raffle:demo-clear        # apaga só as compras fictícias

php artisan payments:simulate-approval {public_id}   # aprova uma compra ou doação (o sandbox do MP não deixa pagar)

# Mural de doações (só se estiver ligado nas Configurações do painel)
php artisan donations:demo           # cria 12 doações confirmadas com recados
php artisan donations:demo-clear     # apaga só as de demonstração
```

O `public_id` aparece no fim da URL da tela do Pix: `/compra/{public_id}`.

## Testes e qualidade

```bash
php artisan test                               # todos os testes
php artisan test --filter=ModerationTest       # um arquivo de teste
php artisan test --filter=test_webhook_approves_donation   # um teste só

composer lint            # Pint: formata o código
composer lint:check      # Pint: só verifica, sem alterar
composer types:check     # PHPStan: análise estática
composer test            # tudo junto: lint:check + types:check + testes
```

`composer test` é o mesmo que roda no GitHub Actions a cada push. Se passar aqui, passa lá.

Se o PHPStan reclamar de memória no Windows:

```bash
php -d memory_limit=1G vendor/bin/phpstan analyse
```

## Banco de dados

```bash
php artisan db:show                    # resumo do banco e das tabelas
php artisan db:table donations         # colunas e índices de uma tabela
php artisan tinker                     # console do Laravel (ex.: Donation::latest()->take(5)->get())
php artisan migrate:fresh --seed       # ⚠️ APAGA TUDO e recria o banco local do zero
php artisan db:backup                  # cópia consistente em database/backups/ (em produção: /var/data/backups/)
```

## Pagamentos

```bash
php artisan payments:expire            # fim das reservas: confere no MP, cancela o Pix e devolve os números (o agendador roda a cada minuto)
php artisan schedule:list              # tarefas agendadas e próximo horário
```

## Produção (Render)

O deploy é automático a cada `git push` na branch `main`. No **Shell** do serviço no Render:

```bash
php artisan db:backup                  # backup antes de qualquer mexida manual
php artisan tinker                     # consultas/correções pontuais
php artisan schedule:list
```

Trocar a senha do painel: altere `ADMIN_PASSWORD` nas variáveis do Render. Ao reiniciar, o seeder atualiza a senha.
