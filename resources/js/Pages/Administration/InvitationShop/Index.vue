<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import Layout from '@/Layouts/Layout.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import Card from '@/Components/Invitations/Card.vue';
import { priceLabel, sampleFor } from '@/Components/Invitations/samples';
import { IconPencilSimple, IconPlus, IconTrash, IconX } from '@/icons';

const props = defineProps({
    designs: { type: Array, required: true },
    orders: { type: Array, default: () => [] },
    themes: { type: Array, required: true },
    fonts: { type: Array, required: true },
    eventTypes: { type: Array, required: true },
});

// null = closed, 0 = a new design, otherwise the id being edited.
const editing = ref(null);
const imagePreview = ref(null);
const form = useForm({
    name: '', event_type: '', theme: '', font: '', price: 0, description: '',
    colors: { background: '', ink: '', accent: '' }, is_active: true, position: 0, image: null, remove_image: false,
});

const useTheme = (value) => {
    const theme = props.themes.find((item) => item.value === value);
    form.theme = value;
    form.font = theme.font;
    form.colors = { ...theme.colors };
};

const open = (design = null) => {
    form.clearErrors();
    imagePreview.value = design?.image_url ?? null;
    Object.assign(form, {
        name: design?.name ?? '', event_type: design?.event_type ?? props.eventTypes[0]?.value, price: design?.price ?? 99,
        description: design?.description ?? '', is_active: design?.is_active ?? true, position: design?.position ?? props.designs.length,
        image: null, remove_image: false,
    });

    if (design) Object.assign(form, { theme: design.theme, font: design.font, colors: { ...design.colors } });
    else useTheme(props.themes[0].value);

    editing.value = design?.id ?? 0;
};

const chooseImage = (event) => {
    const file = event.target.files[0];
    if (!file) return;
    form.image = file;
    form.remove_image = false;
    imagePreview.value = URL.createObjectURL(file);
};
const removeImage = () => { form.image = null; form.remove_image = true; imagePreview.value = null; };

const preview = computed(() => ({ theme: form.theme, font: form.font, colors: form.colors, image_url: imagePreview.value }));

const save = () => {
    const options = { preserveScroll: true, forceFormData: true, onSuccess: () => { editing.value = null; } };

    // Files can only be posted, so an edit is a POST that says it is a PUT.
    if (editing.value) {
        form.transform((data) => ({ ...data, is_active: data.is_active ? 1 : 0, remove_image: data.remove_image ? 1 : 0, _method: 'put' }))
            .post(route('administration.invitation-shop.update', editing.value), options);
    } else {
        form.transform((data) => ({ ...data, is_active: data.is_active ? 1 : 0, remove_image: data.remove_image ? 1 : 0 }))
            .post(route('administration.invitation-shop.store'), options);
    }
};

// A question before anything that cannot be taken back: a payment decision or a deletion.
const asking = ref(null);
const note = ref('');
const processing = ref(false);
const decide = () => {
    const { action, item } = asking.value;
    const options = {
        preserveScroll: true,
        onStart: () => { processing.value = true; },
        onFinish: () => { processing.value = false; asking.value = null; note.value = ''; },
    };

    if (action === 'delete') router.delete(route('administration.invitation-shop.destroy', item.id), options);
    else router.post(route(`administration.invitation-shop.${action}`, item.id), { note: note.value }, options);
};
const question = computed(() => {
    const { action, item } = asking.value ?? {};

    return {
        confirm: { title: 'Confirmi plata?', message: `Comanda ${item?.reference} se activează acum, iar factura se emite.`, label: 'Confirmă plata', variant: 'primary' },
        reject: { title: 'Respingi comanda?', message: `${item?.client?.name} primește un mesaj că plata nu a fost confirmată.`, label: 'Respinge', variant: 'danger' },
        delete: { title: 'Ștergi modelul?', message: `„${item?.name}” dispare din magazin.`, label: 'Șterge', variant: 'danger' },
    }[action] ?? { title: '', message: '', label: '', variant: 'primary' };
});

const themeLabel = (value) => props.themes.find((theme) => theme.value === value)?.label ?? value;
const input = 'w-full rounded-xl border-ivt-line text-sm focus:border-primary focus:ring-primary';
const label = 'mb-1 block text-[13px] font-semibold text-ivt-ink-soft';
</script>

<template>
    <Head title="Magazin invitații" />
    <Layout title="Magazin invitații" :breadcrumbs="['Administrare', 'Invitații']">
        <div class="space-y-6">
            <section v-if="orders.length" class="rounded-3xl border border-primary/30 bg-primary/5 p-5 shadow-ivt-soft sm:p-6">
                <h3 class="font-display text-lg text-ivt-ink">Comenzi de confirmat <span class="text-ivt-ink-soft">({{ orders.length }})</span></h3>
                <ul class="mt-3 divide-y divide-ivt-line overflow-hidden rounded-2xl bg-white">
                    <li v-for="order in orders" :key="order.id" class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div class="min-w-0">
                            <p class="font-semibold text-ivt-ink">{{ order.client.name }} <span class="font-normal text-ivt-ink-soft">{{ order.client.email }}</span></p>
                            <p class="text-sm text-ivt-ink-soft">{{ order.design }} · {{ order.amount.toLocaleString('ro-RO') }} {{ order.currency }} · {{ order.reference }} · {{ order.requested_at }}</p>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" class="rounded-full border border-ivt-line px-3.5 py-1.5 text-sm font-semibold text-ivt-ink hover:border-danger-300 hover:text-danger-600" @click="asking = { action: 'reject', item: order }">Respinge</button>
                            <button type="button" class="rounded-full bg-primary px-3.5 py-1.5 text-sm font-semibold text-white hover:bg-primary-bright" @click="asking = { action: 'confirm', item: order }">Confirmă plata</button>
                        </div>
                    </li>
                </ul>
            </section>

            <div class="flex items-center justify-between gap-3">
                <h3 class="font-display text-lg text-ivt-ink">Modele <span class="text-ivt-ink-soft">({{ designs.length }})</span></h3>
                <button type="button" class="flex items-center gap-1.5 rounded-full bg-primary px-4 py-2.5 text-sm font-semibold text-white hover:bg-primary-bright" @click="open()"><IconPlus class="h-4 w-4" /> Model nou</button>
            </div>

            <ul v-if="designs.length" class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-5">
                <li v-for="design in designs" :key="design.id" class="rounded-2xl border border-ivt-line bg-white p-3 shadow-ivt-soft">
                    <Card :design="design" :data="sampleFor(design.event_type)" :class="!design.is_active && 'opacity-40'" />
                    <p class="mt-2 flex items-baseline justify-between gap-2">
                        <span class="min-w-0 truncate font-semibold text-ivt-ink">{{ design.name }}</span>
                        <span class="flex-none text-sm font-bold text-primary">{{ priceLabel(design.price) }}</span>
                    </p>
                    <a :href="route('shop.preview', design.slug)" target="_blank" class="text-xs font-semibold text-primary hover:text-primary-bright">Previzualizare animată</a>
                    <p class="text-xs text-ivt-ink-soft">{{ themeLabel(design.theme) }} · {{ design.sales_count }} vândute · {{ design.is_active ? 'Activ' : 'Inactiv' }}</p>
                    <div class="mt-2 flex gap-2">
                        <button type="button" class="flex flex-1 items-center justify-center gap-1.5 rounded-full border border-ivt-line py-1.5 text-sm font-semibold text-ivt-ink hover:border-primary hover:text-primary" @click="open(design)"><IconPencilSimple class="h-4 w-4" /> Editează</button>
                        <button v-if="!design.orders_count" type="button" class="flex w-9 items-center justify-center rounded-full border border-ivt-line text-ivt-ink-soft hover:border-danger-300 hover:text-danger-600" :aria-label="`Șterge ${design.name}`" @click="asking = { action: 'delete', item: design }"><IconTrash class="h-4 w-4" /></button>
                    </div>
                </li>
            </ul>
            <p v-else class="rounded-2xl border border-dashed border-ivt-line bg-white p-10 text-center text-ivt-ink-soft">Nu există modele. Adaugă primul model ca magazinul să aibă ce vinde.</p>
        </div>

        <div v-if="editing !== null" class="fixed inset-0 z-40 flex items-center justify-center bg-ivt-ink/50 p-3" @click.self="editing = null">
            <form class="max-h-[92dvh] w-full max-w-4xl overflow-y-auto rounded-3xl bg-white p-5 sm:p-6" role="dialog" aria-modal="true" aria-label="Model de invitație" @submit.prevent="save">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="font-display text-xl text-ivt-ink">{{ editing ? 'Editează modelul' : 'Model nou' }}</h3>
                    <button type="button" class="flex h-9 w-9 items-center justify-center rounded-full bg-ivt-paper-2" aria-label="Închide" @click="editing = null"><IconX class="h-4 w-4" /></button>
                </div>

                <div class="mt-4 grid gap-6 md:grid-cols-[1fr_18rem]">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="sm:col-span-2"><span :class="label">Nume</span><input v-model="form.name" type="text" maxlength="80" :class="input" required /></label>
                        <label><span :class="label">Tip de eveniment</span>
                            <select v-model="form.event_type" :class="input"><option v-for="type in eventTypes" :key="type.value" :value="type.value">{{ type.label }}</option></select>
                        </label>
                        <label><span :class="label">Preț (lei, 0 = gratuit)</span><input v-model="form.price" type="number" min="0" max="10000" step="0.01" :class="input" required /></label>
                        <label><span :class="label">Temă</span>
                            <select :value="form.theme" :class="input" @change="useTheme($event.target.value)"><option v-for="theme in themes" :key="theme.value" :value="theme.value">{{ theme.label }}</option></select>
                        </label>
                        <label><span :class="label">Font titlu</span>
                            <select v-model="form.font" :class="input"><option v-for="font in fonts" :key="font" :value="font">{{ font }}</option></select>
                        </label>
                        <div class="grid grid-cols-3 gap-3 sm:col-span-2">
                            <label v-for="(name, key) in { background: 'Fundal', ink: 'Text', accent: 'Accent' }" :key="key">
                                <span :class="label">{{ name }}</span>
                                <input v-model="form.colors[key]" type="color" class="h-10 w-full cursor-pointer rounded-xl border border-ivt-line bg-white p-1" />
                            </label>
                        </div>
                        <label class="sm:col-span-2"><span :class="label">Descriere scurtă</span><textarea v-model="form.description" rows="2" maxlength="500" :class="input" /></label>
                        <div class="sm:col-span-2">
                            <span :class="label">Imagine ornament (opțional)</span>
                            <input type="file" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-ivt-ink-soft" @change="chooseImage" />
                            <button v-if="imagePreview" type="button" class="mt-1 text-sm font-semibold text-danger-600" @click="removeImage">Scoate imaginea</button>
                        </div>
                        <label><span :class="label">Ordinea în magazin</span><input v-model="form.position" type="number" min="0" max="1000" :class="input" required /></label>
                        <label class="flex items-end gap-2 pb-2 text-sm font-semibold text-ivt-ink"><input v-model="form.is_active" type="checkbox" class="rounded text-primary focus:ring-primary" /> Vizibil în magazin</label>
                    </div>

                    <div class="mx-auto w-full max-w-[18rem]">
                        <Card v-if="form.theme" :design="preview" :data="sampleFor(form.event_type)" class="shadow-ivt-soft" />
                    </div>
                </div>

                <p v-for="error in Object.values(form.errors)" :key="error" class="mt-2 text-sm text-danger-600">{{ error }}</p>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" class="rounded-full border border-ivt-line px-5 py-2.5 text-sm font-semibold" @click="editing = null">Renunță</button>
                    <button type="submit" class="rounded-full bg-primary px-6 py-2.5 text-sm font-semibold text-white hover:bg-primary-bright" :disabled="form.processing">Salvează</button>
                </div>
            </form>
        </div>

        <ConfirmDialog
            :show="!!asking"
            :title="question.title"
            :message="question.message"
            :confirm-label="question.label"
            :variant="question.variant"
            :processing="processing"
            @update:show="(value) => { if (!value) asking = null; }"
            @confirm="decide"
        >
            <textarea v-if="asking?.action === 'reject'" v-model="note" rows="2" maxlength="500" placeholder="Motivul (opțional)" :class="input" />
        </ConfirmDialog>
    </Layout>
</template>
