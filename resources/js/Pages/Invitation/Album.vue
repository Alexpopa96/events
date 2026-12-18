<script setup>
/* Behind the QR code at the party: add photos, without an account. */
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { usePhotoUpload } from '@/Composables/usePhotoUpload';
import { IconPlus, IconCheck, IconX } from '@/icons';

const props = defineProps({
    token: { type: String, required: true },
    title: { type: String, required: true },
    shared: { type: Boolean, default: false },
    photos: { type: Array, default: () => [] },
    nextPage: { type: String, default: null },
    previousPage: { type: String, default: null },
});

const name = ref('');
const { upload, progress, error, sent } = usePhotoUpload(() => route('album.store', props.token), () => ({ name: name.value }));
const viewing = ref(null);
</script>

<template>
    <Head :title="title">
        <meta name="robots" content="noindex, nofollow" />
    </Head>

    <main class="min-h-dvh bg-gradient-to-br from-primary-deep to-primary px-4 py-8 font-invita text-ivt-ink">
        <div class="mx-auto max-w-md space-y-4">
            <section class="rounded-[32px] bg-white p-6 text-center shadow-ivt-deep">
                <h1 class="text-balance font-display text-[26px] font-extrabold leading-tight">{{ title }}</h1>
                <p class="mt-2 text-[14px] text-ivt-ink-soft">Trimite pozele tale de la eveniment.</p>
                <input v-model="name" type="text" maxlength="80" placeholder="Numele tău (opțional)" class="mt-4 w-full rounded-2xl border-ivt-line text-center focus:border-primary focus:ring-primary" />
                <label class="btn-brand pressable mt-3 flex w-full cursor-pointer items-center justify-center gap-2 rounded-full py-4 text-sm font-bold">
                    <IconPlus class="h-5 w-5" /> {{ progress ? `Se încarcă ${progress}…` : 'Alege pozele' }}
                    <input type="file" accept="image/jpeg,image/png,image/webp" multiple class="sr-only" :disabled="!!progress" @change="upload" />
                </label>
                <p v-if="sent && !progress" class="mt-3 flex items-center justify-center gap-1.5 text-[14px] font-bold text-ivt-teal"><IconCheck class="h-4 w-4" /> Mulțumim! {{ sent }} {{ sent === 1 ? 'poză trimisă' : 'poze trimise' }}.</p>
                <p v-if="error" class="mt-3 text-[13px] text-danger-700">{{ error }}</p>
            </section>

            <ul v-if="shared && photos.length" class="grid grid-cols-3 gap-1.5">
                <li v-for="photo in photos" :key="photo.id">
                    <button type="button" class="block w-full" @click="viewing = photo">
                        <img :src="photo.thumb" alt="" loading="lazy" class="aspect-square w-full rounded-2xl object-cover" />
                    </button>
                </li>
            </ul>
            <div v-if="previousPage || nextPage" class="flex justify-between text-[13px] font-bold text-white">
                <Link v-if="previousPage" :href="previousPage">← Mai noi</Link><span v-else />
                <Link v-if="nextPage" :href="nextPage">Mai vechi →</Link>
            </div>
        </div>

        <div v-if="viewing" class="fixed inset-0 z-50 flex items-center justify-center bg-black/90 p-4" @click="viewing = null">
            <img :src="viewing.url" alt="" class="max-h-full max-w-full rounded-2xl" />
            <button type="button" class="absolute right-4 top-4 flex h-10 w-10 items-center justify-center rounded-full bg-white/20 text-white" aria-label="Închide"><IconX class="h-5 w-5" /></button>
        </div>
    </main>
</template>
