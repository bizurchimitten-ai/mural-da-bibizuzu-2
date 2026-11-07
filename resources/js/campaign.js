import { initMasonry, refreshMasonry } from './masonry.js';
import { finalizeMoney, initMoneyInputs, moneyToCents } from './money-input.js';

initMoneyInputs();

/*
 * Interações da página pública. JavaScript puro, sem dependências:
 * tudo continua funcionando (de forma mais simples) se o JS falhar.
 */

// Copiar texto (chave Pix, link, código copia e cola)
document.querySelectorAll('[data-copy], [data-copy-target]').forEach((button) => {
    button.addEventListener('click', async () => {
        const target = button.dataset.copyTarget && document.querySelector(button.dataset.copyTarget);
        const text = target ? target.value : button.dataset.copy;
        const original = button.textContent;

        try {
            await navigator.clipboard.writeText(text);
        } catch {
            // Fallback para navegadores sem a Clipboard API (ou fora de HTTPS)
            if (target) {
                target.select();
                document.execCommand('copy');
            }
        }

        button.textContent = 'Copiado!';
        setTimeout(() => (button.textContent = original), 2000);
    });
});

// Botões de valor sugerido preenchem o campo "valor"
const amountInput = document.querySelector('#amount');
const amountButtons = document.querySelectorAll('[data-amount]');

const syncAmountButtons = () => {
    const cents = moneyToCents(amountInput.value);
    amountButtons.forEach((b) => b.toggleAttribute('data-active', cents === Number(b.dataset.amount) * 100));
};

amountButtons.forEach((button) => {
    button.addEventListener('click', () => {
        amountInput.value = finalizeMoney(button.dataset.amount);
        syncAmountButtons();
    });
});
amountInput?.addEventListener('input', syncAmountButtons);
if (amountInput) syncAmountButtons();

// "Doar anonimamente" desativa o campo de nome
const anonToggle = document.querySelector('[data-anon-toggle]');
const nameInput = document.querySelector('#donor_name');
const syncAnon = () => {
    if (!anonToggle || !nameInput) return;
    nameInput.disabled = anonToggle.checked;
    nameInput.placeholder = anonToggle.checked ? 'Você vai aparecer como "Anônimo"' : 'Como quer aparecer no mural';
};
anonToggle?.addEventListener('change', syncAnon);
syncAnon();

// Contador de caracteres da mensagem
document.querySelectorAll('[data-counter-for]').forEach((counter) => {
    const field = document.getElementById(counter.dataset.counterFor);
    const update = () => (counter.textContent = `${field.value.length}/${field.maxLength}`);
    field.addEventListener('input', update);
    update();
});

// Evita duplo envio do formulário
document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', () => {
        const submit = form.querySelector('[data-submit]');
        if (submit) {
            submit.disabled = true;
            submit.textContent = 'Gerando Pix…';
        }
    });
});

// Letreiro: no celular não existe "passar o mouse", então um toque pausa/retoma
document.querySelectorAll('[data-marquee]').forEach((marquee) => {
    marquee.addEventListener('click', () => marquee.toggleAttribute('data-paused'));
});

// Abas do mural (Mais recentes / Maiores doações)
const tabs = document.querySelectorAll('[data-tab]');
const showTab = (name) => {
    tabs.forEach((tab) => {
        const active = tab.dataset.tab === name;
        tab.setAttribute('aria-selected', String(active));
        tab.classList.toggle('bg-camp-card', active);
        tab.classList.toggle('shadow-sm', active);
        tab.classList.toggle('text-camp-muted', !active);
    });
    document.querySelectorAll('[data-panel]').forEach((panel) => (panel.hidden = panel.dataset.panel !== name));
    refreshMasonry(); // a aba que apareceu agora pode ser organizada (escondida não tem altura)
};
tabs.forEach((tab) => tab.addEventListener('click', () => showTab(tab.dataset.tab)));
initMasonry();
if (tabs.length) showTab('recentes');

// Tela do Pix: contagem regressiva + consulta do status
const statusBox = document.querySelector('[data-status-url]');

if (statusBox) {
    const checkStatus = async () => {
        try {
            const response = await fetch(statusBox.dataset.statusUrl, { headers: { Accept: 'application/json' } });
            if (!response.ok) return;
            const { status } = await response.json();
            if (status !== statusBox.dataset.currentStatus) {
                window.location.reload(); // o servidor mostra "obrigada" ou "expirou"
            }
        } catch {
            // sem internet por um instante: tenta de novo no próximo ciclo
        }
    };

    setInterval(checkStatus, 4000);
    document.addEventListener('visibilitychange', () => {
        // Quem volta do app do banco vê a confirmação na hora
        if (document.visibilityState === 'visible') checkStatus();
    });

    const countdown = document.querySelector('[data-expires-at]');
    if (countdown?.dataset.expiresAt) {
        const expiresAt = new Date(countdown.dataset.expiresAt).getTime();
        const tick = () => {
            const seconds = Math.max(0, Math.round((expiresAt - Date.now()) / 1000));
            const mm = String(Math.floor(seconds / 60)).padStart(2, '0');
            const ss = String(seconds % 60).padStart(2, '0');
            countdown.textContent = `${mm}:${ss}`;
            if (seconds === 0) checkStatus();
        };
        tick();
        setInterval(tick, 1000);
    }
}
