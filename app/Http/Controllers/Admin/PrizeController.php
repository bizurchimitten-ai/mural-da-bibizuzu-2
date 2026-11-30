<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Prize;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PrizeController extends Controller
{
    public function index(): View
    {
        return view('admin.prizes.index', ['prizes' => Prize::ordered()->with('draw')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $prize = Prize::create([...$data, 'position' => Prize::nextPosition()]);
        $this->saveImage($request, $prize);

        return to_route('admin.prizes.index')->with('status', "Prêmio \"{$prize->title}\" adicionado.");
    }

    public function edit(Prize $prize): View
    {
        return view('admin.prizes.edit', ['prize' => $prize]);
    }

    public function update(Request $request, Prize $prize): RedirectResponse
    {
        $prize->update($this->validated($request));

        if ($request->boolean('remove_image')) {
            $this->deleteImage($prize);
        }
        $this->saveImage($request, $prize);

        return to_route('admin.prizes.index')->with('status', 'Prêmio atualizado.');
    }

    public function destroy(Prize $prize): RedirectResponse
    {
        $this->deleteImage($prize);
        $prize->delete();
        Prize::normalizePositions();

        return to_route('admin.prizes.index')->with('status', 'Prêmio removido.');
    }

    /** Sobe ou desce uma posição na ordem do sorteio. */
    public function move(Request $request, Prize $prize): RedirectResponse
    {
        Prize::normalizePositions();
        $prize->refresh();

        $target = $request->input('direction') === 'up' ? $prize->position - 1 : $prize->position + 1;
        $other = Prize::query()->where('position', $target)->first();

        if ($other) {
            $other->update(['position' => $prize->position]);
            $prize->update(['position' => $target]);
        }

        return to_route('admin.prizes.index')->withFragment("premio-{$prize->id}");
    }

    /** @return array{title: string, description: ?string} */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'title.*' => 'Informe o nome do prêmio (até 160 caracteres).',
            'description.*' => 'A descrição pode ter até 500 caracteres.',
            'image.image' => 'O arquivo precisa ser uma imagem.',
            'image.mimes' => 'Use uma foto JPG, PNG ou WEBP.',
            'image.max' => 'A foto pode ter até 4 MB.',
        ]);

        return ['title' => (string) $data['title'], 'description' => $data['description'] ?? null];
    }

    private function saveImage(Request $request, Prize $prize): void
    {
        $file = $request->file('image');

        if (! $file instanceof UploadedFile) {
            return;
        }

        $this->deleteImage($prize);
        $path = $file->store('prizes', 'uploads');
        $prize->update(['image_path' => $path ?: null]);
    }

    private function deleteImage(Prize $prize): void
    {
        if ($prize->image_path) {
            Storage::disk('uploads')->delete($prize->image_path);
            $prize->update(['image_path' => null]);
        }
    }
}
