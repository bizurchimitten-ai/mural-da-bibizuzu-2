<?php

namespace App\Providers;

use App\Services\MercadoPago\MercadoPagoClient;
use App\Services\MercadoPago\WebhookSignature;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\DevCommands;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(MercadoPagoClient::class, fn () => new MercadoPagoClient(
            accessToken: config('services.mercadopago.access_token'),
            baseUrl: config('services.mercadopago.base_url'),
            timeout: config('services.mercadopago.timeout'),
        ));

        $this->app->singleton(WebhookSignature::class, fn () => new WebhookSignature(
            config('services.mercadopago.webhook_secret'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureRateLimiting();
        $this->configureDevCommands();

        // Registrado depois que todos os pacotes iniciaram, para rodar DEPOIS
        // do Livewire, que injeta seus assets no fim da requisição.
        $this->app->booted(fn () => Event::listen(RequestHandled::class, $this->stripVendorHtmlComments(...)));
    }

    /**
     * Remove do HTML os comentários de identificação que o Livewire injeta.
     *
     * Só essas strings exatas: o Livewire também usa comentários como
     * marcadores internos (ex.: <!--[if BLOCK]><![endif]-->) para atualizar
     * a tela, e apagar esses quebraria os componentes.
     */
    protected function stripVendorHtmlComments(RequestHandled $event): void
    {
        $response = $event->response;
        $content = $response->getContent();

        if (! is_string($content) || ! str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return;
        }

        $response->setContent(str_replace(['<!-- Livewire Styles -->', '<!-- Livewire Scripts -->'], '', $content));
    }

    /**
     * Processos do "composer dev" (php artisan dev) no ambiente local:
     * servidor + Vite + agendador (expira Pix vencidos, como em produção).
     * A fila não é usada pelo projeto, então fica de fora.
     */
    protected function configureDevCommands(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        DevCommands::except('queue');
        DevCommands::artisan('schedule:work', 'scheduler');
    }

    /**
     * Limites por IP para as rotas públicas.
     */
    protected function configureRateLimiting(): void
    {
        // Gerar Pix: evita alguém criar centenas de doações pendentes em loop
        RateLimiter::for('donations', fn (Request $request) => [
            Limit::perMinute(5)->by($request->ip()),
            Limit::perHour(30)->by($request->ip()),
        ]);

        // Polling da tela do QR (1 requisição a cada ~3s cabe com folga)
        RateLimiter::for('donation-status', fn (Request $request) => Limit::perMinute(40)->by($request->ip()));

        // Ação solidária: reservar números. Contém quem tenta reservar tudo em loop.
        RateLimiter::for('purchases', fn (Request $request) => [
            Limit::perMinute(6)->by($request->ip()),
            Limit::perHour(40)->by($request->ip()),
        ]);

        // Atualização da grade (a página consulta a cada ~10s)
        RateLimiter::for('raffle-board', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));

        // "Meus números": impede adivinhar combinações de telefone/e-mail
        RateLimiter::for('my-numbers', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        // Webhook do MP: generoso, só para conter abuso
        RateLimiter::for('webhooks', fn (Request $request) => Limit::perMinute(300)->by($request->ip()));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
