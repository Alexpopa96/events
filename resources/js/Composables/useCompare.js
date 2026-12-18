import { computed, ref } from 'vue';

/*
 * The listings a visitor picked to compare, kept in the browser so it works without
 * an account and survives page changes. Only the slug and what the bar needs to show.
 */
const KEY = 'compare.listings';
export const COMPARE_MAX = 4;

const read = () => {
    if (typeof window === 'undefined') return [];
    try {
        const stored = JSON.parse(window.localStorage.getItem(KEY) ?? '[]');
        return Array.isArray(stored) ? stored.filter((item) => item?.slug).slice(0, COMPARE_MAX) : [];
    } catch {
        return [];
    }
};

const items = ref([]);
let loaded = false;

const persist = () => window.localStorage.setItem(KEY, JSON.stringify(items.value));

export function useCompare() {
    if (!loaded && typeof window !== 'undefined') {
        items.value = read();
        loaded = true;
        // Another tab changed the list.
        window.addEventListener('storage', (event) => { if (event.key === KEY) items.value = read(); });
    }

    const has = (slug) => items.value.some((item) => item.slug === slug);
    const full = computed(() => items.value.length >= COMPARE_MAX);

    /** Returns false when the list is full and the item could not be added. */
    const toggle = (listing) => {
        if (has(listing.slug)) {
            items.value = items.value.filter((item) => item.slug !== listing.slug);
            persist();
            return true;
        }
        if (full.value) return false;
        items.value = [...items.value, { slug: listing.slug, title: listing.title, cover_url: listing.cover_url ?? null }];
        persist();
        return true;
    };
    const remove = (slug) => { items.value = items.value.filter((item) => item.slug !== slug); persist(); };
    const clear = () => { items.value = []; persist(); };
    const href = computed(() => route('listings.compare', { anunturi: items.value.map((item) => item.slug) }));

    return { items, has, full, toggle, remove, clear, href, max: COMPARE_MAX };
}
