<script setup>
/* One guest's answer, on their own link. */
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { IconCheck, IconClock, IconX } from '@/icons';

const props = defineProps({
    token: { type: String, required: true },
    invitation: { type: Object, required: true },
    guest: { type: Object, required: true },
    closed: { type: Boolean, default: false },
    menuOptions: { type: Array, default: () => [] },
});

const form = useForm({ status: 'yes', attending: props.guest.attending ?? props.guest.party_size, note: props.guest.note ?? '', menu: { ...props.guest.menu } });
const changing = ref(props.guest.status === 'pending');

const answer = (status) => {
    form.status = status;
    form.post(route('invitation.respond', props.token), { preserveScroll: true, onSuccess: () => { changing.value = false; } });
};
const step = (by) => { form.attending = Math.min(props.guest.party_size, Math.max(1, form.attending + by)); };
const portion = (option, by) => {
    const chosen = Object.values(form.menu).reduce((sum, count) => sum + Number(count || 0), 0);
    if (by > 0 && chosen >= form.attending) return;
    form.menu[option] = Math.max(0, Number(form.menu[option] || 0) + by);
};
</script>

<template>
    <section class="rounded-[32px] bg-white p-5 text-center shadow-ivt-deep" aria-live="polite">
        <template v-if="!changing">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full" :class="guest.status === 'yes' ? 'bg-ivt-teal/10 text-ivt-teal' : 'bg-ivt-paper-2 text-ivt-ink-soft'">
                <component :is="guest.status === 'yes' ? IconCheck : guest.status === 'no' ? IconX : IconClock" class="h-8 w-8" />
            </span>
            <p class="mt-3 font-display text-[22px] font-extrabold">{{ guest.status === 'yes' ? 'Ne vedem acolo!' : guest.status === 'no' ? 'Ne pare rău că nu poți veni' : 'Nu se mai primesc răspunsuri' }}</p>
            <p v-if="guest.status === 'yes'" class="mt-1 text-[14px] text-ivt-ink-soft">Ai confirmat {{ guest.attending }} {{ guest.attending === 1 ? 'persoană' : 'persoane' }}.</p>
            <button v-if="!closed" type="button" class="pressable mt-4 rounded-full bg-ivt-paper-2 px-5 py-2.5 text-[13px] font-bold text-primary" @click="changing = true">Schimbă răspunsul</button>
        </template>
    
        <p v-else-if="closed" class="py-4 text-[14px] font-bold">Termenul de confirmare a trecut.</p>
    
        <form v-else class="space-y-3" @submit.prevent="answer('yes')">
            <div>
                <p class="font-display text-[22px] font-extrabold">Vii?</p>
                <p v-if="invitation.respond_by_label" class="text-[12.5px] text-ivt-ink-faint">Confirmă până la {{ invitation.respond_by_label }}</p>
            </div>
    
            <div v-if="guest.party_size > 1" class="flex items-center justify-between gap-3 rounded-3xl bg-ivt-paper-2 px-4 py-3">
                <span class="text-left text-[14px] font-bold">Câte persoane?</span>
                <span class="flex items-center gap-3">
                    <button type="button" class="pressable h-11 w-11 rounded-full bg-white text-xl font-bold text-primary shadow-ivt-soft disabled:opacity-40" :disabled="form.attending <= 1" aria-label="O persoană mai puțin" @click="step(-1)">−</button>
                    <span class="w-6 font-display text-[22px] font-extrabold tabular-nums">{{ form.attending }}</span>
                    <button type="button" class="pressable h-11 w-11 rounded-full bg-white text-xl font-bold text-primary shadow-ivt-soft disabled:opacity-40" :disabled="form.attending >= guest.party_size" aria-label="O persoană în plus" @click="step(1)">+</button>
                </span>
            </div>
    
            <fieldset v-if="menuOptions.length" class="rounded-3xl bg-ivt-paper-2 px-4 py-3 text-left">
                <legend class="sr-only">Meniu</legend>
                <p class="mb-1 text-[12px] font-bold text-ivt-ink-faint">Meniu special? Restul primesc meniul Normal.</p>
                <div v-for="option in menuOptions" :key="option" class="flex items-center justify-between gap-3 py-1.5">
                    <span class="min-w-0 truncate text-[14px] font-bold">{{ option }}</span>
                    <span class="flex flex-none items-center gap-3">
                        <button type="button" class="pressable h-9 w-9 rounded-full bg-white font-bold text-primary shadow-ivt-soft" :aria-label="`Mai puțin ${option}`" @click="portion(option, -1)">−</button>
                        <span class="w-5 text-center font-bold tabular-nums">{{ form.menu[option] || 0 }}</span>
                        <button type="button" class="pressable h-9 w-9 rounded-full bg-white font-bold text-primary shadow-ivt-soft" :aria-label="`Încă un ${option}`" @click="portion(option, 1)">+</button>
                    </span>
                </div>
            </fieldset>
    
            <textarea v-model="form.note" rows="2" maxlength="500" placeholder="Alergii sau un mesaj pentru noi (opțional)" class="w-full rounded-3xl border-0 bg-ivt-paper-2 px-4 py-3 text-[14px] focus:ring-2 focus:ring-primary" />
            <p v-for="error in Object.values(form.errors)" :key="error" class="text-[13px] text-danger-700">{{ error }}</p>
            <button type="submit" class="btn-brand pressable flex w-full items-center justify-center gap-2 rounded-full py-4 text-[15px] font-bold" :disabled="form.processing"><IconCheck class="h-5 w-5" /> Da, vin!</button>
            <button type="button" class="pressable w-full rounded-full py-3 text-[14px] font-bold text-ivt-ink-soft" :disabled="form.processing" @click="answer('no')">Nu pot veni</button>
        </form>
    </section>
</template>
