<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public const FILTERS = [
        'pagas' => 'Pagas',
        'pendentes' => 'Aguardando pagamento',
        'atencao' => 'Precisam de atenção',
        'expiradas' => 'Expiradas',
        'estornadas' => 'Estornadas',
        'todas' => 'Todas',
    ];

    public function index(Request $request): View
    {
        $filter = array_key_exists((string) $request->query('filtro'), self::FILTERS) ? (string) $request->query('filtro') : 'pagas';
        $search = trim((string) $request->query('busca'));

        $orders = Order::query()
            ->when($filter === 'pagas', fn (Builder $q) => $q->where('status', OrderStatus::Approved))
            ->when($filter === 'pendentes', fn (Builder $q) => $q->where('status', OrderStatus::Pending))
            ->when($filter === 'atencao', fn (Builder $q) => $q->whereNotNull('needs_attention_at')->where('status', OrderStatus::Approved))
            ->when($filter === 'expiradas', fn (Builder $q) => $q->where('status', OrderStatus::Expired))
            ->when($filter === 'estornadas', fn (Builder $q) => $q->where('status', OrderStatus::Refunded))
            ->when($search !== '', function (Builder $q) use ($search) {
                $digits = preg_replace('/\D/', '', $search) ?? '';
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%';

                $q->where(function (Builder $q) use ($search, $digits, $like) {
                    $q->where('buyer_name', 'like', $like)
                        ->orWhere('buyer_email', 'like', $like)
                        ->orWhere('mp_payment_id', $search);

                    if ($digits !== '') {
                        $q->orWhere('buyer_phone', 'like', "%{$digits}%");

                        // Busca pelo número escolhido (até 5 dígitos)
                        if (strlen($digits) <= 5) {
                            $q->orWhereIn('id', fn ($sub) => $sub->select('order_id')->from('order_numbers')->where('number', (int) $digits));
                        }
                    }
                });
            })
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.orders.index', compact('orders', 'filter', 'search'));
    }
}
