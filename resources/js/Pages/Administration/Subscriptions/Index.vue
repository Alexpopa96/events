<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Menu, MenuButton, MenuItem, MenuItems } from '@headlessui/vue';
import {
    IconArrowsClockwise, IconCalendarDays, IconClock, IconDotsThree, IconMagnifyingGlass, IconMoney,
    IconPlus, IconSealCheck, IconWarningCircle, IconXCircle,
} from '@/icons';
import debounce from 'lodash/debounce';
import Layout from '@/Layouts/Layout.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/Admin/StatusBadge.vue';
import SubscriptionDialogs from '@/Components/Admin/SubscriptionDialogs.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';

const props = defineProps({
    subscriptions: Object,
    filters: Object,
    plans: Array,
    counts: Object,
    stats: Object,
    // Plans asked for by bank transfer, waiting for staff to see the payment.
    planRequests: { type: Array, default: () => [] },
    promotionRequests: { type: Array, default: () => [] },
    plusOrders: { type: Array, default: () => [] },
});

const page = usePage();
const canManage = computed(() => page.props.auth.can.manageProviderSubscription);

const search = ref(props.filters.search ?? '');
const target = ref(null);

const tabs = [
    { key: 'all', label: 'Toate' },
    { key: 'active', label: 'Active' },
    { key: 'expiring', label: 'Expiră curând' },
    { key: 'past_due', label: 'Restante' },
    { key: 'canceled', label: 'Anulate' },
    { key: 'expired', label: 'Expirate' },
];

const cards = computed(() => [
    { label: 'Abonamente active', value: props.stats.active, hint: `${props.stats.paying} plătite`, icon: IconSealCheck, status: 'active', tone: 'bg-success-50 text-success-600' },
    { label: 'Valoare lunară', value: `${props.stats.monthly_value.toLocaleString('ro-RO')} lei`, hint: 'din abonamentele plătite în curs', icon: IconMoney, tone: 'bg-primary/10 text-primary' },
    { label: 'Expiră în 7 zile', value: props.stats.expiring, hint: 'de urmărit', icon: IconClock, status: 'expiring', tone: 'bg-warning-50 text-warning-600' },
    { label: 'Restante', value: props.stats.past_due, hint: 'plată întârziată', icon: IconWarningCircle, status: 'past_due', tone: 'bg-danger-50 text-danger-600' },
]);

const applyFilters = (overrides = {}) => {
    router.get(
        route('administration.subscriptions.index'),
        { status: props.filters.status, plan: props.filters.plan, search: search.value, ...overrides },
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

watch(search, debounce(() => applyFilters(), 350));

const isFiltered = computed(() => props.filters.status !== 'all' || props.filters.plan || props.filters.search);

const clearFilters = () => {
    search.value = '';
    applyFilters({ status: 'all', plan: null, search: '' });
};

const open = (action, subscription) => {
    target.value = {
        action,
        providerId: subscription.provider.id,
        providerName: subscription.provider.company_name,
        subscription,
    };
};

const actions = [
    { key: 'assign', label: 'Schimbă planul', icon: IconArrowsClockwise, tone: 'text-ivt-ink' },
    { key: 'extend', label: 'Prelungește', icon: IconCalendarDays, tone: 'text-ivt-ink' },
    { key: 'cancel', label: 'Anulează', icon: IconXCircle, tone: 'text-danger-600' },
];

const deciding = ref(null);
const rejectNote = ref('');
const processing = ref(false);

const decide = () => {
    const { action, request, type = 'plan-requests' } = deciding.value;

    processing.value = true;
    router.post(
        route(`administration.${type}.${action}`, request.id),
        action === 'reject' ? { note: rejectNote.value } : {},
        {
            preserveScroll: true,
            onFinish: () => { processing.value = false; deciding.value = null; rejectNote.value = ''; },
        },
    );
};

const initials = (name) => name.split(/\s+/).slice(0, 2).map((word) => word.charAt(0)).join('').toUpperCase();

const remaining = (days) => (days === 1 ? 'mai este o zi' : `${days} ${days % 100 >= 1 && days % 100 <= 19 ? '' : 'de '}zile rămase`);

const columns = 'lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1.5fr)_9rem_2.5rem]';
</script>

<template>
    <Head title="Abonamente" />
    <Layout title="Abonamente" :breadcrumbs="['Administrare', 'Abonamente']">
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-ivt-ink-soft">Urmărește abonamentele furnizorilor, reînnoirile și plățile întârziate.</p>
                <div class="flex gap-2">
                    <Link :href="route('administration.subscription-plans.index')" class="rounded-full border border-ivt-line bg-white px-4 py-2 text-sm font-semibold text-ivt-ink hover:border-primary/40 hover:text-primary">
                        Planuri
                    </Link>
                    <Link v-if="canManage && page.props.auth.can.moderateProviders" :href="route('administration.providers.index')" class="inline-flex items-center gap-1.5 rounded-full bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-bright" title="Alege furnizorul căruia îi atribui planul">
                        <IconPlus class="h-4 w-4" /> Atribuie plan
                    </Link>
                </div>
            </div>

            <section v-if="planRequests.length" class="rounded-3xl border border-primary/30 bg-primary/5 p-5 shadow-ivt-soft sm:p-6">
                <h3 class="font-display text-lg text-ivt-ink">Transferuri de confirmat <span class="text-ivt-ink-soft">({{ planRequests.length }})</span></h3>
                <p class="mt-1 text-sm text-ivt-ink-soft">Confirmă după ce vezi suma în cont, cu referința din tabel. Planul pornește imediat și factura se emite.</p>

                <ul class="mt-4 divide-y divide-ivt-line/70 rounded-2xl border border-ivt-line/70 bg-white">
                    <li v-for="request in planRequests" :key="request.id" class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-ivt-ink">{{ request.provider?.company_name }}</p>
                            <p class="text-xs text-ivt-ink-soft">
                                Plan {{ request.plan_name }}{{ request.billing_period === 'yearly' ? ' (anual)' : '' }} · <span class="font-semibold tabular-nums text-ivt-ink">{{ request.amount.toLocaleString('ro-RO') }} {{ request.currency }}</span>
                                · referință <span class="font-semibold text-ivt-ink">{{ request.reference }}</span> · {{ request.requested_at }}
                            </p>
                        </div>
                        <div v-if="canManage" class="flex gap-2">
                            <button type="button" class="rounded-full border border-ivt-line px-3.5 py-1.5 text-sm font-semibold text-ivt-ink hover:border-danger-300 hover:text-danger-600" @click="deciding = { action: 'reject', request }">Respinge</button>
                            <button type="button" class="rounded-full bg-primary px-3.5 py-1.5 text-sm font-semibold text-white hover:bg-primary-bright" @click="deciding = { action: 'confirm', request }">Confirmă plata</button>
                        </div>
                    </li>
                </ul>
            </section>

            <section v-if="promotionRequests.length" class="rounded-3xl border border-primary/30 bg-primary/5 p-5 shadow-ivt-soft sm:p-6">
                <h3 class="font-display text-lg text-ivt-ink">Promovări de confirmat <span class="text-ivt-ink-soft">({{ promotionRequests.length }})</span></h3>
                <p class="mt-1 text-sm text-ivt-ink-soft">Confirmă după ce vezi suma în cont. Promovarea pornește imediat și factura se emite.</p>

                <ul class="mt-4 divide-y divide-ivt-line/70 rounded-2xl border border-ivt-line/70 bg-white">
                    <li v-for="request in promotionRequests" :key="request.id" class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-ivt-ink">{{ request.provider?.company_name }}</p>
                            <p class="text-xs text-ivt-ink-soft">
                                {{ request.listing_title }} · zi {{ new Date(request.date).toLocaleDateString('ro-RO') }} · <span class="font-semibold tabular-nums text-ivt-ink">{{ request.amount.toLocaleString('ro-RO') }} {{ request.currency }}</span>
                                · referință <span class="font-semibold text-ivt-ink">{{ request.reference }}</span>
                            </p>
                        </div>
                        <div v-if="canManage" class="flex gap-2">
                            <button type="button" class="rounded-full border border-ivt-line px-3.5 py-1.5 text-sm font-semibold text-ivt-ink hover:border-danger-300 hover:text-danger-600" @click="deciding = { action: 'reject', type: 'date-promotions', request }">Respinge</button>
                            <button type="button" class="rounded-full bg-primary px-3.5 py-1.5 text-sm font-semibold text-white hover:bg-primary-bright" @click="deciding = { action: 'confirm', type: 'date-promotions', request }">Confirmă plata</button>
                        </div>
                    </li>
                </ul>
            </section>

            <section v-if="plusOrders.length" class="rounded-3xl border border-primary/30 bg-primary/5 p-5 shadow-ivt-soft sm:p-6">
                <h3 class="font-display text-lg text-ivt-ink">Pachete Eveniment Plus de confirmat <span class="text-ivt-ink-soft">({{ plusOrders.length }})</span></h3>
                <p class="mt-1 text-sm text-ivt-ink-soft">Confirmă după ce vezi suma în cont. Pachetul se activează imediat și factura se emite.</p>

                <ul class="mt-4 divide-y divide-ivt-line/70 rounded-2xl border border-ivt-line/70 bg-white">
                    <li v-for="request in plusOrders" :key="request.id" class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-ivt-ink">{{ request.client.name }} <span class="font-normal text-ivt-ink-soft">{{ request.client.email }}</span></p>
                            <p class="text-xs text-ivt-ink-soft">
                                <span class="font-semibold tabular-nums text-ivt-ink">{{ request.amount.toLocaleString('ro-RO') }} {{ request.currency }}</span>
                                · referință <span class="font-semibold text-ivt-ink">{{ request.reference }}</span> · {{ request.requested_at }}
                            </p>
                        </div>
                        <div v-if="canManage" class="flex gap-2">
                            <button type="button" class="rounded-full border border-ivt-line px-3.5 py-1.5 text-sm font-semibold text-ivt-ink hover:border-danger-300 hover:text-danger-600" @click="deciding = { action: 'reject', type: 'plus-orders', request }">Respinge</button>
                            <button type="button" class="rounded-full bg-primary px-3.5 py-1.5 text-sm font-semibold text-white hover:bg-primary-bright" @click="deciding = { action: 'confirm', type: 'plus-orders', request }">Confirmă plata</button>
                        </div>
                    </li>
                </ul>
            </section>

            <ConfirmDialog
                :show="!!deciding"
                :title="deciding?.action === 'confirm' ? 'Confirmi plata?' : 'Respingi cererea?'"
                :message="deciding?.action === 'confirm'
                    ? deciding?.type === 'plus-orders'
                        ? `Pachetul ${deciding.request.reference} se activează acum, iar factura se emite.`
                        : deciding?.type === 'date-promotions'
                        ? `Promovarea ${deciding.request.reference} pornește acum, iar factura se emite.`
                        : `Planul ${deciding?.request.plan_name} pornește acum pentru ${deciding?.request.provider?.company_name}, iar factura se emite.`
                    : `${deciding?.request.provider?.company_name ?? deciding?.request.client?.name} primește un mesaj că cererea nu a fost confirmată.`"
                :confirm-label="deciding?.action === 'confirm' ? 'Confirmă plata' : 'Respinge'"
                :variant="deciding?.action === 'confirm' ? 'primary' : 'danger'"
                :processing="processing"
                @update:show="(value) => { if (!value) deciding = null; }"
                @confirm="decide"
            >
                <textarea
                    v-if="deciding?.action === 'reject'"
                    v-model="rejectNote"
                    rows="3"
                    maxlength="500"
                    placeholder="Motiv (opțional), îl vede furnizorul"
                    class="mt-4 w-full rounded-xl border-ivt-line text-left text-sm text-ivt-ink placeholder:text-ivt-ink-soft/60 focus:border-primary focus:ring-primary"
                />
            </ConfirmDialog>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <component
                    :is="card.status ? 'button' : 'div'"
                    v-for="card in cards"
                    :key="card.label"
                    :type="card.status ? 'button' : undefined"
                    class="rounded-3xl border bg-white p-5 text-left shadow-ivt-soft transition"
                    :class="[
                        card.status && 'hover:-translate-y-0.5 hover:border-primary/40',
                        card.status && filters.status === card.status ? 'border-primary ring-1 ring-primary/30' : 'border-ivt-line/70',
                    ]"
                    @click="card.status && applyFilters({ status: card.status })"
                >
                    <span class="flex items-center justify-between gap-3">
                        <span class="text-sm font-medium text-ivt-ink-soft">{{ card.label }}</span>
                        <span class="flex h-10 w-10 flex-none items-center justify-center rounded-2xl" :class="card.tone">
                            <component :is="card.icon" class="h-5 w-5" />
                        </span>
                    </span>
                    <span class="mt-2 block font-display text-3xl font-semibold tabular-nums text-ivt-ink">{{ card.value }}</span>
                    <span class="mt-1 block text-xs text-ivt-ink-faint">{{ card.hint }}</span>
                </component>
            </div>

            <div class="rounded-3xl border border-ivt-line/70 bg-white shadow-ivt-soft">
                <div class="space-y-4 border-b border-ivt-line p-4 sm:p-5">
                    <div class="flex gap-1 overflow-x-auto" role="group" aria-label="Status">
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
                            <span class="rounded-full px-1.5 text-xs tabular-nums" :class="filters.status === tab.key ? 'bg-white/20' : 'bg-ivt-paper-2 text-ivt-ink-faint'">{{ counts[tab.key] ?? 0 }}</span>
                        </button>
                    </div>

                    <div class="flex flex-col gap-3 md:flex-row md:items-center">
                        <div class="relative w-full md:max-w-sm">
                            <IconMagnifyingGlass class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ivt-ink-faint" />
                            <input v-model="search" type="search" placeholder="Caută firmă sau CUI..." aria-label="Caută abonamente" class="w-full rounded-full border-ivt-line bg-ivt-paper-2/50 py-2.5 pl-10 pr-4 text-sm text-ivt-ink focus:border-primary focus:bg-white focus:ring-4 focus:ring-primary/10" />
                        </div>
                        <select :value="filters.plan ?? ''" aria-label="Plan" class="cursor-pointer rounded-full border-ivt-line bg-ivt-paper-2/50 py-2.5 pl-4 pr-10 text-sm text-ivt-ink focus:border-primary focus:ring-4 focus:ring-primary/10" @change="applyFilters({ plan: $event.target.value })">
                            <option value="">Toate planurile</option>
                            <option v-for="plan in plans" :key="plan.id" :value="plan.id">{{ plan.name }}</option>
                        </select>
                        <button v-if="isFiltered" type="button" class="text-sm font-semibold text-primary hover:text-primary-bright md:ml-auto" @click="clearFilters">
                            Șterge filtrele
                        </button>
                    </div>
                </div>

                <div v-if="subscriptions.data.length === 0" class="flex flex-col items-center px-4 py-16 text-center">
                    <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-ivt-paper-2 text-ivt-ink-faint">
                        <IconMagnifyingGlass class="h-6 w-6" />
                    </span>
                    <p class="mt-4 text-sm font-semibold text-ivt-ink">Niciun abonament găsit</p>
                    <p class="mt-1 text-xs text-ivt-ink-faint">{{ isFiltered ? 'Încearcă alte filtre.' : 'Abonamentele furnizorilor apar aici.' }}</p>
                </div>

                <template v-else>
                    <div class="hidden gap-4 px-5 py-3 text-xs font-semibold uppercase tracking-wide text-ivt-ink-faint lg:grid" :class="columns">
                        <span>Furnizor</span><span>Plan</span><span>Perioadă</span><span>Status</span><span></span>
                    </div>
                    <ul class="divide-y divide-ivt-line border-ivt-line lg:border-t">
                        <li v-for="subscription in subscriptions.data" :key="subscription.id" class="relative grid items-center gap-3 px-4 py-4 transition-colors hover:bg-ivt-paper-2/40 sm:px-5 lg:gap-4" :class="columns">
                            <div class="flex min-w-0 items-center gap-3 pr-10 lg:pr-0">
                                <span class="flex h-10 w-10 flex-none items-center justify-center rounded-full bg-primary/10 text-xs font-bold text-primary">{{ initials(subscription.provider.company_name) }}</span>
                                <div class="min-w-0">
                                    <component
                                        :is="page.props.auth.can.moderateProviders ? Link : 'span'"
                                        :href="page.props.auth.can.moderateProviders ? route('administration.providers.show', subscription.provider.id) : undefined"
                                        class="block truncate text-sm font-semibold text-ivt-ink hover:text-primary"
                                    >
                                        {{ subscription.provider.company_name }}
                                    </component>
                                    <p class="text-xs tabular-nums text-ivt-ink-faint">CUI {{ subscription.provider.cui ?? '—' }}</p>
                                </div>
                            </div>

                            <div>
                                <p class="text-sm font-semibold text-ivt-ink">{{ subscription.plan_name }}</p>
                                <p class="text-xs tabular-nums text-ivt-ink-faint">{{ subscription.price > 0 ? `${subscription.price.toLocaleString('ro-RO')} ${subscription.currency} / ${subscription.billing_period === 'yearly' ? 'an' : 'lună'}` : 'Gratuit' }}</p>
                            </div>

                            <div class="min-w-0">
                                <p class="text-[13px] tabular-nums text-ivt-ink-soft">{{ subscription.starts_at ?? '—' }} → {{ subscription.ends_at ?? 'nedeterminat' }}</p>
                                <div v-if="subscription.progress !== null" class="mt-1.5 h-1.5 max-w-52 overflow-hidden rounded-full bg-ivt-paper-2">
                                    <div class="h-full rounded-full" :class="subscription.days_left <= 7 ? 'bg-warning-500' : 'bg-primary'" :style="{ width: `${subscription.progress}%` }"></div>
                                </div>
                                <p v-if="subscription.days_left !== null" class="mt-1 text-xs" :class="subscription.days_left <= 7 ? 'font-semibold text-warning-600' : 'text-ivt-ink-faint'">{{ remaining(subscription.days_left) }}</p>
                                <p v-else-if="subscription.is_overdue" class="mt-1 text-xs font-semibold text-danger-600">termen depășit</p>
                            </div>

                            <div><StatusBadge :status="subscription.status" /></div>

                            <Menu v-if="canManage && subscription.is_open" as="div" class="absolute right-3 top-4 lg:relative lg:right-auto lg:top-auto">
                                <MenuButton class="rounded-full p-2 text-ivt-ink-soft hover:bg-ivt-paper-2 hover:text-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30" :aria-label="`Acțiuni pentru ${subscription.provider.company_name}`">
                                    <IconDotsThree class="h-5 w-5" />
                                </MenuButton>
                                <transition enter-active-class="transition duration-100 ease-out" enter-from-class="scale-95 opacity-0" leave-active-class="transition duration-75 ease-in" leave-to-class="scale-95 opacity-0">
                                    <MenuItems class="absolute right-0 top-full z-30 mt-1 w-48 origin-top-right whitespace-nowrap rounded-2xl border border-ivt-line bg-white p-1.5 shadow-xl shadow-ivt-ink/10 focus:outline-none">
                                        <MenuItem v-for="action in actions" :key="action.key" v-slot="{ active }">
                                            <button type="button" class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left text-sm font-medium" :class="[action.tone, active && 'bg-ivt-paper-2']" @click="open(action.key, subscription)">
                                                <component :is="action.icon" class="h-4 w-4" /> {{ action.label }}
                                            </button>
                                        </MenuItem>
                                    </MenuItems>
                                </transition>
                            </Menu>
                        </li>
                    </ul>
                </template>
            </div>

            <Pagination v-if="subscriptions.total > subscriptions.per_page" :name="subscriptions" :links="subscriptions.links" />
        </div>

        <SubscriptionDialogs :target="target" :plans="plans" @close="target = null" />
    </Layout>
</template>
