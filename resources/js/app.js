// Each screen loads only the script it needs.
if (document.getElementById('hero')) {
    import('./hero.js');
}
if (document.getElementById('map')) {
    import('./map.js');
}
if (document.getElementById('stop-picker')) {
    import('./stops.js');
}
if (document.getElementById('chat-log')) {
    import('./chat.js');
}
if (document.getElementById('swipe-deck')) {
    import('./swipe.js');
}
if (document.querySelector('[data-live], [data-countdown], [data-code-url], form.js-geo')) {
    import('./trip.js');
}

// The search icon in the top bar links to "#q": put the cursor in the search box.
function focusSearch() {
    if (window.location.hash === '#q') document.getElementById('q')?.focus({ preventScroll: false });
}
focusSearch();
window.addEventListener('hashchange', focusSearch);

// "Print" buttons (the guide's day sheet).
document.querySelectorAll('[data-print]').forEach((button) => button.addEventListener('click', () => window.print()));
