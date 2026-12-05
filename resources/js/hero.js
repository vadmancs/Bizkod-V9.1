/**
 * The destination slider at the top of Discover.
 * Clicking a card or an arrow makes that city the active one: the background
 * photo fades over, the big title changes, and the cards move so the row
 * always starts with the next city. Text is set with textContent only.
 */
const hero = document.getElementById('hero');
const places = JSON.parse(hero.dataset.destinations || '[]');
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const photos = [...hero.querySelectorAll('.hero-photo')];
const list = hero.querySelector('[data-hero-cards]');
const items = [...list.querySelectorAll('.hero-card-item')];
const copy = hero.querySelector('.hero-copy');
const title = hero.querySelector('[data-hero-title]');
const sub = hero.querySelector('[data-hero-sub]');
const meta = hero.querySelector('[data-hero-meta]');
const link = hero.querySelector('[data-hero-link]');
const linkName = hero.querySelector('[data-hero-link-name]');
const bar = hero.querySelector('[data-hero-bar]');
const count = hero.querySelector('[data-hero-count]');

let active = 0;
let busy = false;

const pad = (n) => String(n).padStart(2, '0');
const toursLabel = (n) => `${n} ${n === 1 ? 'tour' : 'tours'} with people who live there`;

function updateProgress() {
    bar.style.transform = `scaleX(${(active + 1) / places.length})`;
    count.textContent = pad(active + 1);
}

/** Put the cards in order: the city after the active one first; hide the active one. */
function arrangeCards(animate) {
    const before = new Map(items.map((item) => [item, item.getBoundingClientRect()]));

    for (let step = 1; step <= items.length; step++) {
        const item = items[(active + step) % items.length];
        item.hidden = step === items.length;
        list.append(item);
    }
    list.scrollLeft = 0;

    if (!animate || reduceMotion) return;
    // FLIP: start each card where it was, then let it glide to its new place.
    for (const item of items) {
        if (item.hidden) continue;
        const old = before.get(item);
        const now = item.getBoundingClientRect();
        if (!old || old.width === 0) {
            item.animate([{ opacity: 0, transform: 'translateX(40px)' }, { opacity: 1, transform: 'none' }], { duration: 500, easing: 'cubic-bezier(.2,.7,.2,1)' });
            continue;
        }
        const dx = old.left - now.left;
        if (dx) item.animate([{ transform: `translateX(${dx}px)` }, { transform: 'none' }], { duration: 550, easing: 'cubic-bezier(.2,.7,.2,1)' });
    }
}

/** Same rule as the Blade view: the longest word decides the title size. */
function sizeTitle(name) {
    const longest = Math.max(...name.split(/\s+/).map((word) => word.length));
    title.classList.toggle('is-long', longest > 7 && longest <= 10);
    title.classList.toggle('is-xlong', longest > 10);
}

/** Shrink the title until its longest word fits on one line. */
function fitTitle() {
    title.style.fontSize = '';
    let size = parseFloat(getComputedStyle(title).fontSize);
    while (title.scrollWidth > title.clientWidth + 1 && size > 32) {
        size *= 0.94;
        title.style.fontSize = `${size}px`;
    }
}

function setText() {
    const place = places[active];
    title.textContent = place.name;
    sizeTitle(place.name);
    fitTitle();
    sub.textContent = place.country;
    meta.textContent = toursLabel(place.tours);
    link.href = place.url;
    linkName.textContent = place.name;
}

async function show(index) {
    if (busy || !places.length) return;
    index = (index + places.length) % places.length;
    if (index === active) return;
    busy = true;
    active = index;

    photos.forEach((photo) => photo.classList.toggle('is-active', Number(photo.dataset.index) === active));
    updateProgress();
    arrangeCards(true);

    if (reduceMotion) {
        setText();
    } else {
        await copy.animate([{ opacity: 1, transform: 'none' }, { opacity: 0, transform: 'translateY(18px)' }], { duration: 220, easing: 'ease-in', fill: 'forwards' }).finished;
        setText();
        await copy.animate([{ opacity: 0, transform: 'translateY(-18px)' }, { opacity: 1, transform: 'none' }], { duration: 420, easing: 'cubic-bezier(.2,.7,.2,1)', fill: 'forwards' }).finished;
    }
    busy = false;
}

list.addEventListener('click', (event) => {
    const card = event.target.closest('.hero-card');
    if (!card) return;
    // Without JavaScript the card is a normal link to that city's tours.
    event.preventDefault();
    show(Number(card.dataset.index));
});
hero.querySelector('[data-hero-prev]').addEventListener('click', () => show(active - 1));
hero.querySelector('[data-hero-next]').addEventListener('click', () => show(active + 1));
hero.addEventListener('keydown', (event) => {
    if (event.target.closest('input, textarea, select')) return;
    if (event.key === 'ArrowRight') show(active + 1);
    if (event.key === 'ArrowLeft') show(active - 1);
});

// Swipe on phones.
let touchX = null;
hero.addEventListener('touchstart', (event) => { touchX = event.touches[0].clientX; }, { passive: true });
hero.addEventListener('touchend', (event) => {
    if (touchX === null || event.target.closest('[data-hero-cards]')) return;
    const dx = event.changedTouches[0].clientX - touchX;
    if (Math.abs(dx) > 50) show(active + (dx < 0 ? 1 : -1));
    touchX = null;
});

arrangeCards(false);
updateProgress();
document.fonts.ready.then(fitTitle);
window.addEventListener('resize', fitTitle);
