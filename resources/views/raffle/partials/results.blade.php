<section id="resultados" class="scroll-mt-4 border-t border-camp-line bg-camp-card">
    <div class="mx-auto max-w-5xl px-5 py-14">
        <h2 class="font-display text-3xl font-semibold">Resultado do sorteio 🎉</h2>
        <p class="mt-1 text-camp-muted">Os ganhadores serão avisados pelo WhatsApp. Obrigada a todos que participaram!</p>

        <div class="mt-8 overflow-hidden rounded-2xl border border-camp-line">
            <table class="w-full text-left text-sm">
                <thead class="bg-camp-bg text-camp-muted">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Prêmio</th>
                        <th class="px-4 py-3 font-semibold">Número</th>
                        <th class="px-4 py-3 font-semibold">Ganhador(a)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-camp-line">
                    @foreach ($results as $prize)
                        <tr>
                            <td class="px-4 py-3">{{ $prize->title }}</td>
                            <td class="px-4 py-3 font-display text-lg font-semibold text-camp-rose">{{ str_pad((string) $prize->draw->number, strlen((string) $board['total']), '0', STR_PAD_LEFT) }}</td>
                            <td class="px-4 py-3">{{ $prize->draw->order?->public_name ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>
