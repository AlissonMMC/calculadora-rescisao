(() => {
  'use strict';
  const root = document.documentElement;
  const scriptTag = document.currentScript;
  const appRoot = scriptTag ? new URL('../../../', scriptTag.src) : new URL('./', window.location.href);
  const api = new URL('api/tema_global.php', appRoot).href;
  let temaAtual = root.getAttribute('data-event-theme') || 'natal';
  let consultando = false;

  function paginaTemAlteracoes() {
    return [...document.querySelectorAll('input, textarea, select')].some(el => {
      if (el.type === 'checkbox' || el.type === 'radio') return el.checked !== el.defaultChecked;
      if (el.tagName === 'SELECT') return [...el.options].some(option => option.selected !== option.defaultSelected);
      return el.value !== el.defaultValue;
    });
  }

  function aplicarTema(tema) {
    root.setAttribute('data-event-theme', tema);
    document.getElementById('global-event-theme-style')?.remove();
    const hrefs = {natal:'assets/css/core/theme-christmas.css',aniversario:'assets/css/core/theme-birthday.css'};
    if (hrefs[tema]) {
      const link = document.createElement('link');
      link.id = 'global-event-theme-style';
      link.rel = 'stylesheet';
      link.href = new URL(hrefs[tema], appRoot).href;
      document.head.appendChild(link);
    }
    if (tema === 'aniversario' && !document.querySelector('script[data-birthday-effects]')) {
      const script = document.createElement('script');
      script.src = new URL('assets/js/core/birthday-effects.js', appRoot).href;
      script.dataset.birthdayEffects = '1';
      document.body.appendChild(script);
    }
    if (tema === 'natal' && !document.querySelector('script[data-christmas-effects]')) {
      const script = document.createElement('script');
      script.src = new URL('assets/js/core/christmas-effects.js', appRoot).href;
      script.dataset.christmasEffects = '1';
      document.body.appendChild(script);
    }
    window.dispatchEvent(new CustomEvent('global-theme-changed', {detail:{tema}}));
  }

  async function verificarTema() {
    if (consultando || document.visibilityState === 'hidden') return;
    consultando = true;
    try {
      const response = await fetch(api, {credentials:'same-origin',cache:'no-store'});
      if (!response.ok) return;
      const data = await response.json();
      if (!data.ok || !['padrao','natal','aniversario','comemorativo'].includes(data.tema) || data.tema === temaAtual) return;
      temaAtual = data.tema;
      aplicarTema(temaAtual);
      // Nunca recarrega uma tela com campos preenchidos pelo usuário.
      if (!paginaTemAlteracoes()) window.location.reload();
    } catch (_) {
      // A falha temporária de rede não interrompe o uso do sistema.
    } finally {
      consultando = false;
    }
  }

  window.setInterval(verificarTema, 45000);
  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible') verificarTema();
  });
})();
