<script setup>
/* Picks the exact spot on an OpenStreetMap map: search by name, then drag the pin or tap elsewhere.
   Free services without a key; their terms allow searching on request only, never on each keystroke. */
import { onMounted, onUnmounted, ref } from 'vue';
import Sheet from '@/Components/Planning/Sheet.vue';
import { IconArrowRight, IconMagnifyingGlass, IconMapPin } from '@/icons';
import 'leaflet/dist/leaflet.css';

const props = defineProps({
    title: { type: String, required: true },
    // { name, address, lat, lng }
    place: { type: Object, required: true },
});
const emit = defineEmits(['close', 'pick']);

const SERVICE = 'https://nominatim.openstreetmap.org';

const element = ref(null);
const query = ref([props.place.name, props.place.address].filter(Boolean).join(', '));
const results = ref([]);
const searching = ref(false);
const message = ref('');
const picked = ref(props.place.lat ? { lat: Number(props.place.lat), lng: Number(props.place.lng), address: props.place.address, name: props.place.name } : null);

let L;
let map;
let marker;
let alive = true;
let lookup = 0;

const ask = async (path, params) => {
    const response = await fetch(`${SERVICE}/${path}?${new URLSearchParams({ format: 'jsonv2', addressdetails: 1, 'accept-language': 'ro', ...params })}`);
    if (!response.ok) throw new Error(response.status);

    return response.json();
};

// "Strada Teilor 5, Cluj-Napoca" rather than the service's long chain of regions.
const shortAddress = ({ address = {}, display_name: full = '' }) => {
    const street = [address.road ?? address.pedestrian, address.house_number].filter(Boolean).join(' ');
    const town = address.city ?? address.town ?? address.village ?? address.municipality;

    return [street, town, address.county].filter(Boolean).join(', ') || full;
};

// What the spot is called: a church, a restaurant, a hall. A nearby street is not a name.
const placeName = (found) => {
    const { address = {} } = found;
    const named = address.amenity ?? address.tourism ?? address.leisure ?? address.historic ?? address.shop ?? address.club ?? address.building;

    return named ?? (['highway', 'place', 'boundary'].includes(found.category) ? '' : found.name ?? '');
};

// The first line of a result; a place without a name of its own goes by the start of its full one.
const resultName = (result) => placeName(result) || result.name || result.display_name.split(',')[0];

const pin = (lat, lng, zoom) => {
    if (!marker) {
        const icon = L.divIcon({ className: '', html: '<span class="block h-7 w-7 rounded-full rounded-br-none border-4 border-white bg-primary shadow-ivt-deep" style="transform: rotate(45deg)"></span>', iconSize: [28, 28], iconAnchor: [14, 34] });
        marker = L.marker([lat, lng], { draggable: true, icon }).addTo(map);
        marker.on('dragend', () => point(marker.getLatLng()));
    } else {
        marker.setLatLng([lat, lng]);
    }
    if (zoom) map.setView([lat, lng], zoom);
};

// A spot chosen by hand: the coordinates count, the address is only looked up to be shown.
const point = async ({ lat, lng }) => {
    const current = ++lookup;
    pin(lat, lng);
    // The written name stays unless the new spot has one of its own.
    picked.value = { lat, lng, address: '', name: props.place.name };
    results.value = [];

    try {
        const found = await ask('reverse', { lat, lon: lng, zoom: 18 });
        if (alive && current === lookup && !found.error) picked.value = { lat, lng, address: shortAddress(found), name: placeName(found) || props.place.name };
    } catch { /* the point is kept without an address */ }
};

const choose = (result) => {
    lookup++;
    const lat = Number(result.lat);
    const lng = Number(result.lon);
    picked.value = { lat, lng, address: shortAddress(result), name: placeName(result) || props.place.name };
    results.value = [];
    pin(lat, lng, 17);
};

// The first service wants every word spelled as on the map ("Scaieni" finds nothing for "Scăeni").
// This one forgives that, so it is asked when the first has no answer.
const askForgiving = async (text) => {
    // The box around Romania keeps namesakes from abroad out.
    const response = await fetch(`https://photon.komoot.io/api/?${new URLSearchParams({ q: text, limit: 8, bbox: '20.2,43.6,29.8,48.3' })}`);
    if (!response.ok) throw new Error(response.status);

    return (await response.json()).features
        .filter(({ properties }) => properties.countrycode === 'RO')
        .map(({ properties: p, geometry }) => ({
            place_id: `${p.osm_type}${p.osm_id}`,
            lat: geometry.coordinates[1],
            lon: geometry.coordinates[0],
            name: p.name,
            category: p.osm_key,
            display_name: [p.name, [p.street, p.housenumber].filter(Boolean).join(' '), p.city, p.county].filter(Boolean).join(', '),
            address: { road: p.street, house_number: p.housenumber, city: p.city, county: p.county },
        }));
};

const search = async () => {
    if (!query.value.trim() || searching.value) return;
    searching.value = true;
    message.value = '';

    try {
        const text = query.value.trim();
        results.value = await ask('search', { q: text, limit: 5, countrycodes: 'ro' });
        if (!results.value.length) results.value = await askForgiving(text);
        if (!results.value.length) message.value = 'Nu am găsit locul. Încearcă și orașul, sau atinge direct pe hartă.';
    } catch {
        message.value = 'Căutarea nu răspunde acum. Atinge direct pe hartă.';
    } finally {
        searching.value = false;
    }
};

const confirm = () => emit('pick', {
    lat: Number(picked.value.lat.toFixed(6)),
    lng: Number(picked.value.lng.toFixed(6)),
    address: picked.value.address,
    name: picked.value.name,
});

onMounted(async () => {
    // Loaded on demand: the library needs a browser and most visitors never open the map.
    L = (await import('leaflet')).default;
    if (!alive) return;

    map = L.map(element.value).setView([45.94, 24.97], 6);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>',
    }).addTo(map);
    map.on('click', (event) => point(event.latlng));

    if (picked.value) pin(picked.value.lat, picked.value.lng, 17);
    else search();

    // The sheet may still be settling into its size.
    setTimeout(() => alive && map.invalidateSize(), 200);
});
onUnmounted(() => {
    alive = false;
    map?.remove();
});
</script>

<template>
    <Sheet :title="title" @close="emit('close')">
        <div class="space-y-3">
            <div class="flex gap-2">
                <input v-model="query" type="search" placeholder="Ex. Biserica Sfântul Nicolae, Brașov" aria-label="Caută locul" class="min-w-0 flex-1 rounded-2xl border-ivt-line py-3 text-[14px] focus:border-primary focus:ring-primary" @keydown.enter.prevent="search" />
                <button type="button" class="btn-brand pressable flex w-12 flex-none items-center justify-center rounded-2xl" aria-label="Caută" :disabled="searching" @click="search"><IconMagnifyingGlass class="h-5 w-5" /></button>
            </div>

            <div v-if="searching" class="space-y-2" role="status" aria-label="Se caută">
                <div v-for="n in 3" :key="n" class="flex animate-pulse items-center gap-3 rounded-2xl bg-ivt-paper-2 p-3">
                    <span class="h-10 w-10 flex-none rounded-xl bg-white" />
                    <span class="flex-1 space-y-2"><span class="block h-3 w-2/3 rounded-full bg-white" /><span class="block h-2.5 w-11/12 rounded-full bg-white" /></span>
                </div>
            </div>

            <div v-else-if="results.length">
                <p class="mb-1.5 px-1 text-[11px] font-bold uppercase tracking-[0.14em] text-ivt-ink-faint">{{ results.length === 1 ? 'Un rezultat' : `${results.length} rezultate` }}</p>
                <ul class="max-h-60 space-y-2 overflow-y-auto p-0.5">
                    <li v-for="(result, i) in results" :key="result.place_id" class="rise" :style="{ animationDelay: `${i * 50}ms` }">
                        <button type="button" class="pressable group flex w-full items-center gap-3 rounded-2xl bg-white p-3 text-left ring-1 ring-ivt-line transition hover:bg-primary/5 hover:ring-primary/50 focus-visible:ring-2 focus-visible:ring-primary" @click="choose(result)">
                            <span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl bg-primary/10 text-primary transition-colors group-hover:bg-primary group-hover:text-white"><IconMapPin class="h-5 w-5" /></span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-[14px] font-bold">{{ resultName(result) }}</span>
                                <span class="block truncate text-[12.5px] text-ivt-ink-soft">{{ shortAddress(result) }}</span>
                            </span>
                            <IconArrowRight class="h-4 w-4 flex-none text-ivt-ink-faint transition group-hover:translate-x-0.5 group-hover:text-primary" />
                        </button>
                    </li>
                </ul>
            </div>
            <p v-if="message" class="text-[12.5px] text-ivt-ink-soft" role="status">{{ message }}</p>

            <div ref="element" class="isolate h-72 w-full overflow-hidden rounded-2xl bg-ivt-paper-2" />

            <div v-if="picked" class="space-y-2">
                <label class="block">
                    <span class="mb-1 block text-[12px] font-bold text-ivt-ink-faint">Denumire</span>
                    <input v-model="picked.name" type="text" maxlength="150" placeholder="Scrie denumirea locului" class="w-full rounded-2xl border-ivt-line py-2.5 text-[14px] focus:border-primary focus:ring-primary" />
                </label>
                <label class="block">
                    <span class="mb-1 block text-[12px] font-bold text-ivt-ink-faint">Adresă</span>
                    <input v-model="picked.address" type="text" maxlength="250" class="w-full rounded-2xl border-ivt-line py-2.5 text-[14px] focus:border-primary focus:ring-primary" />
                </label>
            </div>
            <p v-else class="text-[12.5px] text-ivt-ink-soft">Atinge harta sau mută pinul pe intrarea exactă.</p>
            <button type="button" class="btn-brand pressable w-full rounded-full py-3.5 text-sm font-bold disabled:opacity-50" :disabled="!picked" @click="confirm">Folosește locația</button>
        </div>
    </Sheet>
</template>

<style scoped>
.rise {
    animation: rise 0.4s cubic-bezier(0.16, 1, 0.3, 1) backwards;
}

@keyframes rise {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
}

@media (prefers-reduced-motion: reduce) {
    .rise {
        animation: none;
    }
}
</style>
