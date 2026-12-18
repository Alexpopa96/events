<script setup>
/* One design, tried with the visitor's own words. No account is needed until saving: the draft stays
   in the browser while they sign in or register. */
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import ClientLayout from '@/Layouts/ClientLayout.vue';
import Card from '@/Components/Invitations/Card.vue';
import { compose, fieldsFor, formValues, isWritten } from '@/Components/Invitations/fields';
import { priceLabel, sampleFor } from '@/Components/Invitations/samples';
import PlacePicker from '@/Components/Invitations/PlacePicker.vue';
import DatePickerModal from '@/Components/DatePickerModal.vue';
import TimePickerModal from '@/Components/TimePickerModal.vue';
import { IconArrowRight, IconCheck, IconEnvelope, IconImage, IconMapPin, IconSparkle, IconUsersGroup, IconX } from '@/icons';

const props = defineProps({
    design: { type: Object, required: true },
    eventType: { type: String, required: true },
    saved: { type: Object, default: null },
    owned: { type: Boolean, default: false },
    // The date already set on the client's event, when there is one.
    eventDate: { type: String, default: null },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const canSave = computed(() => !user.value || page.props.auth.can.submitQuoteRequest);

const DRAFT = 'invitation-draft';
const eventType = props.design.event_type;
const asked = fieldsFor(eventType);
const initial = formValues(props.saved, eventType);
initial.date ||= props.eventDate ?? '';
const FIELDS = Object.keys(initial);
const values = () => Object.fromEntries(FIELDS.map((field) => [field, form[field]]));

const form = useForm({
    ...initial,
    photo: null,
    remove_photo: false,
});

const sample = sampleFor(props.design.event_type);
const photoPreview = ref(null);
const fileInput = ref(null);

// Until something is written, the preview shows the sample.
const preview = computed(() => ({
    ...(isWritten(values()) ? compose(values()) : sample),
    photo_url: photoPreview.value ?? (form.remove_photo ? null : props.saved?.photo_url),
}));

const choosePhoto = (event) => {
    const file = event.target.files[0];
    if (!file) return;
    if (photoPreview.value) URL.revokeObjectURL(photoPreview.value);
    form.photo = file;
    form.remove_photo = false;
    photoPreview.value = URL.createObjectURL(file);
    keepPhoto(file);
};

// A small copy, so the animated preview in its own tab can show a photo that is not saved yet.
const keepPhoto = async (file) => {
    try {
        const bitmap = await createImageBitmap(file);
        const scale = Math.min(1, 900 / Math.max(bitmap.width, bitmap.height));
        const canvas = Object.assign(document.createElement('canvas'), { width: bitmap.width * scale, height: bitmap.height * scale });
        canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        localStorage.setItem(`${DRAFT}-photo`, canvas.toDataURL('image/jpeg', 0.8));
    } catch { /* the preview then shows no photo */ }
};
const removePhoto = () => {
    if (photoPreview.value) URL.revokeObjectURL(photoPreview.value);
    photoPreview.value = null;
    form.photo = null;
    form.remove_photo = true;
    store(() => localStorage.removeItem(`${DRAFT}-photo`));
    fileInput.value.value = '';
};
onUnmounted(() => photoPreview.value && URL.revokeObjectURL(photoPreview.value));

// Storage can be unavailable (private mode), in which case the draft is simply not kept.
const store = (action) => { try { action(); } catch { /* ignored */ } };

onMounted(() => {
    store(() => {
        const draft = JSON.parse(localStorage.getItem(DRAFT) ?? 'null');
        if (isWritten(draft)) Object.assign(form, formValues(draft, eventType));
    });

    watch(values, () => store(() => localStorage.setItem(DRAFT, JSON.stringify(values()))), { deep: true });
});

const save = () => {
    if (!user.value) {
        // A full visit: the server remembers where to bring them back after sign-in.
        window.location.href = route('shop.resume', props.design.slug);
        return;
    }

    form.post(route('shop.save', props.design.slug), {
        forceFormData: true,
        onSuccess: () => store(() => { localStorage.removeItem(DRAFT); localStorage.removeItem(`${DRAFT}-photo`); }),
    });
};

// The place whose spot is being chosen on the map.
const picking = ref(null);
const pickPlace = ({ lat, lng, address, name }) => {
    const place = form.locations[picking.value];
    // Both were shown, and could be corrected, in the map window.
    Object.assign(place, { lat, lng, address: (address || place.address || '').slice(0, 250), name: (name || '').slice(0, 150) });
    picking.value = null;
};
// A rewritten address may mean another place, so the old point is not kept.
const unpin = (i) => Object.assign(form.locations[i], { lat: '', lng: '' });

const today = new Date();
today.setHours(0, 0, 0, 0);
const input = 'w-full rounded-2xl border-ivt-line py-3 text-[14px] focus:border-primary focus:ring-primary';
const dateButton = 'rounded-2xl border border-ivt-line bg-white py-3 pr-3 text-[14px] font-medium text-ivt-ink';
const label = 'mb-1 block text-[12px] font-bold text-ivt-ink-faint';
const section = 'space-y-3 rounded-[28px] bg-white p-5 shadow-ivt-soft sm:p-6';

// How much of what guests need is written, to show what is still missing.
const progress = computed(() => {
    const done = [
        form.title || form.names.some(Boolean),
        form.message,
        form.date,
        form.locations.some((place) => place.name || place.address || place.lat),
    ].filter(Boolean).length;

    return { done, total: 4, percent: done * 25 };
});
</script>

<template>
    <ClientLayout :title="`Invitație ${design.name}`" full-bleed>
        <section class="relative isolate overflow-hidden bg-gradient-to-br from-ivt-ink via-primary-deep to-primary text-white">
            <span class="pointer-events-none absolute -left-24 -top-24 -z-10 h-72 w-72 rounded-full bg-primary-bright/40 blur-3xl animate-float-slow" aria-hidden="true" />
            <span class="pointer-events-none absolute -bottom-32 right-0 -z-10 h-80 w-80 rounded-full bg-ivt-blue/40 blur-3xl animate-float-slower" aria-hidden="true" />

            <div class="mx-auto max-w-[1600px] px-5 pb-16 pt-5 sm:px-6 lg:px-8">
                <Link :href="route('shop.index')" class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-4 py-2 text-[13px] font-bold ring-1 ring-white/20 backdrop-blur hover:bg-white/20"><IconArrowRight class="h-4 w-4 rotate-180" /> Toate modelele</Link>

                <div class="mt-5 flex flex-wrap items-end justify-between gap-4">
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-ivt-accent-bright">{{ eventType }}</p>
                        <h1 class="font-display text-[34px] font-extrabold leading-tight tracking-tight !text-white sm:text-[46px]">{{ design.name }}</h1>
                        <p v-if="design.description" class="text-[14px] text-white/75">{{ design.description }}</p>
                        <ul class="mt-3 flex flex-wrap gap-2 text-[12px] font-bold">
                            <li v-for="item in ['O singură plată', 'Invitați nelimitați', 'Confirmări online', 'Modifici oricând']" :key="item" class="flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1.5 ring-1 ring-white/15">
                                <IconCheck class="h-3.5 w-3.5 text-ivt-accent-bright" /> {{ item }}
                            </li>
                        </ul>
                    </div>
                    <p class="font-display text-[40px] font-extrabold leading-none">{{ priceLabel(design.price) }}</p>
                </div>
            </div>
        </section>

        <div class="relative mx-auto -mt-8 max-w-[1600px] px-3 pb-12 sm:px-6 lg:px-8">
            <div class="grid gap-4 lg:grid-cols-[minmax(0,26rem)_1fr] lg:items-start">
                <!-- Live preview, on a stage tinted with the design's accent -->
                <div class="lg:sticky lg:top-32">
                    <div class="relative isolate overflow-hidden rounded-[32px] bg-white p-4 shadow-ivt-deep">
                        <span class="pointer-events-none absolute inset-x-6 top-10 -z-10 h-2/3 rounded-full opacity-40 blur-3xl" :style="{ backgroundColor: design.colors.accent }" aria-hidden="true" />
                        <div class="mx-auto max-w-sm">
                            <Card :design="design" :data="preview" :watermark="!owned" class="shadow-ivt-deep" />
                        </div>
                        <a :href="route('shop.preview', design.slug)" target="_blank" class="btn-brand pressable mt-4 flex items-center justify-center gap-2 rounded-full py-4 text-[14px] font-bold">
                            <IconSparkle class="h-5 w-5" /> Vezi invitația animată
                        </a>
                    </div>
                </div>

                <form class="grid gap-4 xl:grid-cols-2 xl:items-start" @submit.prevent="save">
                    <div class="rounded-[28px] bg-white p-5 shadow-ivt-soft xl:col-span-2">
                        <div class="flex items-baseline justify-between gap-3">
                            <h2 class="font-display text-[20px] font-extrabold">Scrie invitația ta</h2>
                            <p class="text-[13px] font-bold text-primary">{{ progress.done }} din {{ progress.total }}</p>
                        </div>
                        <div class="mt-2 h-2 overflow-hidden rounded-full bg-ivt-paper-2" role="progressbar" :aria-valuenow="progress.percent" aria-valuemin="0" aria-valuemax="100" aria-label="Cât ai completat">
                            <span class="block h-full rounded-full bg-brand transition-all duration-500" :style="{ width: `${progress.percent}%` }" />
                        </div>
                    </div>

                    <section :class="section">
                        <h3 class="flex items-center gap-3 font-display text-[17px] font-bold"><span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-primary/10 text-primary"><IconUsersGroup class="h-5 w-5" /></span> Cine vă invită</h3>
                        <div v-if="asked.names.length" class="grid gap-2" :class="asked.names.length > 1 && 'sm:grid-cols-2'">
                            <label v-for="(name, i) in asked.names" :key="name" class="block">
                                <span :class="label">{{ name }}</span>
                                <input v-model="form.names[i]" type="text" maxlength="55" :placeholder="sample.names?.[i]" :class="input" />
                            </label>
                        </div>
                        <label class="block">
                            <span :class="label">{{ asked.names.length ? 'Titlu (opțional, în locul numelor)' : 'Titlu' }}</span>
                            <input v-model="form.title" type="text" maxlength="120" :placeholder="form.names.filter(Boolean).join(' & ') || sample.title" :class="input" />
                        </label>
                        <label class="block">
                            <span :class="label">Părinți</span>
                            <textarea v-model="form.hosts" rows="2" maxlength="500" :placeholder="sample.hosts" :class="input" />
                        </label>
                        <label v-if="asked.godparents" class="block">
                            <span :class="label">Nași</span>
                            <textarea v-model="form.godparents" rows="2" maxlength="300" :placeholder="sample.godparents" :class="input" />
                        </label>
                    </section>

                    <section :class="section">
                        <h3 class="flex items-center gap-3 font-display text-[17px] font-bold"><span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-primary/10 text-primary"><IconEnvelope class="h-5 w-5" /></span> Mesajul și data</h3>
                        <label class="block">
                            <span :class="label">Mesaj</span>
                            <textarea v-model="form.message" rows="3" maxlength="1000" :placeholder="sample.message" :class="input" />
                        </label>
                        <div class="grid gap-2 sm:grid-cols-2">
                            <div>
                                <span :class="label">Data evenimentului</span>
                                <DatePickerModal v-model="form.date" title="Data evenimentului" placeholder="Alege data" :min-date="today" :button-class="dateButton" />
                            </div>
                            <div>
                                <span :class="label">Confirmări până la</span>
                                <DatePickerModal v-model="form.respond_by" title="Confirmări până la" :min-date="today" :max-date="form.date ? new Date(`${form.date}T00:00`) : null" :button-class="dateButton" />
                            </div>
                        </div>
                        <div>
                            <span :class="label">Fotografie (opțional)</span>
                            <div class="flex gap-2">
                                <button type="button" class="pressable flex flex-1 items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-primary/30 bg-primary/5 py-4 text-[13px] font-bold text-primary hover:border-primary/60" @click="fileInput.click()">
                                    <img v-if="preview.photo_url" :src="preview.photo_url" alt="" class="h-10 w-10 rounded-full object-cover" />
                                    <IconImage v-else class="h-5 w-5" /> {{ preview.photo_url ? 'Schimbă poza' : 'Adaugă o poză' }}
                                </button>
                                <button v-if="preview.photo_url" type="button" class="pressable flex w-12 items-center justify-center rounded-2xl bg-ivt-paper-2" aria-label="Scoate poza" @click="removePhoto"><IconX class="h-4 w-4" /></button>
                            </div>
                            <input ref="fileInput" type="file" accept="image/jpeg,image/png,image/webp" class="hidden" @change="choosePhoto" />
                        </div>
                    </section>

                    <section :class="section" class="xl:col-span-2">
                        <h3 class="flex items-center gap-3 font-display text-[17px] font-bold"><span class="flex h-10 w-10 items-center justify-center rounded-2xl bg-primary/10 text-primary"><IconMapPin class="h-5 w-5" /></span> Unde vă vedeți</h3>
                        <div class="grid gap-3" :class="asked.places.length > 1 && 'md:grid-cols-2'">
                            <fieldset v-for="(place, i) in asked.places" :key="place.kind" class="space-y-2 rounded-3xl bg-ivt-paper-2 p-4">
                                <legend class="sr-only">{{ place.label }}</legend>
                                <p class="text-[14px] font-bold">{{ place.label }}</p>
                                <div class="grid grid-cols-[1fr_7.5rem] gap-2">
                                    <input v-model="form.locations[i].name" type="text" maxlength="150" :placeholder="place.placeholder" :aria-label="`${place.label}: nume`" :class="input" />
                                    <TimePickerModal v-model="form.locations[i].time" :title="`Ora: ${place.label}`" :button-class="dateButton" />
                                </div>
                                <input v-model="form.locations[i].address" type="text" maxlength="250" placeholder="Adresa" :aria-label="`${place.label}: adresa`" :class="input" @input="unpin(i)" />
                                <div class="flex items-center gap-2">
                                    <button type="button" class="pressable flex flex-1 items-center justify-center gap-2 rounded-2xl py-3 text-[13px] font-bold ring-1" :class="form.locations[i].lat ? 'bg-success-50 text-success-700 ring-success-200' : 'bg-white text-primary ring-primary/30'" @click="picking = i">
                                        <component :is="form.locations[i].lat ? IconCheck : IconMapPin" class="h-4 w-4" /> {{ form.locations[i].lat ? 'Punct salvat · schimbă' : 'Alege pe hartă' }}
                                    </button>
                                    <button v-if="form.locations[i].lat" type="button" class="pressable flex h-11 w-11 flex-none items-center justify-center rounded-2xl bg-white" :aria-label="`${place.label}: scoate punctul de pe hartă`" @click="unpin(i)"><IconX class="h-4 w-4" /></button>
                                </div>
                            </fieldset>
                        </div>
                        <p class="text-[12px] text-ivt-ink-faint">Lasă gol ce nu ai stabilit încă. Poți completa oricând.</p>
                    </section>

                    <!-- Saving stays at hand, above the tab bar on phones -->
                    <div class="sticky bottom-24 z-20 rounded-[28px] bg-white/90 p-3 shadow-ivt-deep ring-1 ring-ivt-line backdrop-blur-xl lg:bottom-4 xl:col-span-2">
                        <p v-for="error in Object.values(form.errors)" :key="error" class="px-2 pb-2 text-[13px] text-danger-700" role="alert">{{ error }}</p>
                        <template v-if="canSave">
                            <button type="submit" class="btn-brand pressable flex w-full items-center justify-center gap-2 rounded-full py-4 text-[15px] font-bold" :disabled="form.processing">
                                {{ user ? 'Salvează invitația' : 'Salvează și continuă' }} <IconArrowRight class="h-5 w-5" />
                            </button>
                            <p v-if="!user" class="pt-2 text-center text-[12px] text-ivt-ink-faint">Intri în cont sau îți faci unul. Textul rămâne păstrat; poza o alegi după.</p>
                        </template>
                        <p v-else class="py-2 text-center text-[13px] font-bold">Invitațiile se cumpără dintr-un cont de client.</p>
                    </div>
                </form>

                <PlacePicker v-if="picking !== null" :title="asked.places[picking].label" :place="form.locations[picking]" @close="picking = null" @pick="pickPlace" />
            </div>
        </div>
    </ClientLayout>
</template>
