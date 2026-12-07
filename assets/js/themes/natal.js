
(() => {
    'use strict';



    const cores = [
        '#ef4444',
        '#22c55e',
        '#facc15',
        '#3b82f6',
        '#ffffff'
    ];

    window.EventThemes.register('natal', camada => {

        const movimentoReduzido = window.matchMedia(
            '(prefers-reduced-motion: reduce)'
        ).matches;



        // Cordao de luzes
        const luzes = document.createElement('div');

        luzes.className = 'event-christmas-lights';

        for (let i = 0; i < 40; i++) {
            const lampada = document.createElement('span');

            lampada.className = 'event-christmas-bulb';

            lampada.style.setProperty(
                '--bulb-color',
                cores[i % cores.length]
            );

            lampada.style.animationDelay =
                `${Math.random() * 3}s`;

            luzes.appendChild(lampada);
        }

        camada.appendChild(luzes);

        // Neve
        if (!movimentoReduzido) {

            const quantidade = window.innerWidth < 600
                ? 25
                : 60;

            const fragmento = document.createDocumentFragment();

            for (let i = 0; i < quantidade; i++) {

                const neve = document.createElement('span');
                const tamanho = 2 + Math.random() * 5;

                neve.className =
                    'event-particle event-snowflake';

                neve.style.width = `${tamanho}px`;
                neve.style.height = `${tamanho}px`;
                neve.style.left = `${Math.random() * 100}%`;

                neve.style.animationDuration =
                    `${8 + Math.random() * 12}s`;

                neve.style.animationDelay =
                    `${-Math.random() * 20}s`;

                neve.style.setProperty(
                    '--drift',
                    `${Math.random() * 160 - 80}px`
                );

                fragmento.appendChild(neve);
            }

            camada.appendChild(fragmento);
        }

        // Limpeza ao trocar de tema
        return () => {
            camada.replaceChildren();
        };

    });

})();
