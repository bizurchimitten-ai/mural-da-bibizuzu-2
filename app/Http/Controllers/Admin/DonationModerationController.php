<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DonationStatus;
use App\Http\Controllers\Controller;
use App\Models\Donation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DonationModerationController extends Controller
{
    /** Filtros disponíveis na tela (chave da URL → rótulo). */
    public const FILTERS = [
        'confirmadas' => 'Confirmadas',
        'revisar' => 'Ocultadas pelo filtro',
        'ocultas' => 'Todas as ocultas',
        'pendentes' => 'Aguardando pagamento',
        'expiradas' => 'Expiradas',
        'estornadas' => 'Estornadas',
        'todas' => 'Todas',
    ];

    public function index(Request $request): View
    {
        $filter = array_key_exists($request->query('filtro'), self::FILTERS) ? $request->query('filtro') : 'confirmadas';
        $search = trim((string) $request->query('busca'));

        $donations = Donation::query()
            ->when($filter === 'confirmadas', fn ($q) => $q->where('status', DonationStatus::Approved))
            ->when($filter === 'revisar', fn ($q) => $q->where('hidden_reason', Donation::HIDDEN_AUTO)->whereNotNull('hidden_at'))
            ->when($filter === 'ocultas', fn ($q) => $q->whereNotNull('hidden_at'))
            ->when($filter === 'pendentes', fn ($q) => $q->where('status', DonationStatus::Pending))
            ->when($filter === 'expiradas', fn ($q) => $q->where('status', DonationStatus::Expired))
            ->when($filter === 'estornadas', fn ($q) => $q->where('status', DonationStatus::Refunded))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%';
                $q->where(fn ($q) => $q
                    ->where('donor_name', 'like', $like)
                    ->orWhere('message', 'like', $like)
                    ->orWhere('payer_email', 'like', $like)
                    ->orWhere('mp_payment_id', $search));
            })
            ->orderByRaw('coalesce(approved_at, created_at) desc')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.donations.index', [
            'donations' => $donations,
            'filter' => $filter,
            'search' => $search,
            'toReview' => static::pendingReviewCount(),
        ]);
    }

    public function hide(Donation $donation): RedirectResponse
    {
        $donation->hide(Donation::HIDDEN_MANUAL);

        return back()->with('status', 'Mensagem ocultada do mural.');
    }

    public function unhide(Donation $donation): RedirectResponse
    {
        $donation->unhide();

        return back()->with('status', 'Mensagem liberada no mural.');
    }

    /** Mensagens confirmadas que o filtro escondeu e ainda não foram revisadas. */
    public static function pendingReviewCount(): int
    {
        return Donation::query()
            ->where('status', DonationStatus::Approved)
            ->where('hidden_reason', Donation::HIDDEN_AUTO)
            ->whereNotNull('hidden_at')
            ->count();
    }
}
