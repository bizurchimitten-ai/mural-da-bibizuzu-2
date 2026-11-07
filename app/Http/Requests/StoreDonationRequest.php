<?php

namespace App\Http\Requests;

use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDonationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normaliza a entrada antes de validar: valor "R$ 1.234,56" → 123456 centavos,
     * textos sem espaços sobrando e sem caracteres de controle.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'amount_cents' => self::parseAmountToCents($this->input('amount')),
            'donor_name' => self::cleanText($this->input('donor_name'), singleLine: true),
            'message' => self::cleanText($this->input('message')),
            'payer_email' => is_string($this->input('payer_email')) ? trim($this->input('payer_email')) : null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'amount_cents' => [
                'required', 'integer',
                'min:'.config('donations.min_amount_cents'),
                'max:'.config('donations.max_amount_cents'),
            ],
            'is_anonymous' => ['boolean'],
            'donor_name' => [
                Rule::requiredIf(! $this->boolean('is_anonymous')),
                'nullable', 'string', 'max:'.config('donations.name_max_length'),
            ],
            'message' => ['nullable', 'string', 'max:'.config('donations.message_max_length')],
            'hide_amount' => ['boolean'],
            'payer_email' => ['required', 'string', 'email:rfc', 'max:120'],
            'consent' => ['accepted'],
            // Honeypot: campo invisível para humanos; robôs costumam preencher
            'website' => ['nullable', 'max:0'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'amount_cents.required' => 'Informe o valor da doação.',
            'amount_cents.integer' => 'Informe um valor válido, como 25 ou 25,50.',
            'amount_cents.min' => 'O valor mínimo é '.self::money(config('donations.min_amount_cents')).'.',
            'amount_cents.max' => 'O valor máximo por Pix é '.self::money(config('donations.max_amount_cents')).'.',
            'donor_name.required' => 'Informe seu nome ou marque a opção de doar anonimamente.',
            'donor_name.max' => 'O nome pode ter até :max caracteres.',
            'message.max' => 'A mensagem pode ter até :max caracteres.',
            'payer_email.required' => 'Informe seu e-mail.',
            'payer_email.email' => 'Informe um e-mail válido.',
            'consent.accepted' => 'É preciso concordar com a publicação para continuar.',
            'website.max' => 'Não foi possível enviar o formulário.',
        ];
    }

    /**
     * Dados prontos para a action CreateDonation.
     *
     * @return array{donor_name: ?string, message: ?string, amount_cents: int, is_anonymous: bool, hide_amount: bool, payer_email: string}
     */
    public function donationData(): array
    {
        return [
            'donor_name' => $this->input('donor_name'),
            'message' => $this->input('message'),
            'amount_cents' => (int) $this->input('amount_cents'),
            'is_anonymous' => $this->boolean('is_anonymous'),
            'hide_amount' => $this->boolean('hide_amount'),
            'payer_email' => (string) $this->input('payer_email'),
        ];
    }

    public static function parseAmountToCents(mixed $value): ?int
    {
        return Money::parseToCents($value);
    }

    private static function cleanText(mixed $value, bool $singleLine = false): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        // Remove caracteres de controle (mantém quebras de linha na mensagem)
        $value = preg_replace('/[^\P{C}\n]/u', '', $value) ?? '';
        $value = $singleLine
            ? preg_replace('/\s+/u', ' ', $value)
            : preg_replace("/\n{3,}/", "\n\n", str_replace("\r\n", "\n", $value));

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private static function money(int $cents): string
    {
        return Money::format($cents);
    }
}
