import { initMoneyInputs } from './money-input.js';

initMoneyInputs();

/*
 * Sorteador (painel): os números "rodam" por alguns segundos e param no
 * resultado que o servidor já sorteou e gravou. A animação é só visual.
 */
function revealDraw() {
    const el = document.querySelector('[data-draw-reveal]');
    if (!el || el.dataset.drawAnimate !== '1' || el.dataset.drawDone) return;
    el.dataset.drawDone = '1';

    const final = el.dataset.drawReveal;
    const digits = Number(el.dataset.drawDigits) || final.length;
    const max = 10 ** digits - 1;
    const winner = document.querySelector('[data-draw-winner]');
    const start = performance.now();
    const duration = 3500;

    const tick = (now) => {
        const progress = (now - start) / duration;
        if (progress >= 1) {
            el.textContent = final;
            winner?.classList.remove('opacity-0');
            return;
        }
        el.textContent = String(Math.floor(Math.random() * max) + 1).padStart(digits, '0');
        setTimeout(() => requestAnimationFrame(tick), 40 + progress * progress * 260);
    };
    requestAnimationFrame(tick);
}

revealDraw();
document.addEventListener('livewire:navigated', revealDraw);
