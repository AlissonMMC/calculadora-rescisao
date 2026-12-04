(() => {
  'use strict';
  if (window.__birthdayEffectsInitialized || document.documentElement.getAttribute('data-event-theme') !== 'aniversario') return;
  window.__birthdayEffectsInitialized = true;
  if (window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) return;
  const colors = ['#f6c85f','#e58bb7','#8b70d6','#67c9c0','#f28b62'];
  const launch = () => {
    if (document.documentElement.getAttribute('data-event-theme') !== 'aniversario' || document.hidden || document.querySelectorAll('.birthday-confetti').length > 45) return;
    for (let i = 0; i < 9; i++) {
      const piece = document.createElement('i');
      piece.className = 'birthday-confetti';
      piece.style.left = (Math.random() * 100) + 'vw';
      piece.style.background = colors[Math.floor(Math.random() * colors.length)];
      piece.style.setProperty('--drift', ((Math.random() - .5) * 180) + 'px');
      piece.style.animationDuration = (5 + Math.random() * 5) + 's';
      document.body.appendChild(piece);
      piece.addEventListener('animationend', () => piece.remove(), {once:true});
    }
  };
  launch();
  window.setInterval(launch, 1800);
})();
