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

// Hero: pick one of the featured titles.
document.querySelectorAll('[data-hero]').forEach((hero) => {
    const slides = hero.querySelectorAll('[data-slide]');
    const picks = hero.querySelectorAll('[data-pick]');

    picks.forEach((pick, index) => {
        pick.addEventListener('click', () => {
            slides.forEach((slide, i) => (slide.hidden = i !== index));
            picks.forEach((other, i) => other.setAttribute('aria-pressed', String(i === index)));
        });
    });
});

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
