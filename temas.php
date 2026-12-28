<?php
declare(strict_types=1);

require __DIR__ . '/api/config.php';

$usuario = exigirLoginPagina();

if (!usuarioEhAdminMaster($usuario)) {
    http_response_code(403);
    exit('Acesso exclusivo ao Admin Master.');
}

$navPage = 'temas';
$navBase = '';
$csrf = csrfToken();

$temas = [
    'padrao' => [
        'nome' => 'Padrão',
        'descricao' => 'Interface original, sem decorações.',
        'icone' => '⚙️'
    ],
    'natal' => [
        'nome' => 'Natal',
        'descricao' => 'Árvore natalina, neve e luzes decorativas.',
        'icone' => '🎄'
    ],
    'reveillon' => [
        'nome' => 'Réveillon 2027',
        'descricao' => 'Branco, prata e dourado, com fogos e contagem regressiva.',
        'icone' => '✨'
    ],
    'aniversario' => [
        'nome' => 'Aniversário',
        'descricao' => 'Balões flutuantes e chuva de confetes.',
        'icone' => '🎉'
    ]
];
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Temas globais — Folha de Cálculo</title>

    <link rel="stylesheet" href="assets/css/pages/dashboard.css">
    <link rel="stylesheet" href="assets/css/pages/temas.css">
</head>
<body>

<?php require __DIR__ . '/includes/nav_global.php'; ?>

<main class="container">

    <section class="hero">
        <div class="hero-content">
            <span class="eyebrow">Administração do sistema</span>
            <h1>Temas globais</h1>
            <p>Personalize a aparência do sistema para todos os usuários.</p>
        </div>
    </section>

    <section class="theme-status panel">
        <div>
            <span>Tema atual</span>
            <h2 id="temaAtual">Carregando...</h2>
        </div>
        <span class="theme-global-label">Configuração global</span>
    </section>

    <div class="section-label">
        <div>
            <h2>Temas disponíveis</h2>
            <p>Selecione uma decoração para todo o sistema.</p>
        </div>
    </div>

    <section class="theme-grid">

        <?php foreach ($temas as $chave => $tema): ?>

        <article class="theme-card panel"
                 data-theme-option="<?= htmlspecialchars($chave) ?>">

            <div class="theme-preview preview-<?= htmlspecialchars($chave) ?>">
                <span><?= htmlspecialchars($tema['icone']) ?></span>
            </div>

            <div class="theme-card-content">
                <h3><?= htmlspecialchars($tema['nome']) ?></h3>
                <p><?= htmlspecialchars($tema['descricao']) ?></p>

                <button
                    type="button"
                    class="btn btn-primary theme-activate"
                    data-value="<?= htmlspecialchars($chave) ?>"
                    disabled>
                    Ativar tema
                </button>
            </div>

        </article>

        <?php endforeach; ?>

    </section>

    <div id="themeMessage" role="status" aria-live="polite"></div>

</main>

<script>
const CSRF = <?= json_encode($csrf, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

const nomes = {
    padrao: 'Padrão',
    natal: 'Natal',
    reveillon: 'Réveillon 2027',
    aniversario: 'Aniversário'
};

let temaAtual = null;
let ocupado = false;

function atualizarPainel(tema) {
    temaAtual = tema;

    document.getElementById('temaAtual').textContent =
        nomes[tema] || tema;

    document.querySelectorAll('.theme-card').forEach(card => {
        const ativo = card.dataset.themeOption === tema;
        const botao = card.querySelector('button');

        card.classList.toggle('active', ativo);
        botao.disabled = ativo || ocupado;
        botao.textContent = ativo ? 'Tema ativo' : 'Ativar tema';
    });
}

function mensagem(texto, erro = false) {
    const elemento = document.getElementById('themeMessage');
    elemento.textContent = texto;
    elemento.className = erro ? 'message-error' : 'message-success';
}

async function carregarTema() {
    try {
        const resposta = await fetch('api/tema_global.php', {
            cache: 'no-store',
            credentials: 'same-origin'
        });

        const dados = await resposta.json();

        if (!resposta.ok || !dados.ok) {
            throw new Error(dados.error || 'Falha ao consultar tema.');
        }

        atualizarPainel(dados.tema);

    } catch (erro) {
        mensagem(erro.message, true);
    }
}

async function ativarTema(tema) {
    if (ocupado || tema === temaAtual) return;

    if (!confirm('Deseja ativar este tema para todos os usuários?')) {
        return;
    }

    ocupado = true;
    atualizarPainel(temaAtual);

    try {
        const resposta = await fetch('api/tema_global.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': CSRF
            },
            body: JSON.stringify({ tema })
        });

        const dados = await resposta.json();

        if (!resposta.ok || !dados.ok) {
            throw new Error(dados.error || 'Falha ao alterar tema.');
        }

        atualizarPainel(dados.tema);
        mensagem('Tema global atualizado com sucesso.');

    } catch (erro) {
        mensagem(erro.message, true);

    } finally {
        ocupado = false;
        await carregarTema();
    }
}

document.querySelectorAll('.theme-activate').forEach(botao => {
    botao.addEventListener('click', () => {
        ativarTema(botao.dataset.value);
    });
});

carregarTema();
</script>

</body>
</html>
