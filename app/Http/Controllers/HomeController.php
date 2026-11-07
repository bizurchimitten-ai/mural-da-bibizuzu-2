<?php

namespace App\Http\Controllers;

use App\Models\Donation;
use App\Support\Campaign;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Campaign $campaign): View
    {
        return view('public.home', [
            'campaign' => $campaign,
            'recent' => Donation::query()->onWall()->mostRecent()
                ->paginate(12, pageName: 'pagina')
                ->fragment('mural'),
            'biggest' => Donation::query()->onWall()->biggest()->limit(10)->get(),
        ]);
    }
}
