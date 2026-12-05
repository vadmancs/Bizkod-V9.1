// Each screen loads only the script it needs.
if (document.getElementById('map')) {
    import('./map.js');
}
if (document.getElementById('stop-picker')) {
    import('./stops.js');
}
if (document.getElementById('swipe-deck')) {
    import('./swipe.js');
}
if (document.querySelector('[data-live], [data-countdown], [data-code-url], form.js-geo')) {
    import('./trip.js');
}
