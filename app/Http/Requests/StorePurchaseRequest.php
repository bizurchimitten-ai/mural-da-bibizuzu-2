<?php

namespace App\Http\Requests;

use App\Support\RaffleSettings;
use Illuminate\Foundation\Http\FormRequest;

class StorePurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $name = $this->input('buyer_name');
        $email = $this->input('buyer_email');
        $numbers = $this->input('numbers');

        $this->merge([
            'buyer_name' => is_string($name) ? trim((string) preg_replace('/\s+/u', ' ', $name)) : null,
            'buyer_phone' => self::digits($this->input('buyer_phone')),
            'buyer_email' => is_string($email) ? trim(mb_strtolower($email)) : null,
            'numbers' => is_array($numbers) ? array_values(array_unique(array_map('intval', array_filter($numbers, 'is_numeric')))) : [],
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $settings = app(RaffleSettings::class);
        $max = $settings->maxPerOrder();

        return [
            'buyer_name' => ['required', 'string', 'min:3', 'max:80'],
            'buyer_phone' => ['required', 'string', 'regex:/^\d{10,11}$/'],
            'buyer_email' => ['required', 'string', 'email:rfc', 'max:120'],
            'consent' => ['accepted'],
            'numbers' => ['array', "max:{$max}", 'required_without:random_count'],
            'numbers.*' => ['integer', 'min:'.$settings->firstNumber(), 'max:'.$settings->lastNumber()],
            'random_count' => ['nullable', 'integer', 'min:1', "max:{$max}"],
            'website' => ['nullable', 'max:0'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $max = app(RaffleSettings::class)->maxPerOrder();

        return [
            'buyer_name.required' => 'Informe seu nome.',
            'buyer_name.min' => 'Informe seu nome completo.',
            'buyer_name.max' => 'O nome pode ter até :max caracteres.',
            'buyer_phone.required' => 'Informe seu WhatsApp.',
            'buyer_phone.regex' => 'Informe o WhatsApp com DDD, ex.: (53) 99999-8888.',
            'buyer_email.required' => 'Informe seu e-mail.',
            'buyer_email.email' => 'Informe um e-mail válido.',
            'consent.accepted' => 'É preciso concordar com as regras para continuar.',
            'numbers.required_without' => 'Escolha pelo menos um número.',
            'numbers.max' => "Você pode comprar até {$max} números por vez.",
            'numbers.*.integer' => 'Número inválido.',
            'numbers.*.min' => 'Número inválido.',
            'numbers.*.max' => 'Número inválido.',
            'random_count.min' => 'Escolha pelo menos um número.',
            'random_count.max' => "Você pode comprar até {$max} números por vez.",
            'website.max' => 'Não foi possível enviar o formulário.',
        ];
    }

    /** @return array{buyer_name: string, buyer_phone: string, buyer_email: string} */
    public function buyer(): array
    {
        return [
            'buyer_name' => (string) $this->input('buyer_name'),
            'buyer_phone' => (string) $this->input('buyer_phone'),
            'buyer_email' => (string) $this->input('buyer_email'),
        ];
    }

    /** @return list<int> */
    public function numbers(): array
    {
        $numbers = $this->input('numbers');

        return is_array($numbers) ? array_values(array_map('intval', $numbers)) : [];
    }

    public function randomCount(): int
    {
        return $this->numbers() === [] ? $this->integer('random_count') : 0;
    }

    public static function digits(mixed $value): ?string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $digits = (string) preg_replace('/\D/', '', (string) $value);

        // Aceita com o código do país (55) na frente
        if (strlen($digits) >= 12 && str_starts_with($digits, '55')) {
            $digits = substr($digits, 2);
        }

        return $digits;
    }
}
