<?php

namespace App\Support;

/**
 * Conversões de dinheiro. Internamente tudo é inteiro em centavos.
 */
class Money
{
    /**
     * Aceita "25", "25,5", "25,50", "1.234,56", "R$ 1.234", "25.50".
     */
    public static function parseToCents(mixed $value): ?int
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $value = preg_replace('/[^\d.,]/', '', (string) $value) ?? '';

        if ($value === '') {
            return null;
        }

        if (str_contains($value, ',')) {
            // Formato brasileiro: ponto é milhar, vírgula é decimal
            $value = str_replace(['.', ','], ['', '.'], $value);
        } elseif (preg_match('/\.\d{3}$/', $value)) {
            // "1.000" → mil reais
            $value = str_replace('.', '', $value);
        }

        if (! is_numeric($value)) {
            return null;
        }

        return (int) round(((float) $value) * 100);
    }

    /** 123456 → "R$ 1.234,56" */
    public static function format(int $cents): string
    {
        return 'R$ '.number_format($cents / 100, 2, ',', '.');
    }

    /** 123456 → "1.234,56" (para preencher campos de formulário) */
    public static function formatInput(int $cents): string
    {
        return number_format($cents / 100, 2, ',', '.');
    }
}
