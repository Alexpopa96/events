<script setup>
/* The header button naming the selected event, and the sheet to change it, edit it, add or remove one. */
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import Sheet from '@/Components/Planning/Sheet.vue';
import { IconBriefcase, IconCalendarDays, IconCaretDown, IconCheck, IconGift, IconHeart, IconPencilSimple, IconPlus, IconSparkle, IconTrash } from '@/icons';

const page = usePage();
const events = computed(() => page.props.myEvents?.items ?? []);
const currentId = computed(() => page.props.myEvents?.currentId);
const current = computed(() => events.value.find((event) => event.id === currentId.value));

const icons = { nunta: IconHeart, botez: IconSparkle, aniversare: IconGift, corporate: IconBriefcase };

const open = ref(false);
const removing = ref(null);
const busy = ref(false);
const error = ref('');

// Pages keep their forms between visits, so each change reloads them from scratch.
const visit = (method, url, close = true) => {
    if (busy.value) return;
    busy.value = true;
    error.value = '';
    router.visit(url, {
        method,
        preserveState: (result) => Object.keys(result.props.errors ?? {}).length > 0,
        onSuccess: () => { if (close) open.value = false; removing.value = null; },
        onError: (errors) => { error.value = errors.event ?? ''; },
        onFinish: () => { busy.value = false; },
    });
};

const choose = (event) => (event.id === currentId.value ? (open.value = false) : visit('post', route('events.select', event.id)));
const add = () => visit('post', route('events.store'));
const remove = (event) => visit('delete', route('events.destroy', event.id), false);
const show = () => { open.value = true; removing.value = null; error.value = ''; };
</script>

<template>
    <div v-if="events.length">
        <button type="button" class="btn-brand pressable flex h-10 flex-none items-center gap-1.5 whitespace-nowrap rounded-full px-3.5 text-[13px] font-bold max-lg:!bg-none max-lg:!bg-ivt-accent-bright max-lg:!text-ivt-accent-ink" aria-haspopup="dialog" :aria-label="`Eveniment selectat: ${current?.label}. Schimbă`" @click="show">
            <component :is="icons[current?.type] ?? IconCalendarDays" class="h-[18px] w-[18px] flex-none" />
            <span class="max-w-[12rem] truncate">{{ current?.label }}</span>
            <IconCaretDown class="h-3.5 w-3.5 flex-none opacity-70" />
        </button>

        <Sheet v-if="open" title="Evenimentele tale" @close="open = false">
            <ul class="space-y-2">
                <li v-for="event in events" :key="event.id" class="flex items-center gap-2 rounded-3xl border-2 bg-white p-2" :class="event.id === currentId ? 'border-primary' : 'border-ivt-line'">
                    <button type="button" class="pressable flex min-w-0 flex-1 items-center gap-3 text-left" :aria-current="event.id === currentId" :disabled="busy" @click="choose(event)">
                        <span class="flex h-11 w-11 flex-none items-center justify-center rounded-2xl" :class="event.id === currentId ? 'bg-primary text-white' : 'bg-primary/10 text-primary'">
                            <component :is="icons[event.type] ?? IconCalendarDays" class="h-5 w-5" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[14.5px] font-bold text-ivt-ink">{{ event.label }}</span>
                            <span class="block truncate text-[12px] text-ivt-ink-faint">{{ [event.date ?? 'Fără dată', event.owned ? null : 'organizat împreună'].filter(Boolean).join(' · ') }}</span>
                        </span>
                        <IconCheck v-if="event.id === currentId" class="h-5 w-5 flex-none text-primary" />
                    </button>
                    <template v-if="event.owned">
                        <button v-if="removing === event.id" type="button" class="pressable flex-none rounded-full bg-danger-700 px-3 py-2 text-[12px] font-bold text-white" :disabled="busy" @click="remove(event)">Șterge tot</button>
                        <button v-else type="button" class="flex h-9 w-9 flex-none items-center justify-center text-ivt-ink-faint" :aria-label="`Șterge ${event.label}`" @click="removing = event.id">
                            <IconTrash class="h-4 w-4" />
                        </button>
                    </template>
                </li>
            </ul>

            <p v-if="removing" class="mt-3 text-[13px] text-ivt-ink-soft">Se șterg și checklist-ul, bugetul, invitații și conversația acestui eveniment. Nu se poate anula.</p>
            <p v-if="error" class="mt-3 text-[13px] font-medium text-danger-700" role="alert">{{ error }}</p>

            <Link v-if="current?.owned" :href="route('my-event.edit')" class="pressable mt-4 flex w-full items-center justify-center gap-2 rounded-full bg-primary/10 py-3.5 text-sm font-bold text-primary" @click="open = false">
                <IconPencilSimple class="h-4 w-4" /> Modifică detaliile
            </Link>
            <button type="button" class="btn-brand pressable mt-2 flex w-full items-center justify-center gap-2 rounded-full py-3.5 text-sm font-bold" :disabled="busy" @click="add">
                <IconPlus class="h-4 w-4" /> Eveniment nou
            </button>
        </Sheet>
    </div>
</template>
