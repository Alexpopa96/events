<script setup>
import { ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { Dialog, DialogPanel, DialogTitle, TransitionChild, TransitionRoot } from '@headlessui/vue';
import { IconBellOff, IconCheckCircle, IconCircleNotch, IconSparkle, IconWarning, IconX } from '@/icons';

/* Phones: the bell drops the latest notifications from the top of the screen. */
const open = defineModel('show', { type: Boolean, default: false });

const TONES = {
    success: { icon: IconCheckCircle, tile: 'bg-success-100 text-success-600' },
    danger: { icon: IconWarning, tile: 'bg-danger-50 text-danger-600' },
    info: { icon: IconSparkle, tile: 'bg-primary/10 text-primary' },
};
const tone = (item) => TONES[item.tone] ?? TONES.info;

const items = ref([]);
const loading = ref(false);
const failed = ref(false);

const load = async () => {
    loading.value = true;
    failed.value = false;
    try {
        const { data } = await window.axios.get(route('notifications.index'), { headers: { Accept: 'application/json' } });
        items.value = data.data;
    } catch {
        failed.value = true;
    } finally {
        loading.value = false;
    }
};
watch(open, (isOpen) => isOpen && load());

const visit = (item) => {
    if (item.url) open.value = false;
    // With a link the destination opens fresh (also when it is the current page); without one, stay put.
    router.post(route('notifications.read', item.id), {}, {
        preserveScroll: !item.url,
        preserveState: !item.url,
        onSuccess: () => { item.read = true; },
    });
};

const readAll = () => {
    router.post(route('notifications.read-all'), {}, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => items.value.forEach((item) => { item.read = true; }),
    });
};

// A swipe up on the handle closes it, the way it came.
let touchStart = 0;
const onTouchStart = (event) => { touchStart = event.touches[0].clientY; };
const onTouchEnd = (event) => {
    if (touchStart - event.changedTouches[0].clientY > 40) open.value = false;
};
</script>

<template>
    <TransitionRoot :show="open" as="template">
        <Dialog class="relative z-[60] font-invita lg:hidden" @close="open = false">
            <TransitionChild as="template" enter="duration-200 ease-out" enter-from="opacity-0" enter-to="opacity-100" leave="duration-150 ease-in" leave-from="opacity-100" leave-to="opacity-0">
                <div class="fixed inset-0 bg-ivt-ink/50 backdrop-blur-sm" />
            </TransitionChild>

            <TransitionChild as="template" enter="duration-300 ease-out" enter-from="-translate-y-full" enter-to="translate-y-0" leave="duration-200 ease-in" leave-from="translate-y-0" leave-to="-translate-y-full">
                <DialogPanel class="fixed inset-x-0 top-0 flex max-h-[85dvh] flex-col overflow-hidden rounded-b-[32px] bg-ivt-paper text-ivt-ink shadow-ivt-deep">
                    <header class="flex-none bg-primary-deep px-4 pb-4 pt-[calc(env(safe-area-inset-top)+0.75rem)]">
                        <div class="flex items-center justify-between gap-3">
                            <DialogTitle class="font-display text-[20px] !font-bold !text-white">Notificări</DialogTitle>
                            <button type="button" class="pressable flex h-9 w-9 flex-none items-center justify-center rounded-full bg-white/10 text-white" aria-label="Închide" @click="open = false">
                                <IconX class="h-5 w-5" />
                            </button>
                        </div>
                        <button v-if="items.some((item) => !item.read)" type="button" class="pressable mt-3 inline-flex items-center gap-1.5 rounded-full bg-white/10 px-4 py-1.5 text-[13px] font-semibold text-white ring-1 ring-white/20" @click="readAll">
                            <IconCheckCircle class="h-4 w-4" /> Marchează toate citite
                        </button>
                    </header>

                    <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain p-3">
                        <div v-if="loading && !items.length" class="flex justify-center py-10 text-primary">
                            <IconCircleNotch class="h-7 w-7 animate-spin" />
                        </div>
                        <div v-else-if="failed" class="py-8 text-center">
                            <p class="text-[14px] text-ivt-ink-soft">Nu am putut încărca notificările.</p>
                            <button type="button" class="mt-3 text-[14px] font-semibold text-primary" @click="load">Încearcă din nou</button>
                        </div>
                        <div v-else-if="!items.length" class="py-10 text-center">
                            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-primary/10 text-primary"><IconBellOff class="h-7 w-7" /></span>
                            <p class="mt-3 text-[15px] font-semibold text-ivt-ink">Nicio notificare</p>
                        </div>
                        <ul v-else class="space-y-2">
                            <li v-for="item in items" :key="item.id">
                                <button type="button" class="pressable flex w-full items-start gap-3 rounded-[22px] p-3 text-left ring-1" :class="item.read ? 'bg-white ring-ivt-line' : 'bg-primary/[0.06] ring-primary/30'" @click="visit(item)">
                                    <span class="flex h-11 w-11 flex-none items-center justify-center rounded-2xl" :class="item.read ? 'bg-ivt-paper-2 text-ivt-ink-faint' : tone(item).tile">
                                        <component :is="tone(item).icon" class="h-5 w-5" />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-[14.5px] leading-snug" :class="item.read ? 'font-medium text-ivt-ink-soft' : 'font-bold text-ivt-ink'">{{ item.title }}</span>
                                        <span v-if="item.body" class="mt-0.5 line-clamp-2 block break-words text-[13px] text-ivt-ink-soft">{{ item.body }}</span>
                                        <span class="mt-1 block text-[11.5px] text-ivt-ink-faint">{{ item.created_at }}</span>
                                    </span>
                                    <span v-if="!item.read" class="mt-1.5 h-2.5 w-2.5 flex-none rounded-full bg-primary" aria-label="Necitită" />
                                </button>
                            </li>
                        </ul>
                    </div>

                    <footer class="flex-none touch-none border-t border-ivt-line px-4 pb-2 pt-3" @touchstart.passive="onTouchStart" @touchend.passive="onTouchEnd">
                        <Link :href="route('notifications.index')" class="block rounded-2xl py-2 text-center text-[14px] font-semibold text-primary" @click="open = false">Vezi toate notificările</Link>
                        <div class="mx-auto mt-1 h-1.5 w-10 rounded-full bg-ivt-line" aria-hidden="true" />
                    </footer>
                </DialogPanel>
            </TransitionChild>
        </Dialog>
    </TransitionRoot>
</template>
