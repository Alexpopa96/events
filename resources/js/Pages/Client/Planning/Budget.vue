<script setup>
import { confirmAction } from '@/Composables/useConfirm';
import { computed, ref, watch } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import Shell from '@/Components/Planning/Shell.vue';
import Sheet from '@/Components/Planning/Sheet.vue';
import DatePickerModal from '@/Components/DatePickerModal.vue';
import { lei } from '@/Composables/useMoney';
import { IconPlus, IconPencilSimple, IconArrowRight } from '@/icons';

const props = defineProps({
    hasEvent: { type: Boolean, required: true },
    total: { type: Number, default: null },
    committed: { type: Number, default: 0 },
    paid: { type: Number, default: 0 },
    bookings: { type: Array, default: () => [] },
    expenses: { type: Array, default: () => [] },
    requests: { type: Array, default: () => [] },
    expenseCategories: { type: Array, default: () => [] },
});

const left = computed(() => (props.total ?? 0) - props.committed);
const percent = computed(() => (props.total ? Math.min(100, Math.round((props.committed / props.total) * 100)) : 0));

const editingTotal = ref(false);
const totalForm = useForm({ total: props.total });
const openTotal = () => { totalForm.total = props.total; editingTotal.value = true; };
const saveTotal = () => totalForm.put(route('planning.budget.total'), { preserveScroll: true, onSuccess: () => { editingTotal.value = false; } });

// null = closed, 0 = a new expense, otherwise the id being edited.
const editing = ref(null);
const form = useForm({ title: '', category: '', vendor: '', amount: '', paid_amount: '', due_date: '', notes: '' });

// How much of it is paid: nothing, a deposit, or all of it.
const payMode = ref('unpaid');
const payModes = [
    { key: 'unpaid', label: 'Neplătit' },
    { key: 'deposit', label: 'Avans' },
    { key: 'full', label: 'Plătit integral' },
];
const setPayMode = (mode) => {
    payMode.value = mode;
    if (mode === 'unpaid') form.paid_amount = '';
    if (mode === 'full') form.paid_amount = form.amount;
};
const amountNumber = computed(() => Number(form.amount) || 0);
const paidNumber = computed(() => Number(form.paid_amount) || 0);
const remaining = computed(() => Math.max(0, amountNumber.value - paidNumber.value));
const paidPercent = computed(() => (amountNumber.value ? Math.min(100, Math.round((paidNumber.value / amountNumber.value) * 100)) : 0));
// Keeps "plătit integral" in step when the total is edited afterwards.
watch(() => form.amount, (amount) => { if (payMode.value === 'full') form.paid_amount = amount; });

const today = new Date();
today.setHours(0, 0, 0, 0);
const dateButton = 'rounded-2xl border border-ivt-line bg-white py-3 pr-3 text-[14px] font-medium text-ivt-ink';

const open = (expense = null) => {
    form.clearErrors();
    form.title = expense?.title ?? '';
    form.category = expense?.category ?? '';
    form.vendor = expense?.vendor ?? '';
    form.amount = expense?.amount ?? '';
    form.paid_amount = expense?.paid_amount || '';
    form.due_date = expense?.due_date ?? '';
    form.notes = expense?.notes ?? '';
    payMode.value = !expense?.paid_amount ? 'unpaid' : (expense.paid_amount >= expense.amount ? 'full' : 'deposit');
    editing.value = expense?.id ?? 0;
};
const options = { preserveScroll: true, onSuccess: () => { editing.value = null; } };
const save = () => (editing.value
    ? form.put(route('planning.expenses.update', editing.value), options)
    : form.post(route('planning.expenses.store'), options));
const remove = async () => {
    if (await confirmAction({ title: `Ștergi cheltuiala „${form.title}”?` })) router.delete(route('planning.expenses.destroy', editing.value), options);
};
</script>

<template>
    <Shell title="Buget" active="budget" :has-event="hasEvent">
        <template #hero>
            <template v-if="hasEvent">
                <button type="button" class="flex items-center gap-2 text-left" @click="openTotal">
                    <span class="font-display text-[34px] font-extrabold leading-none">{{ total ? lei(total) : 'Setează bugetul' }}</span>
                    <IconPencilSimple class="h-5 w-5 text-white/70" />
                </button>
                <template v-if="total">
                    <div class="mt-3 h-2 overflow-hidden rounded-full bg-white/20">
                        <div class="h-full rounded-full" :class="left < 0 ? 'bg-danger-400' : 'bg-ivt-accent-bright'" :style="{ width: `${percent}%` }" />
                    </div>
                    <p class="mt-2 text-[13px] text-white/80">{{ left >= 0 ? `${lei(left)} disponibili` : `Depășit cu ${lei(-left)}` }}</p>
                </template>
            </template>
        </template>

        <dl class="grid grid-cols-3 gap-2">
            <div v-for="(stat, index) in [['Angajat', committed], ['Plătit', paid], ['De plătit', committed - paid]]" :key="stat[0]" class="rounded-3xl p-3.5 text-center" :class="index === 2 ? 'bg-gradient-to-br from-primary to-primary-bright text-white' : 'bg-white ring-1 ring-primary/15'">
                <dt class="text-[11px] font-bold uppercase tracking-wider" :class="index === 2 ? 'text-white/80' : 'text-ivt-ink-faint'">{{ stat[0] }}</dt>
                <dd class="mt-1 font-display text-[16px] font-extrabold tabular-nums" :class="index === 1 ? 'text-ivt-teal' : ''">{{ lei(stat[1]) }}</dd>
            </div>
        </dl>

        <section v-if="requests.length">
            <h2 class="mb-3 flex items-center gap-2 px-1 font-display text-[18px] font-bold"><span class="h-5 w-1 rounded-full bg-primary" />Oferte primite</h2>
            <ul class="space-y-2">
                <li v-for="item in requests" :key="item.id">
                    <Link :href="route('quote-requests.compare', item.id)" class="pressable flex items-center gap-3 rounded-3xl bg-gradient-to-r from-primary/[0.14] via-primary/[0.07] to-white p-4 ring-1 ring-primary/25">
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[14.5px] font-bold">{{ item.title }}</span>
                            <span class="block text-[12px] text-ivt-ink-faint">{{ item.offers_count }} {{ item.offers_count === 1 ? 'ofertă' : 'oferte' }}</span>
                        </span>
                        <span class="flex flex-none items-center gap-1.5 rounded-full bg-primary px-3.5 py-2 text-[12px] font-bold text-white">{{ item.offers_count > 1 ? 'Compară' : 'Vezi' }} <IconArrowRight class="h-3.5 w-3.5" /></span>
                    </Link>
                </li>
            </ul>
        </section>

        <section v-if="bookings.length">
            <h2 class="mb-3 flex items-center gap-2 px-1 font-display text-[18px] font-bold"><span class="h-5 w-1 rounded-full bg-primary" />Rezervări din oferte</h2>
            <ul class="space-y-2">
                <li v-for="booking in bookings" :key="booking.id" class="flex items-center gap-3 rounded-3xl bg-white p-4 ring-1 ring-primary/15">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-[14.5px] font-bold">{{ booking.title }}</p>
                        <p class="text-[12px] text-ivt-ink-faint">
                            {{ booking.category }}<template v-if="booking.deposit"> · avans {{ lei(booking.deposit) }} {{ booking.paid_amount ? 'plătit' : 'neconfirmat' }}</template>
                        </p>
                    </div>
                    <p class="flex-none font-display text-[15px] font-bold tabular-nums">{{ lei(booking.amount) }}</p>
                </li>
            </ul>
        </section>

        <section>
            <h2 class="mb-3 flex items-center gap-2 px-1 font-display text-[18px] font-bold"><span class="h-5 w-1 rounded-full bg-primary" />Alte cheltuieli</h2>
            <ul class="space-y-2">
                <li v-for="expense in expenses" :key="expense.id">
                    <button type="button" class="pressable block w-full rounded-3xl bg-white p-4 text-left ring-1 ring-primary/15" @click="open(expense)">
                        <span class="flex items-start gap-3">
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-[14.5px] font-bold">{{ expense.title }}</span>
                                <span class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-[12px] text-ivt-ink-faint">
                                    <span v-if="expense.category_label" class="rounded-full bg-primary/10 px-2 py-0.5 font-bold text-primary">{{ expense.category_label }}</span>
                                    <span v-if="expense.vendor" class="truncate">{{ expense.vendor }}</span>
                                    <span v-if="expense.due_label" :class="expense.overdue ? 'font-bold text-danger-700' : ''">până la {{ expense.due_label }}</span>
                                </span>
                            </span>
                            <span class="flex-none font-display text-[15px] font-bold tabular-nums">{{ lei(expense.amount) }}</span>
                        </span>
                        <span class="mt-3 block h-1.5 overflow-hidden rounded-full bg-primary/10">
                            <span class="block h-full rounded-full" :class="expense.paid_amount >= expense.amount ? 'bg-ivt-teal' : 'bg-primary'" :style="{ width: `${Math.min(100, Math.round((expense.paid_amount / expense.amount) * 100))}%` }" />
                        </span>
                        <span class="mt-1.5 flex justify-between text-[11.5px] text-ivt-ink-faint">
                            <span>plătit {{ lei(expense.paid_amount) }}</span>
                            <span v-if="expense.paid_amount < expense.amount">rămas {{ lei(expense.amount - expense.paid_amount) }}</span>
                            <span v-else class="font-bold text-ivt-teal">achitat</span>
                        </span>
                    </button>
                </li>
            </ul>
        </section>

        <button type="button" class="btn-brand pressable flex w-full items-center justify-center gap-2 rounded-full py-3.5 text-sm font-bold" @click="open()">
            <IconPlus class="h-4 w-4" /> Adaugă o cheltuială
        </button>

        <Sheet v-if="editingTotal" title="Bugetul evenimentului" @close="editingTotal = false">
            <form class="space-y-3" @submit.prevent="saveTotal">
                <input v-model="totalForm.total" type="number" inputmode="numeric" min="0" step="1" placeholder="Suma în lei" class="w-full rounded-2xl border-ivt-line focus:border-primary focus:ring-primary" />
                <p v-if="totalForm.errors.total" class="text-[13px] text-danger-700">{{ totalForm.errors.total }}</p>
                <button type="submit" class="btn-brand w-full rounded-full py-3.5 text-sm font-bold" :disabled="totalForm.processing">Salvează</button>
            </form>
        </Sheet>

        <Sheet v-if="editing !== null" :title="editing ? 'Modifică cheltuiala' : 'Cheltuială nouă'" @close="editing = null">
            <form class="space-y-4" @submit.prevent="save">
                <div>
                    <p class="mb-2 text-[12px] font-bold uppercase tracking-wider text-ivt-ink-faint">Categorie</p>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="category in expenseCategories"
                            :key="category.key"
                            type="button"
                            class="pressable rounded-full px-3.5 py-2 text-[13px] font-bold transition-colors"
                            :class="form.category === category.key ? 'bg-primary text-white shadow-glow-primary' : 'bg-ivt-paper-2 text-ivt-ink-soft'"
                            :aria-pressed="form.category === category.key"
                            @click="form.category = form.category === category.key ? '' : category.key"
                        >{{ category.label }}</button>
                    </div>
                </div>

                <div class="space-y-3">
                    <input v-model="form.title" type="text" maxlength="150" placeholder="Pentru ce? (ex. rochia)" class="w-full rounded-2xl border-ivt-line py-3 focus:border-primary focus:ring-primary" required />
                    <input v-model="form.vendor" type="text" maxlength="120" placeholder="Cui plătești? (opțional)" class="w-full rounded-2xl border-ivt-line py-3 focus:border-primary focus:ring-primary" />
                </div>

                <div>
                    <label for="expense-amount" class="mb-1 block text-[12px] font-bold uppercase tracking-wider text-ivt-ink-faint">Total</label>
                    <div class="relative">
                        <input id="expense-amount" v-model="form.amount" type="number" inputmode="numeric" min="1" step="1" placeholder="0" class="w-full rounded-2xl border-ivt-line py-3 pr-14 font-display text-[18px] font-bold focus:border-primary focus:ring-primary" required />
                        <span class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-[13px] font-bold text-ivt-ink-faint">lei</span>
                    </div>
                </div>

                <div>
                    <p class="mb-2 text-[12px] font-bold uppercase tracking-wider text-ivt-ink-faint">Plată</p>
                    <div class="grid grid-cols-3 gap-1 rounded-2xl bg-ivt-paper-2 p-1">
                        <button
                            v-for="mode in payModes"
                            :key="mode.key"
                            type="button"
                            class="pressable rounded-xl px-2 py-2.5 text-[12.5px] font-bold transition-colors"
                            :class="payMode === mode.key ? 'bg-white text-primary shadow-sm' : 'text-ivt-ink-soft'"
                            :aria-pressed="payMode === mode.key"
                            @click="setPayMode(mode.key)"
                        >{{ mode.label }}</button>
                    </div>
                    <div v-if="payMode === 'deposit'" class="relative mt-2">
                        <input v-model="form.paid_amount" type="number" inputmode="numeric" min="1" step="1" placeholder="Cât ai plătit deja" class="w-full rounded-2xl border-ivt-line py-3 pr-14 focus:border-primary focus:ring-primary" />
                        <span class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-[13px] font-bold text-ivt-ink-faint">lei</span>
                    </div>
                    <div v-if="amountNumber" class="mt-3 rounded-2xl bg-primary/[0.07] p-3.5">
                        <div class="flex items-center justify-between text-[13px]">
                            <span class="text-ivt-ink-soft">Rămas de plătit</span>
                            <span class="font-display text-[16px] font-extrabold tabular-nums" :class="remaining ? 'text-primary' : 'text-ivt-teal'">{{ remaining ? lei(remaining) : 'Achitat' }}</span>
                        </div>
                        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-white">
                            <div class="h-full rounded-full transition-all" :class="remaining ? 'bg-primary' : 'bg-ivt-teal'" :style="{ width: `${paidPercent}%` }" />
                        </div>
                    </div>
                </div>

                <div>
                    <label for="expense-due" class="mb-1 block text-[12px] font-bold uppercase tracking-wider text-ivt-ink-faint">Termen de plată (opțional)</label>
                    <DatePickerModal id="expense-due" v-model="form.due_date" title="Termen de plată" placeholder="Alege data" :min-date="today" :button-class="dateButton" />
                </div>

                <textarea v-model="form.notes" rows="2" maxlength="500" placeholder="Notițe (ex. contract semnat, rest la livrare)" class="w-full resize-none rounded-2xl border-ivt-line py-3 focus:border-primary focus:ring-primary" />

                <p v-for="error in Object.values(form.errors)" :key="error" class="text-[13px] text-danger-700">{{ error }}</p>
                <button type="submit" class="btn-brand w-full rounded-full py-3.5 text-sm font-bold" :disabled="form.processing">Salvează</button>
                <button v-if="editing" type="button" class="w-full py-2 text-sm font-bold text-danger-700" @click="remove">Șterge cheltuiala</button>
            </form>
        </Sheet>
    </Shell>
</template>
