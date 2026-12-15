import { computed, reactive } from 'vue';
import { usePage } from '@inertiajs/vue3';

/*
 * Favorites changed during this visit. "Back" restores a page with the props it had
 * before the click, so the latest choice has to live outside the page. It also keeps
 * two hearts for the same item (e.g. phone and desktop cards) in step.
 * Only written in the browser, after a click.
 */
const changes = reactive(new Map());

export function useFavoriteState(type, slug, initial) {
    const page = usePage();
    const key = () => `${page.props.auth?.user?.id}:${type}:${slug}`;

    return computed({
        get: () => changes.get(key()) ?? initial,
        set: (value) => changes.set(key(), value),
    });
}
