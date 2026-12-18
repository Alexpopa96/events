import { computed, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';

/*
 * The header's favorites count. The server number arrives with every page; a click
 * adds a pending change on top of it at once, and takes it off when the request
 * finishes (by then the page carries the new number, or the click failed).
 */
const pending = ref(0);

export function adjustFavoritesCount(delta) {
    pending.value += delta;
}

export function useFavoritesCount() {
    const page = usePage();

    return computed(() => Math.max(0, (page.props.favoritesCount ?? 0) + pending.value));
}
