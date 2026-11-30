<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\RaffleBoard;
use App\Support\RaffleSettings;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(RaffleBoard $board, RaffleSettings $settings): View
    {
        $paid = Order::query()->where('status', OrderStatus::Approved);

        return view('admin.dashboard', [
            'settings' => $settings,
            'board' => $board->snapshot(),
            'revenueCents' => (int) (clone $paid)->sum('amount_cents'),
            'paidOrders' => (clone $paid)->count(),
            'buyers' => (clone $paid)->distinct()->count('buyer_phone'),
            'pendingOrders' => Order::query()->where('status', OrderStatus::Pending)->count(),
            'attention' => Order::query()->whereNotNull('needs_attention_at')->where('status', OrderStatus::Approved)->count(),
            'recent' => (clone $paid)->latest('approved_at')->limit(8)->get(),
        ]);
    }
}
