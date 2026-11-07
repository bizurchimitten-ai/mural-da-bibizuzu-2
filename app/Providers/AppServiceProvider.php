<?php

namespace App\Providers;

use App\Services\MercadoPago\MercadoPagoClient;
use App\Services\MercadoPago\WebhookSignature;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\DevCommands;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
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
