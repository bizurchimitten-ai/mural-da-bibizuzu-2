<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Raffle\ConfigureNumberPool;
use App\Http\Controllers\Controller;
use App\Support\Money;
use App\Support\RaffleSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use InvalidArgumentException;

class SettingsController extends Controller
{
    public function edit(RaffleSettings $settings): View
    {
        return view('admin.settings.edit', ['settings' => $settings]);
    }

    public function update(Request $request, RaffleSettings $settings, ConfigureNumberPool $pool): RedirectResponse
    {
        $request->merge(['price_cents' => Money::parseToCents($request->input('price'))]);

        $data = $request->validate([
            'price_cents' => ['required', 'integer', 'min:100', 'max:100000'],
            'max_per_order' => ['required', 'integer', 'min:1', 'max:200'],
            'reservation_minutes' => ['required', 'integer', 'min:5', 'max:60'],
            'first_number' => ['required', 'integer', 'min:0', 'max:90000'],
            'total_numbers' => ['required', 'integer', 'min:1', 'max:10000'],
            'draw_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'instagram_url' => ['nullable', 'url:https', 'max:255'],
            'title' => ['required', 'string', 'max:120'],
            'summary' => ['required', 'string', 'max:400'],
            'story' => ['required', 'string', 'max:6000'],
        ], [
            'price_cents.required' => 'Informe o preço do número.',
            'price_cents.min' => 'O preço mínimo é R$ 1,00.',
            'price_cents.*' => 'Informe um preço válido.',
            'max_per_order.*' => 'O máximo por compra deve ficar entre 1 e 200.',
            'reservation_minutes.*' => 'O tempo de reserva deve ficar entre 5 e 60 minutos.',
            'first_number.*' => 'O primeiro número deve ficar entre 0 e 90.000.',
            'total_numbers.*' => 'A quantidade de números deve ficar entre 1 e 10.000.',
            'draw_at.*' => 'Informe uma data e hora válidas.',
            'instagram_url.*' => 'Informe um link válido, começando com https://.',
            'title.*' => 'Informe o título (até 120 caracteres).',
            'summary.*' => 'Informe o resumo (até 400 caracteres).',
            'story.*' => 'Informe a história (até 6.000 caracteres).',
        ]);

        try {
            $pool->handle((int) $data['first_number'], (int) $data['total_numbers']);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['first_number' => $e->getMessage()]);
        }

        $settings->save([
            'raffle.price_cents' => $data['price_cents'],
            'raffle.max_per_order' => $data['max_per_order'],
            'raffle.reservation_minutes' => $data['reservation_minutes'],
            'raffle.first_number' => $data['first_number'],
            'raffle.total_numbers' => $data['total_numbers'],
            'raffle.sales_open' => $request->boolean('sales_open'),
            'raffle.draw_at' => $data['draw_at'] ? Carbon::createFromFormat('Y-m-d\TH:i', $data['draw_at'])?->format('Y-m-d H:i') : '',
            'raffle.instagram_url' => $data['instagram_url'] ?? '',
            'raffle.title' => $data['title'],
            'raffle.summary' => $data['summary'],
            'raffle.story' => str_replace("\r\n", "\n", $data['story']),
            'raffle.show_results' => $request->boolean('show_results'),
            'mural.enabled' => $request->boolean('mural_enabled'),
        ]);

        return to_route('admin.settings.edit')->with('status', 'Configurações salvas. O site já está atualizado.');
    }
}
