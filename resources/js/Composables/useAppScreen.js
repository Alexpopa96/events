import { computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

/* What the mobile app shell shows for each route. `root` screens are tab
   destinations (no back button); `immersive` screens draw their own cover and
   action bar, so the app bar steps aside (the tab bar stays). */
const SCREENS = {
    'home': { root: true },
    'categories.index': { title: 'Categorii' },
    'categories.show': { title: 'Categorie' },
    'categories.county': { title: 'Categorie' },
    'categories.locality': { title: 'Categorie' },
    'events.categories.show': { title: 'Categorie' },
    'events.categories.county': { title: 'Categorie' },
    'events.categories.locality': { title: 'Categorie' },
    'listings.index': { title: 'Anunțuri' },
    'listings.map': { title: 'Hartă' },
    'listings.show': { title: 'Anunț', immersive: true },
    'providers.index': { title: 'Furnizori' },
    'providers.map': { title: 'Hartă' },
    'providers.show': { title: 'Furnizor', immersive: true },
    'quote-requests.browse': { title: 'Cereri de ofertă' },
    'quote-requests.index': { title: 'Cererile mele' },
    'quote-requests.show': { title: 'Cererea mea' },
    'quote-requests.compare': { title: 'Compară ofertele' },
    'quote-requests.create': { title: 'Cerere nouă' },
    'quote-requests.success': { title: 'Cerere trimisă' },
    'my-event.edit': { title: 'Evenimentul meu' },
    'favorites.index': { title: 'Favorite' },
    'saved-searches.index': { title: 'Căutări salvate' },
    'messages.index': { title: 'Mesaje' },
    'notifications.index': { title: 'Notificări' },
    'profile.show': { title: 'Contul meu' },
    'subscriptions.index': { title: 'Abonamente' },
    'shop.index': { title: 'Invitații' },
    'shop.show': { title: 'Invitație' },
    'my-invitation.show': { title: 'Invitația mea' },
};

export function useAppScreen() {
    const page = usePage();

    const screen = computed(() => {
        page.url; // re-evaluate on every Inertia navigation
        return SCREENS[route().current()] ?? { title: 'EventsHub' };
    });

    const goBack = () => {
        if (window.history.length > 1) window.history.back();
        else router.visit(route('home'));
    };

    return { screen, goBack };
}
