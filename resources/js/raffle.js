/*
 * Página da ação solidária: grade de números, seleção, compra aleatória e checkout.
 *
 * O estado da grade vem do servidor como uma letra por número
 * (a = disponível, r = reservado, s = vendido) e é atualizado a cada 10s.
 */

const dataEl = document.getElementById('raffle-data');
const data = dataEl ? JSON.parse(dataEl.textContent) : null;

const money = (cents) => (cents / 100).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });

// ---------------------------------------------------------------------------
// Prêmios: mostra os primeiros e um botão "ver todos"
// ---------------------------------------------------------------------------
const extraPrizes = document.querySelectorAll('[data-prize-extra]');
const prizesToggle = document.querySelector('[data-prizes-toggle]');
if (extraPrizes.length && prizesToggle) {
    extraPrizes.forEach((el) => (el.hidden = true));
    prizesToggle.closest('[data-prizes-toggle-wrap]').hidden = false;
    prizesToggle.addEventListener('click', () => {
        extraPrizes.forEach((el) => (el.hidden = false));
        prizesToggle.closest('[data-prizes-toggle-wrap]').hidden = true;
    });
}

// ---------------------------------------------------------------------------
// Máscara de telefone: (53) 99999-8888
// ---------------------------------------------------------------------------
document.querySelectorAll('[data-phone]').forEach((input) => {
    const format = () => {
        const d = input.value.replace(/\D/g, '').replace(/^55(?=\d{10,11}$)/, '').slice(0, 11);
        if (d.length <= 2) input.value = d ? `(${d}` : '';
        else if (d.length <= 6) input.value = `(${d.slice(0, 2)}) ${d.slice(2)}`;
        else if (d.length <= 10) input.value = `(${d.slice(0, 2)}) ${d.slice(2, 6)}-${d.slice(6)}`;
        else input.value = `(${d.slice(0, 2)}) ${d.slice(2, 7)}-${d.slice(7)}`;
    };
    input.addEventListener('input', format);
    format();
});

if (data && data.salesOpen) {
    initRaffle(data);
}

function initRaffle(data) {
    let state = data.state;
    const first = data.first;
    const total = () => state.length;
    const last = () => first + state.length - 1;
    const digits = String(first + data.state.length - 1).length;
    const label = (n) => String(n).padStart(digits, '0');

    const selected = new Set();
    let page = 0;
    let onlyAvailable = false;

    const root = document.querySelector('[data-raffle]');
    const grid = root.querySelector('[data-grid]');
    const pages = root.querySelector('[data-pages]');
    const notice = root.querySelector('[data-notice]');
    const bar = document.querySelector('[data-selection-bar]');
    const dialog = document.getElementById('checkout');

    const statusOf = (n) => state[n - first];
    // Sobra pequena no fim (ex.: só o 3000) entra na faixa anterior (2900–3000)
    const pageCount = () => {
        const rest = total() % data.pageSize;
        const pages = Math.ceil(total() / data.pageSize);
        return rest > 0 && rest <= 10 && pages > 1 ? pages - 1 : pages;
    };
    const pageRange = (p) => {
        const from = first + p * data.pageSize;
        const to = p === pageCount() - 1 ? last() : Math.min(last(), from + data.pageSize - 1);
        return [from, to];
    };
    const pageOf = (n) => Math.min(pageCount() - 1, Math.floor((n - first) / data.pageSize));

    // ---- avisos --------------------------------------------------------------
    let noticeTimer;
    const showNotice = (text) => {
        notice.textContent = text;
        notice.classList.remove('hidden');
        clearTimeout(noticeTimer);
        noticeTimer = setTimeout(() => notice.classList.add('hidden'), 6000);
    };

    // ---- faixas (1–100, 101–200…) ------------------------------------------
    function renderPages() {
        pages.replaceChildren();
        for (let p = 0; p < pageCount(); p++) {
            const [from, to] = pageRange(p);
            const free = state.slice(from - first, to - first + 1).split('').filter((c) => c === 'a').length;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.setAttribute('role', 'tab');
            btn.setAttribute('aria-selected', String(p === page));
            btn.className = `shrink-0 rounded-full px-3 py-1.5 text-xs font-semibold ring-1 ${
                p === page ? 'bg-camp-ink text-white ring-camp-ink' : 'bg-white text-camp-ink ring-camp-line hover:ring-camp-rose'
            }`;
            btn.innerHTML = `${label(from)}–${label(to)} <span class="${p === page ? 'text-white/70' : 'text-camp-muted'}">(${free})</span>`;
            btn.addEventListener('click', () => {
                page = p;
                render();
            });
            pages.append(btn);
        }
        // Centraliza a faixa ativa rolando SÓ a fileira de faixas (scrollIntoView rolaria a página inteira)
        const active = pages.querySelector('[aria-selected="true"]');
        if (active) pages.scrollLeft = active.offsetLeft - pages.clientWidth / 2 + active.clientWidth / 2;
    }

    // ---- grade -----------------------------------------------------------------
    function styleButton(btn, n) {
        const status = statusOf(n);
        const base = 'h-11 rounded-lg border text-sm font-semibold tabular-nums transition';
        btn.disabled = false;
        btn.removeAttribute('aria-pressed');

        if (selected.has(n)) {
            btn.className = `${base} border-camp-rose bg-camp-rose text-white`;
            btn.setAttribute('aria-pressed', 'true');
            btn.setAttribute('aria-label', `Número ${n}, selecionado`);
        } else if (status === 'a') {
            btn.className = `${base} border-camp-line bg-white hover:border-camp-rose hover:text-camp-rose`;
            btn.setAttribute('aria-pressed', 'false');
            btn.setAttribute('aria-label', `Número ${n}, disponível`);
        } else {
            btn.disabled = true;
            btn.className = `${base} cursor-not-allowed ${
                status === 'r' ? 'border-amber-200 bg-amber-100 text-amber-800' : 'border-transparent bg-camp-line/70 text-camp-muted line-through'
            }`;
            btn.setAttribute('aria-label', `Número ${n}, ${status === 'r' ? 'reservado' : 'vendido'}`);
        }
    }

    function render() {
        renderPages();
        grid.replaceChildren();
        const [from, to] = pageRange(page);

        for (let n = from; n <= to; n++) {
            const status = statusOf(n);
            if (onlyAvailable && status !== 'a' && !selected.has(n)) continue;

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.dataset.number = n;
            btn.textContent = label(n);
            styleButton(btn, n);
            grid.append(btn);
        }

        if (!grid.children.length) {
            const empty = document.createElement('p');
            empty.className = 'col-span-full py-6 text-center text-sm text-camp-muted';
            empty.textContent = 'Nenhum número disponível nesta faixa.';
            grid.append(empty);
        }

        renderBar();
    }

    grid.addEventListener('click', (event) => {
        const btn = event.target.closest('button[data-number]');
        if (!btn || btn.disabled) return;
        const n = Number(btn.dataset.number);

        if (selected.has(n)) {
            selected.delete(n);
        } else {
            if (selected.size >= data.max) {
                showNotice(`Você pode comprar até ${data.max} números por vez.`);
                return;
            }
            selected.add(n);
        }
        styleButton(btn, n);
        renderBar();
    });

    // ---- barra fixa da seleção --------------------------------------------------
    function renderBar() {
        const count = selected.size;
        bar.classList.toggle('hidden', count === 0);
        bar.querySelector('[data-selection-count]').textContent = count;
        bar.querySelector('[data-selection-total]').textContent = money(count * data.priceCents);
        bar.querySelector('[data-selection-list]').textContent = [...selected].sort((a, b) => a - b).map(label).join(', ');
        document.body.style.paddingBottom = count ? '5rem' : '';
    }

    bar.querySelector('[data-selection-clear]').addEventListener('click', () => {
        selected.clear();
        render();
    });
    bar.querySelector('[data-selection-buy]').addEventListener('click', () => openCheckout('numbers'));

    // ---- filtros ---------------------------------------------------------------
    root.querySelector('[data-only-available]').addEventListener('change', (e) => {
        onlyAvailable = e.target.checked;
        render();
    });

    root.querySelector('[data-goto]').addEventListener('submit', (e) => {
        e.preventDefault();
        const input = e.target.querySelector('input');
        const n = Number(input.value);
        if (!Number.isInteger(n) || n < first || n > last()) {
            showNotice(`Digite um número entre ${first} e ${last()}.`);
            return;
        }
        page = pageOf(n);
        onlyAvailable = false;
        root.querySelector('[data-only-available]').checked = false;
        render();
        const btn = grid.querySelector(`[data-number="${n}"]`);
        btn?.focus();
        btn?.classList.add('ring-2', 'ring-camp-ink', 'ring-offset-2');
        if (statusOf(n) !== 'a') showNotice(`O número ${label(n)} já está ${statusOf(n) === 'r' ? 'reservado' : 'vendido'}.`);
    });

    // ---- compra aleatória ------------------------------------------------------
    const randomInput = document.querySelector('[data-random-count]');
    const randomTotal = document.querySelector('[data-random-total]');
    const available = () => state.split('').filter((c) => c === 'a').length;
    const clampRandom = () => {
        const max = Math.max(1, Math.min(data.max, available()));
        let v = Math.round(Number(randomInput.value) || 1);
        v = Math.min(Math.max(v, 1), max);
        randomInput.value = v;
        randomTotal.textContent = money(v * data.priceCents);
        return v;
    };
    document.querySelector('[data-random-minus]').addEventListener('click', () => {
        randomInput.value = Number(randomInput.value) - 1;
        clampRandom();
    });
    document.querySelector('[data-random-plus]').addEventListener('click', () => {
        randomInput.value = Number(randomInput.value) + 1;
        clampRandom();
    });
    randomInput.addEventListener('change', clampRandom);
    document.querySelector('[data-random-buy]').addEventListener('click', () => openCheckout('random', clampRandom()));
    clampRandom();

    // ---- checkout --------------------------------------------------------------
    function openCheckout(mode, randomCount = 0) {
        const hidden = dialog.querySelector('[data-checkout-hidden]');
        const numbersBox = dialog.querySelector('[data-checkout-numbers]');
        hidden.replaceChildren();
        numbersBox.replaceChildren();

        let quantity;
        if (mode === 'numbers') {
            const list = [...selected].sort((a, b) => a - b);
            if (!list.length) return;
            quantity = list.length;
            list.forEach((n) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'numbers[]';
                input.value = n;
                hidden.append(input);

                const chip = document.createElement('span');
                chip.className = 'rounded-md bg-camp-rose px-2 py-0.5 text-sm font-semibold text-white tabular-nums';
                chip.textContent = label(n);
                numbersBox.append(chip);
            });
            dialog.querySelector('[data-checkout-summary]').textContent = `${quantity} número(s) escolhido(s):`;
        } else {
            quantity = randomCount;
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'random_count';
            input.value = randomCount;
            hidden.append(input);
            dialog.querySelector('[data-checkout-summary]').textContent = `${randomCount} número(s) aleatório(s). Você vê quais foram sorteados para você logo após gerar o Pix.`;
        }

        dialog.querySelector('[data-checkout-total]').textContent = money(quantity * data.priceCents);
        const submit = dialog.querySelector('[data-submit]');
        submit.textContent = `Gerar Pix · ${money(quantity * data.priceCents)}`;
        submit.disabled = false;
        dialog.showModal();
        dialog.querySelector('#buyer_name')?.focus();
    }

    dialog.querySelectorAll('[data-checkout-close]').forEach((el) => el.addEventListener('click', () => dialog.close()));
    dialog.addEventListener('click', (e) => {
        if (e.target === dialog) dialog.close(); // clique fora do formulário
    });

    // ---- atualização ao vivo ---------------------------------------------------
    const soldCount = document.querySelector('[data-sold-count]');
    const soldPercent = document.querySelector('[data-sold-percent]');
    const soldBar = document.querySelector('[data-sold-bar]');
    const availableCount = document.querySelector('[data-available-count]');

    async function refresh() {
        try {
            const res = await fetch(data.boardUrl, { headers: { Accept: 'application/json' } });
            if (!res.ok) return;
            const board = await res.json();
            if (!board.sales_open) {
                window.location.reload();
                return;
            }
            if (board.state === state) return;
            state = board.state;

            const lost = [...selected].filter((n) => statusOf(n) !== 'a');
            lost.forEach((n) => selected.delete(n));
            if (lost.length) {
                showNotice(`${lost.map(label).join(', ')} ${lost.length === 1 ? 'foi reservado' : 'foram reservados'} por outra pessoa e ${lost.length === 1 ? 'saiu' : 'saíram'} da sua seleção.`);
            }

            const pct = board.total ? Math.round((board.sold / board.total) * 1000) / 10 : 0;
            if (soldCount) soldCount.textContent = board.sold;
            if (soldPercent) soldPercent.textContent = pct.toLocaleString('pt-BR', { minimumFractionDigits: 1 });
            if (soldBar) soldBar.style.width = `${Math.max(2, pct)}%`;
            if (availableCount) availableCount.textContent = board.available;

            if (!dialog.open) render();
            clampRandom();
        } catch {
            // sem internet por um instante: tenta no próximo ciclo
        }
    }

    setInterval(refresh, 10000);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') refresh();
    });

    // ---- volta do servidor com erro ---------------------------------------------
    const taken = new Set(data.taken || []);
    (data.oldNumbers || []).forEach((n) => {
        if (!taken.has(n) && statusOf(n) === 'a') selected.add(n);
    });
    if (selected.size) page = pageOf(Math.min(...selected));

    render();

    if (data.reopenCheckout) {
        if (data.oldRandom > 0) {
            randomInput.value = data.oldRandom;
            openCheckout('random', clampRandom());
        } else if (selected.size) {
            openCheckout('numbers');
        }
    }
}
