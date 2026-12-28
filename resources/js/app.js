/**
 * RePlate front-end behaviour (vanilla JS + Bootstrap + Leaflet).
 * Everything is progressive enhancement: pages work without JS, and these
 * modules add maps, live countdowns and polling for real-time updates.
 */
import * as bootstrap from 'bootstrap';
import L from 'leaflet';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';

window.bootstrap = bootstrap;
delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({ iconRetinaUrl: markerIcon2x, iconUrl: markerIcon, shadowUrl: markerShadow });

const TILE_URL = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
const TILE_ATTR = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;
const json = (url, opts = {}) => fetch(url, {
    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf(), ...(opts.headers || {}) },
    credentials: 'same-origin', ...opts,
}).then((r) => (r.ok ? r.json() : Promise.reject(r)));
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

const colouredIcon = (colour) => L.divIcon({
    className: '',
    html: `<span style="display:block;width:18px;height:18px;border-radius:50%;background:${colour};border:3px solid #fff;box-shadow:0 0 0 1px rgba(0,0,0,.3)"></span>`,
    iconSize: [18, 18], iconAnchor: [9, 9],
});
const ICONS = { donor: colouredIcon('#41704b'), recipient: colouredIcon('#ed7445'), rider: colouredIcon('#2b4f7a'), me: colouredIcon('#e4a34e') };

/* ---------- Maps: <div data-map='{"center":[lat,lng],"markers":[...],"route":true}'> ---------- */
function initMap(el) {
    const cfg = JSON.parse(el.dataset.map || '{}');
    const map = L.map(el).setView(cfg.center || [23.7808, 90.4006], cfg.zoom || 13);
    L.tileLayer(TILE_URL, { attribution: TILE_ATTR, maxZoom: 19 }).addTo(map);
    el._map = map;
    const layer = L.layerGroup().addTo(map);
    el._layer = layer;
    renderMarkers(el, cfg.markers || [], cfg.route);
    return map;
}

function renderMarkers(el, markers, route = false) {
    const map = el._map; const layer = el._layer;
    layer.clearLayers();
    const points = [];
    markers.forEach((m) => {
        if (m.lat == null || m.lng == null) return;
        const mk = L.marker([m.lat, m.lng], { icon: ICONS[m.type] || new L.Icon.Default() }).addTo(layer);
        if (m.popup) mk.bindPopup(m.popup);
        points.push([m.lat, m.lng]);
    });
    if (route && points.length > 1) L.polyline(points, { color: '#ed7445', weight: 4, dashArray: '6 8' }).addTo(layer);
    if (points.length > 1) map.fitBounds(points, { padding: [30, 30] });
    else if (points.length === 1) map.setView(points[0], 14);
}

/* ---------- Location picker: sets hidden lat/lng inputs ---------- */
function initPicker(el) {
    const latInput = document.querySelector(el.dataset.lat);
    const lngInput = document.querySelector(el.dataset.lng);
    const lat = parseFloat(latInput.value) || parseFloat(el.dataset.defaultLat);
    const lng = parseFloat(lngInput.value) || parseFloat(el.dataset.defaultLng);
    const map = L.map(el).setView([lat, lng], latInput.value ? 15 : 12);
    L.tileLayer(TILE_URL, { attribution: TILE_ATTR, maxZoom: 19 }).addTo(map);
    const marker = L.marker([lat, lng], { draggable: true }).addTo(map);
    if (!latInput.value) marker.setOpacity(0.5);
    const set = (ll) => {
        marker.setLatLng(ll).setOpacity(1);
        latInput.value = ll.lat.toFixed(7);
        lngInput.value = ll.lng.toFixed(7);
    };
    map.on('click', (e) => set(e.latlng));
    marker.on('dragend', () => set(marker.getLatLng()));
    const btn = document.querySelector(el.dataset.locate);
    btn?.addEventListener('click', () => {
        if (!navigator.geolocation) return;
        btn.disabled = true;
        navigator.geolocation.getCurrentPosition((p) => {
            const ll = L.latLng(p.coords.latitude, p.coords.longitude);
            set(ll); map.setView(ll, 16); btn.disabled = false;
        }, () => { btn.disabled = false; alert('Could not get your location. Click on the map instead.'); });
    });
    // Leaflet needs a resize when shown inside tabs/collapses.
    setTimeout(() => map.invalidateSize(), 200);
}

/* ---------- Countdowns: <span data-countdown="ISO" data-expired-text="Expired"> ---------- */
function tickCountdowns() {
    const now = Date.now();
    document.querySelectorAll('[data-countdown]').forEach((el) => {
        const diff = new Date(el.dataset.countdown).getTime() - now;
        if (diff <= 0) {
            el.textContent = el.dataset.expiredText || 'Expired';
            el.classList.add('urgent');
            return;
        }
        const h = Math.floor(diff / 3.6e6); const m = Math.floor((diff % 3.6e6) / 6e4); const s = Math.floor((diff % 6e4) / 1e3);
        el.textContent = h > 0 ? `${h}h ${String(m).padStart(2, '0')}m` : `${m}m ${String(s).padStart(2, '0')}s`;
        el.classList.toggle('urgent', diff < 60 * 60 * 1000);
    });
}

/* ---------- Notification bell polling ---------- */
function initBell(el) {
    const badge = el.querySelector('[data-bell-count]');
    const list = document.querySelector('[data-bell-list]');
    const refresh = () => json(el.dataset.bell).then((d) => {
        badge.textContent = d.unread > 99 ? '99+' : d.unread;
        badge.classList.toggle('d-none', d.unread === 0);
        if (list) {
            list.innerHTML = d.latest.length
                ? d.latest.map((n) => `<li><a class="dropdown-item py-2 text-wrap" href="${esc(n.url)}"><i class="bi bi-${esc(n.icon)} me-2 text-primary"></i><strong>${esc(n.title)}</strong><div class="small text-muted">${esc(n.body)}</div><div class="small text-muted">${esc(n.time)}</div></a></li>`).join('')
                : '<li><span class="dropdown-item-text text-muted small">No unread notifications</span></li>';
        }
    }).catch(() => {});
    refresh();
    setInterval(refresh, 20000);
}

/* ---------- Chat polling: <div data-chat="pollUrl" data-last-id="n"> ---------- */
function initChat(el) {
    const box = el.querySelector('[data-chat-box]');
    const form = el.querySelector('form');
    let last = parseInt(el.dataset.lastId || '0', 10);
    const append = (m) => {
        if (m.id <= last) return;
        last = m.id;
        box.querySelector('[data-chat-empty]')?.remove();
        box.insertAdjacentHTML('beforeend', `<div class="chat-msg ${m.mine ? 'mine' : 'bg-light'} rounded-3 p-2 mb-2"><div class="small fw-semibold">${esc(m.sender)} <span class="text-muted fw-normal">· ${esc(m.role)} · ${esc(m.time)}</span></div><div>${m.body}</div></div>`);
        box.scrollTop = box.scrollHeight;
    };
    box.scrollTop = box.scrollHeight;
    setInterval(() => json(`${el.dataset.chat}?after=${last}`).then((ms) => ms.forEach(append)).catch(() => {}), 8000);
    form?.addEventListener('submit', (e) => {
        e.preventDefault();
        const input = form.querySelector('textarea');
        if (!input.value.trim()) return;
        json(form.action, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ body: input.value }) })
            .then((m) => { append(m); input.value = ''; })
            .catch(() => form.submit());
    });
}

/* ---------- Live status refresh: reload when an allocation's status changes ---------- */
function initLiveStatus(el) {
    const initial = el.dataset.status;
    setInterval(() => json(el.dataset.liveStatus).then((d) => {
        if (d.status !== initial) window.location.reload();
    }).catch(() => {}), 15000);
}

/* ---------- Live listings map on browse page ---------- */
function initLiveListings(el) {
    const mapEl = document.querySelector(el.dataset.mapTarget);
    const counter = document.querySelector('[data-live-count]');
    setInterval(() => json(el.dataset.liveListings).then((items) => {
        if (mapEl?._map) {
            renderMarkers(mapEl, items.map((i) => ({
                lat: i.lat, lng: i.lng, type: 'donor',
                popup: `<strong>${esc(i.title)}</strong><br>${esc(i.remaining)} ${esc(i.unit)} · ${esc(i.donor)}<br><a href="${esc(i.url)}">View &amp; claim</a>`,
            })));
        }
        if (counter) counter.textContent = items.length;
    }).catch(() => {}), 30000);
}

/* ---------- Live region: re-read this page and swap the region when its version changes ---------- */
function initLiveRegion() {
    const find = (root) => root.querySelector('[data-live-region]');
    const version = (el) => el.dataset.liveRegion.trim();
    // Leave the page alone while someone is declining a task or sending a form.
    const busy = (el) => el.querySelector('.collapse.show, .collapsing') || el.querySelector('input:focus, :focus-visible');
    let sending = false;
    document.addEventListener('submit', (e) => { sending = !e.defaultPrevented; });
    const refresh = () => {
        if (document.hidden || sending || busy(find(document))) return;
        fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then((r) => (r.ok ? r.text() : Promise.reject(r)))
            .then((html) => {
                const old = find(document);
                const fresh = find(new DOMParser().parseFromString(html, 'text/html'));
                if (!fresh || sending || busy(old) || version(fresh) === version(old)) return;
                old.querySelectorAll('[data-map]').forEach((m) => m._map?.remove());
                old.replaceWith(fresh);
                fresh.querySelectorAll('[data-map]').forEach(initMap);
                tickCountdowns();
            }).catch(() => {});
    };
    setInterval(refresh, 15000);
    document.addEventListener('visibilitychange', refresh);
    window.addEventListener('pageshow', (e) => { if (e.persisted) { sending = false; refresh(); } });
}

/* ---------- Rider availability: share location when going online ---------- */
function initAvailability(form) {
    form.addEventListener('submit', (e) => {
        const goingOnline = form.querySelector('[name=is_available]').value === '1';
        if (!goingOnline || !navigator.geolocation || form.dataset.located) return;
        e.preventDefault();
        navigator.geolocation.getCurrentPosition((p) => {
            form.querySelector('[name=latitude]').value = p.coords.latitude.toFixed(7);
            form.querySelector('[name=longitude]').value = p.coords.longitude.toFixed(7);
            form.dataset.located = '1'; form.submit();
        }, () => { form.dataset.located = '1'; form.submit(); }, { timeout: 8000 });
    });
}

/* ---------- Bulk donation: add/remove item rows ---------- */
function initRepeater(el) {
    const tpl = document.querySelector(el.dataset.repeater);
    const list = el.querySelector('[data-repeater-list]');
    // Continue after the highest index already rendered (old() rows may have gaps).
    let index = 1 + Math.max(-1, ...[...list.querySelectorAll('[name^="items["]')]
        .map((i) => parseInt(i.name.match(/^items\[(\d+)\]/)?.[1] ?? '-1', 10)));
    el.querySelector('[data-repeater-add]').addEventListener('click', () => {
        list.insertAdjacentHTML('beforeend', tpl.innerHTML.replaceAll('__INDEX__', index++));
    });
    list.addEventListener('click', (e) => {
        if (e.target.closest('[data-repeater-remove]') && list.querySelectorAll('[data-repeater-item]').length > 1) e.target.closest('[data-repeater-item]').remove();
    });
}

/* ---------- One-time code: one real input drawn as separate boxes ---------- */
function initOtp(el) {
    const input = el.querySelector('input');
    const boxes = [...el.querySelectorAll('.otp-boxes span')];
    const draw = () => {
        input.value = input.value.replace(/\D/g, '').slice(0, boxes.length);
        boxes.forEach((b, i) => {
            b.textContent = input.value[i] ?? '';
            b.classList.toggle('cur', i === Math.min(input.value.length, boxes.length - 1));
        });
    };
    input.addEventListener('input', draw);
    draw();
}

/* ---------- File drop zone: show the chosen file name ---------- */
function initDropzone(el) {
    const input = el.querySelector('input[type=file]');
    const label = el.querySelector('[data-file-name]');
    const initial = label.textContent;
    input.addEventListener('change', () => { label.textContent = [...input.files].map((f) => f.name).join(', ') || initial; });
    ['dragover', 'dragleave', 'drop'].forEach((t) => el.addEventListener(t, () => el.classList.toggle('over', t === 'dragover')));
}

/* ---------- Preset reasons: a radio or select that fills a message box ---------- */
function initFill(el) {
    el.addEventListener('change', () => {
        const box = document.querySelector(el.dataset.fill);
        const text = (el.selectedOptions?.[0] ?? el).dataset.text;
        // Never overwrite something the administrator typed.
        if (!box.value.trim() || box.value === box.dataset.filled) box.value = box.dataset.filled = text;
        if (!text) box.focus();
    });
}

/* ---------- Email draft: <form data-mail-draft="address"> opens the mail app ---------- */
function initMailDraft(form) {
    form.addEventListener('submit', (e) => {
        e.preventDefault();
        const items = [...form.querySelectorAll('[name=items]:checked')].map((i) => `- ${i.value}`);
        const deadline = form.querySelector('[name=deadline]').value;
        const body = [
            `Hello ${form.dataset.name},`, form.querySelector('[name=message]').value.trim(),
            items.length ? `Please send us:\n${items.join('\n')}` : '',
            `Reply to this email${deadline ? ` by ${new Date(`${deadline}T00:00`).toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' })}` : ''}.`,
            'The RePlate team',
        ].filter(Boolean).join('\n\n');
        window.location.href = `mailto:${encodeURIComponent(form.dataset.mailDraft)}?subject=${encodeURIComponent(form.dataset.subject)}&body=${encodeURIComponent(body)}`;
    });
}

/* ---------- Confirm dialogs for destructive forms ---------- */
document.addEventListener('submit', (e) => {
    const msg = e.target.dataset.confirm;
    if (msg && !window.confirm(msg)) e.preventDefault();
}, true);

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-map]').forEach(initMap);
    document.querySelectorAll('[data-picker]').forEach(initPicker);
    document.querySelectorAll('[data-bell]').forEach(initBell);
    document.querySelectorAll('[data-chat]').forEach(initChat);
    document.querySelectorAll('[data-live-status]').forEach(initLiveStatus);
    document.querySelectorAll('[data-live-listings]').forEach(initLiveListings);
    if (document.querySelector('[data-live-region]')) initLiveRegion();
    document.querySelectorAll('[data-availability]').forEach(initAvailability);
    document.querySelectorAll('[data-repeater]').forEach(initRepeater);
    document.querySelectorAll('[data-otp]').forEach(initOtp);
    document.querySelectorAll('[data-dropzone]').forEach(initDropzone);
    document.querySelectorAll('[data-fill]').forEach(initFill);
    document.querySelectorAll('[data-mail-draft]').forEach(initMailDraft);
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((t) => new bootstrap.Tooltip(t));
    tickCountdowns();
    setInterval(tickCountdowns, 1000);
});
