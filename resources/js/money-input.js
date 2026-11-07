/*
 * Formatação de valores em reais nos campos marcados com data-money.
 *
 * Enquanto digita: "1500" → "1.500"   "1500,5" → "1.500,5"   "0005" → "5"
 * Ao sair do campo: "1.500" → "1.500,00"   "25,5" → "25,50"
 *
 * O servidor continua validando e convertendo (App\Support\Money); isto é
 * só para a pessoa ver o valor certo enquanto digita.
 */

const MAX_INTEGER_DIGITS = 9; // até R$ 999.999.999

/** Formata o texto enquanto a pessoa digita. Função pura (testável). */
export function formatMoneyTyping(value) {
    let text = String(value ?? '').replace(/[^\d,]/g, '');

    const commaIndex = text.indexOf(',');
    const hasComma = commaIndex !== -1;
    let integer = hasComma ? text.slice(0, commaIndex) : text;
    let decimals = hasComma ? text.slice(commaIndex + 1).replace(/,/g, '') : '';

    integer = integer.replace(/^0+(?=\d)/, '').slice(0, MAX_INTEGER_DIGITS);
    decimals = decimals.slice(0, 2);

    if (hasComma && integer === '') integer = '0';

    const grouped = integer.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

    return hasComma ? `${grouped},${decimals}` : grouped;
}

/** Completa os centavos ao sair do campo. Função pura (testável). */
export function finalizeMoney(value) {
    const typed = formatMoneyTyping(value);
    if (typed === '') return '';

    const [integer, decimals = ''] = typed.split(',');
    const cents = (decimals + '00').slice(0, 2);

    return `${integer || '0'},${cents}`;
}

/** "1.234,56" → 123456 */
export function moneyToCents(value) {
    const [integer, decimals = ''] = formatMoneyTyping(value).split(',');
    if (!integer) return null;

    return Number(integer.replace(/\./g, '')) * 100 + Number((decimals + '00').slice(0, 2));
}

/** Quantos dígitos/vírgulas existem antes da posição do cursor. */
function significantBefore(text, position) {
    return text.slice(0, position).replace(/[^\d,]/g, '').length;
}

/** Posição no texto novo depois de N dígitos/vírgulas (mantém o cursor no lugar). */
function positionAfter(text, count) {
    if (count === 0) return 0;

    let seen = 0;
    for (let i = 0; i < text.length; i++) {
        if (/[\d,]/.test(text[i]) && ++seen === count) return i + 1;
    }

    return text.length;
}

function handleInput(event) {
    const input = event.target;
    if (!(input instanceof HTMLInputElement) || !input.matches('[data-money]')) return;

    let raw = input.value;
    let caret = input.selectionStart ?? raw.length;

    // Quem digita "25.50" quer dizer 25,50: um ponto recém-digitado vira vírgula
    if (event.data === '.' && !raw.slice(0, caret - 1).includes(',') && !raw.slice(caret).includes(',')) {
        raw = raw.slice(0, caret - 1) + ',' + raw.slice(caret);
    }

    const count = significantBefore(raw, caret);
    const formatted = formatMoneyTyping(raw);

    if (formatted !== input.value) {
        input.value = formatted;
        const position = positionAfter(formatted, Math.min(count, formatted.replace(/[^\d,]/g, '').length));
        input.setSelectionRange(position, position);
    }
}

function handleBlur(event) {
    const input = event.target;
    if (!(input instanceof HTMLInputElement) || !input.matches('[data-money]')) return;

    input.value = finalizeMoney(input.value);
    input.dispatchEvent(new Event('change', { bubbles: true }));
}

/**
 * Liga a formatação por delegação de eventos: funciona também em campos
 * que aparecem depois (ex.: navegação do Livewire no painel).
 */
export function initMoneyInputs() {
    document.addEventListener('input', handleInput);
    document.addEventListener('focusout', handleBlur);
}
