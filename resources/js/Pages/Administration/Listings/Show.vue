<script setup>
import { depositLabel } from '@/Composables/useDeposit';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    IconArrowLeft,
    IconCalendarBlank,
    IconCaretLeft,
    IconCaretRight,
    IconCheck,
    IconCheckCircle,
    IconEnvelope,
    IconMapPin,
    IconMegaphone,
    IconTag,
    IconWarning,
    IconX,
    IconXCircle,
    IconClock,
    IconConfetti,
    IconFileText,
    IconImage,
    IconPaperPlaneTilt,
} from '@/icons';
import Modal from '@/Components/Modal.vue';
import Layout from '@/Layouts/Layout.vue';
import StatusBadge from '@/Components/Admin/StatusBadge.vue';
import ReasonModal from '@/Components/Admin/ReasonModal.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import RichContent from '@/Components/RichContent.vue';

const props = defineProps({
    listing: Object,
});

const processing = ref(false);
const showRejectModal = ref(false);
const showApproveModal = ref(false);

const post = (name, data, modal) => {
    processing.value = true;
    router.post(route(name, props.listing.id), data, {
        preserveScroll: true,
        onSuccess: () => { modal.value = false; },
        onFinish: () => { processing.value = false; },
    });
};

const approve = () => post('administration.listings.approve', {}, showApproveModal);
const reject = (reason) => post('administration.listings.reject', { reason }, showRejectModal);

const price = computed(() => {
    const { price_type: type, price_from: from, price_to: to, currency } = props.listing;

    if (type === 'on_request' || !from) return 'La cerere';

    const format = (value) => Number(value).toLocaleString('ro-RO');
    const amount = to && to !== from ? `${format(from)} – ${format(to)} ${currency}` : `${format(from)} ${currency}`;

    if (type === 'starting_from') return `De la ${amount}`;

    return type === 'per_hour' ? `${amount} / oră` : amount;
});

const approveMessage = computed(() => {
    const { title, category, category_status, pending_event_types } = props.listing;
    const proposals = [
        category_status === 'pending' && `categoria „${category}”`,
        pending_event_types.length && `tipurile de eveniment: ${pending_event_types.join(', ')}`,
    ].filter(Boolean);
    const extra = proposals.length ? ` Se aprobă automat și ${proposals.join(' și ')}.` : '';

    return `Anunțul „${title}” va deveni vizibil clienților, iar furnizorul va fi notificat.${extra}`;
});

const location = computed(() => [props.listing.locality, props.listing.county].filter(Boolean).join(', ') || '—');

const categoryNote = computed(() => ({ pending: 'Categorie neaprobată', rejected: 'Categorie respinsă' }[props.listing.category_status]));

const facts = computed(() => [
    { label: 'Preț', value: price.value, icon: IconTag },
    { label: 'Avans', value: depositLabel(props.listing) || 'Nespecificat', icon: IconTag },
    { label: 'Categorie', value: props.listing.category ?? '—', note: categoryNote.value, icon: IconMegaphone },
    { label: 'Locație', value: location.value, icon: IconMapPin },
]);

const history = computed(() =>
    [
        { label: 'Creat', date: props.listing.created_at, icon: IconCalendarBlank, tone: 'text-ivt-ink-soft bg-ivt-paper-2' },
        { label: 'Ultima actualizare', date: props.listing.updated_at, icon: IconPaperPlaneTilt, tone: 'text-ivt-violet bg-ivt-violet-soft' },
        { label: 'Publicat', date: props.listing.published_at, icon: IconCheckCircle, tone: 'text-success-600 bg-success-50' },
    ].filter((item) => item.date)
);

// Cover first, so the large tile is the photo clients see.
const gallery = computed(() => [...props.listing.media].sort((a, b) => Number(b.is_cover) - Number(a.is_cover)));
const viewerIndex = ref(null);
const viewed = computed(() => (viewerIndex.value === null ? null : gallery.value[viewerIndex.value]));

const step = (direction) => {
    viewerIndex.value = (viewerIndex.value + direction + gallery.value.length) % gallery.value.length;
};

const onKeydown = (event) => {
    if (viewerIndex.value === null) return;
    if (event.key === 'ArrowLeft') step(-1);
    if (event.key === 'ArrowRight') step(1);
};

onMounted(() => window.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown));

const initials = computed(() =>
    (props.listing.provider.company_name ?? '')
        .split(/\s+/)
        .filter((word) => /^[\p{L}\p{N}]/u.test(word))
        .slice(0, 2)
        .map((word) => word[0].toUpperCase())
        .join('')
);

const card = 'rounded-3xl border border-ivt-line/70 bg-white p-5 shadow-ivt-soft sm:p-7';
const sectionIcon = 'flex h-10 w-10 flex-none items-center justify-center rounded-2xl bg-primary/10 text-primary';
</script>

<template>
    <Head :title="listing.title" />
    <Layout :title="listing.title" :breadcrumbs="['Administrare', 'Anunțuri', listing.title]">
        <div class="space-y-6">
            <!-- Hero -->
            <header class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-ivt-ink-2 via-ivt-ink to-primary-night p-6 text-ivt-on-dark sm:p-8">
                <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-ivt-violet/30 blur-3xl"></div>
                <div class="relative">
                    <Link
                        :href="route('administration.listings.index')"
                        class="group inline-flex items-center gap-1.5 text-xs font-semibold text-ivt-on-dark-dim transition-colors hover:text-white"
                    >
                        <IconArrowLeft class="h-3.5 w-3.5 transition-transform group-hover:-translate-x-0.5" /> Toate anunțurile
                    </Link>

                    <div class="mt-5 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <StatusBadge :status="listing.status" />
                                <span v-if="listing.category" class="rounded-full bg-white/10 px-3 py-1 text-xs font-semibold">{{ listing.category }}</span>
                            </div>
                            <h2 class="mt-3 break-words font-display text-2xl font-semibold tracking-tight text-white sm:text-4xl">{{ listing.title }}</h2>
                            <p class="mt-2 text-sm text-ivt-on-dark-dim">{{ listing.provider.company_name }} · {{ location }}</p>
                        </div>

                        <div class="flex flex-none flex-wrap items-center gap-2">
                            <button
                                v-if="listing.status === 'pending_review' || listing.status === 'rejected'"
                                type="button"
                                :disabled="processing"
                                class="inline-flex items-center gap-1.5 rounded-full bg-primary px-6 py-3 text-sm font-semibold text-white shadow-glow-primary transition-colors hover:bg-primary-bright disabled:opacity-50"
                                @click="showApproveModal = true"
                            >
                                <IconCheckCircle class="h-4 w-4" /> Aprobă
                            </button>
                            <button
                                v-if="listing.status === 'pending_review' || listing.status === 'published'"
                                type="button"
                                :disabled="processing"
                                class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/5 px-6 py-3 text-sm font-semibold text-white transition-colors hover:bg-white/15 disabled:opacity-50"
                                @click="showRejectModal = true"
                            >
                                <IconXCircle class="h-4 w-4" /> {{ listing.status === 'published' ? 'Retrage' : 'Respinge' }}
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <div
                v-if="listing.status === 'rejected' && listing.rejection_reason"
                class="flex gap-3 rounded-2xl border border-danger-200 bg-danger-50 px-5 py-4 text-sm text-danger-700"
            >
                <IconXCircle class="mt-0.5 h-5 w-5 flex-none" />
                <div>
                    <p class="font-semibold">Motivul respingerii</p>
                    <p class="mt-0.5">{{ listing.rejection_reason }}</p>
                </div>
            </div>
            <div
                v-if="listing.provider.status !== 'active'"
                class="flex items-center gap-3 rounded-2xl border border-warning-200 bg-warning-50 px-5 py-4 text-sm text-warning-700"
            >
                <IconWarning class="h-5 w-5 flex-none" />
                Furnizorul nu este activ, deci anunțul nu poate fi publicat.
            </div>
            <div
                v-if="listing.status === 'published' && listing.hidden_by_plan"
                class="flex items-center gap-3 rounded-2xl border border-warning-200 bg-warning-50 px-5 py-4 text-sm text-warning-700"
            >
                <IconWarning class="h-5 w-5 flex-none" />
                Ascuns de pe site: depășește limita planului furnizorului.
            </div>

            <dl class="grid gap-3 md:grid-cols-3">
                <div v-for="fact in facts" :key="fact.label" class="flex min-w-0 items-center gap-4 rounded-2xl border border-ivt-line bg-white p-4 shadow-ivt-soft">
                    <span class="flex h-11 w-11 flex-none items-center justify-center rounded-xl bg-ivt-paper-2 text-primary">
                        <component :is="fact.icon" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-ivt-ink-faint">{{ fact.label }}</dt>
                        <dd class="mt-0.5 break-words text-base font-bold tabular-nums text-ivt-ink">{{ fact.value }}</dd>
                        <p v-if="fact.note" class="mt-0.5 text-xs font-semibold text-warning-600">{{ fact.note }}</p>
                    </div>
                </div>
            </dl>

            <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_23rem]">
                <div class="min-w-0 space-y-6">
                    <section :class="card">
                        <div class="flex items-center gap-3">
                            <span :class="sectionIcon"><IconImage class="h-5 w-5" /></span>
                            <div>
                                <h3 class="font-display text-lg text-ivt-ink">Foto și video</h3>
                                <p class="text-xs tabular-nums text-ivt-ink-faint">{{ gallery.length === 1 ? '1 fișier' : `${gallery.length} fișiere` }}</p>
                            </div>
                        </div>

                        <div v-if="!gallery.length" class="mt-5 flex flex-col items-center rounded-2xl border border-dashed border-ivt-line py-10 text-center">
                            <IconImage class="h-8 w-8 text-ivt-ink-faint" />
                            <p class="mt-2 text-sm text-ivt-ink-soft">Anunțul nu are fotografii sau videoclipuri.</p>
                        </div>
                        <div v-else class="mt-5 grid grid-cols-3 gap-2 sm:grid-cols-4">
                            <button
                                v-for="(media, index) in gallery"
                                :key="media.id"
                                type="button"
                                :aria-label="`Deschide ${media.type === 'video' ? 'videoclipul' : 'fotografia'} ${index + 1}`"
                                class="group relative overflow-hidden rounded-2xl bg-ivt-paper-2 focus:outline-none focus-visible:ring-4 focus-visible:ring-primary/30"
                                :class="index === 0 ? 'col-span-3 row-span-2 aspect-[16/10] sm:aspect-auto' : 'aspect-square'"
                                @click="viewerIndex = index"
                            >
                                <video v-if="media.type === 'video'" :src="media.url" preload="metadata" muted class="absolute inset-0 h-full w-full object-cover"></video>
                                <img v-else :src="media.url" alt="" loading="lazy" class="absolute inset-0 h-full w-full object-cover transition-transform duration-300 group-hover:scale-105" />
                                <span v-if="media.type === 'video'" class="absolute bottom-2 left-2 rounded-full bg-ivt-ink/70 px-2 py-0.5 text-[11px] font-semibold text-white">Video</span>
                                <span v-if="media.is_cover" class="absolute left-2 top-2 rounded-full bg-white/90 px-2 py-0.5 text-[11px] font-semibold text-ivt-ink">Copertă</span>
                            </button>
                        </div>
                    </section>

                    <section :class="card">
                        <div class="flex items-center gap-3">
                            <span :class="sectionIcon"><IconFileText class="h-5 w-5" /></span>
                            <h3 class="font-display text-lg text-ivt-ink">Despre serviciu</h3>
                        </div>

                        <RichContent v-if="listing.description_html" :html="listing.description_html" class="mt-5 border-l-4 border-primary/30 pl-4 text-[15px] leading-relaxed text-ivt-ink" />
                        <p v-else class="mt-5 text-sm text-ivt-ink-faint">Fără descriere.</p>

                        <div v-if="listing.benefits.length" class="mt-6 border-t border-ivt-line pt-5">
                            <h4 class="text-sm font-semibold text-ivt-ink">Beneficii</h4>
                            <ul class="mt-3 flex flex-wrap gap-2">
                                <li v-for="benefit in listing.benefits" :key="benefit" class="inline-flex items-center gap-1.5 rounded-full bg-primary/5 px-3.5 py-2 text-sm font-medium text-ivt-ink">
                                    <IconCheck class="h-4 w-4 flex-none text-primary" /> {{ benefit }}
                                </li>
                            </ul>
                        </div>

                        <div v-if="listing.availability_note" class="mt-6 border-t border-ivt-line pt-5">
                            <h4 class="text-sm font-semibold text-ivt-ink">Remarcă la calendar</h4>
                            <p class="mt-2 whitespace-pre-line break-words text-sm text-ivt-ink-soft">{{ listing.availability_note }}</p>
                        </div>

                        <div class="mt-6 rounded-2xl bg-ivt-paper-2/60 p-4">
                            <h4 class="flex items-center gap-2 text-sm font-semibold text-ivt-ink">
                                <IconConfetti class="h-4 w-4 text-primary" /> Tipuri de eveniment
                            </h4>
                            <p v-if="!listing.event_types.length" class="mt-2 text-sm text-ivt-ink-faint">Niciunul selectat.</p>
                            <ul v-else class="mt-3 flex flex-wrap gap-2">
                                <li v-for="type in listing.event_types" :key="type" class="rounded-full border border-ivt-line bg-white px-3 py-1.5 text-xs font-semibold text-ivt-ink">
                                    {{ type }}
                                </li>
                            </ul>
                        </div>
                    </section>
                </div>

                <aside class="space-y-6 xl:sticky xl:top-28">
                    <section :class="card">
                        <div class="flex flex-col items-center text-center">
                            <span class="flex h-16 w-16 items-center justify-center rounded-full bg-brand text-xl font-bold text-white">{{ initials }}</span>
                            <h3 class="mt-3 max-w-full break-words font-display text-lg text-ivt-ink">{{ listing.provider.company_name }}</h3>
                            <div class="mt-2"><StatusBadge :status="listing.provider.status" /></div>
                        </div>

                        <a
                            v-if="listing.provider.email"
                            :href="`mailto:${listing.provider.email}`"
                            class="group mt-5 flex min-w-0 items-center gap-3 rounded-2xl bg-ivt-paper-2/60 p-3 transition-colors hover:bg-ivt-paper-2"
                        >
                            <span class="flex h-9 w-9 flex-none items-center justify-center rounded-xl bg-white text-primary"><IconEnvelope class="h-4 w-4" /></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-[11px] font-semibold uppercase tracking-wider text-ivt-ink-faint">Email</span>
                                <span class="block truncate text-sm text-ivt-ink" :title="listing.provider.email">{{ listing.provider.email }}</span>
                            </span>
                        </a>
                        <Link
                            v-if="$page.props.auth.can.moderateProviders"
                            :href="route('administration.providers.show', listing.provider.id)"
                            class="mt-3 flex items-center justify-center gap-1.5 rounded-full bg-primary/10 px-4 py-2.5 text-sm font-semibold text-primary transition-colors hover:bg-primary/15"
                        >
                            Vezi furnizorul <IconCaretRight class="h-4 w-4" />
                        </Link>
                    </section>

                    <section :class="card">
                        <div class="flex items-center gap-3">
                            <span :class="sectionIcon"><IconClock class="h-5 w-5" /></span>
                            <h3 class="font-display text-lg text-ivt-ink">Istoric</h3>
                        </div>
                        <ol class="mt-5 space-y-5">
                            <li v-for="(item, index) in history" :key="item.label" class="relative flex gap-3">
                                <span v-if="index < history.length - 1" class="absolute -bottom-5 left-4 top-9 w-px bg-ivt-line" aria-hidden="true"></span>
                                <span class="flex h-8 w-8 flex-none items-center justify-center rounded-full" :class="item.tone">
                                    <component :is="item.icon" class="h-4 w-4" />
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-ivt-ink">{{ item.label }}</p>
                                    <p class="text-xs tabular-nums text-ivt-ink-soft">{{ item.date }}</p>
                                </div>
                            </li>
                        </ol>
                    </section>
                </aside>
            </div>
        </div>

        <Modal :show="viewed !== null" max-width="2xl" @close="viewerIndex = null">
            <div v-if="viewed" class="bg-ivt-ink">
                <div class="flex items-center justify-between px-4 py-2 text-sm text-white">
                    <span class="tabular-nums">{{ viewerIndex + 1 }} / {{ gallery.length }}</span>
                    <button type="button" aria-label="Închide" class="rounded-full p-1.5 hover:bg-white/15" @click="viewerIndex = null">
                        <IconX class="h-5 w-5" />
                    </button>
                </div>
                <div class="relative flex h-[65vh] items-center justify-center">
                    <video v-if="viewed.type === 'video'" :key="viewed.id" :src="viewed.url" controls autoplay class="max-h-full max-w-full"></video>
                    <img v-else :src="viewed.url" alt="" class="max-h-full max-w-full object-contain" />
                    <template v-if="gallery.length > 1">
                        <button type="button" aria-label="Anterior" class="absolute left-3 rounded-full bg-white/90 p-2 text-ivt-ink hover:bg-white" @click="step(-1)">
                            <IconCaretLeft class="h-5 w-5" />
                        </button>
                        <button type="button" aria-label="Următor" class="absolute right-3 rounded-full bg-white/90 p-2 text-ivt-ink hover:bg-white" @click="step(1)">
                            <IconCaretRight class="h-5 w-5" />
                        </button>
                    </template>
                </div>
            </div>
        </Modal>

        <ConfirmDialog
            v-model:show="showApproveModal"
            variant="primary"
            title="Publici acest anunț?"
            :message="approveMessage"
            confirm-label="Da, publică"
            :processing="processing"
            @confirm="approve"
        />

        <ReasonModal
            :show="showRejectModal"
            :title="listing.status === 'published' ? 'Retrage anunțul' : 'Respinge anunțul'"
            description="Motivul va fi trimis furnizorului."
            :confirm-label="listing.status === 'published' ? 'Retrage' : 'Respinge'"
            :processing="processing"
            @close="showRejectModal = false"
            @confirm="reject"
        />
    </Layout>
</template>
