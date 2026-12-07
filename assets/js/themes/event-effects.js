(() => {
    'use strict';

    const temas = new Map();

    let temaAtivo = null;
    let camada = null;
    let limparEfeitos = null;

    function removerTema() {
        if (typeof limparEfeitos === 'function') {
            limparEfeitos();
        }

        limparEfeitos = null;

        if (camada) {
            camada.remove();
            camada = null;
        }

        temaAtivo = null;
    }

    function aplicarTema(tema) {
        if (tema === temaAtivo) return;

        removerTema();

        if (tema === 'padrao' || !temas.has(tema)) {
            return;
        }

        camada = document.createElement('div');
        camada.id = 'global-event-effects';
        camada.setAttribute('aria-hidden', 'true');
        camada.dataset.event = tema;

        document.body.appendChild(camada);

        temaAtivo = tema;
        limparEfeitos = temas.get(tema)(camada);
    }

    window.EventThemes = {
        register(nome, iniciar) {
            temas.set(nome, iniciar);

            const atual = document.documentElement
                .getAttribute('data-event-theme');

            if (atual === nome) {
                aplicarTema(nome);
            }
        }
    };

    document.addEventListener(
        'global-theme-changed',
        evento => aplicarTema(evento.detail.tema)
    );

})();
(() => {
    'use strict';

    const temas = new Map();

    let temaAtivo = null;
    let camada = null;
    let limparEfeitos = null;

    function removerTema() {
        if (typeof limparEfeitos === 'function') {
            limparEfeitos();
        }

        limparEfeitos = null;

        if (camada) {
            camada.remove();
            camada = null;
        }

        temaAtivo = null;
    }

    function aplicarTema(tema) {
        if (tema === temaAtivo) return;

        removerTema();

        if (tema === 'padrao' || !temas.has(tema)) {
            return;
        }

        camada = document.createElement('div');
        camada.id = 'global-event-effects';
        camada.setAttribute('aria-hidden', 'true');
        camada.dataset.event = tema;

        document.body.appendChild(camada);

        temaAtivo = tema;
        limparEfeitos = temas.get(tema)(camada);
    }

    window.EventThemes = {
        register(nome, iniciar) {
            temas.set(nome, iniciar);

            const atual = document.documentElement
                .getAttribute('data-event-theme');

            if (atual === nome) {
                aplicarTema(nome);
            }
        }
    };

    document.addEventListener(
        'global-theme-changed',
        evento => aplicarTema(evento.detail.tema)
    );

})();