<?php
declare(strict_types=1);
require __DIR__ . '/api/config.php';
$usuario = exigirAdminMasterPagina();
$navPage = 'temas';
$navBase = '';
$csrf = csrfToken();
$pdo = db();
$pdo->exec("CREATE TABLE IF NOT EXISTS configuracoes_sistema (
    chave VARCHAR(60) NOT NULL PRIMARY KEY,
    valor VARCHAR(100) NOT NULL,
    atualizado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$pdo->exec("INSERT IGNORE INTO configuracoes_sistema (chave, valor) VALUES ('tema_global', 'natal')");
$temaAtual = temaGlobalAtual();
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Temas do sistema — Folha de Cálculo</title>
<link rel="stylesheet" href="assets/css/core/nav-global.css">
<link rel="stylesheet" href="assets/css/core/layout-standard.css">
<link rel="stylesheet" href="assets/css/core/components-standard.css">
<style>
.theme-manager{max-width:1120px;margin:110px auto 48px;padding:0 24px}
.theme-manager-head{margin-bottom:26px}.theme-manager-head h1{margin:0 0 8px;font-size:clamp(26px,4vw,36px)}.theme-manager-head p{margin:0;color:var(--muted,#777)}
.theme-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:18px}
.theme-card{border:1px solid var(--border,#ddd);border-radius:18px;background:var(--surface,#fff);padding:18px;display:flex;flex-direction:column;gap:14px;box-shadow:0 8px 28px rgba(0,0,0,.06)}
.theme-preview{height:112px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:42px;overflow:hidden}
.theme-preview.default{background:linear-gradient(135deg,#eef1f6,#cfd7e5);color:#48556a}
.theme-preview.christmas{background:linear-gradient(135deg,#143c31,#a72e3a);color:#fff}
.theme-preview.birthday{background:linear-gradient(135deg,#512c83,#e5a9c8);color:#fff}
.theme-preview.event{background:linear-gradient(135deg,#203a66,#d2a84a);color:#fff}
.theme-card h2{font-size:18px;margin:0}.theme-card p{font-size:13px;line-height:1.5;color:var(--muted,#777);margin:0;min-height:40px}
.theme-card button{border:0;border-radius:10px;padding:11px 14px;font-weight:700;cursor:pointer;background:var(--primary,#6552b8);color:#fff}
.theme-card button:disabled{opacity:.5;cursor:wait}.theme-card.active{outline:2px solid var(--primary,#6552b8)}
.theme-status{margin:0 0 20px;padding:13px 16px;border-radius:12px;background:var(--surface,#fff);border:1px solid var(--border,#ddd);font-size:14px}
.theme-status strong{color:var(--primary,#6552b8)}
@media(max-width:820px){.theme-manager{margin-top:88px;padding:0 16px}}
</style>
</head>
<body>
<?php require __DIR__ . '/includes/nav_global.php'; ?>
<main class="theme-manager">
  <header class="theme-manager-head">
    <h1>Temas do sistema</h1>
    <p>Escolha a identidade comemorativa que será exibida para todos os usuários.</p>
  </header>
  <p class="theme-status" id="themeStatus" role="status">Tema global atual: <strong><?= htmlspecialchars($temaAtual, ENT_QUOTES, 'UTF-8') ?></strong></p>
  <section class="theme-grid" aria-label="Temas disponíveis">
    <article class="theme-card" data-theme-card="padrao"><div class="theme-preview default">◈</div><h2>Padrão</h2><p>Visual original do sistema, sem decoração comemorativa.</p><button type="button" data-theme-choice="padrao">Ativar tema</button></article>
    <article class="theme-card" data-theme-card="natal"><div class="theme-preview christmas">✦</div><h2>Natal</h2><p>Decoração natalina, neve e efeitos sonoros já existentes.</p><button type="button" data-theme-choice="natal">Ativar tema</button></article>
    <article class="theme-card" data-theme-card="aniversario"><div class="theme-preview birthday">🎂</div><h2>Aniversário</h2><p>Visual festivo com confetes e detalhes de comemoração.</p><button type="button" data-theme-choice="aniversario">Ativar tema</button></article>
    <article class="theme-card" data-theme-card="comemorativo"><div class="theme-preview event">✧</div><h2>Comemorativo</h2><p>Decoração neutra para datas e campanhas especiais.</p><button type="button" data-theme-choice="comemorativo">Ativar tema</button></article>
  </section>
</main>
<script>
(() => {
  const csrf = <?= json_encode($csrf) ?>;
  const status = document.getElementById('themeStatus');
  const cards = [...document.querySelectorAll('[data-theme-card]')];
  const labels = {padrao:'Padrão',natal:'Natal',aniversario:'Aniversário',comemorativo:'Comemorativo'};
  function render(theme) {
    cards.forEach(card => {
      const active = card.dataset.themeCard === theme;
      card.classList.toggle('active', active);
      const button = card.querySelector('button');
      button.textContent = active ? 'Tema ativo' : 'Ativar tema';
      button.disabled = active;
    });
    status.innerHTML = 'Tema global atual: <strong>' + (labels[theme] || 'Natal') + '</strong>';
  }
  async function load() {
    try {
      const response = await fetch('api/tema_global.php', {credentials:'same-origin',cache:'no-store'});
      const data = await response.json();
      if (data.ok) render(data.tema);
    } catch (_) {}
  }
  cards.forEach(card => card.querySelector('button').addEventListener('click', async event => {
    const button = event.currentTarget;
    const theme = button.dataset.themeChoice;
    button.disabled = true;
    try {
      const response = await fetch('api/tema_global.php', {
        method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf},
        body:JSON.stringify({tema:theme})
      });
      const data = await response.json();
      if (!response.ok || !data.ok) throw new Error(data.error || 'Não foi possível alterar o tema.');
      render(data.tema);
      document.documentElement.setAttribute('data-event-theme', data.tema);
      window.location.reload();
    } catch (error) {
      status.textContent = error.message;
      button.disabled = false;
    }
  }));
  load();
})();
</script>
</body>
</html>
