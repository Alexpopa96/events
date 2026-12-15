<script setup>
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { IconCheck, IconClock, IconXCircle } from '@/icons';
import Modal from '@/Components/Modal.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';

const props = defineProps({
    // Route name prefix that has `.approve` and `.reject`.
    routeName: { type: String, required: true },
    proposals: { type: Array, required: true },
});

// Kept after closing, so the modal does not empty while it fades out.
const target = ref(null);
const action = ref('approve');
const show = ref(false);
const approving = computed(() => action.value === 'approve');
const form = useForm({ name: '', reason: '' });

const ask = (proposal, decision) => {
    target.value = proposal;
    action.value = decision;
    form.clearErrors();
    form.name = proposal.name;
    form.reason = '';
    show.value = true;
};

const close = () => {
    if (!form.processing) {
        show.value = false;
    }
};

const submit = () => {
    form
        .transform((data) => (approving.value ? { name: data.name } : { reason: data.reason }))
        .post(route(`${props.routeName}.${action.value}`, target.value.id), {
            preserveScroll: true,
            // A rejected name keeps the modal open, with the error under the field.
            onSuccess: () => (show.value = false),
        });
};

const listings = (count) => `${count} ${count === 1 ? 'anunț' : 'anunțuri'}`;
</script>

<template>
    <section class="border-b border-ivt-line bg-ivt-paper-2/40 p-5" aria-label="Propuneri în așteptare">
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-warning-50 px-3 py-1 text-xs font-semibold text-ivt-ink ring-1 ring-ivt-line">
                <IconClock class="h-3.5 w-3.5" />
                {{ proposals.length }} în așteptare
            </span>
            <p class="text-xs text-ivt-ink-soft">Propuse de furnizori.</p>
        </div>

        <ul class="mt-4 grid gap-3 md:grid-cols-2 2xl:grid-cols-3">
            <li
                v-for="proposal in proposals"
                :key="proposal.id"
                class="flex flex-col gap-4 rounded-2xl border border-ivt-line bg-white p-4 shadow-sm shadow-ivt-ink/5 transition hover:-translate-y-0.5 hover:border-primary/30 hover:shadow-ivt-soft"
            >
                <div class="flex items-start gap-3">
                    <span class="flex h-11 w-11 flex-none items-center justify-center rounded-2xl bg-primary/10 font-display text-lg text-primary" aria-hidden="true">
                        {{ proposal.name.trim().charAt(0).toUpperCase() }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-ivt-ink">{{ proposal.name }}</p>
                        <p class="truncate text-xs text-ivt-ink-soft">{{ proposal.provider ?? 'Furnizor șters' }}</p>
                        <p class="text-xs text-ivt-ink-faint">{{ listings(proposal.listings_count) }} · {{ proposal.created_at }}</p>
                    </div>
                </div>
                <div class="mt-auto grid grid-cols-2 gap-2">
                    <button type="button" class="flex items-center justify-center gap-1.5 rounded-xl border border-ivt-line py-2 text-sm font-semibold text-ivt-ink-soft transition-colors hover:border-danger-100 hover:bg-danger-50 hover:text-danger-600" @click="ask(proposal, 'reject')">
                        <IconXCircle class="h-4 w-4" />
                        Respinge
                    </button>
                    <button type="button" class="flex items-center justify-center gap-1.5 rounded-xl bg-primary py-2 text-sm font-semibold text-white transition-colors hover:bg-primary-bright" @click="ask(proposal, 'approve')">
                        <IconCheck class="h-4 w-4" />
                        Aprobă
                    </button>
                </div>
            </li>
        </ul>

        <Modal :show="show" max-width="md" :closeable="!form.processing" @close="close">
            <form v-if="target" class="p-6" @submit.prevent="submit">
                <div class="text-center">
                    <span
                        class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl"
                        :class="approving ? 'bg-primary/10 text-primary' : 'bg-danger-50 text-danger-600'"
                    >
                        <component :is="approving ? IconCheck : IconXCircle" class="h-7 w-7" />
                    </span>
                    <h3 class="mt-4 font-display text-xl text-ivt-ink">{{ approving ? 'Aprobă propunerea' : 'Respinge propunerea' }}</h3>
                    <p class="mt-1.5 text-sm text-ivt-ink-soft">
                        „{{ target.name }}”, propus de {{ target.provider ?? 'un furnizor șters' }} · {{ listings(target.listings_count) }}
                    </p>
                </div>

                <div class="mt-5">
                    <template v-if="approving">
                        <TextInput v-model="form.name" label="Nume" maxlength="60" :error="form.errors.name" />
                        <p class="mt-1.5 text-xs text-ivt-ink-faint">Poți corecta numele. Așa va apărea pe site.</p>
                    </template>
                    <template v-else>
                        <TextareaInput v-model="form.reason" label="Motiv" rows="4" maxlength="1000" placeholder="Scrie motivul aici..." :error="form.errors.reason" />
                        <p class="mt-1.5 text-xs text-ivt-ink-faint">Motivul va fi trimis furnizorului.</p>
                    </template>
                </div>

                <div class="mt-6 grid grid-cols-2 gap-3">
                    <button type="button" :disabled="form.processing" class="rounded-xl border border-ivt-line py-2.5 text-sm font-semibold text-ivt-ink transition-colors hover:bg-ivt-paper-2 disabled:opacity-50" @click="close">
                        Anulează
                    </button>
                    <button
                        type="submit"
                        :disabled="form.processing || !(approving ? form.name : form.reason).trim()"
                        class="rounded-xl py-2.5 text-sm font-semibold text-white transition-colors disabled:cursor-not-allowed disabled:opacity-50"
                        :class="approving ? 'bg-primary hover:bg-primary-bright' : 'bg-danger-600 hover:bg-danger-700'"
                    >
                        {{ form.processing ? 'Se procesează...' : approving ? 'Aprobă' : 'Respinge' }}
                    </button>
                </div>
            </form>
        </Modal>
    </section>
</template>
