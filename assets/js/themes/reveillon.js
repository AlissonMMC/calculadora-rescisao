(() => {
    const midnight = Date.parse('2027-01-01T00:00:00-03:00');
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    const colors = ['#c99831', '#a1aaba', '#eed192', '#fff'];
    let clock, sky, timer, fireworks;
    // O POST de Fotos Word/PDF recarrega a página antes da consulta do tema.
    let pendingSuccess = !!document.querySelector('[data-generation-success="fotos_word"]');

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

    function particle(x, y, index, frames, duration, delay, kind = 'ribbon') {
        const dot = document.createElement('i');
        dot.className = kind;
        dot.style.cssText = 'left:' + x + 'vw;top:' + y + 'vh;color:' + colors[index % colors.length];
        sky.append(dot);
        dot.animate(frames, { duration, delay }).onfinish = () => dot.remove();
    }

    let right = true;

    function burst(delay = 0) {
        const x = right ? 94 : 6;
        right = !right;
        const y = 14 + Math.random() * 16;
        const size = Math.min(innerWidth * .085, 115);
        particle(x, y, 0, [
            { opacity: 0, transform: 'translateY(42vh) scaleY(3)' },
            { opacity: .95, offset: .45 },
            { opacity: .8, transform: 'translateY(0) scaleY(1)' }
        ], 820, delay, 'rocket');

        for (let i = 0; i < 54; i++) {
            const ring = i % 3;
            const angle = i * Math.PI / 27;
            const radius = size * (.46 + ring * .26 + Math.random() * .1);
            const dx = Math.cos(angle) * radius;
            const dy = Math.sin(angle) * radius;
            const position = (scale, fall) =>
                'translate(' + dx * scale + 'px,' + (dy * scale + fall) + 'px)';
            particle(x, y, i, [
                { opacity: .95, transform: position(0, 0) },
                { opacity: .9, transform: position(.69, 0), offset: .24 },
                { opacity: .65, transform: position(.94, 10), offset: .57 },
                { opacity: 0, transform: position(1, 42) + ' scale(.3)' }
            ], 1650 + Math.random() * 650, delay + 800 + (2 - ring) * 105, 'spark');
        }
    }

    function stars() {
        for (let i = 0; i < 24; i++) {
            const star = document.createElement('span');
            star.textContent = '✦';
            star.style.left = (i % 2 ? 96 : 0) + Math.random() * 4 + 'vw';
            star.style.top = Math.random() * 100 + 'vh';
            star.style.fontSize = 8 + Math.random() * 11 + 'px';
            star.style.color = colors[i % 3];
            star.style.animationDelay = -Math.random() * 6 + 's';
            sky.append(star);
        }
    }

    function celebrate() {
        if (!sky || motion.matches) return;
        sky.querySelector('.rv-balloons')?.remove();
        const group = document.createElement('div');
        group.className = 'rv-balloons';
        sky.append(group);

        const celebrationMs = 4000;
        const compact = innerWidth < 640;
        const lanes = compact ? [6, 16, 4, 14, 8] : [6, 20, 13, 4, 22, 15, 8, 19, 5];
        const size = Math.min(innerWidth * (compact ? .1 : .075), innerHeight * .14, 110);
        lanes.forEach((lane, i) => {
            for (const side of [-1, 1]) {
                const balloon = document.createElement('div');
                const silver = (i % 2 === 0) === (side === 1);
                balloon.className = silver ? 'rv-balloon rv-silver' : 'rv-balloon';
                const inset = lane + Math.random() * 2 - 1;
                balloon.style.left = (side === -1 ? inset : 100 - inset) + '%';
                balloon.style.width = size * (.72 + Math.random() * .38) + 'px';
                group.append(balloon);

                const drift = side * (12 + Math.random() * 20);
                const tilt = side * (4 + Math.random() * 5);
                balloon.animate([
                    { transform: `translate(-50%, 0) rotate(${-tilt}deg)` },
                    { transform: `translate(${-50 + drift}%, -34vh) rotate(${tilt}deg)`, offset: .29 },
                    { transform: `translate(${-50 - drift}%, -77vh) rotate(${-tilt}deg)`, offset: .64 },
                    { transform: `translate(${-50 + drift}%, calc(-103vh - 100%)) rotate(${tilt}deg)` }
                ], {
                    delay: celebrationMs * (.24 * i / (lanes.length - 1) + Math.random() * .02),
                    duration: celebrationMs * (.59 + Math.random() * .13),
                    fill: 'both'
                });
            }
        });

        const greeting = document.createElement('div');
        greeting.className = 'rv-greeting';
        group.append(greeting);
        greeting.animate([
            { transform: 'translate(-50%, 52vh) rotate(-5deg)', easing: 'ease-out' },
            { transform: 'translate(-50%, -46%) rotate(2deg)', offset: .25, easing: 'ease-in-out' },
            { transform: 'translate(-50%, -54%) rotate(-1.5deg)', offset: .45, easing: 'ease-in-out' },
            { transform: 'translate(-50%, -51%) rotate(1deg)', offset: .61, easing: 'ease-in' },
            { transform: 'translate(-50%, calc(-55vh - 100%)) rotate(-3deg)', offset: .91 },
            { transform: 'translate(-50%, calc(-55vh - 100%)) rotate(-3deg)' }
        ], celebrationMs).onfinish = () => group.remove();
    }

    document.addEventListener('global-save-success', event => {
        if (!['rescisao', 'orcamento', 'contestacao', 'fotos_word'].includes(event.detail?.modulo)) return;
        const theme = document.documentElement.dataset.eventTheme;
        if (motion.matches || (theme && theme !== 'reveillon')) return;
        if (!theme || document.hidden) {
            pendingSuccess = true;
            return;
        }
        celebrate();
    });

    function refresh() {
        clearTimeout(timer);
        clearInterval(fireworks);
        clock?.remove();
        sky?.remove();
        sky = null;
        const theme = document.documentElement.dataset.eventTheme;
        if (motion.matches || (theme && theme !== 'reveillon')) pendingSuccess = false;
        if (document.hidden || theme !== 'reveillon') return;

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
        if (pendingSuccess) {
            pendingSuccess = false;
            celebrate();
        }
        stars();
        burst();
        fireworks = setInterval(burst, 3900);
        try {
            if (sessionStorage.getItem('rv2027-v2')) return;
            sessionStorage.setItem('rv2027-v2', '1');
        } catch { return; }
        burst(600);
        for (let i = 0; i < 76; i++) {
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
