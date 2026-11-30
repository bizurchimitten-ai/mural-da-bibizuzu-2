<?php

namespace App\Models;

use App\Contracts\Payable;
use App\Enums\DonationStatus;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\DonationFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $public_id
 * @property string|null $donor_name
 * @property string|null $message
 * @property int $amount_cents
 * @property bool $is_anonymous
 * @property bool $hide_amount
 * @property string|null $payer_email
 * @property CarbonImmutable $consented_at
 * @property DonationStatus $status
 * @property string|null $mp_payment_id
 * @property string|null $pix_qr_code
 * @property string|null $pix_qr_code_base64
 * @property CarbonImmutable|null $expires_at
 * @property CarbonImmutable|null $approved_at
 * @property CarbonImmutable|null $hidden_at
 * @property string|null $hidden_reason
 */
class Donation extends Model implements Payable
{
    /** @use HasFactory<DonationFactory> */
    use HasFactory, HasUlids;

    protected $fillable = [
        'donor_name',
        'message',
        'amount_cents',
        'is_anonymous',
        'hide_amount',
        'payer_email',
        'consented_at',
        'expires_at',
    ];

    // Toda doação nasce pendente. 'status' fica fora do $fillable de propósito:
    // só as transições abaixo podem mudá-lo.
    protected $attributes = [
        'status' => 'pending',
        'is_anonymous' => false,
        'hide_amount' => false,
    ];

    // Nunca serializar dados do pagador nem o QR em listagens/JSON por acidente
    protected $hidden = [
        'id',
        'payer_email',
        'pix_qr_code_base64',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => DonationStatus::class,
            'amount_cents' => 'integer',
            'is_anonymous' => 'boolean',
            'hide_amount' => 'boolean',
            'consented_at' => 'datetime',
            'expires_at' => 'datetime',
            'approved_at' => 'datetime',
            'hidden_at' => 'datetime',
        ];
    }

    /**
     * O ULID é gerado só para public_id; a chave primária continua sendo o id inteiro.
     *
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    /** Rotas como /doacao/{donation} usam o public_id, não o id sequencial. */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    // ---------------------------------------------------------------------
    // Scopes
    // ---------------------------------------------------------------------

    /** @param  Builder<self>  $query */
    #[Scope]
    protected function approved(Builder $query): void
    {
        $query->where('status', DonationStatus::Approved);
    }

    /**
     * O que aparece no mural: confirmadas e não ocultadas pela moderação.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function onWall(Builder $query): void
    {
        $query->approved()->whereNull('hidden_at');
    }

    /** @param  Builder<self>  $query */
    #[Scope]
    protected function mostRecent(Builder $query): void
    {
        $query->orderByDesc('approved_at')->orderByDesc('id');
    }

    /**
     * Ranking de maiores: quem pediu para esconder o valor fica de fora.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function biggest(Builder $query): void
    {
        $query->where('hide_amount', false)
            ->orderByDesc('amount_cents')
            ->orderBy('approved_at');
    }

    /**
     * Pix pendentes cujo prazo já passou.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function overdue(Builder $query): void
    {
        $query->where('status', DonationStatus::Pending)
            ->where('expires_at', '<', now());
    }

    /** Total arrecadado pelo site (ocultas pela moderação continuam contando). */
    public static function totalRaisedCents(): int
    {
        return (int) static::query()->approved()->sum('amount_cents');
    }

    // ---------------------------------------------------------------------
    // Transições de status
    //
    // Cada uma é um UPDATE condicional no banco ("só muda se ainda estiver no
    // estado X"). Assim, se o Mercado Pago mandar o mesmo webhook duas vezes ao
    // mesmo tempo, só uma delas efetiva a mudança. Retornam true se mudaram algo.
    // ---------------------------------------------------------------------

    /**
     * Aceita vir de Expired também: a pessoa pode pagar no último segundo e o
     * webhook chegar depois que o nosso job já marcou como expirada. Se o MP
     * diz que foi pago, foi pago.
     */
    public function markApproved(?CarbonInterface $approvedAt = null): bool
    {
        return $this->transition(
            from: [DonationStatus::Pending, DonationStatus::Expired],
            to: DonationStatus::Approved,
            extra: ['approved_at' => $approvedAt ?? now()],
        );
    }

    public function markExpired(): bool
    {
        return $this->transition(
            from: [DonationStatus::Pending],
            to: DonationStatus::Expired,
        );
    }

    public function markRefunded(): bool
    {
        return $this->transition(
            from: [DonationStatus::Approved],
            to: DonationStatus::Refunded,
        );
    }

    /**
     * @param  list<DonationStatus>  $from
     * @param  array<string, mixed>  $extra
     */
    private function transition(array $from, DonationStatus $to, array $extra = []): bool
    {
        $changed = static::query()
            ->whereKey($this->getKey())
            ->whereIn('status', $from)
            ->update(['status' => $to, ...$extra, 'updated_at' => now()]) === 1;

        $this->refresh();

        return $changed;
    }

    // ---------------------------------------------------------------------
    // Moderação
    // ---------------------------------------------------------------------

    public const HIDDEN_AUTO = 'auto';

    public const HIDDEN_MANUAL = 'manual';

    public function hide(string $reason = self::HIDDEN_MANUAL): void
    {
        $this->forceFill(['hidden_at' => now(), 'hidden_reason' => $reason])->save();
    }

    public function unhide(): void
    {
        $this->forceFill(['hidden_at' => null, 'hidden_reason' => null])->save();
    }

    public function wasHiddenByFilter(): bool
    {
        return $this->isHidden() && $this->hidden_reason === self::HIDDEN_AUTO;
    }

    public function isHidden(): bool
    {
        return $this->hidden_at !== null;
    }

    // ---------------------------------------------------------------------
    // Apresentação
    // ---------------------------------------------------------------------

    /**
     * Nome exibido no mural.
     *
     * @return Attribute<string, never>
     */
    protected function displayName(): Attribute
    {
        return Attribute::get(fn (): string => $this->is_anonymous || blank($this->donor_name)
            ? 'Anônimo'
            : $this->donor_name);
    }

    /**
     * Valor exibido no mural (null quando o doador pediu para esconder).
     *
     * @return Attribute<string|null, never>
     */
    protected function displayAmount(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->hide_amount
            ? null
            : static::formatCents($this->amount_cents));
    }

    public static function formatCents(int $cents): string
    {
        return Money::format($cents);
    }

    // ---------------------------------------------------------------------
    // Payable (integração com o Mercado Pago)
    // ---------------------------------------------------------------------

    public function paymentReference(): string
    {
        return $this->public_id;
    }

    public function paymentAmountCents(): int
    {
        return $this->amount_cents;
    }

    public function paymentPayerEmail(): string
    {
        return (string) $this->payer_email;
    }

    public function paymentDescription(): string
    {
        return 'Doação - '.config('app.name');
    }

    public function paymentPixExpiresAt(): ?CarbonInterface
    {
        return $this->expires_at;
    }

    public function paymentId(): ?string
    {
        return $this->mp_payment_id;
    }

    public function isAwaitingPayment(): bool
    {
        return $this->status === DonationStatus::Pending;
    }

    public function isPaymentOverdue(): bool
    {
        return $this->isAwaitingPayment() && $this->expires_at?->isPast() === true;
    }
}
