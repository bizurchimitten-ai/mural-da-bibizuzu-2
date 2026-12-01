<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Carbon;

/**
 * Configurações da ação solidária editáveis pelo painel (sem deploy).
 *
 * Ficam na tabela "settings" (chave → valor). Quando uma chave nunca foi
 * salva, vale o padrão definido aqui.
 */
class RaffleSettings
{
    public const DEFAULTS = [
        'raffle.price_cents' => '1000',
        'raffle.first_number' => '1500',
        'raffle.total_numbers' => '1501', // 1500 a 3000
        'raffle.reservation_minutes' => '15',
        'raffle.max_per_order' => '50',
        'raffle.sales_open' => '1',
        'raffle.draw_at' => '2026-12-18 20:00',
        'raffle.instagram_url' => '',
        'raffle.title' => 'Ação solidária entre amigos da Bianca',
        'raffle.summary' => 'Cada número custa pouco e ajuda a Bianca a fazer as cirurgias no quadril. São dezenas de prêmios doados com carinho.',
        'raffle.story' => "Meu nome é Bianca, tenho 22 anos e, desde criança, enfrento uma jornada de cirurgias, tratamentos e desafios por causa da síndrome de Stickler.\n\nNos últimos meses, as dores nos meus quadris pioraram muito e passaram a limitar cada vez mais minha vida. Depois de buscar ajuda especializada, surgiu a possibilidade de realizar duas cirurgias, uma em cada quadril, para tentar recuperar minha qualidade de vida.\n\nOs custos hospitalares serão cobertos pelo plano de saúde, mas os honorários da equipe cirúrgica, medicamentos, fisioterapia e deslocamentos ficam por minha conta.\n\nObrigada, de coração, a todos que estão fazendo parte dessa caminhada. ❤️",
        'raffle.show_results' => '1',
        'mural.enabled' => '0',
    ];

    public function priceCents(): int
    {
        return max(1, $this->int('raffle.price_cents'));
    }

    /** Primeiro número da faixa (ex.: 1500). */
    public function firstNumber(): int
    {
        return max(0, $this->int('raffle.first_number'));
    }

    /** Quantidade de números (ex.: 1501, de 1500 a 3000). */
    public function totalNumbers(): int
    {
        return max(1, $this->int('raffle.total_numbers'));
    }

    /** Último número da faixa (ex.: 3000). */
    public function lastNumber(): int
    {
        return $this->firstNumber() + $this->totalNumbers() - 1;
    }

    /** Número formatado com zeros à esquerda, todos com a mesma largura (ex.: 0007, 1500). */
    public function label(int $number): string
    {
        return str_pad((string) $number, strlen((string) $this->lastNumber()), '0', STR_PAD_LEFT);
    }

    public function reservationMinutes(): int
    {
        return max(1, $this->int('raffle.reservation_minutes'));
    }

    public function maxPerOrder(): int
    {
        return max(1, $this->int('raffle.max_per_order'));
    }

    public function salesOpen(): bool
    {
        return $this->bool('raffle.sales_open');
    }

    public function drawAt(): ?Carbon
    {
        $value = $this->string('raffle.draw_at');

        try {
            return $value === '' ? null : Carbon::parse($value, config('app.timezone'));
        } catch (\Throwable) {
            return null;
        }
    }

    public function instagramUrl(): string
    {
        return $this->string('raffle.instagram_url');
    }

    public function title(): string
    {
        return $this->string('raffle.title');
    }

    public function summary(): string
    {
        return $this->string('raffle.summary');
    }

    /** @return list<string> parágrafos da história */
    public function storyParagraphs(): array
    {
        return array_values(array_filter(
            array_map('trim', preg_split("/\n\s*\n/", $this->string('raffle.story')) ?: []),
        ));
    }

    public function showResults(): bool
    {
        return $this->bool('raffle.show_results');
    }

    public function muralEnabled(): bool
    {
        return $this->bool('mural.enabled');
    }

    public function get(string $key): string
    {
        return Setting::get($key) ?? (self::DEFAULTS[$key] ?? '');
    }

    /** @param  array<string, string|int|bool|null>  $values */
    public function save(array $values): void
    {
        foreach ($values as $key => $value) {
            if (! array_key_exists($key, self::DEFAULTS)) {
                continue;
            }

            Setting::put($key, is_bool($value) ? ($value ? '1' : '0') : (string) $value);
        }
    }

    private function string(string $key): string
    {
        return trim($this->get($key));
    }

    private function int(string $key): int
    {
        return (int) $this->get($key);
    }

    private function bool(string $key): bool
    {
        return $this->get($key) === '1';
    }
}
