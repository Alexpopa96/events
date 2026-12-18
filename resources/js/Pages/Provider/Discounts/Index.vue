<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { IconTag, IconPlus, IconPencil, IconTrash, IconX, IconCheck, IconCalendarDays, IconGift, IconClock } from '@/icons';
import { discountedPrice } from '@/Composables/useDiscounts';
import ProviderLayout from '@/Layouts/ProviderLayout.vue';
import DatePickerModal from '@/Components/DatePickerModal.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import DiscountBadge from '@/Components/DiscountBadge.vue';
import InputError from '@/Components/InputError.vue';
import Switcher from '@/Components/Switcher.vue';
import Field from '@/Components/Provider/Field.vue';
import Card from '@/Components/Provider/Ui/Card.vue';
import Button from '@/Components/Provider/Ui/Button.vue';
import EmptyState from '@/Components/Provider/Ui/EmptyState.vue';
import { fieldClass } from '@/Composables/useFieldClasses';

const props = defineProps({
    listings: Array,
    discounts: Array,
});

const TYPES = [
    { value: 'percent', label: 'Reducere %' },
    { value: 'price', label: 'Preț special' },
    { value: 'bonus', label: 'Bonus' },
];
const WEEKDAYS = ['Lu', 'Ma', 'Mi', 'Jo', 'Vi', 'Sâ', 'Du'];
const DAY_PRESETS = [
    { label: 'Orice zi', days: [] },
    { label: 'Luni–joi', days: [1, 2, 3, 4] },
    { label: 'Weekend', days: [6, 7] },
];
const STATUSES = {
    active: { label: 'Activă', class: 'bg-success-50 text-success-700' },
    scheduled: { label: 'Programată', class: 'bg-primary/10 text-primary' },
    expired: { label: 'Expirată', class: 'bg-warning-50 text-warning-700' },
    paused: { label: 'Oprită', class: 'bg-ivt-paper-2 text-ivt-ink-soft' },
};
const year = new Date().getFullYear();
// Starting points: each one only fills the form, the provider still picks the services and saves.
const TEMPLATES = [
    { title: 'Zile de mijloc de săptămână', text: '-15% de luni până joi', icon: IconCalendarDays, values: { percent: 15, weekdays: [1, 2, 3, 4] } },
    { title: 'Extrasezon', text: '-20% în ianuarie – martie', icon: IconClock, values: { percent: 20, starts_on: `${year}-01-10`, ends_on: `${year}-03-31`, repeats_yearly: true } },
    { title: 'Un bonus în loc de reducere', text: 'O oră în plus, fără cost', icon: IconGift, values: { type: 'bonus', bonus: 'O oră în plus' } },
];

const blank = () => ({
    listing_ids: props.listings.length === 1 ? [props.listings[0].id] : [],
    type: 'percent',
    percent: 10,
    price: '',
    bonus: '',
    weekdays: [],
    starts_on: '',
    ends_on: '',
    repeats_yearly: false,
    book_until: '',
});

const form = useForm(blank());

const today = new Date();
today.setHours(0, 0, 0, 0);
// A period may have started already, so its pickers reach into last year.
const periodMin = new Date(today.getFullYear() - 1, 0, 1);
// A one-off period can't end before it starts; a yearly one may run over New Year.
const endMin = computed(() => (form.starts_on && !form.repeats_yearly ? new Date(`${form.starts_on}T00:00:00`) : periodMin));
const editing = ref(null);      // null = closed, 0 = new, id = editing

const open = (discount = null, template = null) => {
    const values = { ...blank(), ...template };
    if (discount) {
        Object.keys(values).forEach((key) => { values[key] = discount[key] ?? values[key]; });
        values.listing_ids = discount.listings.map((listing) => listing.id);
        values.weekdays = [...(discount.weekdays ?? [])];
    }
    form.defaults(values);
    form.reset();
    form.clearErrors();
    editing.value = discount?.id ?? 0;
};

const close = () => { editing.value = null; };

// The drawer is our own, not a headless dialog, so the date picker can open over it.
const panelOpen = computed(() => editing.value !== null);
const onKeydown = (event) => { if (event.key === 'Escape' && !event.defaultPrevented) close(); };
const release = () => { document.body.style.overflow = ''; window.removeEventListener('keydown', onKeydown); };
watch(panelOpen, (isOpen) => {
    if (!isOpen) return release();
    document.body.style.overflow = 'hidden';
    window.addEventListener('keydown', onKeydown);
});
onBeforeUnmount(release);

const listingsById = computed(() => new Map(props.listings.map((listing) => [listing.id, listing])));
const activeCount = computed(() => props.discounts.filter((discount) => discount.status === 'active').length);
const coveredCount = computed(() => new Set(props.discounts.filter((discount) => discount.status === 'active').flatMap((discount) => discount.listings.map((listing) => listing.id))).size);

const benefit = computed(() => {
    if (form.type === 'percent') return form.percent ? `-${form.percent}%` : 'Reducere';
    if (form.type === 'price') return form.price ? `${Number(form.price).toLocaleString('ro-RO')} lei` : 'Preț special';
    return form.bonus || 'Bonus';
});
// The first chosen service with a public price shows what the client would pay.
const preview = computed(() => {
    for (const id of form.listing_ids) {
        const listing = listingsById.value.get(id);
        const price = listing && discountedPrice(listing, { type: form.type, percent: Number(form.percent), price: Number(form.price) });
        if (price) return { title: listing.title, old: Number(listing.price_from), price };
    }
    return null;
});
const lei = (value) => `${Number(value).toLocaleString('ro-RO')} lei`;

const submit = () => {
    const options = { preserveScroll: true, onSuccess: close };
    editing.value
        ? form.put(route('provider.discounts.update', editing.value), options)
        : form.post(route('provider.discounts.store'), options);
};

const allSelected = computed(() => form.listing_ids.length === props.listings.length);
const toggleAll = () => { form.listing_ids = allSelected.value ? [] : props.listings.map((listing) => listing.id); };

const toggleIn = (key, value) => {
    form[key] = form[key].includes(value) ? form[key].filter((item) => item !== value) : [...form[key], value];
};

const sameDays = (days) => [...form.weekdays].sort().join() === days.join();

const toggle = (discount) => router.patch(route('provider.discounts.toggle', discount.id), {}, { preserveScroll: true });

const toRemove = ref(null);
const removing = ref(false);
const confirmOpen = computed({ get: () => !!toRemove.value, set: (value) => { if (!value) toRemove.value = null; } });
const remove = () => {
    removing.value = true;
    router.delete(route('provider.discounts.destroy', toRemove.value.id), {
        preserveScroll: true,
        onSuccess: () => { if (editing.value === toRemove.value.id) close(); },
        onFinish: () => { removing.value = false; toRemove.value = null; },
    });
};

const chipClass = (on) => [
    'rounded-full border px-3.5 py-1.5 text-xs font-semibold transition-colors',
    on ? 'border-primary bg-primary/10 text-primary' : 'border-ivt-line text-ivt-ink-soft hover:border-primary/40 hover:text-primary',
];
const shortDate = (iso) => new Date(`${iso}T00:00:00`).toLocaleDateString('ro-RO', { day: 'numeric', month: 'short', year: 'numeric' });
</script>

<template>
    <ProviderLayout title="Promoții">
        <Card v-if="!listings.length">
            <EmptyState title="Niciun serviciu încă" description="Promoțiile se pun pe anunțuri. Adaugă întâi un anunț." :icon="IconTag" class="!border-0" />
        </Card>

        <div v-else class="space-y-6">
            <!-- Summary -->
            <section class="relative overflow-hidden rounded-3xl bg-brand p-6 text-white sm:p-8">
                <IconTag class="pointer-events-none absolute -right-6 -top-6 h-40 w-40 rotate-12 text-white/10" />
                <div class="relative flex flex-wrap items-end justify-between gap-5">
                    <div class="max-w-md">
                        <h2 class="font-display text-2xl font-semibold text-white sm:text-3xl">Umple zilele libere</h2>
                        <p class="mt-1.5 text-sm leading-relaxed text-white/85">Reduceri sau bonusuri pentru zilele și perioadele cu mai puține cereri. Clienții le văd pe anunț.</p>
                        <button type="button" class="pressable mt-5 inline-flex items-center gap-2 rounded-full bg-white px-6 py-2.5 text-sm font-semibold text-primary shadow-sm transition hover:shadow-lg" @click="open()">
                            <IconPlus class="h-4 w-4" /> Promoție nouă
                        </button>
                    </div>
                    <dl class="flex gap-3">
                        <div class="min-w-[7rem] rounded-2xl bg-white/15 px-4 py-3 backdrop-blur">
                            <dt class="text-xs text-white/80">Active</dt>
                            <dd class="font-display text-3xl font-semibold tabular-nums">{{ activeCount }}</dd>
                        </div>
                        <div class="min-w-[7rem] rounded-2xl bg-white/15 px-4 py-3 backdrop-blur">
                            <dt class="text-xs text-white/80">Servicii cu promoție</dt>
                            <dd class="font-display text-3xl font-semibold tabular-nums">{{ coveredCount }}<span class="text-base text-white/70">/{{ listings.length }}</span></dd>
                        </div>
                    </dl>
                </div>
            </section>

            <!-- Existing -->
            <section v-if="discounts.length">
                <h2 class="mb-3 text-sm font-semibold text-ivt-ink">Promoțiile tale</h2>
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    <Card v-for="discount in discounts" :key="discount.id" as="article" class="group flex flex-col overflow-hidden transition hover:-translate-y-0.5 hover:shadow-lg">
                        <!-- Coupon head -->
                        <div class="relative px-5 pb-5 pt-4" :class="discount.status === 'active' || discount.status === 'scheduled' ? 'bg-primary/5' : 'bg-ivt-paper-2/70'">
                            <div class="flex items-center justify-between gap-2">
                                <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold" :class="STATUSES[discount.status].class">{{ STATUSES[discount.status].label }}</span>
                                <Switcher :model-value="discount.is_active" aria-label="Promoție pornită" @update:model-value="toggle(discount)" />
                            </div>
                            <p class="mt-3 break-words font-display font-semibold leading-tight" :class="[discount.type === 'bonus' ? 'text-2xl' : 'text-4xl', discount.status === 'active' || discount.status === 'scheduled' ? 'text-primary' : 'text-ivt-ink-faint']">{{ discount.benefit }}</p>
                            <p class="mt-1 text-sm text-ivt-ink-soft first-letter:uppercase">{{ discount.when || 'Orice zi' }}</p>
                        </div>
                        <!-- Perforation -->
                        <div class="relative border-t-2 border-dashed border-ivt-line">
                            <span class="absolute -left-2.5 -top-2.5 h-5 w-5 rounded-full border border-ivt-line bg-ivt-paper" />
                            <span class="absolute -right-2.5 -top-2.5 h-5 w-5 rounded-full border border-ivt-line bg-ivt-paper" />
                        </div>
                        <div class="flex flex-1 flex-col gap-3 px-5 pb-4 pt-5">
                            <div class="flex gap-1" aria-hidden="true">
                                <span v-for="(day, index) in WEEKDAYS" :key="day" class="flex h-7 flex-1 items-center justify-center rounded-lg text-[10px] font-semibold" :class="!discount.weekdays || discount.weekdays.includes(index + 1) ? 'bg-primary/10 text-primary' : 'bg-ivt-paper-2 text-ivt-ink-faint/60'">{{ day }}</span>
                            </div>
                            <ul v-if="discount.listings.length" class="space-y-1.5">
                                <li v-for="listing in discount.listings.slice(0, 3)" :key="listing.id" class="flex items-center gap-2.5">
                                    <span class="flex h-8 w-8 flex-none items-center justify-center overflow-hidden rounded-lg bg-ivt-paper-2 text-primary">
                                        <img v-if="listingsById.get(listing.id)?.cover_url" :src="listingsById.get(listing.id).cover_url" alt="" loading="lazy" class="h-full w-full object-cover" />
                                        <IconTag v-else class="h-4 w-4" />
                                    </span>
                                    <span class="min-w-0 flex-1 truncate text-sm text-ivt-ink">{{ listing.title }}</span>
                                </li>
                                <li v-if="discount.listings.length > 3" class="text-xs text-ivt-ink-faint">și încă {{ discount.listings.length - 3 }}</li>
                            </ul>
                            <p v-else class="text-sm text-danger-600">Niciun serviciu: editează și alege unul.</p>
                            <p v-if="discount.book_until" class="flex items-center gap-1.5 text-xs text-ivt-ink-soft"><IconClock class="h-3.5 w-3.5" /> Rezervări până la {{ shortDate(discount.book_until) }}</p>
                            <div class="mt-auto flex gap-2 pt-1">
                                <Button variant="soft" size="sm" class="flex-1" @click="open(discount)"><IconPencil class="h-3.5 w-3.5" /> Editează</Button>
                                <button type="button" class="flex h-8 w-8 flex-none items-center justify-center rounded-full text-ivt-ink-soft transition-colors hover:bg-danger-50 hover:text-danger-600" aria-label="Șterge promoția" @click="toRemove = discount"><IconTrash class="h-4 w-4" /></button>
                            </div>
                        </div>
                    </Card>
                </div>
            </section>

            <!-- Templates -->
            <section>
                <h2 class="mb-3 text-sm font-semibold text-ivt-ink">{{ discounts.length ? 'Mai încearcă' : 'Începe dintr-un șablon' }}</h2>
                <div class="grid gap-3 md:grid-cols-3">
                    <button v-for="template in TEMPLATES" :key="template.title" type="button" class="pressable group flex items-center gap-3.5 rounded-2xl border border-dashed border-ivt-line bg-white p-4 text-left transition hover:border-solid hover:border-primary/50 hover:shadow-md" @click="open(null, template.values)">
                        <span class="flex h-11 w-11 flex-none items-center justify-center rounded-xl bg-primary/10 text-primary transition-colors group-hover:bg-primary group-hover:text-white"><component :is="template.icon" class="h-5 w-5" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-semibold text-ivt-ink">{{ template.title }}</span>
                            <span class="block text-xs text-ivt-ink-soft">{{ template.text }}</span>
                        </span>
                        <IconPlus class="h-4 w-4 flex-none text-ivt-ink-faint group-hover:text-primary" />
                    </button>
                </div>
            </section>
        </div>

        <!-- Drawer: a bottom sheet on phones, a side panel on larger screens -->
        <Teleport to="body">
            <Transition enter-active-class="transition-opacity duration-200" enter-from-class="opacity-0" leave-active-class="transition-opacity duration-150" leave-to-class="opacity-0">
                <div v-if="panelOpen" class="fixed inset-0 z-50 flex items-end justify-end font-invita sm:items-stretch">
                    <div class="absolute inset-0 bg-ivt-ink/40 backdrop-blur-sm" @click="close" />
                    <form role="dialog" aria-modal="true" :aria-label="editing ? 'Editează promoția' : 'Promoție nouă'" class="relative flex max-h-[92dvh] w-full flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl sm:max-h-none sm:max-w-lg sm:rounded-l-3xl sm:rounded-tr-none" @submit.prevent="submit">
                        <header class="flex items-center justify-between gap-3 border-b border-ivt-line px-5 py-4">
                            <h2 class="font-display text-lg font-semibold text-ivt-ink">{{ editing ? 'Editează promoția' : 'Promoție nouă' }}</h2>
                            <button type="button" class="flex h-9 w-9 items-center justify-center rounded-full bg-ivt-paper-2 text-ivt-ink-soft hover:text-ivt-ink" aria-label="Închide" @click="close"><IconX class="h-4 w-4" /></button>
                        </header>

                        <div class="min-h-0 flex-1 space-y-7 overflow-y-auto overscroll-contain px-5 py-5">
                            <section>
                                <p class="mb-2 text-sm font-semibold text-ivt-ink">Ce oferi</p>
                                <div class="grid grid-cols-3 gap-1 rounded-full bg-ivt-paper-2 p-1">
                                    <button v-for="type in TYPES" :key="type.value" type="button" :aria-pressed="form.type === type.value" class="rounded-full py-2 text-xs font-semibold transition" :class="form.type === type.value ? 'bg-white text-primary shadow-sm' : 'text-ivt-ink-soft hover:text-ivt-ink'" @click="form.type = type.value">{{ type.label }}</button>
                                </div>
                                <div class="mt-3">
                                    <template v-if="form.type === 'percent'">
                                        <div class="mb-2 flex flex-wrap gap-1.5">
                                            <button v-for="value in [10, 15, 20, 30]" :key="value" type="button" :class="chipClass(Number(form.percent) === value)" @click="form.percent = value">-{{ value }}%</button>
                                        </div>
                                        <Field label="Reducere (%)" :error="form.errors.percent">
                                            <input v-model="form.percent" type="number" min="1" max="90" inputmode="numeric" :class="fieldClass" />
                                        </Field>
                                    </template>
                                    <Field v-else-if="form.type === 'price'" label="Preț special (lei)" :error="form.errors.price" hint="Trebuie să fie sub prețul obișnuit al anunțurilor alese.">
                                        <input v-model="form.price" type="number" min="1" inputmode="numeric" :class="fieldClass" />
                                    </Field>
                                    <Field v-else label="Bonus" :error="form.errors.bonus">
                                        <input v-model="form.bonus" type="text" maxlength="80" placeholder="ex. O oră în plus" :class="fieldClass" />
                                    </Field>
                                </div>
                            </section>

                            <section>
                                <div class="mb-2 flex items-center justify-between gap-3">
                                    <p class="text-sm font-semibold text-ivt-ink">Pentru ce servicii</p>
                                    <button v-if="listings.length > 1" type="button" class="text-xs font-semibold text-primary" @click="toggleAll">{{ allSelected ? 'Niciunul' : 'Toate' }}</button>
                                </div>
                                <div class="space-y-2">
                                    <button v-for="listing in listings" :key="listing.id" type="button" :aria-pressed="form.listing_ids.includes(listing.id)" class="flex w-full items-center gap-3 rounded-2xl border p-2 pr-3 text-left transition" :class="form.listing_ids.includes(listing.id) ? 'border-primary bg-primary/5 ring-1 ring-primary' : 'border-ivt-line hover:border-primary/40'" @click="toggleIn('listing_ids', listing.id)">
                                        <span class="flex h-11 w-11 flex-none items-center justify-center overflow-hidden rounded-xl bg-ivt-paper-2 text-primary">
                                            <img v-if="listing.cover_url" :src="listing.cover_url" alt="" loading="lazy" class="h-full w-full object-cover" />
                                            <IconTag v-else class="h-5 w-5" />
                                        </span>
                                        <span class="min-w-0 flex-1 truncate text-sm font-medium text-ivt-ink">{{ listing.title }}</span>
                                        <span class="flex h-5 w-5 flex-none items-center justify-center rounded-full border" :class="form.listing_ids.includes(listing.id) ? 'border-primary bg-primary text-white' : 'border-ivt-line'"><IconCheck v-if="form.listing_ids.includes(listing.id)" class="h-3 w-3" /></span>
                                    </button>
                                </div>
                                <InputError :message="form.errors.listing_ids" class="mt-1.5" />
                            </section>

                            <section>
                                <p class="mb-2 text-sm font-semibold text-ivt-ink">Zilele evenimentului</p>
                                <div class="flex flex-wrap gap-1.5">
                                    <button v-for="preset in DAY_PRESETS" :key="preset.label" type="button" :class="chipClass(sameDays(preset.days))" @click="form.weekdays = [...preset.days]">{{ preset.label }}</button>
                                </div>
                                <div class="mt-2 grid grid-cols-7 gap-1">
                                    <button v-for="(day, index) in WEEKDAYS" :key="day" type="button" :aria-pressed="form.weekdays.includes(index + 1)" class="h-11 rounded-xl text-xs font-semibold transition-colors" :class="form.weekdays.includes(index + 1) ? 'bg-primary text-white' : 'bg-ivt-paper-2 text-ivt-ink-soft hover:text-primary'" @click="toggleIn('weekdays', index + 1)">{{ day }}</button>
                                </div>
                            </section>

                            <section>
                                <p class="mb-2 text-sm font-semibold text-ivt-ink">Perioada evenimentului <span class="text-xs font-normal text-ivt-ink-soft/70">(opțional)</span></p>
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <Field label="De la" :error="form.errors.starts_on">
                                        <DatePickerModal v-model="form.starts_on" title="Începutul perioadei" placeholder="Alege data" :min-date="periodMin" :button-class="fieldClass" />
                                    </Field>
                                    <Field label="Până la" :error="form.errors.ends_on">
                                        <DatePickerModal v-model="form.ends_on" title="Sfârșitul perioadei" placeholder="Alege data" :min-date="endMin" :button-class="fieldClass" />
                                    </Field>
                                </div>
                                <label class="mt-3 flex cursor-pointer items-center justify-between gap-3 rounded-xl bg-ivt-paper-2/60 px-3.5 py-3 text-sm text-ivt-ink">
                                    Se repetă în fiecare an
                                    <Switcher v-model="form.repeats_yearly" aria-label="Se repetă în fiecare an" />
                                </label>
                            </section>

                            <Field label="Valabilă pentru rezervări până la" optional :error="form.errors.book_until" hint="Pentru oferte limitate în timp.">
                                <DatePickerModal v-model="form.book_until" title="Rezervări până la" placeholder="Alege data" :min-date="today" :button-class="fieldClass" />
                            </Field>
                        </div>

                        <footer class="border-t border-ivt-line bg-ivt-paper-2/60 px-5 pb-[calc(0.875rem+env(safe-area-inset-bottom))] pt-3">
                            <div class="mb-3 flex items-center gap-3">
                                <DiscountBadge :label="benefit" />
                                <p v-if="preview" class="min-w-0 truncate text-xs text-ivt-ink-soft" :title="preview.title">
                                    <span class="line-through">{{ lei(preview.old) }}</span>
                                    <span class="ml-1 text-sm font-bold text-ivt-ink">{{ lei(preview.price) }}</span>
                                    · {{ preview.title }}
                                </p>
                                <p v-else class="text-xs text-ivt-ink-soft">Așa vede clientul eticheta.</p>
                            </div>
                            <Button type="submit" block :loading="form.processing">{{ editing ? 'Salvează' : 'Adaugă promoția' }}</Button>
                        </footer>
                    </form>
                </div>
            </Transition>
        </Teleport>

        <ConfirmDialog v-model:show="confirmOpen" title="Ștergi promoția?" message="Clienții nu o vor mai vedea. Dacă vrei doar să o ascunzi, oprește-o." confirm-label="Șterge" :processing="removing" @confirm="remove" />
    </ProviderLayout>
</template>
