/*
 * Mural em "masonry": cards de alturas diferentes encaixados sem buracos.
 *
 * Cada card vai, na ordem, para a coluna mais baixa naquele momento. Assim
 * a primeira linha mostra 1º, 2º e 3º lado a lado (importante no ranking de
 * maiores doações), e a ordem segue aproximadamente da esquerda para a
 * direita, de cima para baixo.
 *
 * Sem JavaScript, o container continua sendo a grade do Tailwind (fallback).
 * Os breakpoints abaixo são os mesmos de "sm:grid-cols-2 lg:grid-cols-3".
 */

const GAP_PX = 16; // gap-4

function columnCount() {
    if (window.matchMedia('(min-width: 64rem)').matches) return 3; // lg
    if (window.matchMedia('(min-width: 40rem)').matches) return 2; // sm

    return 1;
}

function layout(container) {
    // Container escondido (aba inativa) não tem altura para medir: fica para quando aparecer
    if (container.offsetParent === null) return;

    const columns = columnCount();
    if (container.dataset.masonryColumns === String(columns) && !container.dataset.masonryDirty) return;

    const cards = container._masonryCards;

    if (columns === 1) {
        container.replaceChildren(...cards);
        container.style.cssText = '';
    } else {
        const cols = Array.from({ length: columns }, () => {
            const col = document.createElement('div');
            col.style.cssText = `display:flex;flex-direction:column;gap:${GAP_PX}px;flex:1 1 0;min-width:0`;
            return col;
        });
        const heights = new Array(columns).fill(0);

        container.style.cssText = `display:flex;align-items:flex-start;gap:${GAP_PX}px`;
        container.replaceChildren(...cols);

        for (const card of cards) {
            // Coluna mais baixa; em empate, a mais à esquerda
            const target = heights.indexOf(Math.min(...heights));
            cols[target].append(card);
            heights[target] += card.offsetHeight + GAP_PX;
        }
    }

    container.dataset.masonryColumns = String(columns);
    delete container.dataset.masonryDirty;
}

function layoutAll(force = false) {
    document.querySelectorAll('[data-masonry]').forEach((container) => {
        if (force) container.dataset.masonryDirty = '1';
        layout(container);
    });
}

export function initMasonry() {
    const containers = document.querySelectorAll('[data-masonry]');
    if (!containers.length) return;

    // Guarda a ordem original dos cards (vinda do servidor) antes de mexer no DOM
    containers.forEach((container) => (container._masonryCards = [...container.children]));

    layoutAll();

    // As fontes mudam a altura dos textos: refaz quando terminarem de carregar
    document.fonts?.ready.then(() => layoutAll(true));

    let timer;
    window.addEventListener('resize', () => {
        clearTimeout(timer);
        timer = setTimeout(() => layoutAll(), 150);
    });
}

/** Chamar quando um container que estava escondido aparece (troca de aba). */
export function refreshMasonry() {
    layoutAll();
}
