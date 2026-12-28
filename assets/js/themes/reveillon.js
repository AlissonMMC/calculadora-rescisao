(() => {
    const midnight = Date.parse('2027-01-01T00:00:00-03:00');
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    const colors = ['#c99831', '#a1aaba', '#eed192', '#fff'];
    let clock, sky, timer, fireworks;

    function tick() {
        const seconds = Math.max(0, Math.ceil((midnight - Date.now()) / 1000));
        const time = [3600, 60, 1].map(unit =>
            String(Math.floor(seconds / unit) % (unit === 3600 ? 24 : 60)).padStart(2, '0')
        );
        clock.textContent = seconds
            ? '✦ Réveillon 2027 · ' + Math.floor(seconds / 86400) + 'd ' + time.join(':')
            : '✦ Feliz Ano Novo! 2027 ✦';
        if (seconds) timer = setTimeout(tick, 1000);
    }

    function particle(x, y, index, frames, duration, delay) {
        const dot = document.createElement('i');
        dot.style.cssText = 'left:' + x + 'vw;top:' + y + 'vh;color:' + colors[index % colors.length];
        sky.append(dot);
        dot.animate(frames, { duration, delay }).onfinish = () => dot.remove();
    }

    function burst() {
        const x = Math.random() < .5 ? 5 : 95;
        const y = 12 + Math.random() * 19;
        for (let i = 0; i < 32; i++) {
            const angle = i * Math.PI / 16;
            const radius = (i % 2 ? 45 : 78) * (.8 + Math.random() * .4);
            const dx = Math.cos(angle) * radius;
            const dy = Math.sin(angle) * radius;
            particle(x, y, i, [
                { opacity: 0, transform: 'translate(0,0)' },
                { opacity: .75, transform: 'translate(' + dx*.7 + 'px,' + dy*.7 + 'px)', offset: .32 },
                { opacity: 0, transform: 'translate(' + dx + 'px,' + (dy + 24) + 'px)' }
            ], 1800, 0);
        }
    }

    function refresh() {
        clearTimeout(timer);
        clearInterval(fireworks);
        clock?.remove();
        sky?.remove();
        if (document.hidden || document.documentElement.dataset.eventTheme !== 'reveillon') return;

        clock = document.createElement('span');
        clock.className = 'rv-clock';
        clock.title = 'Horário de Brasília';
        document.querySelector('.global-topbar-left')?.after(clock);
        tick();
        if (motion.matches || !Element.prototype.animate) return;

        sky = document.createElement('div');
        sky.className = 'rv-sky';
        sky.setAttribute('aria-hidden', 'true');
        document.body.append(sky);
        burst();
        fireworks = setInterval(burst, 8500);
        try {
            if (sessionStorage.getItem('rv2027')) return;
            sessionStorage.setItem('rv2027', '1');
        } catch { return; }
        for (let i = 0; i < 44; i++) {
            particle(Math.random() * 100, -2, i, [
                { opacity: .8, transform: 'rotate(0deg) scaleY(2)' },
                { opacity: 0, transform: 'translate(35px,85vh) rotate(490deg) scaleY(2)' }
            ], 2800 + Math.random() * 1400, Math.random() * 800);
        }
    }

    document.addEventListener('global-theme-changed', refresh);
    document.addEventListener('visibilitychange', refresh);
    motion.addEventListener('change', refresh);
})();
