<script setup>
import { computed, ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { IconPencilSimple, IconPlus, IconMagnifyingGlass, IconTrash } from '@/icons';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import DialogModal from '@/Components/DialogModal.vue';
import Switcher from '@/Components/Switcher.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';

const props = defineProps({
    title: { type: String, required: true },
    // "categoria", "tipul de eveniment": used in dialog titles.
    noun: { type: String, required: true },
    addLabel: { type: String, required: true },
    // Route name prefix that has `.store`, `.update` and `.destroy`.
    routeName: { type: String, required: true },
    hasDescription: { type: Boolean, default: false },
    items: { type: Array, required: true },
});

const page = usePage();
const can = computed(() => page.props.auth.can);

const search = ref('');
const normalize = (text) => text.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase();
const visible = computed(() => props.items.filter((item) => normalize(item.name).includes(normalize(search.value.trim()))));

const editing = ref(null);
const showForm = ref(false);
const form = useForm({ name: '', description: '', position: '', is_active: true });

const openForm = (item = null) => {
    editing.value = item;
    form.clearErrors();
    form.name = item?.name ?? '';
    form.description = item?.description ?? '';
    form.position = item ? String(item.position) : '';
    form.is_active = item?.is_active ?? true;
    showForm.value = true;
};

const save = () => {
    const options = { preserveScroll: true, onSuccess: () => (showForm.value = false) };

    if (editing.value) {
        form.put(route(`${props.routeName}.update`, editing.value.id), options);
    } else {
        form.post(route(`${props.routeName}.store`), options);
    }
};

const toggle = (item) => {
    router.put(
        route(`${props.routeName}.update`, item.id),
        { name: item.name, description: item.description, position: item.position, is_active: !item.is_active },
        { preserveScroll: true, preserveState: true },
    );
};

const removing = ref(null);
const showRemove = ref(false);
const processing = ref(false);

const askRemove = (item) => {
    removing.value = item;
    showRemove.value = true;
};

const remove = () => {
    processing.value = true;
    router.delete(route(`${props.routeName}.destroy`, removing.value.id), {
        preserveScroll: true,
        preserveState: true,
        onFinish: () => {
            processing.value = false;
            showRemove.value = false;
        },
    });
};

const count = (value, one, many) => `${value} ${value === 1 ? one : many}`;
</script>

<template>
    <div class="overflow-hidden rounded-2xl border border-ivt-line bg-white shadow-ivt-soft">
        <div class="flex flex-col gap-3 border-b border-ivt-line p-5 md:flex-row md:items-center md:justify-between">
            <h2 class="text-base font-semibold text-ivt-ink">{{ title }} <span class="text-ivt-ink-faint">({{ items.length }})</span></h2>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                <label class="relative">
                    <IconMagnifyingGlass class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ivt-ink-faint" />
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Caută după nume"
                        aria-label="Caută după nume"
                        class="w-full rounded-full border-ivt-line py-2 pl-10 text-sm text-ivt-ink focus:border-primary focus:ring-primary"
                    />
                </label>
                <button
                    v-if="can.createCategory"
                    type="button"
                    class="flex items-center justify-center gap-1.5 rounded-full bg-primary px-5 py-2 text-sm font-semibold text-white transition-colors hover:bg-primary-bright"
                    @click="openForm()"
                >
                    <IconPlus class="h-4 w-4" />
                    {{ addLabel }}
                </button>
            </div>
        </div>

        <!-- Entries waiting for approval, above the list. -->
        <slot name="pending" />

        <p v-if="visible.length === 0" class="px-5 py-10 text-center text-sm text-ivt-ink-soft">Niciun rezultat.</p>

        <ul v-else class="divide-y divide-ivt-line">
            <li v-for="item in visible" :key="item.id" class="flex flex-col gap-3 px-5 py-4 md:flex-row md:items-center md:justify-between">
                <div class="min-w-0 flex-1">
                    <p class="flex flex-wrap items-center gap-2 text-sm font-semibold text-ivt-ink">
                        {{ item.name }}
                        <span v-if="!item.is_active" class="rounded-full bg-ivt-paper-2 px-2.5 py-0.5 text-xs font-semibold text-ivt-ink-soft">Inactiv</span>
                    </p>
                    <p v-if="item.description" class="mt-0.5 truncate text-sm text-ivt-ink-soft">{{ item.description }}</p>
                    <p class="mt-1 text-xs text-ivt-ink-faint">
                        Ordine {{ item.position }} · {{ count(item.listings_count, 'anunț', 'anunțuri') }} · {{ count(item.quote_requests_count, 'cerere de ofertă', 'cereri de ofertă') }}
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <Switcher v-if="can.editCategory && item.can_disable" :model-value="item.is_active" :aria-label="`Activ: ${item.name}`" @update:model-value="toggle(item)" />
                    <button
                        v-if="can.editCategory"
                        type="button"
                        :aria-label="`Editează ${item.name}`"
                        class="rounded-xl p-2 text-ivt-ink-soft transition-colors hover:bg-ivt-paper-2 hover:text-primary"
                        @click="openForm(item)"
                    >
                        <IconPencilSimple class="h-4 w-4" />
                    </button>
                    <button
                        v-if="can.deleteCategory"
                        type="button"
                        :disabled="!item.can_delete"
                        :title="item.can_delete ? 'Șterge' : 'Nu poate fi ștearsă, doar dezactivată'"
                        :aria-label="`Șterge ${item.name}`"
                        class="rounded-xl p-2 text-danger-600 transition-colors hover:bg-danger-50 disabled:cursor-not-allowed disabled:opacity-30 disabled:hover:bg-transparent"
                        @click="askRemove(item)"
                    >
                        <IconTrash class="h-4 w-4" />
                    </button>
                </div>
            </li>
        </ul>

        <DialogModal :show="showForm" max-width="lg" @close="showForm = false">
            <template #title>{{ editing ? `Editează ${noun}` : addLabel }}</template>
            <template #content>
                <form :id="`${routeName}-form`" class="space-y-4" @submit.prevent="save">
                    <TextInput v-model="form.name" label="Nume" maxlength="60" :error="form.errors.name" />
                    <TextareaInput v-if="hasDescription" v-model="form.description" label="Descriere" rows="3" maxlength="255" :error="form.errors.description" />
                    <TextInput v-model="form.position" type="number" min="0" label="Ordine de afișare" placeholder="La final" :error="form.errors.position" />
                    <div v-if="!editing || editing.can_disable" class="flex items-center justify-between gap-4">
                        <span class="text-sm font-medium text-ivt-ink">Activ</span>
                        <Switcher v-model="form.is_active" />
                    </div>
                </form>
            </template>
            <template #footer>
                <button type="button" class="rounded-xl px-4 py-2 text-sm font-medium text-ivt-ink-soft hover:bg-ivt-paper" @click="showForm = false">Anulează</button>
                <button
                    type="submit"
                    :form="`${routeName}-form`"
                    :disabled="form.processing"
                    class="rounded-xl bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-bright disabled:opacity-50"
                >
                    {{ form.processing ? 'Se salvează...' : 'Salvează' }}
                </button>
            </template>
        </DialogModal>

        <ConfirmDialog
            v-model:show="showRemove"
            :title="`Ștergi ${noun}?`"
            :message="removing ? `„${removing.name}” va fi șters definitiv.` : ''"
            confirm-label="Da, șterge"
            :processing="processing"
            @confirm="remove"
        />
    </div>
</template>
