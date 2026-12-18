<script setup>
import { confirmAction } from '@/Composables/useConfirm';
import { computed, ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import Shell from '@/Components/Planning/Shell.vue';
import Sheet from '@/Components/Planning/Sheet.vue';
import DatePickerModal from '@/Components/DatePickerModal.vue';
import { categoryIcon } from '@/Composables/useCategoryIcon';
import { IconCheck, IconPlus, IconTrash, IconArrowRight } from '@/icons';

const props = defineProps({
    hasEvent: { type: Boolean, required: true },
    tasks: { type: Array, default: () => [] },
    plan: { type: Array, default: () => [] },
});

const statuses = {
    todo: { label: 'De căutat', tone: 'bg-ivt-paper-2 text-ivt-ink-soft' },
    favorite: { label: 'La favorite', tone: 'bg-primary/10 text-primary' },
    requested: { label: 'Ofertă cerută', tone: 'bg-ivt-blue/10 text-ivt-blue' },
    talking: { label: 'În discuții', tone: 'bg-ivt-accent-bright/20 text-ivt-accent-ink' },
    booked: { label: 'Rezolvat ✓', tone: 'bg-ivt-teal/10 text-ivt-teal' },
};

const today = new Date();
today.setHours(0, 0, 0, 0);
const dateButton = 'rounded-2xl border border-ivt-line bg-white py-2.5 pr-3 text-[14px] font-medium text-ivt-ink';

const done = computed(() => props.tasks.filter((task) => task.done).length);
const percent = computed(() => (props.tasks.length ? Math.round((done.value / props.tasks.length) * 100) : 0));

const groups = computed(() => {
    const open = props.tasks.filter((task) => !task.done);
    return [
        { title: 'Întârziate', tone: 'text-danger-700', tasks: open.filter((task) => task.overdue) },
        { title: 'În următoarele 30 de zile', tone: 'text-primary', tasks: open.filter((task) => task.soon) },
        { title: 'Mai târziu', tone: 'text-ivt-ink', tasks: open.filter((task) => !task.overdue && !task.soon) },
        { title: 'Rezolvate', tone: 'text-ivt-ink-faint', tasks: props.tasks.filter((task) => task.done) },
    ].filter((group) => group.tasks.length);
});

const toggle = (task) => !task.booked && router.patch(route('planning.tasks.update', task.id), { done: !task.done }, { preserveScroll: true });
const remove = async (task) => {
    if (await confirmAction({ title: 'Ștergi sarcina?', message: task.title })) router.delete(route('planning.tasks.destroy', task.id), { preserveScroll: true });
};

const adding = ref(false);
const form = useForm({ title: '', due_date: '' });
const add = () => form.post(route('planning.tasks.store'), {
    preserveScroll: true,
    onSuccess: () => { adding.value = false; form.reset(); },
});
</script>

<template>
    <Shell title="Checklist" active="checklist" :has-event="hasEvent">
        <template #hero>
            <template v-if="hasEvent">
                <div class="flex items-end justify-between gap-3">
                    <p class="text-[13px] text-white/80"><b class="font-display text-[22px] font-extrabold text-white">{{ done }}</b> din {{ tasks.length }} rezolvate</p>
                    <span class="font-display text-[28px] font-extrabold leading-none text-ivt-accent-bright">{{ percent }}%</span>
                </div>
                <div class="mt-2.5 h-3 overflow-hidden rounded-full bg-white/20">
                    <div class="h-full rounded-full bg-ivt-accent-bright transition-all duration-500" :style="{ width: `${percent}%` }" />
                </div>
            </template>
        </template>

        <section v-if="plan.length">
            <h2 class="mb-3 flex items-center gap-2 px-1 text-[13px] font-extrabold uppercase tracking-wider text-ivt-ink"><span class="h-4 w-1 rounded-full bg-primary" />Serviciile tale</h2>
            <ul class="scroll-row !pb-5 !pt-1">
                <li v-for="item in plan" :key="item.id" class="w-32 flex-none snap-start">
                    <Link :href="route('listings.index', { categories: [item.slug] })" class="pressable flex h-full flex-col items-center gap-2 rounded-3xl bg-white p-3.5 text-center shadow-[0_10px_28px_-12px_rgba(11,16,32,0.28)] ring-1 ring-primary/10 transition-all duration-200 hover:-translate-y-0.5">
                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-primary to-primary-bright text-white shadow-glow-primary"><component :is="categoryIcon(item.slug)" class="h-5 w-5" /></span>
                        <span class="w-full truncate text-[13px] font-bold">{{ item.name }}</span>
                        <span class="rounded-full px-2 py-1 text-[10.5px] font-bold" :class="statuses[item.status].tone">{{ statuses[item.status].label }}</span>
                    </Link>
                </li>
            </ul>
        </section>

        <section v-for="group in groups" :key="group.title">
            <h2 class="mb-3 flex items-center gap-2 px-1 text-[13px] font-extrabold uppercase tracking-wider" :class="group.tone"><span class="h-4 w-1 rounded-full bg-current" />{{ group.title }} <span class="rounded-full bg-white px-2 py-0.5 text-[11px] tabular-nums shadow-sm ring-1 ring-primary/10">{{ group.tasks.length }}</span></h2>
            <ul class="space-y-3">
                <li v-for="task in group.tasks" :key="task.id" class="flex items-center gap-3 rounded-3xl bg-white p-3.5 shadow-[0_10px_28px_-12px_rgba(11,16,32,0.28)] ring-1 ring-primary/10 transition-shadow" :class="task.overdue && !task.done && 'ring-danger-200'">
                    <button
                        type="button"
                        class="pressable flex h-11 w-11 flex-none items-center justify-center rounded-2xl ring-1"
                        :class="task.done ? 'bg-ivt-teal text-white ring-ivt-teal shadow-md shadow-ivt-teal/30' : 'bg-white text-transparent ring-2 ring-ivt-line hover:ring-primary/40'"
                        :disabled="task.booked"
                        :aria-pressed="task.done"
                        :aria-label="task.title"
                        @click="toggle(task)"
                    >
                        <IconCheck class="h-5 w-5" />
                    </button>
                    <div class="min-w-0 flex-1">
                        <p class="text-[14.5px] font-bold" :class="task.done ? 'text-ivt-ink-faint line-through' : ''">{{ task.title }}</p>
                        <p class="text-[12px] text-ivt-ink-faint">
                            <template v-if="task.booked">Rezervat din oferte</template>
                            <template v-else-if="task.due_label">până la {{ task.due_label }}</template>
                            <template v-else-if="task.months_before">cu {{ task.months_before === 1 ? 'o lună' : `${task.months_before} luni` }} înainte</template>
                        </p>
                    </div>
                    <Link v-if="task.category_slug && !task.done" :href="route('listings.index', { categories: [task.category_slug] })" class="pressable flex flex-none items-center gap-1 rounded-full bg-primary/10 px-3 py-2 text-[12px] font-bold text-primary">
                        Caută <IconArrowRight class="h-3.5 w-3.5" />
                    </Link>
                    <button v-if="task.custom" type="button" class="flex h-9 w-9 flex-none items-center justify-center text-ivt-ink-faint" aria-label="Șterge" @click="remove(task)"><IconTrash class="h-4 w-4" /></button>
                </li>
            </ul>
        </section>

        <button type="button" class="btn-brand pressable flex w-full items-center justify-center gap-2 rounded-full py-4 text-[15px] font-bold shadow-glow-primary" @click="adding = true">
            <IconPlus class="h-4 w-4" /> Adaugă o sarcină
        </button>

        <Sheet v-if="adding" title="Sarcină nouă" @close="adding = false">
            <form class="space-y-3" @submit.prevent="add">
                <input v-model="form.title" type="text" maxlength="150" placeholder="Ce ai de făcut?" class="w-full rounded-2xl border-ivt-line focus:border-primary focus:ring-primary" required />
                <div>
                    <label for="task-due" class="mb-1 block text-[12px] font-bold text-ivt-ink-faint">Termen (opțional)</label>
                    <DatePickerModal id="task-due" v-model="form.due_date" title="Termen" :min-date="today" :button-class="dateButton" />
                </div>
                <p v-for="error in Object.values(form.errors)" :key="error" class="text-[13px] text-danger-700">{{ error }}</p>
                <button type="submit" class="btn-brand w-full rounded-full py-3.5 text-sm font-bold" :disabled="form.processing">Adaugă</button>
            </form>
        </Sheet>
    </Shell>
</template>
