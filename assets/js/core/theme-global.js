(() => {
    'use strict';

    const script = document.currentScript;

    const apiUrl = new URL(
        '../../../api/tema_global.php',
        script.src
    );

    const temasPermitidos = [
        'padrao',
        'natal',
        'aniversario',
        'reveillon'
    ];

    let temaAtual = null;
    let consultando = false;

    function aplicarTema(tema) {
        if (!temasPermitidos.includes(tema)) return;
        if (tema === temaAtual) return;

        const temaAnterior = temaAtual;

        temaAtual = tema;

        document.documentElement.setAttribute(
            'data-event-theme',
            tema
        );

        document.dispatchEvent(
            new CustomEvent('global-theme-changed', {
                detail: {
                    tema,
                    temaAnterior
                }
            })
        );
    }

    async function sincronizarTema() {
        if (consultando) return;

        consultando = true;

        try {
            const resposta = await fetch(apiUrl, {
                credentials: 'same-origin',
                cache: 'no-store'
            });

            if (!resposta.ok) return;

            const dados = await resposta.json();

            if (dados.ok) {
                aplicarTema(dados.tema);
            }

        } catch (erro) {
            console.warn(
                'Falha na sincronização do tema global:',
                erro
            );
        } finally {
            consultando = false;
        }
    }

    sincronizarTema();

    setInterval(sincronizarTema, 5000);

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            sincronizarTema();
        }
    });

})();