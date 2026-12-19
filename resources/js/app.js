const STORE = { list: 'oneeku.list', history: 'oneeku.history' };
const HISTORY_LIMIT = 12;

const read = (key) => {
    try {
        const value = JSON.parse(localStorage.getItem(key));
        return Array.isArray(value) ? value : [];
    } catch {
        return [];
    }
};

const write = (key, value) => {
    try {
        localStorage.setItem(key, JSON.stringify(value));
    } catch {
        // Storage can be blocked or full; the page still works without it.
    }
};

// Home hero: slides change on their own, with the pick's progress bar as the timer.
const hero = document.querySelector('[data-hero]');
if (hero) {
    const topbar = document.querySelector('[data-overlay]');
    const slides = [...hero.querySelectorAll('[data-slide]')];
    const picks = [...hero.querySelectorAll('[data-pick]')];
    const toggle = hero.querySelector('[data-autoplay]');
    const canMove = window.matchMedia('(prefers-reduced-motion: no-preference)').matches && slides.length > 1;
    let current = 0;

    const tint = () => {
        topbar.style.setProperty('--accent', slides[current].dataset.accent);
        topbar.style.setProperty('--on-accent', slides[current].dataset.onAccent);
    };

    const loadImages = () => {
        hero.querySelectorAll('source[data-srcset]').forEach((source) => {
            source.srcset = source.dataset.srcset;
            source.removeAttribute('data-srcset');
        });
        hero.querySelectorAll('img[data-src]').forEach((image) => {
            image.src = image.dataset.src;
            image.removeAttribute('data-src');
        });
    };
    document.readyState === 'complete' ? loadImages() : window.addEventListener('load', loadImages, { once: true });

    const show = (index) => {
        if (index === current) return;
        loadImages();
        slides.forEach((slide, i) => {
            slide.toggleAttribute('data-leaving', i === current);
            slide.toggleAttribute('data-active', i === index);
            slide.toggleAttribute('data-entering', i === index);
            slide.inert = i !== index;
        });
        picks.forEach((pick, i) => pick.setAttribute('aria-pressed', String(i === index)));
        current = index;
        tint();
    };

    const setPlaying = (playing) => {
        hero.toggleAttribute('data-playing', playing);
        toggle.setAttribute('aria-label', playing ? 'Jeda pergantian otomatis' : 'Putar pergantian otomatis');
        toggle.querySelector('[data-icon=pause]').toggleAttribute('hidden', !playing);
        toggle.querySelector('[data-icon=play]').toggleAttribute('hidden', playing);
    };

    picks.forEach((pick, index) => pick.addEventListener('click', () => show(index)));
    hero.addEventListener('animationend', (event) => {
        if (event.target.matches('[data-progress]')) show((current + 1) % slides.length);
    });

    // Wait while someone is choosing, tabbing through, or looking further down the page.
    const waiting = { hover: false, focus: false, away: false };
    const wait = (reason, value) => {
        waiting[reason] = value;
        hero.toggleAttribute('data-waiting', Object.values(waiting).some(Boolean));
    };
    // Only over the controls: the hero fills the screen, so the pointer is nearly always inside it.
    const controls = picks[0].closest('ul');
    controls.addEventListener('pointerenter', (event) => wait('hover', event.pointerType === 'mouse'));
    controls.addEventListener('pointerleave', () => wait('hover', false));
    hero.addEventListener('focusin', (event) => wait('focus', event.target.matches(':focus-visible')));
    hero.addEventListener('focusout', () => wait('focus', false));

    const onScroll = () => {
        const pastHero = hero.getBoundingClientRect().bottom <= topbar.offsetHeight;
        topbar.dataset.state = pastHero ? 'solid' : window.scrollY > 8 ? 'tinted' : 'clear';
        wait('away', pastHero);
    };
    window.addEventListener('scroll', onScroll, { passive: true });

    toggle.addEventListener('click', () => setPlaying(!hero.hasAttribute('data-playing')));
    toggle.hidden = !canMove;
    setPlaying(canMove);
    tint();
    onScroll();
}

// Livewire components report success through a browser event.
const notice = document.querySelector('[data-notice]');
window.addEventListener('notice', (event) => {
    if (!notice) return;
    notice.textContent = event.detail.message;
    notice.hidden = false;
});

// Watchlist, kept in this browser only.
document.querySelectorAll('[data-save]').forEach((button) => {
    const item = JSON.parse(button.dataset.save);
    const render = () => {
        const saved = read(STORE.list).some((entry) => entry.url === item.url);
        button.setAttribute('aria-pressed', String(saved));
        button.textContent = saved ? 'Tersimpan di Daftarku' : 'Simpan ke Daftarku';
    };

    button.hidden = false;
    button.addEventListener('click', () => {
        const list = read(STORE.list);
        const rest = list.filter((entry) => entry.url !== item.url);
        write(STORE.list, rest.length === list.length ? [item, ...rest] : rest);
        render();
    });
    render();
});

const watching = document.querySelector('[data-watching]');
if (watching) {
    const item = JSON.parse(watching.dataset.watching);
    const rest = read(STORE.history).filter((entry) => entry.anime !== item.anime);
    write(STORE.history, [item, ...rest].slice(0, HISTORY_LIMIT));
}

document.querySelector('[data-current]')?.scrollIntoView({ block: 'nearest' });

// Stored entries are rendered through a <template>; text only, same-origin links only.
const isLocal = (url) => typeof url === 'string' && /^\/anime\/[\w/-]+$/.test(url);
const isCover = (url) => typeof url === 'string' && url.startsWith('https://s4.anilist.co/');

document.querySelectorAll('[data-shelf]').forEach((shelf) => {
    const items = read(STORE[shelf.dataset.shelf]).filter((item) => isLocal(item?.url));
    const template = shelf.querySelector('template');
    const target = shelf.querySelector('[data-items]');

    items.forEach((item) => {
        const node = template.content.cloneNode(true);
        node.querySelector('a').href = item.url;
        node.querySelector('[data-title]').textContent = item.title;
        node.querySelector('[data-note]').textContent = item.note ?? '';
        const image = node.querySelector('img');
        isCover(item.cover) ? (image.src = item.cover) : image.remove();
        target.append(node);
    });

    shelf.hidden = items.length === 0 && !shelf.querySelector('[data-empty]');
    const empty = shelf.querySelector('[data-empty]');
    if (empty) empty.hidden = items.length > 0;
});

// Settings: start from the visitor's own timezone, and offer it when another one is saved.
document.addEventListener('livewire:initialized', () => {
    const select = document.querySelector('[data-timezone]');
    const button = document.querySelector('[data-use-timezone]');
    const local = Intl.DateTimeFormat().resolvedOptions().timeZone;
    if (!select || !local) return;

    const refresh = () => (button.hidden = select.value === local);
    const useLocal = () => {
        if (![...select.options].some((option) => option.value === local)) select.add(new Option(local, local));
        select.value = local;
        select.dispatchEvent(new Event('change', { bubbles: true }));
    };

    button.textContent = `Pakai zona waktu perangkat ini (${local.replaceAll('_', ' ')})`;
    button.addEventListener('click', useLocal);
    select.addEventListener('change', refresh);
    select.value ? refresh() : useLocal();
});
