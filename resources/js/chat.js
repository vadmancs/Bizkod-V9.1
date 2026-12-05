/**
 * The open chat page.
 *  - Every few seconds it asks the server for messages newer than the last one shown.
 *  - "Send" posts the message without reloading the page.
 * Message text is always inserted with textContent, so nothing a person
 * writes can turn into HTML or a script. Without JavaScript the page still
 * works: the form is a normal form and the page shows everything on reload.
 */
const log = document.getElementById('chat-log');
const form = document.getElementById('chat-form');
const input = document.getElementById('chat-body');
const token = document.querySelector('meta[name="csrf-token"]').content;
let lastId = Number(log.dataset.lastId);

function add(message) {
    if (message.id <= lastId) return;   // already on the page
    lastId = message.id;
    log.querySelector('[data-empty]')?.remove();

    const row = document.createElement('li');
    row.className = message.mine ? 'chat-row chat-row-mine' : 'chat-row';
    row.dataset.id = message.id;

    const bubble = document.createElement('div');
    bubble.className = `chat-bubble${message.mine ? ' chat-bubble-mine' : ''}${message.guide && !message.mine ? ' chat-bubble-guide' : ''}`;

    if (!message.mine) {
        const name = document.createElement('p');
        name.className = 'chat-name';
        name.textContent = message.guide ? `${message.name} (guide)` : message.name;
        bubble.append(name);
    }
    const body = document.createElement('p');
    body.className = 'whitespace-pre-line break-words';
    body.textContent = message.body;
    const time = document.createElement('p');
    time.className = 'chat-time';
    time.textContent = `${message.day} · ${message.time}`;

    bubble.append(body, time);
    row.append(bubble);
    log.append(row);
    log.scrollTop = log.scrollHeight;
}

async function poll() {
    try {
        const response = await fetch(`${log.dataset.pollUrl}?after=${lastId}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        if (!response.ok) return;
        (await response.json()).messages.forEach(add);
    } catch {
        // offline for a moment: the next round tries again
    }
}

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const body = input.value.trim();
    if (!body) return;

    input.disabled = true;
    try {
        const response = await fetch(form.action, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
            credentials: 'same-origin',
            body: JSON.stringify({ body }),
        });
        if (response.ok) {
            add((await response.json()).message);
            input.value = '';
        } else {
            // Too fast, too long, or no longer in the chat: let the normal form show the message.
            form.submit();
        }
    } catch {
        form.submit();
    } finally {
        input.disabled = false;
        input.focus();
    }
});

// Enter sends, Shift+Enter makes a new line.
input.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' && !event.shiftKey) {
        event.preventDefault();
        form.requestSubmit();
    }
});

log.scrollTop = log.scrollHeight;
setInterval(poll, 4000);
