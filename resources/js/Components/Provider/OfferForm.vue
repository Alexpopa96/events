<script setup>
import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Button from '@/Components/Provider/Ui/Button.vue';
import Field from '@/Components/Provider/Field.vue';
import DepositFields from '@/Components/Provider/DepositFields.vue';
import Card from '@/Components/Provider/Ui/Card.vue';
import DatePickerModal from '@/Components/DatePickerModal.vue';
import { fieldClass } from '@/Composables/useFieldClasses';
import { IconCalendarBlank, IconChats, IconDownloadSimple, IconMoney, IconPaperPlaneTilt, IconPlus, IconTrash, IconX } from '@/icons';

/* A proposal: starts from what the client asked, the provider adjusts it and prices it line by line. */
const props = defineProps({ lead: { type: Object, required: true } });
const emit = defineEmits(['withdraw']);

const lei = (value) => `${value.toLocaleString('ro-RO')} lei`;

const today = new Date();
today.setHours(0, 0, 0, 0);
const isoDate = (date) => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;

const form = useForm({ listing_id: null, price: null, items: [], deposit_type: '', deposit_value: '', event_date: '', guest_count: '', location: '', valid_until: '', includes: [], message: '' });
const includeDraft = ref('');

// Up to 14 days out, but never past the event.
const defaultValidUntil = (eventDate) => {
    const max = isoDate(new Date(Date.now() + 14 * 86400000));
    return eventDate && eventDate < max ? eventDate : max;
};

// The advance written on a listing, or on an offer already made.
const useDeposit = (source) => {
    form.deposit_type = source?.deposit_type ?? '';
    form.deposit_value = source?.deposit_value ?? '';
};

const chooseListing = (listing) => {
    if (form.listing_id === listing.id) return;
    form.listing_id = listing.id;
    useDeposit(listing);
};

const fill = () => {
    const { lead } = props;
    const offer = lead.offer?.editable ? lead.offer : null;
    const eventDate = offer?.event_date ?? lead.event_date_iso ?? '';

    form.clearErrors();
    form.listing_id = offer?.listing_id ?? lead.offer_listings[0]?.id ?? null;
    form.items = offer?.items.map((item) => ({ ...item })) ?? [];
    form.price = offer?.price ?? null;
    useDeposit(offer?.deposit_type ? offer : lead.offer_listings.find((listing) => listing.id === form.listing_id));
    form.event_date = eventDate && eventDate >= isoDate(today) ? eventDate : '';
    form.guest_count = offer?.guest_count ?? lead.guest_count ?? '';
    form.location = offer?.location ?? lead.city ?? '';
    // An old withdrawn offer may carry a date that has already passed.
    form.valid_until = offer?.valid_until >= isoDate(today) ? offer.valid_until : defaultValidUntil(form.event_date);
    form.includes = [...(offer?.includes ?? [])];
    includeDraft.value = '';
    form.message = offer?.message ?? '';
};

// Refill only for another request or a newly sent version. The list is re-fetched every few
// seconds, and that must not wipe what is being typed.
watch(() => `${props.lead.id}:${props.lead.offer?.version ?? ''}:${props.lead.offer?.status ?? ''}`, fill, { immediate: true });

const changed = (field, original) => String(form[field] ?? '') !== String(original ?? '') && form[field] !== '';

const addItem = () => form.items.push({ name: '', qty: 1, unit_price: null });
const total = computed(() => form.items.reduce((sum, item) => sum + (Number(item.qty) || 0) * (Number(item.unit_price) || 0), 0));

/* ---------- advance in lei, as the client will see it ---------- */
const deposit = computed(() => {
    const value = Number(form.deposit_value) || 0;
    if (!price.value || !value) return 0;
    return form.deposit_type === 'percent' ? Math.round((price.value * value) / 100) : form.deposit_type === 'fixed' ? Math.min(Math.round(value), price.value) : 0;
});

/* ---------- included things, typed one at a time ---------- */
const addInclude = () => {
    const line = includeDraft.value.trim();
    if (line && form.includes.length < 10 && !form.includes.includes(line)) form.includes.push(line);
    includeDraft.value = '';
};

/* ---------- validity shortcuts ---------- */
const validityOptions = [7, 14, 30];
const validUntilIn = (days) => {
    const date = isoDate(new Date(Date.now() + days * 86400000));
    return form.event_date && form.event_date < date ? form.event_date : date;
};

/* ---------- live summary ---------- */
const price = computed(() => (form.items.length ? total.value : Number(form.price) || 0));

// "1500 – 5000 lei" or "5000 – ∞ lei" → how the price sits against it.
const budget = computed(() => {
    const [from, to] = (props.lead.budget_range ?? '').split('–').map((part) => Number(part.replace(/\D/g, '')) || null);
    if (!price.value || (!from && !to)) return null;
    if (to && price.value > to) return { text: `Peste buget cu ${lei(price.value - to)}`, class: 'bg-warning-100 text-warning-700' };
    if (from && price.value < from) return { text: 'Sub bugetul clientului', class: 'bg-primary/10 text-primary' };
    return { text: 'În bugetul clientului', class: 'bg-success-100 text-success-700' };
});

const difference = computed(() => (props.lead.offer && price.value ? price.value - props.lead.offer.price : 0));

const submit = () => {
    addInclude();
    form
        .transform((data) => ({
            ...data,
            price: data.items.length ? total.value : data.price,
            items: data.items.length ? data.items : null,
        }))
        .post(route('provider.leads.offer.store', props.lead.id), { preserveScroll: true });
};

// Newest first, each with how much the total moved since the one before.
const history = computed(() => {
    const revisions = props.lead.offer?.revisions ?? [];
    const highest = Math.max(...revisions.map((revision) => revision.price), 1);
    return revisions.map((revision, index) => ({ ...revision, delta: index ? revision.price - revisions[index - 1].price : null, share: Math.round((revision.price / highest) * 100) })).reverse();
});
// A new offer needs an open request and a published listing to hang it on.
const showForm = computed(() => props.lead.is_open && props.lead.offer_listings.length > 0 && (!props.lead.offer || props.lead.offer.editable));
const withdrawn = computed(() => props.lead.offer?.status === 'withdrawn');
const submitLabel = computed(() => (!props.lead.offer ? 'Trimite propunerea' : withdrawn.value ? 'Trimite din nou' : 'Trimite versiunea nouă'));
const dateButton = 'rounded-xl border border-ivt-line bg-white py-3 pr-3 text-sm text-ivt-ink hover:border-primary/40 focus:border-primary focus:outline-none focus:ring-4 focus:ring-primary/10';
</script>

<template>
    <div class="space-y-5">
        <form v-if="showForm" class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]" @submit.prevent="submit">
            <div class="min-w-0 space-y-5">
                <!-- Event -->
                <Card as="section" padded class="space-y-4">
                    <header class="flex items-center gap-3">
                        <span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl bg-primary/10 text-primary"><IconCalendarBlank class="h-5 w-5" /></span>
                        <div>
                            <h3 class="text-base font-semibold text-ivt-ink">Evenimentul</h3>
                            <p class="text-xs text-ivt-ink-soft">Precompletat din cerere. Ce modifici, clientul vede.</p>
                        </div>
                    </header>

                    <div v-if="lead.offer_listings.length > 1" role="radiogroup" aria-label="Anunțul pe care se bazează oferta">
                        <p class="mb-1.5 text-sm font-medium text-ivt-ink">Anunț</p>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="listing in lead.offer_listings"
                                :key="listing.id"
                                type="button"
                                role="radio"
                                :aria-checked="form.listing_id === listing.id"
                                class="rounded-full border px-4 py-2 text-sm font-medium transition-colors duration-150"
                                :class="form.listing_id === listing.id ? 'border-primary bg-primary/10 text-primary' : 'border-ivt-line text-ivt-ink-soft hover:border-primary/40'"
                                @click="chooseListing(listing)"
                            >{{ listing.title }}</button>
                        </div>
                    </div>
                    <p v-else class="text-sm text-ivt-ink-soft">Din anunțul <span class="font-semibold text-ivt-ink">{{ lead.offer_listings[0]?.title }}</span></p>
                    <p v-if="form.errors.listing_id" class="text-sm text-danger-600">{{ form.errors.listing_id }}</p>

                    <div class="grid gap-3 sm:grid-cols-3">
                        <Field label="Data" :error="form.errors.event_date" :hint="changed('event_date', lead.event_date_iso) ? `Cerut: ${lead.event_date ?? '—'}` : ''">
                            <DatePickerModal id="offer-event-date" v-model="form.event_date" title="Data propusă" :min-date="today" :button-class="dateButton" />
                        </Field>
                        <Field label="Invitați" for="offer-guests" :error="form.errors.guest_count" :hint="changed('guest_count', lead.guest_count) ? `Cerut: ${lead.guest_count ?? '—'}` : ''">
                            <input id="offer-guests" v-model="form.guest_count" type="text" maxlength="50" :class="fieldClass" />
                        </Field>
                        <Field label="Locație" for="offer-location" :error="form.errors.location" :hint="changed('location', lead.city) ? `Cerut: ${lead.city ?? '—'}` : ''">
                            <input id="offer-location" v-model="form.location" type="text" maxlength="150" :class="fieldClass" />
                        </Field>
                    </div>
                </Card>

                <!-- Price -->
                <Card as="section" padded class="space-y-4">
                    <header class="flex items-center gap-3">
                        <span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl bg-primary/10 text-primary"><IconMoney class="h-5 w-5" /></span>
                        <div>
                            <h3 class="text-base font-semibold text-ivt-ink">Prețul</h3>
                            <p class="text-xs text-ivt-ink-soft">O sumă totală sau detaliată pe linii.</p>
                        </div>
                    </header>

                    <div v-if="!form.items.length">
                        <label for="offer-price" class="sr-only">Preț total în lei</label>
                        <div class="flex items-baseline gap-2 rounded-2xl bg-ivt-paper-2/70 px-5 py-4 focus-within:ring-4 focus-within:ring-primary/10">
                            <input id="offer-price" v-model.number="form.price" type="number" inputmode="numeric" min="1" placeholder="0" class="w-full min-w-0 border-0 bg-transparent p-0 font-display text-4xl tabular-nums text-ivt-ink placeholder:text-ivt-ink-faint focus:ring-0" />
                            <span class="text-lg font-semibold text-ivt-ink-soft">lei</span>
                        </div>
                        <p v-if="form.errors.price" class="mt-1.5 text-sm text-danger-600">{{ form.errors.price }}</p>
                    </div>

                    <div v-for="(item, index) in form.items" :key="index" class="rounded-2xl border border-ivt-line p-3">
                        <div class="flex items-center gap-2">
                            <input v-model="item.name" type="text" maxlength="120" placeholder="ex. Fotografie, 8 ore" :aria-label="`Descrierea liniei ${index + 1}`" :class="fieldClass" />
                            <button type="button" class="flex h-9 w-9 flex-none items-center justify-center rounded-full text-ivt-ink-soft hover:bg-danger-50 hover:text-danger-600" :aria-label="`Șterge linia ${index + 1}`" @click="form.items.splice(index, 1)">
                                <IconTrash class="h-4 w-4" />
                            </button>
                        </div>
                        <div class="mt-2 grid grid-cols-[5rem_1fr] items-center gap-2 sm:grid-cols-[5rem_1fr_8rem]">
                            <input v-model.number="item.qty" type="number" inputmode="numeric" min="1" :aria-label="`Cantitatea liniei ${index + 1}`" :class="fieldClass" />
                            <input v-model.number="item.unit_price" type="number" inputmode="numeric" min="0" placeholder="Preț unitar (lei)" :aria-label="`Prețul unitar al liniei ${index + 1}`" :class="fieldClass" />
                            <span class="col-span-2 text-right text-sm font-semibold tabular-nums text-ivt-ink sm:col-span-1">{{ lei((item.qty || 0) * (item.unit_price || 0)) }}</span>
                        </div>
                        <template v-for="field in ['name', 'qty', 'unit_price']" :key="field">
                            <p v-if="form.errors[`items.${index}.${field}`]" class="mt-1 text-xs text-danger-600">{{ form.errors[`items.${index}.${field}`] }}</p>
                        </template>
                    </div>

                    <p v-if="form.items.length && form.errors.price" class="text-sm text-danger-600">{{ form.errors.price }}</p>

                    <button v-if="form.items.length < 20" type="button" class="flex w-full items-center justify-center gap-2 rounded-2xl border border-dashed border-primary/30 py-3 text-sm font-semibold text-primary transition-colors duration-150 hover:border-primary hover:bg-primary/5" @click="addItem">
                        <IconPlus class="h-4 w-4" /> {{ form.items.length ? 'Adaugă o linie' : 'Detaliază prețul pe linii' }}
                    </button>

                    <div class="border-t border-ivt-line pt-4">
                        <DepositFields :form="form" hint="Se completează din anunț. Îl poți schimba pentru această ofertă." />
                        <p v-if="deposit" class="mt-3 rounded-xl bg-primary/5 px-4 py-3 text-sm text-ivt-ink">
                            Avans <span class="font-semibold tabular-nums">{{ lei(deposit) }}</span> · rest de plată <span class="font-semibold tabular-nums">{{ lei(price - deposit) }}</span>
                        </p>
                    </div>
                </Card>

                <!-- Details -->
                <Card as="section" padded class="space-y-4">
                    <header class="flex items-center gap-3">
                        <span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl bg-primary/10 text-primary"><IconChats class="h-5 w-5" /></span>
                        <div>
                            <h3 class="text-base font-semibold text-ivt-ink">Detalii</h3>
                            <p class="text-xs text-ivt-ink-soft">Ce primește clientul și până când.</p>
                        </div>
                    </header>

                    <Field label="Ce include" for="offer-includes" hint="Scrie un element și apasă Enter." :error="form.errors.includes">
                        <ul v-if="form.includes.length" class="mb-2 flex flex-wrap gap-2">
                            <li v-for="(line, index) in form.includes" :key="line" class="inline-flex items-center gap-1.5 rounded-full bg-primary/10 py-1.5 pl-3 pr-1.5 text-xs font-semibold text-primary">
                                {{ line }}
                                <button type="button" class="flex h-5 w-5 items-center justify-center rounded-full hover:bg-primary hover:text-white" :aria-label="`Șterge ${line}`" @click="form.includes.splice(index, 1)"><IconX class="h-3 w-3" /></button>
                            </li>
                        </ul>
                        <input id="offer-includes" v-model="includeDraft" type="text" maxlength="100" placeholder="ex. Album foto" :disabled="form.includes.length >= 10" :class="fieldClass" @keydown.enter.prevent="addInclude" @blur="addInclude" />
                    </Field>

                    <Field label="Mesaj pentru client" for="offer-message" optional :count="form.message.length" :max="1500" :error="form.errors.message">
                        <textarea id="offer-message" v-model="form.message" rows="4" maxlength="1500" placeholder="Spune-i clientului de ce să te aleagă." :class="fieldClass"></textarea>
                    </Field>

                    <Field label="Valabilă până la" :error="form.errors.valid_until">
                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                v-for="days in validityOptions"
                                :key="days"
                                type="button"
                                class="rounded-full border px-4 py-2 text-sm font-medium transition-colors duration-150"
                                :class="form.valid_until === validUntilIn(days) ? 'border-primary bg-primary/10 text-primary' : 'border-ivt-line text-ivt-ink-soft hover:border-primary/40'"
                                @click="form.valid_until = validUntilIn(days)"
                            >{{ days }} zile</button>
                            <div class="w-full sm:w-52">
                                <DatePickerModal id="offer-valid" v-model="form.valid_until" title="Oferta este valabilă până la" :min-date="today" :max-date="form.event_date ? new Date(`${form.event_date}T00:00`) : null" :button-class="dateButton" />
                            </div>
                        </div>
                    </Field>
                </Card>
            </div>

            <!-- Live summary: beside the form on desktop, pinned above the tab bar on phones -->
            <aside class="sticky bottom-[4.5rem] z-10 min-w-0 lg:bottom-auto lg:top-20">
                <Card class="overflow-hidden !shadow-lg">
                    <div class="bg-brand px-5 py-4 text-white lg:py-6">
                        <p class="text-xs font-semibold uppercase tracking-wider text-white/70">Total propunere</p>
                        <p class="mt-1 font-display text-3xl tabular-nums lg:text-4xl">{{ lei(price) }}</p>
                        <p v-if="difference" class="mt-1 text-xs font-semibold text-white/80">{{ difference > 0 ? '↑' : '↓' }} {{ lei(Math.abs(difference)) }} față de versiunea trimisă</p>
                    </div>

                    <div class="space-y-4 p-4 lg:p-5">
                        <div class="hidden space-y-3 lg:block">
                            <p v-if="budget" class="rounded-xl px-3 py-2 text-xs font-semibold" :class="budget.class">{{ budget.text }}</p>
                            <p v-if="lead.budget_range" class="flex justify-between gap-3 text-sm text-ivt-ink-soft"><span>Buget client</span><span class="text-right font-semibold text-ivt-ink">{{ lead.budget_range }}</span></p>
                            <ul v-if="form.items.length" class="space-y-1.5 border-t border-ivt-line pt-3 text-sm">
                                <li v-for="(item, index) in form.items" :key="index" class="flex justify-between gap-3">
                                    <span class="min-w-0 truncate text-ivt-ink-soft">{{ item.name || `Linia ${index + 1}` }}</span>
                                    <span class="flex-none tabular-nums text-ivt-ink">{{ lei((item.qty || 0) * (item.unit_price || 0)) }}</span>
                                </li>
                            </ul>
                        </div>

                        <p v-if="deposit" class="hidden justify-between gap-3 text-sm text-ivt-ink-soft lg:flex"><span>Avans</span><span class="font-semibold tabular-nums text-ivt-ink">{{ lei(deposit) }}</span></p>

                        <Button type="submit" size="lg" block :loading="form.processing">
                            <IconPaperPlaneTilt v-if="!form.processing" class="h-4 w-4" /> {{ submitLabel }}
                        </Button>
                        <p class="hidden text-center text-xs text-ivt-ink-faint lg:block">
                            <template v-if="withdrawn">Ai retras oferta, clientul nu o vede. </template>Clientul o primește pe email, cu PDF atașat.
                        </p>
                        <button v-if="lead.offer && !withdrawn" type="button" class="mx-auto flex items-center gap-1.5 text-sm font-semibold text-danger-600 hover:text-danger-700" @click="emit('withdraw', lead.offer)">
                            <IconTrash class="h-4 w-4" /> Retrage oferta
                        </button>
                    </div>
                </Card>
            </aside>
        </form>

        <!-- History: how the price moved, one bar per version -->
        <Card v-if="lead.offer" as="section" padded>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h3 class="text-base font-semibold text-ivt-ink">{{ history.length ? 'Cum a evoluat prețul' : 'Propunerea trimisă' }}</h3>
                <a :href="route('offers.pdf', lead.offer.id)" class="inline-flex items-center gap-1.5 rounded-full bg-primary/10 px-4 py-1.5 text-xs font-semibold text-primary hover:bg-primary hover:text-white">
                    <IconDownloadSimple class="h-4 w-4" /> Descarcă PDF
                </a>
            </div>
            <p v-if="!showForm" class="mt-3 font-display text-3xl text-ivt-ink">{{ lei(lead.offer.price) }}</p>
            <p v-if="lead.offer.status === 'accepted'" class="mt-3 rounded-xl bg-success-50 px-3.5 py-2.5 text-sm text-success-700">Clientul a acceptat oferta. Contactează-l cât mai repede.</p>

            <ol v-if="history.length" class="mt-4 space-y-4">
                <li v-for="(row, index) in history" :key="row.version">
                    <div class="flex flex-wrap items-baseline justify-between gap-x-3">
                        <p class="text-sm text-ivt-ink-soft"><span class="font-semibold text-ivt-ink">Versiunea {{ row.version }}</span> · {{ row.sent_at }}</p>
                        <p class="text-sm font-semibold tabular-nums text-ivt-ink">
                            <span v-if="row.delta" class="mr-2 rounded-full px-2 py-0.5 text-xs" :class="row.delta < 0 ? 'bg-success-100 text-success-700' : 'bg-warning-100 text-warning-700'">{{ row.delta > 0 ? '+' : '−' }}{{ lei(Math.abs(row.delta)) }}</span>
                            {{ lei(row.price) }}
                        </p>
                    </div>
                    <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-ivt-paper-2">
                        <div class="h-full rounded-full transition-all duration-500" :class="index === 0 ? 'bg-brand' : 'bg-primary/25'" :style="{ width: `${row.share}%` }"></div>
                    </div>
                </li>
            </ol>
        </Card>
    </div>
</template>
