<script setup>
/* The invitation as guests see it, in one of the programmed themes. Sizes follow the card's own
   width (cqw), so the same markup serves as a catalogue thumbnail and as the full invitation.
   Colours come from the design chosen by staff, hence CSS variables instead of palette classes. */
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import Ornaments from '@/Components/Invitations/Ornaments.vue';

const props = defineProps({
    // { theme, colors: { background, ink, accent }, font, image_url }
    design: { type: Object, required: true },
    // { title, hosts, message, date, time, venue, photo_url }
    data: { type: Object, required: true },
    watermark: { type: Boolean, default: false },
});

const vars = computed(() => ({
    '--inv-bg': props.design.colors.background,
    '--inv-ink': props.design.colors.ink,
    '--inv-accent': props.design.colors.accent,
    '--inv-font': `'${props.design.font}'`,
}));

const fontHref = computed(() => `https://fonts.googleapis.com/css2?family=${props.design.font.replaceAll(' ', '+')}&display=swap`);

const date = computed(() => {
    if (!props.data.date) return null;

    // Read as local time, so the day never shifts with the timezone.
    return new Date(`${props.data.date}T00:00`).toLocaleDateString('ro-RO', { day: 'numeric', month: 'long', year: 'numeric' });
});
// Every named place, one under another.
const places = computed(() => (props.data.locations?.length ? props.data.locations.map((place) => place.name || place.address).join('\n') : props.data.venue));
</script>

<template>
    <Head>
        <link :key="design.font" rel="stylesheet" :href="fontHref" />
    </Head>

    <article class="invitation relative isolate w-full overflow-hidden rounded-[6cqw] text-center" :style="vars">
        <div class="relative flex min-h-[133cqw] flex-col items-center justify-center gap-[4cqw] px-[11cqw] py-[14cqw]">
            <Ornaments :theme="design.theme" class="-z-10" />

            <!-- The client's photo, or the design's own ornament picture. -->
            <img v-if="data.photo_url" :src="data.photo_url" alt="" class="h-[42cqw] w-[42cqw] rounded-full border-[1cqw] border-[var(--inv-accent)] object-cover" />
            <img v-else-if="design.image_url" :src="design.image_url" alt="" class="max-h-[42cqw] w-auto max-w-full rounded-[3cqw] object-contain" />

            <h2 class="title text-balance break-words text-[11cqw] leading-[1.15]">{{ data.title }}</h2>
            <p v-if="data.hosts" class="max-w-full whitespace-pre-line break-words text-[4.1cqw] font-medium leading-relaxed">{{ data.hosts }}</p>
            <p v-if="data.godparents" class="max-w-full whitespace-pre-line break-words text-[4.1cqw] font-medium leading-relaxed">{{ data.godparents }}</p>
            <p v-if="data.message" class="max-w-full whitespace-pre-line break-words text-[4.1cqw] leading-relaxed opacity-85">{{ data.message }}</p>

            <div v-if="date || places" class="flex max-w-full flex-col items-center gap-[2cqw]">
                <span class="h-px w-[18cqw] bg-[var(--inv-accent)]" />
                <p v-if="date" class="text-[5.2cqw] font-bold text-[var(--inv-accent)]">{{ date }}<template v-if="data.time"> · {{ data.time }}</template></p>
                <p v-if="places" class="max-w-full whitespace-pre-line break-words text-[4.4cqw] font-semibold">{{ places }}</p>
            </div>
        </div>

        <span v-if="watermark" class="pointer-events-none absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 -rotate-[24deg] whitespace-nowrap rounded-full border-[0.6cqw] border-current px-[6cqw] py-[2cqw] text-[7cqw] font-extrabold uppercase tracking-[0.2em] opacity-20" aria-hidden="true">Previzualizare</span>
    </article>
</template>

<style scoped>
.invitation {
    container-type: inline-size;
    background: var(--inv-bg);
    color: var(--inv-ink);
}

/* The app gives headings their own colour; here they follow the design. */
.invitation .title {
    color: var(--inv-ink) !important;
    font-family: var(--inv-font), serif;
}
</style>
