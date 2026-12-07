(() => {
    'use strict';

    const scriptUrl = document.currentScript.src;

    const risada = new Audio(
        new URL(
            '../../audio/santa-laugh.mp3',
            scriptUrl
        ).href
    );

    risada.preload = 'auto';
    risada.volume = 0.9;

    function pararRisada() {
        risada.pause();
        risada.currentTime = 0;
    }

    function reproduzirRisada() {

        const tema = document.documentElement
            .getAttribute('data-event-theme');

        if (tema !== 'natal') return;

        try {
            pararRisada();

            risada.play().catch(erro => {
                console.debug(
                    'Audio natalino indisponivel:',
                    erro.message
                );
            });

        } catch (erro) {
            console.debug(erro);
        }
    }

    document.addEventListener(
        'global-save-success',
        reproduzirRisada
    );

    document.addEventListener(
        'global-theme-changed',
        evento => {
            if (evento.detail.tema !== 'natal') {
                pararRisada();
            }
        }
    );

})();