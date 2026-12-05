/**
 * The swipe screen.
 *
 *  1. Ask the server for the next few cards (already sorted for this user).
 *  2. The user drags a card, taps a button or presses an arrow key.
 *  3. Each swipe is sent to the server, which updates the taste profile and
 *     sends it back – so the "what we learned" chips change immediately.
 *  4. When the cards run out we fetch the next batch, now better matched.
 *
 * All text is inserted with textContent (never innerHTML), so nothing that
 * a guide typed into a tour can run as code in the traveller's browser.
 */
const deck = document.getElementById('swipe-deck');
const tasteBox = document.getElementById('taste');
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
const SWIPE_DISTANCE = 90; // px a card must travel to count as a swipe

let cards = [];
let loading = false;

function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined && text !== null) node.textContent = text;
    return node;
}

async function api(url, options = {}) {
    const response = await fetch(url, {
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
        ...options,
    });
    if (!response.ok) throw new Error(`Request failed (${response.status})`);
    return response.json();
}

function showMessage(text) {
    deck.replaceChildren(el('p', 'pt-40 text-center text-mist', text));
}

function renderTaste(taste) {
    if (!taste.length) return;
    tasteBox.replaceChildren(...taste.map((row) => el('span', 'chip chip-reason', row.name)));
}

function buildCard(card) {
    const node = el('article', 'swipe-card card flex flex-col overflow-hidden');

    const cover = el('div', 'photo-cover relative h-44 shrink-0');
    const photo = el('img');
    photo.src = card.photo;
    photo.alt = '';
    photo.draggable = false;
    cover.append(
        photo,
        el('span', 'chip absolute top-3 left-3 bg-night/80 text-paper', card.kind),
        el('span', 'swipe-stamp swipe-stamp-like absolute top-3 right-3 rounded-lg border-4 border-white px-2 text-2xl font-black text-white', 'YES'),
        el('span', 'swipe-stamp swipe-stamp-dislike absolute top-3 right-3 rounded-lg border-4 border-white px-2 text-2xl font-black text-white', 'NOPE'),
    );

    const body = el('div', 'flex flex-1 flex-col gap-2 p-4');
    if (card.reason) body.append(el('span', 'chip chip-reason self-start', `✨ ${card.reason}`));
    body.append(el('h2', 'text-xl font-extrabold leading-tight', card.title));
    body.append(el('p', 'text-sm text-mist', card.guide ? `${card.location} · with ${card.guide}` : card.location));
    body.append(el('p', 'line-clamp-3 text-sm text-paper/85', card.description));

    const tags = el('div', 'flex flex-wrap gap-1');
    card.tags.forEach((tag) => tags.append(el('span', 'chip', tag)));
    if (card.verified) tags.append(el('span', 'chip chip-verified', '✔ Agency approved'));
    body.append(tags);

    const footer = el('div', 'mt-auto flex items-center justify-between pt-2 text-sm');
    footer.append(el('span', 'font-bold', card.meta ?? ''));
    const link = el('a', 'font-semibold text-sun underline', 'Details');
    link.href = card.url;
    footer.append(link);
    body.append(footer);

    node.append(cover, body);
    enableDrag(node);
    return node;
}

function render() {
    if (!cards.length) return;
    // Only the top two cards are in the page; the top one is last so it sits above.
    deck.replaceChildren(...cards.slice(0, 2).reverse().map(buildCard));
}

function topCard() {
    return deck.querySelector('.swipe-card:last-child');
}

async function loadCards() {
    if (loading) return;
    loading = true;
    try {
        const data = await api(deck.dataset.cardsUrl);
        cards = data.cards;
        renderTaste(data.taste);
        if (cards.length) render();
        else showMessage('You have seen everything for now. Check the tours picked for you!');
    } catch (error) {
        showMessage('Could not load cards. Please reload the page.');
    } finally {
        loading = false;
    }
}

function swipe(direction) {
    const node = topCard();
    const card = cards[0];
    if (!node || !card) return;

    // Fly the card off the screen, then show the next one.
    node.classList.add('is-animating');
    node.dataset.lean = direction;
    const sign = direction === 'like' ? 1 : -1;
    node.style.transform = `translateX(${sign * 500}px) rotate(${sign * 25}deg)`;
    node.style.opacity = '0';

    cards.shift();
    setTimeout(() => (cards.length ? render() : showMessage('Finding more for you…')), 250);

    api(deck.dataset.swipeUrl, {
        method: 'POST',
        body: JSON.stringify({ type: card.type, id: card.id, direction }),
    })
        .then((data) => {
            renderTaste(data.taste);
            if (!cards.length) loadCards();
        })
        .catch(() => showMessage('Something went wrong saving that swipe. Please reload the page.'));
}

function enableDrag(node) {
    let startX = null;
    let movedX = 0;

    node.addEventListener('pointerdown', (event) => {
        if (event.target.closest('a')) return; // let the "Details" link work
        startX = event.clientX;
        node.setPointerCapture(event.pointerId);
        node.classList.remove('is-animating');
    });

    node.addEventListener('pointermove', (event) => {
        if (startX === null) return;
        movedX = event.clientX - startX;
        node.style.transform = `translateX(${movedX}px) rotate(${movedX / 18}deg)`;
        node.dataset.lean = movedX > 30 ? 'like' : movedX < -30 ? 'dislike' : '';
    });

    const release = () => {
        if (startX === null) return;
        startX = null;
        if (Math.abs(movedX) > SWIPE_DISTANCE) {
            swipe(movedX > 0 ? 'like' : 'dislike');
        } else {
            node.classList.add('is-animating');
            node.style.transform = '';
            node.dataset.lean = '';
        }
        movedX = 0;
    };
    node.addEventListener('pointerup', release);
    node.addEventListener('pointercancel', release);
}

document.getElementById('swipe-yes').addEventListener('click', () => swipe('like'));
document.getElementById('swipe-no').addEventListener('click', () => swipe('dislike'));
document.addEventListener('keydown', (event) => {
    if (event.key === 'ArrowRight') swipe('like');
    if (event.key === 'ArrowLeft') swipe('dislike');
});

loadCards();
