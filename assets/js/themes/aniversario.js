
(() => {
    'use strict';

    const cores = [
        '#ef4444',
        '#facc15',
        '#3b82f6',
        '#a855f7',
        '#ec4899',
        '#22c55e',
        '#f97316',
        '#06b6d4'
    ];

    const aleatorio = (min, max) =>
        min + Math.random() * (max - min);

    const corAleatoria = () =>
        cores[Math.floor(Math.random() * cores.length)];

    window.EventThemes.register('aniversario', camada => {

        const movimentoReduzido = window.matchMedia(
            '(prefers-reduced-motion: reduce)'
        ).matches;

        if (movimentoReduzido) {
            return () => camada.replaceChildren();
        }

        const mobile = window.innerWidth < 600;
        const quantidadeBaloes = mobile ? 4 : 12;
        const quantidadeConfetes = mobile ? 12 : 30;
        const limiteConfetes = mobile ? 60 : 150;

        // Criar baloes flutuantes

        for (let i = 0; i < quantidadeBaloes; i++) {

            const balao = document.createElement('div');

            balao.className =
                'event-particle event-balloon';

            balao.style.setProperty(
                '--balloon-color',
                corAleatoria()
            );

            balao.style.setProperty(
                '--balloon-size',
                `${aleatorio(35, mobile ? 50 : 85)}px`
            );

            // Distribuir pelas laterais da tela

            balao.style.left = i % 2 === 0
                ? `${aleatorio(1, 10)}%`
                : `${aleatorio(86, 94)}%`;

            balao.style.animationDuration =
                `${aleatorio(16, 30)}s`;

            balao.style.animationDelay =
                `${-aleatorio(0, 25)}s`;

            camada.appendChild(balao);
        }

        // Criar chuva de confetes

        function criarConfetes() {

            if (document.hidden) return;

            const existentes = camada.querySelectorAll(
                '.event-confetti'
            ).length;

            const quantidade = Math.min(
                quantidadeConfetes,
                limiteConfetes - existentes
            );

            const fragmento =
                document.createDocumentFragment();

            for (let i = 0; i < quantidade; i++) {

                const confete = document.createElement('span');

                confete.className =
                    'event-particle event-confetti';

                confete.style.left =
                    `${aleatorio(0, 100)}%`;

                confete.style.width =
                    `${aleatorio(4, 10)}px`;

                confete.style.height =
                    `${aleatorio(5, 13)}px`;

                confete.style.setProperty(
                    '--confetti-color',
                    corAleatoria()
                );

                confete.style.setProperty(
                    '--drift',
                    `${aleatorio(-150, 150)}px`
                );

                confete.style.setProperty(
                    '--rotation',
                    `${aleatorio(-1080, 1080)}deg`
                );

                confete.style.animationDuration =
                    `${aleatorio(4, 8)}s`;

                confete.style.animationDelay =
                    `${aleatorio(0, 1.5)}s`;

                confete.addEventListener(
                    'animationend',
                    () => confete.remove(),
                    { once: true }
                );

                fragmento.appendChild(confete);
            }

            camada.appendChild(fragmento);
        }

        criarConfetes();

        const intervalo = setInterval(
            criarConfetes,
            1800
        );

        // Limpeza completa ao trocar de tema

        return () => {
            clearInterval(intervalo);
            camada.replaceChildren();
        };

    });

})();
