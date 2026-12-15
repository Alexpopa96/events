<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Menu, MenuButton, MenuItem, MenuItems } from '@headlessui/vue';
import debounce from 'lodash/debounce';
import {
    IconArrowRight,
    IconArrowSquareOut,
    IconCheck,
    IconClock,
    IconDotsThree,
    IconEnvelope,
    IconEye,
    IconList,
    IconMagnifyingGlass,
    IconMagnifyingGlassMinus,
    IconMapPin,
    IconMegaphone,
    IconSealCheck,
    IconSquaresFour,
    IconX,
} from '@/icons';
import Layout from '@/Layouts/Layout.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/Admin/StatusBadge.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({
    providers: Object,
    filters: Object,
    counts: Object,
    totals: Object,
    counties: Array,
});

const search = ref(props.filters.search ?? '');
const loading = ref(false);

const tabs = [
    { key: 'all', label: 'Toate' },
    { key: 'pending', label: 'În așteptare', color: 'bg-warning-500' },
    { key: 'active', label: 'Active', color: 'bg-success-500' },
    { key: 'rejected', label: 'Respinse', color: 'bg-danger-500' },
    { key: 'suspended', label: 'Suspendate', color: 'bg-ivt-ink-faint' },
];

const sorts = [
    { key: 'newest', label: 'Cele mai noi' },
    { key: 'oldest', label: 'Cele mai vechi' },
    { key: 'name', label: 'Nume (A–Z)' },
    { key: 'listings', label: 'Cele mai multe anunțuri' },
];

const distribution = computed(() => tabs.slice(1).map((tab) => ({
    ...tab,
    count: props.totals[tab.key],
    share: props.totals.all ? (props.totals[tab.key] / props.totals.all) * 100 : 0,
})));

const isFiltered = computed(() => props.filters.status !== 'all' || !!props.filters.search || !!props.filters.county);

const applyFilters = (overrides = {}) => {
    router.get(
        route('administration.providers.index'),
        { status: props.filters.status, search: search.value, county: props.filters.county, sort: props.filters.sort, ...overrides },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => (loading.value = true),
            onFinish: () => (loading.value = false),
        }
    );
};

const applySearch = debounce(() => applyFilters(), 350);

watch(search, (value) => {
    // Skips the programmatic reset below, which already navigates on its own.
    if (value !== (props.filters.search ?? '')) applySearch();
});

const resetFilters = () => {
    applySearch.cancel();
    search.value = '';
    applyFilters({ status: 'all', search: '', county: null });
};

// The chosen layout is a per-browser preference. localStorage is absent during SSR and may be blocked.
const storageKey = 'admin.providers.view';
const stored = () => {
    try {
        return localStorage.getItem(storageKey);
    } catch {
        return null;
    }
};
const view = ref(stored() === 'grid' ? 'grid' : 'list');
watch(view, (value) => {
    try {
        localStorage.setItem(storageKey, value);
    } catch {
        // The preference is simply not kept.
    }
});

const toApprove = ref(null);
const approving = ref(false);

const approve = () => {
    approving.value = true;
    router.post(route('administration.providers.approve', toApprove.value.id), {}, {
        preserveScroll: true,
        preserveState: true,
        onFinish: () => {
            approving.value = false;
            toApprove.value = null;
        },
    });
};

const open = (provider) => router.get(route('administration.providers.show', provider.id));

const initials = (name) =>
    (name ?? '')
        .split(/\s+/)
        .filter((word) => /^[\p{L}\p{N}]/u.test(word))
        .slice(0, 2)
        .map((word) => word[0].toUpperCase())
        .join('');

const location = (provider) => [provider.locality?.name, provider.county?.name].filter(Boolean).join(', ') || '—';

// created_at arrives as "d.m.Y H:i".
const date = (value) => value.split(' ')[0];

const columns = 'lg:grid-cols-[minmax(0,2.2fr)_minmax(0,1.8fr)_minmax(0,1.3fr)_8rem_8rem_2.5rem]';
const select = 'cursor-pointer rounded-full border-ivt-line bg-ivt-paper-2/50 py-2.5 pl-4 pr-10 text-sm text-ivt-ink focus:border-primary focus:ring-4 focus:ring-primary/10';
</script>

<template>
    <Head title="Furnizori" />
    <Layout title="Furnizori" :breadcrumbs="['Administrare', 'Furnizori']">
        <div class="space-y-6">
            <div class="grid gap-4" :class="totals.pending && 'xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]'">
                <section class="rounded-3xl border border-ivt-line/70 bg-white p-6 shadow-ivt-soft">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <p class="text-sm font-medium text-ivt-ink-soft">Furnizori înregistrați</p>
                            <p class="mt-1 font-display text-4xl font-semibold tabular-nums text-ivt-ink">{{ totals.all }}</p>
                        </div>
                        <p class="rounded-full bg-success-50 px-3 py-1 text-xs font-semibold tabular-nums text-success-600">+{{ totals.new_this_month }} luna aceasta</p>
                    </div>
                    <div class="mt-5 flex h-2.5 gap-0.5 overflow-hidden rounded-full bg-ivt-paper-2">
                        <div v-for="part in distribution" :key="part.key" class="h-full" :class="part.color" :style="{ width: `${part.share}%` }"></div>
                    </div>
                    <div class="mt-4 flex flex-wrap gap-x-6 gap-y-2">
                        <button v-for="part in distribution" :key="part.key" type="button" class="flex items-center gap-2 text-sm text-ivt-ink-soft hover:text-primary" @click="applyFilters({ status: part.key })">
                            <span class="h-2 w-2 rounded-full" :class="part.color"></span>
                            {{ part.label }}
                            <span class="font-semibold tabular-nums text-ivt-ink">{{ part.count }}</span>
                        </button>
                    </div>
                </section>

                <button v-if="totals.pending" type="button" class="group flex flex-col justify-between gap-4 rounded-3xl border border-warning-500/30 bg-warning-50 p-6 text-left transition hover:-translate-y-0.5 hover:shadow-ivt-soft" @click="applyFilters({ status: 'pending' })">
                    <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-white text-warning-600"><IconClock class="h-5 w-5" /></span>
                    <span>
                        <span class="block font-display text-xl font-semibold text-ivt-ink">
                            {{ totals.pending === 1 ? 'Un furnizor așteaptă aprobarea' : `${totals.pending} furnizori așteaptă aprobarea` }}
                        </span>
                        <span class="mt-1 inline-flex items-center gap-1.5 text-sm font-semibold text-warning-600">
                            Verifică acum <IconArrowRight class="h-4 w-4 transition-transform group-hover:translate-x-1" />
                        </span>
                    </span>
                </button>
            </div>

            <div class="rounded-3xl border border-ivt-line/70 bg-white shadow-ivt-soft">
                <div class="space-y-4 border-b border-ivt-line p-4 sm:p-5">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex min-w-0 gap-1 overflow-x-auto" role="group" aria-label="Status">
                            <button
                                v-for="tab in tabs"
                                :key="tab.key"
                                type="button"
                                :aria-pressed="filters.status === tab.key"
                                class="inline-flex flex-none items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold transition-colors"
                                :class="filters.status === tab.key ? 'bg-ivt-ink text-white' : 'text-ivt-ink-soft hover:bg-ivt-paper-2 hover:text-ivt-ink'"
                                @click="applyFilters({ status: tab.key })"
                            >
                                {{ tab.label }}
                                <span class="rounded-full px-1.5 text-xs tabular-nums" :class="filters.status === tab.key ? 'bg-white/20' : 'bg-ivt-paper-2 text-ivt-ink-faint'">{{ counts[tab.key] }}</span>
                            </button>
                        </div>
                        <div class="hidden flex-none rounded-full bg-ivt-paper-2 p-1 lg:flex" role="group" aria-label="Mod de afișare">
                            <button v-for="mode in [{ key: 'list', label: 'Listă', icon: IconList }, { key: 'grid', label: 'Carduri', icon: IconSquaresFour }]" :key="mode.key" type="button" :aria-pressed="view === mode.key" :aria-label="mode.label" :title="mode.label" class="rounded-full p-2 transition-colors" :class="view === mode.key ? 'bg-white text-primary shadow-sm' : 'text-ivt-ink-faint hover:text-ivt-ink'" @click="view = mode.key">
                                <component :is="mode.icon" class="h-4 w-4" />
                            </button>
                        </div>
                    </div>

                    <div class="flex flex-col gap-3 md:flex-row md:items-center">
                        <div class="relative w-full md:max-w-sm">
                            <IconMagnifyingGlass class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ivt-ink-faint" />
                            <input v-model="search" type="text" placeholder="Caută firmă, CUI, nume sau email..." aria-label="Caută furnizori" class="w-full rounded-full border-ivt-line bg-ivt-paper-2/50 py-2.5 pl-10 pr-10 text-sm text-ivt-ink focus:border-primary focus:bg-white focus:ring-4 focus:ring-primary/10" />
                            <button v-if="search" type="button" aria-label="Șterge căutarea" class="absolute right-2 top-1/2 -translate-y-1/2 rounded-full p-1 text-ivt-ink-faint hover:bg-ivt-paper-2 hover:text-ivt-ink" @click="search = ''">
                                <IconX class="h-4 w-4" />
                            </button>
                        </div>
                        <select :value="filters.county ?? ''" aria-label="Județ" :class="select" @change="applyFilters({ county: $event.target.value })">
                            <option value="">Toate județele</option>
                            <option v-for="county in counties" :key="county.id" :value="county.id">{{ county.name }}</option>
                        </select>
                        <select :value="filters.sort" aria-label="Ordonare" :class="select" @change="applyFilters({ sort: $event.target.value })">
                            <option v-for="sort in sorts" :key="sort.key" :value="sort.key">{{ sort.label }}</option>
                        </select>
                        <button v-if="isFiltered" type="button" class="text-sm font-semibold text-primary hover:text-primary-bright md:ml-auto" @click="resetFilters">
                            Șterge filtrele
                        </button>
                    </div>
                </div>

                <div class="transition-opacity duration-200" :class="loading && 'pointer-events-none opacity-50'">
                    <div v-if="providers.data.length === 0" class="flex flex-col items-center px-4 py-16 text-center">
                        <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-ivt-paper-2 text-ivt-ink-faint">
                            <IconMagnifyingGlassMinus class="h-6 w-6" />
                        </span>
                        <p class="mt-4 text-sm font-semibold text-ivt-ink">Niciun furnizor găsit</p>
                        <p class="mt-1 text-sm text-ivt-ink-soft">Nu există furnizori pentru aceste filtre.</p>
                    </div>

                    <template v-else>
                        <div v-if="view === 'list'" class="hidden gap-4 border-b border-ivt-line px-5 py-3 text-xs font-semibold uppercase tracking-wide text-ivt-ink-faint lg:grid" :class="columns">
                            <span>Furnizor</span><span>Contact</span><span>Locație</span><span>Plan și anunțuri</span><span>Status</span><span></span>
                        </div>

                        <ul :class="view === 'list' ? 'divide-y divide-ivt-line' : 'grid gap-4 p-4 sm:grid-cols-2 sm:p-5 2xl:grid-cols-3'">
                            <li
                                v-for="provider in providers.data"
                                :key="provider.id"
                                class="group relative cursor-pointer transition"
                                :class="view === 'list'
                                    ? ['grid items-center gap-3 px-4 py-4 hover:bg-ivt-paper-2/40 sm:px-5 lg:gap-4', columns]
                                    : 'flex flex-col gap-4 rounded-2xl border border-ivt-line p-5 hover:-translate-y-0.5 hover:border-primary/40 hover:shadow-ivt-soft'"
                                @click="open(provider)"
                            >
                                <div class="flex min-w-0 items-center gap-3 pr-10" :class="view === 'list' && 'lg:pr-0'">
                                    <span class="flex h-11 w-11 flex-none items-center justify-center overflow-hidden rounded-full bg-primary/10 text-sm font-bold text-primary">
                                        <img v-if="provider.logo_url" :src="provider.logo_url" alt="" class="h-full w-full object-cover" />
                                        <template v-else>{{ initials(provider.company_name) }}</template>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="flex items-center gap-1.5">
                                            <Link :href="route('administration.providers.show', provider.id)" class="truncate text-sm font-semibold text-ivt-ink group-hover:text-primary" :title="provider.company_name" @click.stop>
                                                {{ provider.company_name }}
                                            </Link>
                                            <IconSealCheck v-if="provider.is_verified" class="h-4 w-4 flex-none text-ivt-teal" title="Verificat ANAF" />
                                        </p>
                                        <p class="truncate text-xs tabular-nums text-ivt-ink-faint">CUI {{ provider.cui ?? '—' }} · din {{ date(provider.created_at) }}</p>
                                    </div>
                                </div>

                                <div class="min-w-0">
                                    <p class="truncate text-sm text-ivt-ink">{{ provider.user?.name }}</p>
                                    <p class="truncate text-xs text-ivt-ink-soft" :title="provider.user?.email">{{ provider.user?.email }}</p>
                                </div>

                                <p class="flex min-w-0 items-center gap-1.5 text-[13px] text-ivt-ink-soft">
                                    <IconMapPin class="h-3.5 w-3.5 flex-none text-ivt-ink-faint" />
                                    <span class="truncate">{{ location(provider) }}</span>
                                </p>

                                <div :class="view === 'grid' && 'flex items-center justify-between gap-3 border-t border-ivt-line pt-4'">
                                    <p class="text-sm font-semibold text-ivt-ink">{{ provider.plan_name ?? 'Gratuit' }}</p>
                                    <p class="flex items-center gap-1 text-xs tabular-nums text-ivt-ink-faint">
                                        <IconMegaphone class="h-3.5 w-3.5 flex-none" />
                                        {{ provider.listings_count }} {{ provider.listings_count === 1 ? 'anunț' : 'anunțuri' }}
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center gap-2" @click.stop>
                                    <StatusBadge :status="provider.status" />
                                    <button v-if="provider.status === 'pending'" type="button" class="inline-flex items-center gap-1 rounded-full bg-primary px-3 py-1 text-xs font-semibold text-white hover:bg-primary-bright" @click="toApprove = provider">
                                        <IconCheck class="h-3.5 w-3.5" /> Aprobă
                                    </button>
                                </div>

                                <Menu as="div" class="absolute right-3 top-4" :class="view === 'list' && 'lg:relative lg:right-auto lg:top-auto'" @click.stop>
                                    <MenuButton class="rounded-full p-2 text-ivt-ink-soft hover:bg-ivt-paper-2 hover:text-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30" :aria-label="`Acțiuni pentru ${provider.company_name}`">
                                        <IconDotsThree class="h-5 w-5" />
                                    </MenuButton>
                                    <transition enter-active-class="transition duration-100 ease-out" enter-from-class="scale-95 opacity-0" leave-active-class="transition duration-75 ease-in" leave-to-class="scale-95 opacity-0">
                                        <MenuItems class="absolute right-0 top-full z-30 mt-1 w-52 origin-top-right whitespace-nowrap rounded-2xl border border-ivt-line bg-white p-1.5 shadow-xl shadow-ivt-ink/10 focus:outline-none">
                                            <MenuItem v-slot="{ active }">
                                                <Link :href="route('administration.providers.show', provider.id)" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-ivt-ink" :class="active && 'bg-ivt-paper-2'">
                                                    <IconEye class="h-4 w-4" /> Detalii
                                                </Link>
                                            </MenuItem>
                                            <MenuItem v-if="provider.status === 'active'" v-slot="{ active }">
                                                <a :href="route('providers.show', provider.slug)" target="_blank" rel="noopener" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-ivt-ink" :class="active && 'bg-ivt-paper-2'">
                                                    <IconArrowSquareOut class="h-4 w-4" /> Pagina publică
                                                </a>
                                            </MenuItem>
                                            <MenuItem v-if="provider.user?.email" v-slot="{ active }">
                                                <a :href="`mailto:${provider.user.email}`" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-ivt-ink" :class="active && 'bg-ivt-paper-2'">
                                                    <IconEnvelope class="h-4 w-4" /> Trimite email
                                                </a>
                                            </MenuItem>
                                        </MenuItems>
                                    </transition>
                                </Menu>
                            </li>
                        </ul>
                    </template>
                </div>
            </div>

            <Pagination :name="providers" :links="providers.links" v-if="providers.total > providers.per_page" />
        </div>

        <ConfirmDialog
            :show="!!toApprove"
            title="Aprobi furnizorul?"
            :message="toApprove ? `${toApprove.company_name} va deveni vizibil pe platformă și va fi anunțat.` : ''"
            confirm-label="Aprobă"
            cancel-label="Renunță"
            variant="primary"
            :processing="approving"
            @update:show="(value) => !value && (toApprove = null)"
            @confirm="approve"
        />
    </Layout>
</template>
