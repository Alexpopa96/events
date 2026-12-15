<script setup>
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import {
    IconChatCircle,
    IconChats,
    IconCopy,
    IconDotsThree,
    IconEye,
    IconMapPin,
    IconPencil,
    IconPencilSimple,
    IconPhone,
    IconTrash,
} from '@/icons';
import { categoryIcon } from '@/Composables/useCategoryIcon';
import { formatListingPrice } from '@/Composables/useListingPrice';

const props = defineProps({
    listing: { type: Object, required: true },
    // { views_count, phone_clicks, whatsapp_clicks } from the events log.
    stats: { type: Object, default: null },
});

const emit = defineEmits(['delete']);

const statusMeta = {
    draft: { label: 'Ciornă', class: 'bg-ivt-paper-2 text-ivt-ink-soft' },
    pending_review: { label: 'În verificare', class: 'bg-warning-50 text-warning-600' },
    published: { label: 'Publicat', class: 'bg-success-50 text-success-600' },
    rejected: { label: 'Respins', class: 'bg-danger-50 text-danger-600' },
    archived: { label: 'Arhivat', class: 'bg-ivt-paper-2 text-ivt-ink-soft' },
};

const hidden = computed(() => props.listing.status === 'published' && props.listing.hidden_by_plan);
const status = computed(() => {
    if (hidden.value) return { label: 'Ascuns', class: 'bg-warning-50 text-warning-700' };

    return statusMeta[props.listing.status] ?? { label: props.listing.status, class: 'bg-ivt-paper-2 text-ivt-ink-soft' };
});

const icon = computed(() => categoryIcon(props.listing.category_slug));
const price = computed(() => formatListingPrice(props.listing));
const location = computed(() => [props.listing.locality?.name, props.listing.county?.name].filter(Boolean).join(', '));

const metrics = computed(() => [
    { label: 'Vizualizări', value: props.stats?.views_count ?? props.listing.views_count ?? 0, icon: IconEye },
    { label: 'Apeluri', value: props.stats?.phone_clicks ?? 0, icon: IconPhone },
    { label: 'WhatsApp', value: props.stats?.whatsapp_clicks ?? 0, icon: IconChatCircle },
]);

const menuOpen = ref(false);

const activating = ref(false);
const activate = () => {
    if (activating.value) return;
    activating.value = true;
    router.post(route('provider.listings.activate', props.listing.id), {}, {
        preserveScroll: true,
        onFinish: () => { activating.value = false; },
    });
};

const duplicating = ref(false);
const duplicate = () => {
    menuOpen.value = false;
    if (duplicating.value) return;
    duplicating.value = true;
    router.post(route('provider.listings.duplicate', props.listing.id), {}, {
        preserveScroll: true,
        onFinish: () => { duplicating.value = false; },
    });
};

/* ---------- inline price edit ---------- */
const priceTypes = [
    { value: 'fixed', label: 'Preț fix' },
    { value: 'starting_from', label: 'De la' },
    { value: 'per_hour', label: 'Pe oră' },
    { value: 'on_request', label: 'La cerere' },
];

const editingPrice = ref(false);
const priceForm = ref({ price_type: 'on_request', price_from: '', price_to: '' });
const savingPrice = ref(false);

const startPriceEdit = () => {
    priceForm.value = {
        price_type: props.listing.price_type,
        price_from: props.listing.price_from ?? '',
        price_to: props.listing.price_to ?? '',
    };
    editingPrice.value = true;
};

const savePrice = () => {
    savingPrice.value = true;
    router.patch(route('provider.listings.price', props.listing.id), priceForm.value, {
        preserveScroll: true,
        onSuccess: () => { editingPrice.value = false; },
        onFinish: () => { savingPrice.value = false; },
    });
};

const priceInput = 'rounded-lg border-ivt-line py-1.5 text-sm text-ivt-ink placeholder:text-ivt-ink-soft/50 focus:border-primary focus:ring-primary';
</script>

<template>
    <li class="group px-3 py-3 transition-colors first:rounded-t-2xl last:rounded-b-2xl hover:bg-ivt-paper-2/40 sm:px-4">
        <div class="flex items-center gap-3">
            <Link
                :href="route('provider.listings.edit', listing.id)"
                class="relative flex h-14 w-[4.5rem] flex-none items-center justify-center overflow-hidden rounded-xl bg-ivt-paper-2"
                :aria-label="`Editează ${listing.title}`"
            >
                <img v-if="listing.cover_url" :src="listing.cover_url" alt="" loading="lazy" class="h-full w-full object-cover" />
                <component :is="icon" v-else class="h-6 w-6 text-primary/40" />
                <span v-if="listing.photos_count > 1" class="absolute bottom-1 right-1 rounded-full bg-ivt-ink/70 px-1.5 text-[10px] font-semibold tabular-nums leading-4 text-white">
                    {{ listing.photos_count }}
                </span>
            </Link>

            <div class="min-w-0 flex-1">
                <div class="flex min-w-0 items-center gap-2">
                    <Link :href="route('provider.listings.edit', listing.id)" class="truncate text-sm font-semibold text-ivt-ink hover:text-primary">
                        {{ listing.title }}
                    </Link>
                    <span class="flex-none rounded-full px-2 py-0.5 text-[11px] font-semibold" :class="status.class">{{ status.label }}</span>
                </div>
                <p class="mt-0.5 flex min-w-0 items-center gap-1.5 text-xs text-ivt-ink-soft">
                    <span class="truncate">{{ listing.category }}</span>
                    <template v-if="location">
                        <IconMapPin class="hidden h-3.5 w-3.5 flex-none text-ivt-ink-faint sm:block" />
                        <span class="hidden truncate sm:block">{{ location }}</span>
                    </template>
                    <span class="hidden flex-none text-ivt-ink-faint md:block">· {{ listing.posted_at }}</span>
                </p>
                <button type="button" class="group/price mt-0.5 inline-flex items-center gap-1 text-[13px] font-semibold text-ivt-ink" title="Modifică prețul" @click="startPriceEdit">
                    {{ price }}
                    <IconPencil class="h-3 w-3 text-ivt-ink-faint group-hover/price:text-primary" />
                </button>
            </div>

            <div class="hidden flex-none items-center gap-4 text-[13px] tabular-nums text-ivt-ink-soft xl:flex">
                <span v-for="metric in metrics" :key="metric.label" class="flex w-12 items-center gap-1.5" :title="metric.label">
                    <component :is="metric.icon" class="h-4 w-4 flex-none text-ivt-ink-faint" /> {{ metric.value }}
                </span>
                <Link :href="route('provider.messages.index', { listing: listing.id })" class="flex w-12 items-center gap-1.5 hover:text-primary" title="Mesaje de la clienți">
                    <IconChats class="h-4 w-4 flex-none" /> {{ listing.conversations_count ?? 0 }}
                </Link>
            </div>

            <Link
                :href="route('provider.listings.edit', listing.id)"
                class="hidden h-9 w-9 flex-none items-center justify-center rounded-full border border-ivt-line text-ivt-ink-soft transition-colors hover:border-primary hover:text-primary sm:flex"
                aria-label="Editează"
                title="Editează"
            >
                <IconPencilSimple class="h-4 w-4" />
            </Link>

            <div class="relative flex-none">
                <button
                    type="button"
                    class="flex h-9 w-9 items-center justify-center rounded-full text-ivt-ink-soft transition-colors hover:bg-ivt-paper-2 hover:text-ivt-ink"
                    aria-label="Opțiuni anunț"
                    aria-haspopup="menu"
                    :aria-expanded="menuOpen"
                    @click="menuOpen = !menuOpen"
                >
                    <IconDotsThree class="h-5 w-5" />
                </button>
                <div v-if="menuOpen" class="fixed inset-0 z-20" @click="menuOpen = false"></div>
                <div v-if="menuOpen" role="menu" class="absolute right-0 top-full z-30 mt-1 w-44 rounded-2xl border border-ivt-line bg-white p-1.5 shadow-[0_12px_32px_-8px_rgba(11,16,32,0.2)]">
                    <Link :href="route('provider.listings.edit', listing.id)" class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm text-ivt-ink-soft hover:bg-ivt-paper-2 hover:text-ivt-ink">
                        <IconPencilSimple class="h-4 w-4" /> Editează
                    </Link>
                    <Link :href="route('provider.messages.index', { listing: listing.id })" class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm text-ivt-ink-soft hover:bg-ivt-paper-2 hover:text-ivt-ink xl:hidden">
                        <IconChats class="h-4 w-4" /> Mesaje ({{ listing.conversations_count ?? 0 }})
                    </Link>
                    <button type="button" :disabled="duplicating" class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-sm text-ivt-ink-soft hover:bg-ivt-paper-2 hover:text-ivt-ink disabled:opacity-50" @click="duplicate">
                        <IconCopy class="h-4 w-4" /> Duplică
                    </button>
                    <button type="button" class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-sm text-danger-600 hover:bg-danger-50" @click="menuOpen = false; emit('delete', listing)">
                        <IconTrash class="h-4 w-4" /> Șterge
                    </button>
                </div>
            </div>
        </div>

        <div v-if="hidden" class="mt-2 flex items-center justify-between gap-3 rounded-xl bg-warning-50 px-3 py-2">
            <p class="text-xs text-warning-700">Nu este vizibil clienților: depășește limita planului.</p>
            <button type="button" :disabled="activating" class="flex-none rounded-full bg-primary px-4 py-1.5 text-xs font-semibold text-white hover:bg-primary-bright disabled:opacity-50" @click="activate">
                Activează
            </button>
        </div>

        <form v-if="editingPrice" class="mt-2 flex flex-wrap items-center gap-2 rounded-xl bg-ivt-paper-2 p-3" @submit.prevent="savePrice">
            <select v-model="priceForm.price_type" aria-label="Tip preț" :class="priceInput">
                <option v-for="type in priceTypes" :key="type.value" :value="type.value">{{ type.label }}</option>
            </select>
            <template v-if="priceForm.price_type !== 'on_request'">
                <input v-model.number="priceForm.price_from" type="number" min="0" placeholder="Preț" aria-label="Preț" class="w-28" :class="priceInput" />
                <input v-if="priceForm.price_type === 'fixed'" v-model.number="priceForm.price_to" type="number" min="0" placeholder="până la" aria-label="Preț până la" class="w-28" :class="priceInput" />
            </template>
            <button type="submit" :disabled="savingPrice" class="rounded-full bg-primary px-4 py-1.5 text-xs font-semibold text-white hover:bg-primary-bright disabled:opacity-50">Salvează</button>
            <button type="button" class="rounded-full px-3 py-1.5 text-xs font-medium text-ivt-ink-soft hover:bg-white" @click="editingPrice = false">Anulează</button>
        </form>
    </li>
</template>
