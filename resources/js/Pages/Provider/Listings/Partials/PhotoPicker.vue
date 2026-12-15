<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { IconCloudUpload, IconTrash } from '@/icons';

// Photos chosen before the listing exists; they are uploaded together with the form.
const files = defineModel({ type: Array, default: () => [] });
const props = defineProps({
    max: { type: Number, default: null },
    errors: { type: Object, default: () => ({}) },
});
const emit = defineEmits(['cover']);

const MAX_BYTES = 5 * 1024 * 1024;

const input = ref(null);
const dragOver = ref(false);
const notice = ref('');
const previews = ref([]);

const release = () => previews.value.forEach((url) => URL.revokeObjectURL(url));

watch(files, (list) => {
    release();
    previews.value = list.map((file) => URL.createObjectURL(file));
    emit('cover', previews.value[0] ?? null);
}, { immediate: true });

onBeforeUnmount(release);

const remaining = computed(() => (props.max === null ? null : Math.max(0, props.max - files.value.length)));
const error = computed(() => Object.entries(props.errors).find(([key]) => key === 'photos' || key.startsWith('photos.'))?.[1]);

const add = (list) => {
    const images = Array.from(list ?? []).filter((file) => file.type.startsWith('image/'));
    const fitting = images.filter((file) => file.size <= MAX_BYTES);
    const accepted = remaining.value === null ? fitting : fitting.slice(0, remaining.value);

    notice.value = fitting.length < images.length
        ? 'Am sărit peste fotografiile mai mari de 5 MB.'
        : accepted.length < fitting.length ? `Planul tău permite maximum ${props.max} fotografii.` : '';

    if (accepted.length) files.value = [...files.value, ...accepted];
};

const onChange = (event) => {
    add(event.target.files);
    event.target.value = '';
};

const onDrop = (event) => {
    dragOver.value = false;
    add(event.dataTransfer.files);
};

const remove = (index) => {
    notice.value = '';
    files.value = files.value.filter((_, i) => i !== index);
};
</script>

<template>
    <section class="rounded-2xl border border-ivt-line bg-white p-5 shadow-sm shadow-ivt-ink/5 sm:p-7">
        <h3 class="text-base font-semibold text-ivt-ink">Fotografii</h3>
        <p class="mt-1 text-sm text-ivt-ink-soft">Anunțurile cu fotografii primesc mai multe cereri. Video-uri poți adăuga după salvare.</p>

        <button
            type="button"
            class="mt-4 w-full rounded-2xl border-2 border-dashed px-6 py-8 text-center transition-all duration-150"
            :class="dragOver ? 'border-primary bg-primary/5' : 'border-ivt-line hover:border-primary/50 hover:bg-primary/[0.03]'"
            @click="input.click()"
            @dragover.prevent="dragOver = true"
            @dragleave.prevent="dragOver = false"
            @drop.prevent="onDrop"
        >
            <IconCloudUpload class="mx-auto h-7 w-7 text-primary" />
            <span class="mt-2 block text-sm font-medium text-ivt-ink">Trage fotografii aici sau apasă pentru a alege</span>
            <span class="mt-1 block text-xs text-ivt-ink-soft">JPG/PNG, max 5MB<template v-if="remaining !== null"> — {{ remaining }} rămase</template></span>
        </button>
        <input ref="input" type="file" accept="image/*" multiple class="hidden" @change="onChange" />

        <p v-if="error || notice" class="mt-2 text-sm text-danger-500">{{ error || notice }}</p>

        <div v-if="previews.length" class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div v-for="(url, index) in previews" :key="url" class="relative aspect-square overflow-hidden rounded-xl border border-ivt-line">
                <img :src="url" alt="" class="h-full w-full object-cover" />
                <span v-if="index === 0" class="absolute left-2 top-2 rounded-full bg-ivt-blue px-2 py-0.5 text-[11px] font-semibold text-white">Principală</span>
                <button
                    type="button"
                    title="Șterge"
                    class="absolute right-2 top-2 rounded-lg bg-white/95 p-1.5 text-ivt-ink-soft shadow-sm hover:text-danger-600"
                    @click="remove(index)"
                >
                    <IconTrash class="h-4 w-4" />
                </button>
            </div>
        </div>
    </section>
</template>
