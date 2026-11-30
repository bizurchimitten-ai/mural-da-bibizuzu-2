<?php

namespace App\Models;

use App\Contracts\Payable;
use App\Enums\NumberStatus;
use App\Enums\OrderStatus;
use App\Support\Money;
use App\Support\RaffleBoard;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Compra de números da ação solidária.
 *
 * @property int $id
 * @property string $public_id
 * @property string $buyer_name
 * @property string $buyer_phone
 * @property string $buyer_email
 * @property CarbonImmutable $consented_at
 * @property int $quantity
 * @property int $unit_price_cents
 * @property int $amount_cents
 * @property OrderStatus $status
 * @property string|null $mp_payment_id
 * @property string|null $pix_qr_code
 * @property string|null $pix_qr_code_base64
 * @property CarbonImmutable $reserved_until
 * @property CarbonImmutable|null $pix_expires_at
 * @property CarbonImmutable|null $approved_at
 * @property CarbonImmutable|null $needs_attention_at
 * @property CarbonImmutable $created_at
 */
class Order extends Model implements Payable
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory, HasUlids;

    protected $fillable = [
        'buyer_name',
        'buyer_phone',
        'buyer_email',
        'consented_at',
        'quantity',
        'unit_price_cents',
        'amount_cents',
        'reserved_until',
        'pix_expires_at',
    ];

    protected $attributes = [
        'status' => 'pending',
    ];

    protected $hidden = ['id', 'buyer_phone', 'buyer_email', 'pix_qr_code_base64'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'consented_at' => 'datetime',
            'reserved_until' => 'datetime',
            'pix_expires_at' => 'datetime',
            'approved_at' => 'datetime',
            'needs_attention_at' => 'datetime',
            'quantity' => 'integer',
            'unit_price_cents' => 'integer',
            'amount_cents' => 'integer',
        ];
    }

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /** @return HasMany<RaffleNumber, $this> */
    public function raffleNumbers(): HasMany
    {
        return $this->hasMany(RaffleNumber::class);
    }

    /**
     * Números que esta compra pediu (histórico, não muda depois de expirar).
     *
     * @return list<int>
     */
    public function requestedNumbers(): array
    {
        return array_values(array_map(
            fn ($n) => (int) $n,
            DB::table('order_numbers')->where('order_id', $this->id)->orderBy('number')->pluck('number')->all(),
        ));
    }

    /**
     * Números que estão com esta compra agora (reservados ou vendidos).
     *
     * @return list<int>
     */
    public function heldNumbers(): array
    {
        return array_values(array_map(
            fn ($n) => (int) $n,
            $this->raffleNumbers()->orderBy('number')->pluck('number')->all(),
        ));
    }

    // ---------------------------------------------------------------------
    // Transições (UPDATE condicional + números atualizados na mesma transação)
    // ---------------------------------------------------------------------

    /**
     * Pago. Aceita vir de "expirada" por segurança: se o Pix foi pago no limite,
     * os números que ainda estiverem livres voltam para esta compra. Se algum já
     * tiver sido vendido para outra pessoa, a compra é marcada para atenção.
     */
    public function markApproved(?CarbonInterface $approvedAt = null): bool
    {
        $changed = DB::transaction(function () use ($approvedAt) {
            if (! $this->transition([OrderStatus::Pending, OrderStatus::Expired], OrderStatus::Approved, ['approved_at' => $approvedAt ?? now()])) {
                return false;
            }

            $now = now();

            RaffleNumber::query()
                ->where('order_id', $this->id)
                ->where('status', NumberStatus::Reserved)
                ->update(['status' => NumberStatus::Sold, 'sold_at' => $now]);

            RaffleNumber::query()
                ->whereIn('number', $this->requestedNumbers())
                ->where('status', NumberStatus::Available)
                ->update(['status' => NumberStatus::Sold, 'order_id' => $this->id, 'sold_at' => $now]);

            $owned = RaffleNumber::query()->where('order_id', $this->id)->where('status', NumberStatus::Sold)->count();

            if ($owned < $this->quantity) {
                static::query()->whereKey($this->id)->update(['needs_attention_at' => $now]);
            }

            return true;
        });

        $this->afterTransition();

        return $changed;
    }

    /** Reserva acabou sem pagamento: números voltam à venda. */
    public function markExpired(): bool
    {
        $changed = DB::transaction(function () {
            if (! $this->transition([OrderStatus::Pending], OrderStatus::Expired)) {
                return false;
            }

            $this->releaseNumbers(NumberStatus::Reserved);

            return true;
        });

        $this->afterTransition();

        return $changed;
    }

    /** Pagamento estornado: números voltam à venda. */
    public function markRefunded(): bool
    {
        $changed = DB::transaction(function () {
            if (! $this->transition([OrderStatus::Approved], OrderStatus::Refunded)) {
                return false;
            }

            $this->releaseNumbers(NumberStatus::Sold);

            return true;
        });

        $this->afterTransition();

        return $changed;
    }

    /**
     * @param  list<OrderStatus>  $from
     * @param  array<string, mixed>  $extra
     */
    private function transition(array $from, OrderStatus $to, array $extra = []): bool
    {
        return static::query()
            ->whereKey($this->id)
            ->whereIn('status', $from)
            ->update(['status' => $to, ...$extra, 'updated_at' => now()]) === 1;
    }

    private function releaseNumbers(NumberStatus $currentStatus): void
    {
        RaffleNumber::query()
            ->where('order_id', $this->id)
            ->where('status', $currentStatus)
            ->update(['status' => NumberStatus::Available, 'order_id' => null, 'sold_at' => null]);
    }

    private function afterTransition(): void
    {
        $this->refresh();
        RaffleBoard::forget();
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
        return $this->buyer_email;
    }

    public function paymentDescription(): string
    {
        // Genérico de propósito: é o que aparece no extrato e no painel do MP
        return 'Contribuição solidária - '.config('app.name');
    }

    public function paymentPixExpiresAt(): ?CarbonInterface
    {
        return $this->pix_expires_at;
    }

    public function paymentId(): ?string
    {
        return $this->mp_payment_id;
    }

    public function isAwaitingPayment(): bool
    {
        return $this->status === OrderStatus::Pending;
    }

    public function isPaymentOverdue(): bool
    {
        return $this->isAwaitingPayment() && $this->reserved_until->isPast();
    }

    // ---------------------------------------------------------------------
    // Apresentação
    // ---------------------------------------------------------------------

    /**
     * "Maria Souza Lima" → "Maria S." (o que aparece publicamente nos resultados).
     *
     * @return Attribute<string, never>
     */
    protected function publicName(): Attribute
    {
        return Attribute::get(function (): string {
            $parts = preg_split('/\s+/', trim($this->buyer_name)) ?: [];
            $first = Str::title(Str::lower($parts[0] ?? ''));
            $last = count($parts) > 1 ? Str::upper(Str::substr((string) end($parts), 0, 1)).'.' : '';

            return trim("{$first} {$last}");
        });
    }

    /** @return Attribute<string, never> */
    protected function formattedPhone(): Attribute
    {
        return Attribute::get(function (): string {
            $d = $this->buyer_phone;

            return match (strlen($d)) {
                11 => sprintf('(%s) %s-%s', substr($d, 0, 2), substr($d, 2, 5), substr($d, 7)),
                10 => sprintf('(%s) %s-%s', substr($d, 0, 2), substr($d, 2, 4), substr($d, 6)),
                default => $d,
            };
        });
    }

    /** @return Attribute<string, never> */
    protected function formattedAmount(): Attribute
    {
        return Attribute::get(fn (): string => Money::format($this->amount_cents));
    }
}
