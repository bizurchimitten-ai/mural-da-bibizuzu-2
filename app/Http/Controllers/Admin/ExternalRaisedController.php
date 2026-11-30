<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Atualiza os valores arrecadados fora do site (Vakinha e Pix direto).
 */
class ExternalRaisedController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $request->merge([
            'vakinha_cents' => Money::parseToCents($request->input('vakinha')),
            'direct_pix_cents' => Money::parseToCents($request->input('direct_pix')),
        ]);

        $request->validate([
            'vakinha_cents' => ['required', 'integer', 'min:0', 'max:100000000'],
            'direct_pix_cents' => ['required', 'integer', 'min:0', 'max:100000000'],
        ], [
            'vakinha_cents.required' => 'Informe o valor da Vakinha (use 0 se não houver).',
            'vakinha_cents.*' => 'Informe um valor válido para a Vakinha.',
            'direct_pix_cents.required' => 'Informe o valor do Pix direto (use 0 se não houver).',
            'direct_pix_cents.*' => 'Informe um valor válido para o Pix direto.',
        ]);

        Setting::put(Setting::VAKINHA_RAISED_CENTS, (string) $request->integer('vakinha_cents'));
        Setting::put(Setting::DIRECT_PIX_RAISED_CENTS, (string) $request->integer('direct_pix_cents'));

        return to_route('admin.mural')->with('status', 'Valores atualizados.');
    }
}
