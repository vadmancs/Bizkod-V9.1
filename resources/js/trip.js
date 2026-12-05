/**
 * Small helpers for the booking pages (tourist, guide and admin).
 * Everything here only reads from our own server and updates text or
 * attributes – no HTML is ever inserted.
 */

// ── 1. Live page: reload when something happened to the booking ─────────
// The server also runs this booking's timers when asked, so a page left
// open moves on by itself (e.g. "refunded" appears when the window ends).
const live = document.querySelector('[data-live]');
if (live) {
    const isTyping = () => ['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName);

    setInterval(async () => {
        try {
            const response = await fetch(live.dataset.statusUrl, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (!response.ok) return;
            const { version } = await response.json();
            // Do not pull the page away while someone is filling in a form.
            if (version !== live.dataset.version && !isTyping()) window.location.reload();
        } catch {
            // Offline for a moment: try again on the next tick.
        }
    }, 4000);
}

// ── 2. Countdowns: "4:59 left" ───────────────────────────────────────────
const countdowns = document.querySelectorAll('[data-countdown]');
function tick() {
    countdowns.forEach((node) => {
        const seconds = Math.max(0, Math.round((new Date(node.dataset.countdown) - Date.now()) / 1000));
        const h = Math.floor(seconds / 3600);
        const m = Math.floor((seconds % 3600) / 60);
        const s = String(seconds % 60).padStart(2, '0');
        node.textContent = h > 0 ? `${h} h ${m} min` : `${m}:${s}`;
        // Some buttons only appear after a waiting time: reload once when it is over.
        if (seconds === 0 && 'reload' in node.dataset && !node.dataset.done) {
            node.dataset.done = '1';
            window.location.reload();
        }
    });
}
if (countdowns.length) {
    tick();
    setInterval(tick, 1000);
}

// ── 3. Guide's screen during the tour: keep the check-out code and QR image fresh ─────────
const codeBox = document.querySelector('[data-code-url]');
if (codeBox) {
    const codeText = codeBox.querySelector('[data-code]');
    const secondsText = codeBox.querySelector('[data-code-seconds]');
    const qr = codeBox.querySelector('[data-qr]');
    let shown = null;

    const refresh = async () => {
        try {
            const response = await fetch(codeBox.dataset.codeUrl, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (!response.ok) return;
            const { code, seconds_left: secondsLeft } = await response.json();
            if (!code) return; // nothing to show any more; the live reload above will refresh the page
            secondsText.textContent = secondsLeft;
            if (code !== shown) {
                shown = code;
                codeText.textContent = `${code.slice(0, 3)} ${code.slice(3)}`;
                qr.src = `${codeBox.dataset.qrUrl}?v=${code}`; // new address so the browser fetches the new image
            }
        } catch {
            // try again on the next tick
        }
    };
    refresh();
    setInterval(refresh, 2000);
}

// ── 4. Location: send one GPS point with a button press ──────────────────
// Only at the moment of the press, only if the person allows it. There is
// no continuous tracking anywhere in the app.
document.querySelectorAll('form.js-geo').forEach((form) => {
    form.addEventListener('submit', (event) => {
        const demoChoice = form.querySelector('[name="demo_location"]');
        const useDevice = !demoChoice || demoChoice.value === '';
        if (!useDevice || form.dataset.located || !navigator.geolocation) return;

        event.preventDefault();
        const send = () => {
            form.dataset.located = '1';
            form.requestSubmit(event.submitter);
        };
        navigator.geolocation.getCurrentPosition(
            (position) => {
                form.querySelector('[name="lat"]').value = position.coords.latitude.toFixed(6);
                form.querySelector('[name="lng"]').value = position.coords.longitude.toFixed(6);
                send();
            },
            send, // refused or failed: send without a location
            { enableHighAccuracy: true, timeout: 8000 },
        );
    });
});
