<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import ProviderLayout from '@/Layouts/ProviderLayout.vue';
import StatusBadge from '@/Components/Admin/StatusBadge.vue';
import RichTextEditor from '@/Components/RichTextEditor.vue';
import Card from '@/Components/Provider/Ui/Card.vue';
import FormSection from '@/Components/Provider/Ui/FormSection.vue';
import ReadonlyField from '@/Components/Provider/Ui/ReadonlyField.vue';
import SaveBar from '@/Components/Provider/Ui/SaveBar.vue';
import { fieldClass } from '@/Composables/useFieldClasses';
import { IconStorefront, IconCamera, IconChatCircle, IconCheckCircle, IconEnvelope, IconGlobe, IconLink, IconPhone, IconImage, IconUserCircle, IconCircleNotch, IconArrowUpRight, IconPlus, IconSparkle } from '@/icons';

const props = defineProps({
    profile: Object,
});

// Taken over at registration; the provider can read them but not change them.
const companyData = computed(() => [
    { label: 'Denumire', value: props.profile.company_name, wide: true },
    { label: 'CUI', value: props.profile.cui },
    { label: 'Nr. Registrul Comerțului', value: props.profile.reg_com },
    { label: 'Adresa sediului', value: props.profile.address, wide: true },
    { label: 'Localitate', value: props.profile.locality },
    { label: 'Județ', value: props.profile.county },
    { label: 'Stare la ANAF', value: props.profile.anaf_status, wide: true },
    { label: 'Verificată la ANAF', value: props.profile.anaf_verified_at },
    { label: 'Reprezentant cont', value: props.profile.representative },
    { label: 'Înregistrată pe platformă', value: props.profile.created_at },
    { label: 'Aprobată', value: props.profile.approved_at },
]);

const form = useForm({
    description: props.profile.description ?? '',
    phone: props.profile.phone ?? '',
    whatsapp: props.profile.whatsapp ?? '',
    email: props.profile.email ?? '',
    website: props.profile.website ?? '',
    facebook: props.profile.social_links?.facebook ?? '',
    instagram: props.profile.social_links?.instagram ?? '',
    tiktok: props.profile.social_links?.tiktok ?? '',
    logo: null,
    cover: null,
});

const submit = () => form.post(route('provider.profile.update'), {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
        previews.value = { logo: null, cover: null };
        form.logo = null;
        form.cover = null;
    },
});

// Local object-URL previews so a picked image shows immediately, before saving.
const previews = ref({ logo: null, cover: null });

const onFile = (field, event) => {
    const file = event.target.files[0] ?? null;
    form[field] = file;

    if (previews.value[field]) URL.revokeObjectURL(previews.value[field]);
    previews.value[field] = file ? URL.createObjectURL(file) : null;
};

onBeforeUnmount(() => Object.values(previews.value).forEach((url) => url && URL.revokeObjectURL(url)));

const logoSrc = computed(() => previews.value.logo ?? props.profile.logo_path);
const coverSrc = computed(() => previews.value.cover ?? props.profile.cover_path);

const score = computed(() => Math.max(0, Math.min(100, Math.round(props.profile.completion_score ?? 0))));

const checklist = computed(() => [
    { label: 'Logo', done: !!logoSrc.value, target: 'identity' },
    { label: 'Imagine de copertă', done: !!coverSrc.value, target: 'identity' },
    { label: 'Descriere', done: !!form.description && form.description.replace(/<[^>]*>/g, '').trim().length > 0, target: 'about' },
    { label: 'Telefon sau WhatsApp', done: !!(form.phone || form.whatsapp), target: 'contact' },
    { label: 'Website sau rețele sociale', done: !!(form.website || form.facebook || form.instagram || form.tiktok), target: 'social' },
]);

const ringRadius = 34;
const ringLength = 2 * Math.PI * ringRadius;
const ringOffset = computed(() => ringLength * (1 - score.value / 100));

const scrollTo = (id) => document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' });

const inputClass = fieldClass;
const iconInputClass = `${inputClass} pl-10`;
const labelClass = 'block text-sm font-medium text-ivt-ink mb-1.5';
</script>

<template>
    <ProviderLayout title="Profil companie">
        <form @submit.prevent="submit" class="grid xl:grid-cols-[1fr_20rem] gap-5 items-start">
            <div class="space-y-5 min-w-0">
                <!-- Identity: cover + logo -->
                <Card id="identity" class="scroll-mt-20 overflow-hidden">
                    <label class="group relative block h-36 sm:h-48 cursor-pointer overflow-hidden bg-gradient-to-r from-primary to-primary-bright">
                        <img v-if="coverSrc" :src="coverSrc" alt="" class="h-full w-full object-cover" />
                        <span class="absolute right-3 top-3 inline-flex items-center gap-1.5 rounded-full bg-ivt-ink/60 px-3 py-1.5 text-xs font-medium text-white backdrop-blur transition-colors duration-150 group-hover:bg-ivt-ink/80">
                            <IconImage class="h-4 w-4" /> {{ coverSrc ? 'Schimbă coperta' : 'Adaugă copertă' }}
                        </span>
                        <input type="file" accept="image/*" class="hidden" @change="onFile('cover', $event)" />
                    </label>

                    <div class="flex flex-wrap items-end gap-4 px-5 sm:px-6 pb-5">
                        <label class="group relative -mt-12 sm:-mt-14 flex h-24 w-24 sm:h-28 sm:w-28 flex-none cursor-pointer items-center justify-center overflow-hidden rounded-full border-4 border-white bg-ivt-paper-2 shadow-md shadow-ivt-ink/10">
                            <img v-if="logoSrc" :src="logoSrc" alt="Logo" class="h-full w-full object-cover" />
                            <IconStorefront v-else class="h-9 w-9 text-primary/40" />
                            <span class="absolute inset-0 flex items-center justify-center bg-ivt-ink/50 opacity-0 transition-opacity duration-150 group-hover:opacity-100">
                                <IconCamera class="h-6 w-6 text-white" />
                            </span>
                            <input type="file" accept="image/*" class="hidden" @change="onFile('logo', $event)" />
                        </label>
                        <div class="min-w-0 flex-1 pt-3">
                            <p class="truncate font-display text-xl sm:text-2xl text-ivt-ink">{{ profile.company_name || 'Numele companiei' }}</p>
                            <p class="text-xs text-ivt-ink-soft mt-0.5">Logo: PNG sau JPG, max 2MB · Copertă: max 4MB</p>
                        </div>
                    </div>
                    <p v-if="form.errors.logo || form.errors.cover" class="px-6 pb-4 text-sm text-danger-500">{{ form.errors.logo || form.errors.cover }}</p>
                </Card>

                <Card divided>
                <!-- Company data -->
                <FormSection :icon="IconStorefront" title="Date firmă" description="Datele de la înregistrare. Sunt blocate și nu pot fi modificate de tine. Pentru o corecție, contactează suportul.">
<template #aside><div class="mt-3"><StatusBadge :status="profile.status" /></div></template>
<dl class="grid min-w-0 content-start gap-3 sm:grid-cols-2">
                        <ReadonlyField v-for="item in companyData" :key="item.label" :label="item.label" :value="item.value" :class="item.wide && 'sm:col-span-2'" />
                    </dl>
                </FormSection>

                <!-- About -->
                <FormSection id="about" :icon="IconUserCircle" title="Despre companie" description="Descrierea care apare pe profilul tău public.">
<div class="min-w-0">
                    <div class="space-y-5">
                        <div>
                            <label :class="labelClass">Descriere</label>
                            <RichTextEditor v-model="form.description" placeholder="Ce te diferențiază, ce include serviciul tău..." />
                            <p v-if="form.errors.description" class="mt-1.5 text-sm text-danger-500">{{ form.errors.description }}</p>
                        </div>
                    </div>
                    </div>
                </FormSection>

                <FormSection id="contact" :icon="IconPhone" title="Contact" description="Cum te pot găsi clienții direct.">
<div class="min-w-0">
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label :class="labelClass">Telefon</label>
                            <div class="relative">
                                <IconPhone class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ivt-ink-soft/60" />
                                <input v-model="form.phone" type="tel" placeholder="Ex. 0722 123 456" :class="iconInputClass" />
                            </div>
                            <p v-if="form.errors.phone" class="mt-1.5 text-sm text-danger-500">{{ form.errors.phone }}</p>
                        </div>
                        <div>
                            <label :class="labelClass">WhatsApp</label>
                            <div class="relative">
                                <IconChatCircle class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ivt-ink-soft/60" />
                                <input v-model="form.whatsapp" type="tel" placeholder="Ex. 0722 123 456" :class="iconInputClass" />
                            </div>
                            <p v-if="form.errors.whatsapp" class="mt-1.5 text-sm text-danger-500">{{ form.errors.whatsapp }}</p>
                        </div>
                        <div>
                            <label :class="labelClass">Email de contact</label>
                            <div class="relative">
                                <IconEnvelope class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ivt-ink-soft/60" />
                                <input v-model="form.email" type="email" :class="iconInputClass" />
                            </div>
                            <p v-if="form.errors.email" class="mt-1.5 text-sm text-danger-500">{{ form.errors.email }}</p>
                        </div>
                        <div>
                            <label :class="labelClass">Website</label>
                            <div class="relative">
                                <IconGlobe class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ivt-ink-soft/60" />
                                <input v-model="form.website" type="text" placeholder="https://" :class="iconInputClass" />
                            </div>
                            <p v-if="form.errors.website" class="mt-1.5 text-sm text-danger-500">{{ form.errors.website }}</p>
                        </div>
                    </div>
                    </div>
                </FormSection>

                <FormSection id="social" :icon="IconLink" title="Rețele sociale" description="Linkuri către paginile tale, opțional.">
<div class="min-w-0">
                    <div class="grid sm:grid-cols-3 gap-4">
                        <div v-for="network in [{ key: 'facebook', label: 'Facebook' }, { key: 'instagram', label: 'Instagram' }, { key: 'tiktok', label: 'TikTok' }]" :key="network.key">
                            <label :class="labelClass">{{ network.label }}</label>
                            <input v-model="form[network.key]" type="text" :placeholder="`${network.label} URL`" :class="inputClass" />
                            <p v-if="form.errors[network.key]" class="mt-1.5 text-sm text-danger-500">{{ form.errors[network.key] }}</p>
                        </div>
                    </div>
                    </div>
                </FormSection>
                </Card>

                <SaveBar :processing="form.processing" :saved="form.recentlySuccessful" label="Salvează profilul" />
            </div>

            <!-- Completion -->
            <aside class="xl:sticky xl:top-20 space-y-4">
                <Card padded>
                    <div class="flex items-center gap-4">
                        <div class="relative h-20 w-20 flex-none">
                            <svg viewBox="0 0 80 80" class="h-full w-full -rotate-90">
                                <circle cx="40" cy="40" :r="ringRadius" fill="none" stroke-width="7" class="stroke-ivt-paper-2" />
                                <circle cx="40" cy="40" :r="ringRadius" fill="none" stroke-width="7" stroke-linecap="round" class="stroke-primary transition-all duration-700" :stroke-dasharray="ringLength" :stroke-dashoffset="ringOffset" />
                            </svg>
                            <span class="absolute inset-0 flex items-center justify-center text-lg font-semibold tabular-nums text-ivt-ink">{{ score }}%</span>
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-ivt-ink">Completitudinea profilului</p>
                            <p class="mt-1 text-xs leading-relaxed text-ivt-ink-soft">
                                {{ score >= 100 ? 'Profilul tău e complet.' : 'Un profil complet inspiră mai multă încredere clienților.' }}
                            </p>
                        </div>
                    </div>

                    <ul class="mt-4 space-y-1">
                        <li v-for="item in checklist" :key="item.label">
                            <button type="button" @click="scrollTo(item.target)" class="flex w-full items-center gap-2.5 rounded-xl px-2.5 py-2 text-left text-sm transition-colors duration-150 hover:bg-ivt-paper-2">
                                <IconCheckCircle v-if="item.done" class="h-5 w-5 flex-none text-success-600" />
                                <span v-else class="flex h-5 w-5 flex-none items-center justify-center rounded-full border border-dashed border-ivt-ink-faint text-ivt-ink-faint"><IconPlus class="h-3 w-3" /></span>
                                <span :class="item.done ? 'text-ivt-ink-soft line-through decoration-ivt-line' : 'font-medium text-ivt-ink'">{{ item.label }}</span>
                            </button>
                        </li>
                    </ul>
                </Card>

                <a v-if="profile.slug" :href="route('providers.show', profile.slug)" target="_blank" class="flex items-center justify-between gap-3 rounded-2xl border border-ivt-line bg-white px-5 py-4 text-sm font-semibold text-ivt-ink shadow-sm shadow-ivt-ink/5 transition-colors duration-150 hover:border-primary/40 hover:text-primary">
                    <span class="inline-flex items-center gap-2"><IconSparkle class="h-5 w-5 text-primary" /> Vezi profilul public</span>
                    <IconArrowUpRight class="h-4 w-4" />
                </a>
            </aside>
        </form>
    </ProviderLayout>
</template>
