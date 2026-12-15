<script setup>
import { Link } from '@inertiajs/vue3';
import Switcher from '@/Components/Switcher.vue';
import InputError from '@/Components/InputError.vue';

defineProps({
    form: Object,
});
</script>

<template>
    <section class="space-y-5">
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="text-sm font-semibold text-ivt-ink">Afișează calendarul de disponibilitate</p>
                <p class="mt-1 text-sm leading-relaxed text-ivt-ink-soft">
                    Clienții pot verifica o dată direct pe anunț. Zilele ocupate sunt cele din
                    <Link :href="route('provider.availability.index')" class="font-semibold text-primary underline">calendarul tău</Link>,
                    comun tuturor anunțurilor.
                </p>
            </div>
            <Switcher v-model="form.shows_availability" aria-label="Afișează calendarul de disponibilitate" />
        </div>

        <div v-if="form.shows_availability">
            <label for="availability_note" class="text-sm font-semibold text-ivt-ink">Remarcă (opțional)</label>
            <textarea
                id="availability_note"
                v-model="form.availability_note"
                rows="3"
                maxlength="300"
                placeholder="ex. „Rezervarea se confirmă cu avans de 30%.”"
                class="mt-2 w-full rounded-xl border-ivt-line text-sm text-ivt-ink placeholder:text-ivt-ink-soft/50 focus:border-primary focus:ring-primary"
            />
            <p class="mt-1 text-xs text-ivt-ink-faint">Apare la client sub calendar. Maximum 300 de caractere.</p>
        </div>

        <InputError :message="form.errors.shows_availability || form.errors.availability_note" />
    </section>
</template>
