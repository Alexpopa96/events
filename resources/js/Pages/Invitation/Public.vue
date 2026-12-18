<script setup>
/* The shared link of an invitation: no account, no site menus. After answering, the guest is moved to
   their own link, where the answer can be changed. */
import { useForm, Head } from '@inertiajs/vue3';
import Story from '@/Components/Invitations/Story.vue';
import { IconCheck } from '@/icons';

const props = defineProps({
    token: { type: String, required: true },
    invitation: { type: Object, required: true },
    design: { type: Object, required: true },
    closed: { type: Boolean, default: false },
});

const form = useForm({ name: '', phone: '', status: 'yes', attending: 1, note: '' });
const answer = (status) => {
    if (!form.name.trim()) {
        form.setError('name', 'Scrie numele tău.');
        return;
    }
    form.status = status;
    form.post(route('invitation.public.respond', props.token));
};
const step = (by) => { form.attending = Math.min(10, Math.max(1, form.attending + by)); };
const input = 'w-full rounded-2xl border-0 bg-ivt-paper-2 px-4 py-3 text-[14px] focus:ring-2 focus:ring-primary';
</script>

<template>
    <Head :title="invitation.title">
        <meta name="robots" content="noindex, nofollow" />
    </Head>

    <Story :design="design" :data="invitation">
        <section class="rounded-[32px] bg-white p-5 text-center shadow-ivt-deep">
            <p v-if="closed" class="py-4 text-[14px] font-bold">Termenul de confirmare a trecut.</p>
            <form v-else class="space-y-3" @submit.prevent="answer('yes')">
                <div>
                    <p class="font-display text-[22px] font-extrabold">Vii?</p>
                    <p v-if="invitation.respond_by_label" class="text-[12.5px] text-ivt-ink-faint">Confirmă până la {{ invitation.respond_by_label }}</p>
                </div>
                <input v-model="form.name" type="text" maxlength="120" placeholder="Numele tău (ex. Familia Ionescu)" aria-label="Numele tău" :class="input" required />
                <input v-model="form.phone" type="tel" maxlength="30" placeholder="Telefon (opțional)" aria-label="Telefon" :class="input" />
                <div class="flex items-center justify-between gap-3 rounded-3xl bg-ivt-paper-2 px-4 py-3">
                    <span class="text-left text-[14px] font-bold">Câte persoane?</span>
                    <span class="flex items-center gap-3">
                        <button type="button" class="pressable h-11 w-11 rounded-full bg-white text-xl font-bold text-primary shadow-ivt-soft disabled:opacity-40" :disabled="form.attending <= 1" aria-label="O persoană mai puțin" @click="step(-1)">−</button>
                        <span class="w-6 font-display text-[22px] font-extrabold tabular-nums">{{ form.attending }}</span>
                        <button type="button" class="pressable h-11 w-11 rounded-full bg-white text-xl font-bold text-primary shadow-ivt-soft disabled:opacity-40" :disabled="form.attending >= 10" aria-label="O persoană în plus" @click="step(1)">+</button>
                    </span>
                </div>
                <textarea v-model="form.note" rows="2" maxlength="500" placeholder="Alergii sau un mesaj pentru noi (opțional)" aria-label="Mesaj" :class="input" />
                <p v-for="error in Object.values(form.errors)" :key="error" class="text-[13px] text-danger-700">{{ error }}</p>
                <button type="submit" class="btn-brand pressable flex w-full items-center justify-center gap-2 rounded-full py-4 text-[15px] font-bold" :disabled="form.processing"><IconCheck class="h-5 w-5" /> Da, vin!</button>
                <button type="button" class="pressable w-full rounded-full py-3 text-[14px] font-bold text-ivt-ink-soft" :disabled="form.processing" @click="answer('no')">Nu pot veni</button>
            </form>
        </section>
    </Story>
</template>
