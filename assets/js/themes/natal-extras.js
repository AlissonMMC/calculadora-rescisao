
(() => {
    'use strict';
const scriptUrl = document.currentScript.src;

    let intervaloTreno = null;
    let intervaloCards = null;
    let treno = null;

    const cardsDecorados = new Map();

    const cores = [
        '#e34b4b',
        '#e6bd4b',
        '#4ca66a',
        '#4d8fd6',
        '#e34b4b',
        '#e6bd4b',
        '#4ca66a',
        '#4d8fd6',
        '#e34b4b'
    ];

    const seletores = [
        '.login-brand',
        '.login-form',
        'main .stat-card',
        'main .filter-card',
        'main .history-card',
        'main .panel',
        'main .card',
        'main .mode-card',
        'main .mode-option',
        'main .result-box',
        'main .form-section',
        'main .theme-card',
        '#calculatorScreen .result-box',
        '#modeScreen .mode-card',
        '#modeScreen .mode-option'
    ].join(', ');

    function decorarCards() {

        if (document.hidden) return;

        for (const [card, luzes] of cardsDecorados) {
            if (!card.isConnected) {
                luzes.remove();
                card.classList.remove('event-decorated-card');
                cardsDecorados.delete(card);
            }
        }

        const cards = document.querySelectorAll(seletores);

        cards.forEach((card, cardIndex) => {

            if (!card.getClientRects().length) return;
            if (cardsDecorados.has(card)) return;

            if (card.closest(
                '.global-sidebar, .global-topbar, .global-mobilebar'
            )) return;

            if (getComputedStyle(card).position === 'static') {
                card.classList.add('event-decorated-card');
            }

            const luzes = document.createElement('div');

            luzes.className = 'event-card-lights';
            luzes.setAttribute('aria-hidden', 'true');

            cores.forEach((cor, index) => {

                const lampada = document.createElement('span');

                lampada.style.setProperty('--bulb-color', cor);

                lampada.style.setProperty(
                    '--bulb-delay',
                    `${((index + cardIndex * 2) * .13) % 1.15}s`
                );

                luzes.appendChild(lampada);
            });

            card.appendChild(luzes);

            cardsDecorados.set(card, luzes);
        });
    }

    function lancarTreno() {

        if (!treno || document.hidden) return;

        if (window.matchMedia(
            '(prefers-reduced-motion: reduce)'
        ).matches) return;

        treno.classList.remove('is-flying');

        void treno.offsetWidth;

        treno.classList.add('is-flying');
    }

    function iniciar() {

        if (intervaloCards !== null) return;

        const camada = document.getElementById(
            'global-event-effects'
        );

        if (!camada) return;

        treno = document.createElement('div');

        treno.className = 'event-santa-sleigh';
        treno.setAttribute('aria-hidden', 'true');

        const imagem = document.createElement('img');

imagem.src = new URL(
    '../../images/papai-noel-treno-renas.png',
    scriptUrl
).href;

imagem.alt = '';
imagem.draggable = false;

treno.appendChild(imagem);

        camada.prepend(treno);

        decorarCards();

        intervaloCards = setInterval(decorarCards, 2000);

        intervaloTreno = setInterval(lancarTreno, 15000);
    }

    function limpar() {

        clearInterval(intervaloTreno);
        clearInterval(intervaloCards);

        intervaloTreno = null;
        intervaloCards = null;

        if (treno) {
            treno.remove();
            treno = null;
        }

        for (const [card, luzes] of cardsDecorados) {
            luzes.remove();
            card.classList.remove('event-decorated-card');
        }

        cardsDecorados.clear();
    }

    function sincronizar() {

        const tema = document.documentElement.getAttribute(
            'data-event-theme'
        );

        if (tema === 'natal') {
            iniciar();
        } else {
            limpar();
        }
    }

    document.addEventListener(
        'global-theme-changed',
        sincronizar
    );

    sincronizar();

})();
