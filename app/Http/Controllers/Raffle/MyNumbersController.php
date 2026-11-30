<?php

namespace App\Http\Controllers\Raffle;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePurchaseRequest;
use App\Models\Order;
use App\Support\RaffleSettings;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "Meus números": o comprador consulta o que comprou. Exige WhatsApp E
 * e-mail juntos, para ninguém ver as compras dos outros só com um telefone.
 */
class MyNumbersController extends Controller
{
    public function show(RaffleSettings $settings): View
    {
        return view('raffle.my-numbers', ['orders' => null, 'settings' => $settings]);
    }

    public function lookup(Request $request, RaffleSettings $settings): View
    {
        $request->merge([
            'buyer_phone' => StorePurchaseRequest::digits($request->input('buyer_phone')),
            'buyer_email' => is_string($request->input('buyer_email')) ? trim(mb_strtolower($request->input('buyer_email'))) : null,
        ]);

        $request->validate([
            'buyer_phone' => ['required', 'regex:/^\d{10,11}$/'],
            'buyer_email' => ['required', 'email:rfc'],
        ], [
            'buyer_phone.required' => 'Informe o WhatsApp usado na compra.',
            'buyer_phone.regex' => 'Informe o WhatsApp com DDD.',
            'buyer_email.required' => 'Informe o e-mail usado na compra.',
            'buyer_email.email' => 'Informe um e-mail válido.',
        ]);

        $orders = Order::query()
            ->where('buyer_phone', $request->input('buyer_phone'))
            ->where('buyer_email', $request->input('buyer_email'))
            ->whereIn('status', [OrderStatus::Approved, OrderStatus::Pending])
            ->latest()
            ->get();

        return view('raffle.my-numbers', ['orders' => $orders, 'settings' => $settings]);
    }
}
