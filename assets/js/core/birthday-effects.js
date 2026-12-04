(() => {
  'use strict';
  if (window.__birthdayEffectsInitialized || document.documentElement.getAttribute('data-event-theme') !== 'aniversario') return;
  window.__birthdayEffectsInitialized = true;
  if (window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) return;

  const colors = ['#f6c85f','#e58bb7','#8b70d6','#67c9c0','#f28b62','#77a8e8'];
  const random = (min, max) => min + Math.random() * (max - min);

  const launchConfetti = () => {
    if (document.documentElement.getAttribute('data-event-theme') !== 'aniversario' || document.hidden || document.querySelectorAll('.birthday-confetti').length > 95) return;
    for (let i = 0; i < 18; i++) {
      const piece = document.createElement('i');
      piece.className = 'birthday-confetti';
      piece.style.left = random(0, 100) + 'vw';
      piece.style.background = colors[Math.floor(Math.random() * colors.length)];
      piece.style.width = random(5, 10) + 'px';
      piece.style.height = random(8, 16) + 'px';
      piece.style.setProperty('--drift', random(-150, 150) + 'px');
      piece.style.animationDuration = random(5, 9) + 's';
      document.body.appendChild(piece);
      piece.addEventListener('animationend', () => piece.remove(), {once:true});
    }
  };

  const addBalloons = () => {
    const sides = ['3vw','9vw','15vw','85vw','91vw','97vw'];
    sides.forEach((left, index) => {
      const balloon = document.createElement('span');
      const color = colors[index % colors.length];
      balloon.className = 'birthday-balloon';
      balloon.setAttribute('aria-hidden', 'true');
      balloon.style.left = left;
      balloon.style.background = color;
      balloon.style.setProperty('--balloon-color', color);
      balloon.style.setProperty('--duration', random(17, 25) + 's');
      balloon.style.setProperty('--sway', random(-18, 18) + 'px');
      balloon.style.animationDelay = (-random(0, 20)) + 's';
      document.body.appendChild(balloon);
    });
  };

  launchConfetti();
  addBalloons();
  window.setInterval(launchConfetti, 2200);
})();
