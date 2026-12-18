<script setup>
/* The animated invitation alone on its own address. Shows, in this order: what is being typed on the
   design page (kept by the browser), what is saved on the event, or made-up words. */
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import Story from '@/Components/Invitations/Story.vue';
import { compose, formValues, isWritten } from '@/Components/Invitations/fields';
import { sampleFor } from '@/Components/Invitations/samples';

const props = defineProps({
    design: { type: Object, required: true },
    saved: { type: Object, default: null },
    owned: { type: Boolean, default: false },
});

const draft = ref(null);
const photo = ref(null);

// Also refreshed when the text changes in the other tab.
const read = () => {
    try {
        draft.value = JSON.parse(localStorage.getItem('invitation-draft') ?? 'null');
        photo.value = localStorage.getItem('invitation-draft-photo');
    } catch { /* storage unavailable */ }
};
onMounted(() => {
    read();
    window.addEventListener('storage', read);
});
onUnmounted(() => window.removeEventListener('storage', read));

const data = computed(() => {
    const base = isWritten(draft.value) ? compose(formValues(draft.value, props.design.event_type)) : (props.saved ?? sampleFor(props.design.event_type));

    return { ...base, photo_url: photo.value ?? props.saved?.photo_url ?? null };
});
</script>

<template>
    <Head title="Previzualizare invitație">
        <meta name="robots" content="noindex, nofollow" />
    </Head>

    <Story :design="design" :data="data" :watermark="!owned">
        <div class="rounded-[32px] bg-white p-5 text-center shadow-ivt-deep">
            <p class="font-display text-[22px] font-extrabold">Vii?</p>
            <p class="mt-1 text-[13px] text-ivt-ink-soft">Aici invitații tăi confirmă prezența.</p>
            <span class="btn-brand mt-4 block rounded-full py-3.5 text-[15px] font-bold opacity-60">Da, vin!</span>
            <span class="mt-1 block py-3 text-[14px] font-bold text-ivt-ink-soft">Nu pot veni</span>
        </div>
    </Story>

    <Link :href="route('shop.show', design.slug)" class="fixed left-3 top-3 z-10 rounded-full bg-white/90 px-4 py-2 text-[13px] font-bold text-primary shadow-ivt-soft">← Înapoi</Link>
</template>
