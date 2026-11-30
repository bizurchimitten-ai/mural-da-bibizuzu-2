<?php

namespace App\Http\Controllers\Raffle;

use App\Http\Controllers\Controller;
use App\Models\Prize;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrizeImageController extends Controller
{
    public function __invoke(Prize $prize): StreamedResponse
    {
        $disk = Storage::disk('uploads');

        abort_if($prize->image_path === null || ! $disk->exists($prize->image_path), 404);

        return $disk->response($prize->image_path, headers: [
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }
}
