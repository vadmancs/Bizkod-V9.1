import L from 'leaflet';

/**
 * "Stops on the tour" picker on the guide's tour form.
 *
 * Every place is a pin on the map. Clicking a pin adds it to the tour,
 * clicking it again removes it. The chosen stops are shown as a numbered
 * list in the order they were picked; stop 1 is the meeting point.
 *
 * The form still works without JavaScript: the plain multi-select below
 * the map is only replaced when this script runs.
 */
const picker = document.getElementById('stop-picker');
const places = JSON.parse(picker.dataset.places);        // [{id, name, city, city_id, lat, lng}]
const max = Number(picker.dataset.max);
const list = picker.querySelector('[data-stop-list]');
const empty = picker.querySelector('[data-stop-empty]');
const citySelect = document.getElementById('city_id');

const byId = new Map(places.map((place) => [place.id, place]));
let chosen = JSON.parse(picker.dataset.selected).filter((id) => byId.has(id)); // ids, in tour order
const minutes = JSON.parse(picker.dataset.minutes || '{}');                    // place id → planned minutes at the stop

// The script takes over from the plain select (its values are sent as hidden inputs instead).
picker.querySelector('[data-stop-fallback]').remove();
picker.querySelector('[data-stop-ui]').hidden = false;

const map = L.map(picker.querySelector('[data-stop-map]'), { scrollWheelZoom: false, worldCopyJump: true }).setView([44.0, 20.9], 7)   // all of Serbia;
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 18,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
}).addTo(map);

const style = (selected) => ({
    radius: selected ? 11 : 8, color: selected ? '#0c1a22' : '#ffffff', weight: 2,
    fillColor: selected ? '#f5b041' : '#4f8a8b', fillOpacity: 0.9,
});

const pins = new Map();
places.forEach((place) => {
    const pin = L.circleMarker([place.lat, place.lng], style(false)).addTo(map);
    // Leaflet would treat a string as HTML, so the name goes in as a text-only element.
    const label = document.createElement('span');
    label.textContent = `${place.name} – ${place.city}`;
    pin.bindTooltip(label);
    pin.on('click', () => toggle(place.id));
    pins.set(place.id, pin);
});

function toggle(id) {
    if (chosen.includes(id)) {
        chosen = chosen.filter((other) => other !== id);
    } else if (chosen.length < max) {
        chosen.push(id);
    } else {
        picker.querySelector('[data-stop-hint]').textContent = `A tour can have at most ${max} stops. Remove one first.`;
        return;
    }
    render();
}

function move(id, step) {
    const from = chosen.indexOf(id);
    const to = from + step;
    if (to < 0 || to >= chosen.length) return;
    [chosen[from], chosen[to]] = [chosen[to], chosen[from]];
    render();
}

function button(label, title, onClick) {
    const node = document.createElement('button');
    node.type = 'button';
    node.className = 'btn size-9 p-0 text-sm';   // big enough for a finger
    node.textContent = label;
    node.title = title;
    node.setAttribute('aria-label', title);
    node.addEventListener('click', onClick);
    return node;
}

/** Redraw the list, the hidden inputs and the pin colours from `chosen`. */
function render() {
    pins.forEach((pin, id) => {
        const selected = chosen.includes(id);
        pin.setStyle(style(selected));
        if (selected) pin.bringToFront();
    });

    list.replaceChildren(...chosen.map((id, index) => {
        const place = byId.get(id);
        const item = document.createElement('li');
        item.className = 'flex items-center gap-2 rounded-xl border border-line bg-panel px-3 py-2 text-sm';

        const number = document.createElement('span');
        number.className = 'step-number';
        number.textContent = index + 1;

        const name = document.createElement('button');
        name.type = 'button';
        name.className = 'flex-1 text-left';
        name.textContent = `${place.name} – ${place.city}${index === 0 ? '  (meeting point)' : ''}`;
        name.title = 'Show on the map';
        name.addEventListener('click', () => map.setView([place.lat, place.lng], 15));

        // This hidden input is what the server receives: stops[] in tour order.
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'stops[]';
        input.value = id;

        // Optional: planned minutes at this stop (sent as stop_minutes[place id]).
        const stay = document.createElement('input');
        stay.type = 'number';
        stay.name = `stop_minutes[${id}]`;
        stay.min = 5;
        stay.max = 600;
        stay.step = 5;
        stay.placeholder = 'min';
        stay.title = 'Planned minutes at this stop (optional)';
        stay.setAttribute('aria-label', `Minutes at ${place.name}`);
        stay.className = 'input w-20 px-2 py-1 text-sm';
        stay.value = minutes[id] ?? '';
        stay.addEventListener('input', () => { minutes[id] = stay.value; });

        item.append(
            number, name, input, stay,
            button('↑', 'Move earlier', () => move(id, -1)),
            button('↓', 'Move later', () => move(id, 1)),
            button('✕', 'Remove this stop', () => toggle(id)),
        );
        return item;
    }));

    empty.hidden = chosen.length > 0;
    picker.querySelector('[data-stop-hint]').textContent = `${chosen.length} of ${max} stops chosen.`;
}

/** Show the tour's city: its chosen stops if there are any, otherwise all places of the city. */
function showCity() {
    const cityId = Number(citySelect.value);
    const option = citySelect.selectedOptions[0];
    const inCity = places.filter((place) => place.city_id === cityId).map((place) => [place.lat, place.lng]);

    if (inCity.length > 1) {
        map.fitBounds(inCity, { padding: [40, 40], maxZoom: 15 });
    } else if (inCity.length === 1) {
        map.setView(inCity[0], 14);
    } else if (option?.dataset.lat) {
        map.setView([Number(option.dataset.lat), Number(option.dataset.lng)], 12);
    }
}

citySelect.addEventListener('change', showCity);
picker.querySelector('[data-stop-all]').addEventListener('click', () => {
    map.fitBounds(places.map((place) => [place.lat, place.lng]), { padding: [30, 30] });
});

render();
if (chosen.length > 0) {
    const points = chosen.map((id) => [byId.get(id).lat, byId.get(id).lng]);
    points.length > 1 ? map.fitBounds(points, { padding: [60, 60], maxZoom: 15 }) : map.setView(points[0], 14);
} else {
    showCity();
}
