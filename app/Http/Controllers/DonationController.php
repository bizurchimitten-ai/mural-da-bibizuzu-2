<?php

namespace App\Http\Controllers;

use App\Actions\Donations\CreateDonation;
use App\Http\Requests\StoreDonationRequest;
use App\Models\Donation;
use App\Services\MercadoPago\MercadoPagoException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class DonationController extends Controller
{
    public function store(StoreDonationRequest $request, CreateDonation $createDonation): RedirectResponse
    {
        try {
            $donation = $createDonation->handle($request->donationData());
        } catch (MercadoPagoException $e) {
            Log::error('Falha ao gerar Pix', ['error' => $e->getMessage()]);

            return back()
                ->withInput()
                ->withErrors(['payment' => 'Não conseguimos gerar o Pix agora. Tente de novo em alguns instantes.'])
                ->withFragment('doar');
        }

        return redirect()->route('donations.show', $donation);
    }

    /** Tela do Pix (QR + copia e cola), que vira "obrigado" quando o pagamento confirma. */
    public function show(Donation $donation): View
    {
        return view('public.donation', ['donation' => $donation]);
    }
}
