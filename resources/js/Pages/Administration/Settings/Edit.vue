<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { IconFileText, IconMoney, IconStorefront } from '@/icons';
import Layout from '@/Layouts/Layout.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    invoice: Object,
    promotion: Object,
    plus: Object,
});

const form = useForm(
    {
        ...Object.fromEntries(Object.entries(props.invoice).map(([key, value]) => [key, String(value ?? '')])),
        promotion_price: String(props.promotion.price),
        promotion_max_slots: String(props.promotion.max_slots),
        plus_price: String(props.plus.price),
    },
);

const sections = [
    {
        title: 'Firma emitentă',
        hint: 'Apare la „Furnizor” pe factură. Câmpurile goale nu se afișează.',
        icon: IconStorefront,
        fields: [
            { key: 'name', label: 'Denumire firmă' },
            { key: 'cui', label: 'CUI' },
            { key: 'reg_com', label: 'Nr. Reg. Comerțului' },
            { key: 'address', label: 'Adresă' },
            { key: 'email', label: 'Email', type: 'email' },
            { key: 'phone', label: 'Telefon' },
        ],
    },
    {
        title: 'Date bancare',
        hint: 'Contul afișat pe factură.',
        icon: IconMoney,
        fields: [
            { key: 'bank', label: 'Bancă' },
            { key: 'iban', label: 'IBAN' },
        ],
    },
    {
        title: 'Facturare',
        hint: 'Cota TVA este inclusă în prețul planurilor (0 dacă firma nu e plătitoare).',
        icon: IconFileText,
        fields: [
            { key: 'vat_rate', label: 'Cota TVA (%)', type: 'number' },
            { key: 'series', label: 'Serie factură' },
            { key: 'footer_note', label: 'Mențiune în subsol', wide: true },
        ],
    },
    {
        title: 'Promovare „date libere”',
        hint: 'Prețul unei zile promovate (TVA inclus) și câte se pot vinde pe zi, categorie și județ.',
        icon: IconMoney,
        fields: [
            { key: 'promotion_price', label: 'Preț pe zi (lei)', type: 'number' },
            { key: 'promotion_max_slots', label: 'Locuri disponibile', type: 'number' },
        ],
    },
    {
        title: 'Pachet „Eveniment Plus”',
        hint: 'Plată unică pe eveniment (TVA inclus), cumpărată de client.',
        icon: IconMoney,
        fields: [{ key: 'plus_price', label: 'Preț (lei)', type: 'number' }],
    },
];

const submit = () => form.put(route('administration.settings.update'), {
    preserveScroll: true,
    onSuccess: () => form.defaults(),
});
</script>

<template>
    <Head title="Setări platformă" />
    <Layout title="Setări platformă" :breadcrumbs="['Administrare', 'Setări platformă']">
        <form class="max-w-3xl space-y-6" novalidate @submit.prevent="submit">
            <p class="text-sm text-ivt-ink-soft">Datele de facturare și prețurile promovărilor. Modificările se aplică doar facturilor și cererilor noi.</p>

            <section v-for="section in sections" :key="section.title" class="rounded-3xl border border-ivt-line/70 bg-white p-5 shadow-ivt-soft sm:p-7">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 flex-none items-center justify-center rounded-2xl bg-primary/10 text-primary">
                        <component :is="section.icon" class="h-5 w-5" />
                    </span>
                    <div>
                        <h3 class="font-display text-lg text-ivt-ink">{{ section.title }}</h3>
                        <p class="text-xs text-ivt-ink-faint">{{ section.hint }}</p>
                    </div>
                </div>

                <div class="mt-6 grid gap-4 sm:grid-cols-2">
                    <TextInput
                        v-for="field in section.fields"
                        :key="field.key"
                        v-model="form[field.key]"
                        :type="field.type ?? 'text'"
                        :label="field.label"
                        :error="form.errors[field.key]"
                        :class="field.wide && 'sm:col-span-2'"
                    />
                </div>
            </section>

            <div class="flex justify-end">
                <button type="submit" :disabled="form.processing" class="rounded-full bg-primary px-6 py-2.5 text-sm font-semibold text-white hover:bg-primary-bright disabled:opacity-50">
                    {{ form.processing ? 'Se salvează...' : 'Salvează' }}
                </button>
            </div>
        </form>
    </Layout>
</template>
