import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { useFavoriteState } from '@/Composables/useFavoriteState';
import { adjustFavoritesCount } from '@/Composables/useFavoritesCount';
import { useFavoriteFly } from '@/Composables/useFavoriteFly';

export function useProviderFavoriteToggle(providerSlug, initial, onToggled, imageUrl = null) {
    const isFavorited = useFavoriteState('provider', providerSlug, initial);
    const toggling = ref(false);
    const { fly } = useFavoriteFly();

    const toggle = (event) => {
        if (toggling.value) {
            return;
        }

        const next = !isFavorited.value;
        const sourceEl = event?.currentTarget ?? null;
        const delta = next ? 1 : -1;
        isFavorited.value = next;
        toggling.value = true;
        adjustFavoritesCount(delta);

        router.post(route('providers.favorite', providerSlug), {}, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                if (next && sourceEl) {
                    fly(sourceEl, imageUrl);
                }
                onToggled?.(next);
            },
            onError: () => { isFavorited.value = !next; },
            onFinish: () => {
                toggling.value = false;
                adjustFavoritesCount(-delta);
            },
        });
    };

    return { isFavorited, toggling, toggle };
}
