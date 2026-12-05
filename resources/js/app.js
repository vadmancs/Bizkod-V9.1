// Each screen loads only the script it needs.
if (document.getElementById('map')) {
    import('./map.js');
}
if (document.getElementById('swipe-deck')) {
    import('./swipe.js');
}
