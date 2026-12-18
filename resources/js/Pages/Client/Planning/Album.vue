<script setup>
import { confirmAction } from '@/Composables/useConfirm';
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import Shell from '@/Components/Planning/Shell.vue';
import Sheet from '@/Components/Planning/Sheet.vue';
import ShareSheet from '@/Components/Planning/ShareSheet.vue';
import { nativeShare } from '@/Composables/useShareLink';
import { usePhotoUpload } from '@/Composables/usePhotoUpload';
import { IconPlus, IconShare } from '@/icons';

const props = defineProps({
    link: { type: String, required: true },
    qr: { type: String, required: true },
    shared: { type: Boolean, default: true },
    total: { type: Number, default: 0 },
    photos: { type: Array, default: () => [] },
    nextPage: { type: String, default: null },
    previousPage: { type: String, default: null },
});

const { upload, progress, error } = usePhotoUpload(() => route('planning.album.store'));

// Set when the page has to offer the apps itself.
const sharing = ref(null);
const share = async () => {
    const data = { title: 'Albumul nostru', text: 'Trimite-ne pozele tale de la eveniment', url: props.link };
    if (!await nativeShare(data)) sharing.value = data;
};

// A printable card with the code, to put on the tables.
const print = () => {
    const card = window.open('', '_blank');
    if (!card) return;
    card.document.write(`<body style="font-family:sans-serif;text-align:center;padding:48px"><h1>Trimite-ne pozele tale</h1><p>Scanează codul cu telefonul</p><img src="${props.qr}" style="width:360px;max-width:100%" onload="window.print()"></body>`);
    card.document.close();
};

const setShared = (event) => router.put(route('planning.album.settings'), { album_shared: event.target.checked }, { preserveScroll: true });
const reset = async () => {
    if (await confirmAction({ title: 'Schimbi linkul?', message: 'Codurile QR deja tipărite nu vor mai funcționa.', label: 'Schimbă', danger: false })) router.post(route('planning.album.reset'), {}, { preserveScroll: true });
};

const viewing = ref(null);
const remove = async () => {
    if (!await confirmAction({ title: 'Ștergi poza?' })) return;
    router.delete(route('planning.album.destroy', viewing.value.id), { preserveScroll: true, onSuccess: () => { viewing.value = null; } });
};
</script>

<template>
    <Shell title="Album foto" active="plus" sub="album">
        <template #hero>
            <p class="text-[13px] text-white/80">{{ total }} {{ total === 1 ? 'poză' : 'poze' }} în album</p>
        </template>

        <section class="rounded-[28px] bg-white p-5 text-center shadow-[0_10px_28px_-12px_rgba(11,16,32,0.28)] ring-1 ring-primary/10">
            <img :src="qr" alt="Cod QR pentru album" class="mx-auto w-44" />
            <p class="mt-2 text-[13px] text-ivt-ink-soft">Invitații scanează codul și trimit pozele, fără cont.</p>
            <div class="mt-3 grid grid-cols-2 gap-2">
                <button type="button" class="pressable rounded-full bg-ivt-paper-2 py-2.5 text-[13px] font-bold" @click="print">Tipărește codul</button>
                <button type="button" class="pressable flex items-center justify-center gap-1.5 rounded-full bg-primary/10 py-2.5 text-[13px] font-bold text-primary" @click="share">
                    <IconShare class="h-4 w-4" /> Trimite linkul
                </button>
            </div>
            <label class="mt-4 flex items-center justify-between gap-3 text-left text-[13px] font-semibold">
                Invitații văd pozele celorlalți
                <input type="checkbox" :checked="shared" class="h-5 w-5 rounded border-ivt-line text-primary focus:ring-primary" @change="setShared" />
            </label>
            <button type="button" class="mt-3 text-[12px] font-bold text-ivt-ink-faint" @click="reset">Schimbă linkul</button>
        </section>

        <label class="btn-brand pressable flex w-full cursor-pointer items-center justify-center gap-2 rounded-full py-3.5 text-sm font-bold">
            <IconPlus class="h-4 w-4" /> {{ progress ? `Se încarcă ${progress}…` : 'Adaugă poze' }}
            <input type="file" accept="image/jpeg,image/png,image/webp" multiple class="sr-only" :disabled="!!progress" @change="upload" />
        </label>
        <p v-if="error" class="text-center text-[13px] text-danger-700">{{ error }}</p>

        <ul class="grid grid-cols-3 gap-1.5">
            <li v-for="photo in photos" :key="photo.id">
                <button type="button" class="block w-full" @click="viewing = photo">
                    <img :src="photo.thumb" alt="" loading="lazy" class="aspect-square w-full rounded-2xl object-cover" />
                </button>
            </li>
        </ul>

        <div v-if="previousPage || nextPage" class="flex justify-between text-[13px] font-bold text-primary">
            <Link v-if="previousPage" :href="previousPage">← Mai noi</Link><span v-else />
            <Link v-if="nextPage" :href="nextPage">Mai vechi →</Link>
        </div>

        <a v-if="total" :href="route('planning.album.download')" class="pressable block rounded-full bg-white py-3.5 text-center text-sm font-bold text-primary shadow-ivt-soft">Descarcă tot albumul (ZIP)</a>

        <Sheet v-if="viewing" :title="viewing.name || 'Poză'" @close="viewing = null">
            <img :src="viewing.url" alt="" class="w-full rounded-2xl" />
            <button type="button" class="mt-3 w-full py-2 text-sm font-bold text-danger-700" @click="remove">Șterge poza</button>
        </Sheet>

        <ShareSheet v-if="sharing" v-bind="sharing" @close="sharing = null" />
    </Shell>
</template>
