<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import ClientLayout from '@/Layouts/ClientLayout.vue';
import Card from '@/Components/Invitations/Card.vue';
import { priceLabel, sampleFor } from '@/Components/Invitations/samples';
import { IconArrowRight, IconCheck, IconEnvelope, IconPencilSimple, IconShare, IconSparkle } from '@/icons';

const props = defineProps({
    designs: { type: Array, required: true },
    types: { type: Array, default: () => [] },
    type: { type: String, default: null },
});

// Three cards fanned out in the header, the first one in front.
const fan = computed(() => {
    const places = ['z-20 translate-y-0', 'z-10 -translate-x-[62%] translate-y-6 -rotate-12 scale-90', 'z-10 translate-x-[62%] translate-y-6 rotate-12 scale-90'];

    return props.designs.slice(0, 3).map((design, i) => ({ design, place: places[i], delay: `${i * -1.6}s` }));
});

const cheapest = computed(() => Math.min(...props.designs.map((design) => design.price)));
const typeLabel = (value) => props.types.find((item) => item.value === value)?.label;

const steps = [
    { title: 'Alegi modelul', text: 'Îl vezi animat, cu plic și pagini, înainte să decizi.', icon: IconSparkle },
    { title: 'Scrii textul', text: 'Nume, dată, locație și o poză. Vezi rezultatul pe loc.', icon: IconPencilSimple },
    { title: 'Trimiți linkul', text: 'Pe WhatsApp sau cu cod QR. Confirmările vin singure.', icon: IconShare },
];

const chip = 'pressable flex-none rounded-full px-5 py-2.5 text-[13.5px] font-bold transition-colors';
const chipOn = 'bg-ivt-ink text-white shadow-ivt-deep';
const chipOff = 'bg-white text-ivt-ink-soft ring-1 ring-ivt-line hover:text-primary hover:ring-primary/40';
</script>

<template>
    <ClientLayout title="Invitații digitale" full-bleed>
        <!-- Header -->
        <section class="relative isolate overflow-hidden bg-gradient-to-br from-ivt-ink via-primary-deep to-primary text-white">
            <span class="pointer-events-none absolute -left-32 -top-32 -z-10 h-96 w-96 rounded-full bg-primary-bright/40 blur-3xl animate-float-slow" aria-hidden="true" />
            <span class="pointer-events-none absolute -bottom-40 right-0 -z-10 h-[28rem] w-[28rem] rounded-full bg-ivt-blue/40 blur-3xl animate-float-slower" aria-hidden="true" />

            <div class="mx-auto grid max-w-[1600px] items-center gap-8 px-5 pb-14 pt-10 sm:px-6 lg:grid-cols-2 lg:px-8 lg:pb-20 lg:pt-16">
                <div class="text-center lg:text-left">
                    <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-4 py-2 text-[12px] font-bold uppercase tracking-[0.16em] ring-1 ring-white/20 backdrop-blur">
                        <IconSparkle class="h-4 w-4 text-ivt-accent-bright" /> Animate, cu confirmare online
                    </p>
                    <h1 class="mt-5 text-balance font-display text-[38px] font-extrabold leading-[1.05] tracking-tight !text-white sm:text-[56px]">
                        Invitații care se <span class="text-ivt-accent-bright">deschid</span> ca un plic
                    </h1>
                    <p class="mx-auto mt-4 max-w-md text-[15px] leading-relaxed text-white/80 lg:mx-0">Scrie textul tău și vezi gratuit cum arată. Plătești o singură dată, doar când vrei să o trimiți.</p>
                    <div class="mt-6 flex flex-wrap items-center justify-center gap-3 lg:justify-start">
                        <a href="#modele" class="pressable flex items-center gap-2 rounded-full bg-white px-7 py-4 text-[15px] font-bold text-primary shadow-ivt-deep">Vezi modelele <IconArrowRight class="h-5 w-5 rotate-90" /></a>
                        <a v-if="designs.length" :href="route('shop.preview', designs[0].slug)" target="_blank" class="pressable rounded-full px-5 py-4 text-[15px] font-bold ring-1 ring-white/30 hover:bg-white/10">Vezi un exemplu animat</a>
                    </div>
                </div>

                <div v-if="fan.length" class="relative mx-auto h-[19rem] w-full max-w-md sm:h-[25rem]" aria-hidden="true">
                    <div v-for="item in fan" :key="item.design.id" class="absolute inset-x-0 top-0 mx-auto w-[11.5rem] sm:w-[15.5rem]" :class="item.place">
                        <div class="float" :style="{ animationDelay: item.delay }">
                            <Card :design="item.design" :data="sampleFor(item.design.event_type)" class="shadow-ivt-deep ring-1 ring-white/20" />
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <div id="modele" class="scroll-mt-28">
            <!-- Filters stay at hand while scrolling -->
            <nav v-if="types.length > 1" class="sticky top-[calc(env(safe-area-inset-top)+4rem)] z-30 border-b border-ivt-line bg-ivt-paper/85 backdrop-blur-lg lg:top-[6.875rem]" aria-label="Tip de eveniment">
                <div class="mx-auto flex max-w-[1600px] gap-2 overflow-x-auto px-4 py-3 [scrollbar-width:none] sm:justify-center">
                    <Link :href="route('shop.index')" preserve-scroll :class="[chip, !type ? chipOn : chipOff]">Toate</Link>
                    <Link v-for="item in types" :key="item.value" :href="route('shop.index', { tip: item.value })" preserve-scroll :class="[chip, type === item.value ? chipOn : chipOff]">{{ item.label }}</Link>
                </div>
            </nav>

            <div class="mx-auto max-w-[1600px] px-3 py-8 sm:px-6 lg:px-8">
                <div v-if="designs.length" class="mb-5 flex items-baseline justify-between gap-3 px-1">
                    <h2 class="font-display text-[24px] font-extrabold tracking-tight">{{ type ? typeLabel(type) : 'Toate modelele' }}</h2>
                    <p class="text-[13px] font-bold text-ivt-ink-faint">{{ designs.length }} {{ designs.length === 1 ? 'model' : 'modele' }} · de la {{ priceLabel(cheapest) }}</p>
                </div>

                <ul v-if="designs.length" class="grid grid-cols-2 gap-3 sm:gap-6 lg:grid-cols-4 2xl:grid-cols-5">
                    <li v-for="(design, i) in designs" :key="design.id" class="rise group flex flex-col overflow-hidden rounded-[30px] bg-white shadow-ivt-soft ring-1 ring-ivt-line transition duration-300 hover:-translate-y-1.5 hover:shadow-ivt-deep hover:ring-primary/30" :style="{ animationDelay: `${i * 70}ms` }">
                        <!-- The invitation lies like a sheet of paper on a table of its own colour -->
                        <div class="relative isolate flex flex-1 items-center justify-center overflow-hidden px-4 pb-5 pt-12 sm:px-8 sm:pb-8 sm:pt-14" :style="{ background: `linear-gradient(160deg, ${design.colors.accent}26, ${design.colors.accent}73)` }">
                            <span class="pointer-events-none absolute -right-10 -top-10 -z-10 h-40 w-40 rounded-full opacity-50 blur-2xl" :style="{ backgroundColor: design.colors.accent }" aria-hidden="true" />

                            <span v-if="typeLabel(design.event_type)" class="absolute left-3 top-3 rounded-full bg-white/80 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wide text-ivt-ink backdrop-blur">{{ typeLabel(design.event_type) }}</span>
                            <a :href="route('shop.preview', design.slug)" target="_blank" class="pressable absolute right-3 top-3 z-10 flex h-9 items-center gap-1.5 rounded-full bg-ivt-ink/80 px-2.5 text-[12px] font-bold text-white backdrop-blur hover:bg-primary" :aria-label="`Vezi animat ${design.name}`">
                                <IconEnvelope class="h-4 w-4" /> <span class="hidden sm:inline">Animat</span>
                            </a>

                            <Link :href="route('shop.show', design.slug)" class="block w-full max-w-[15rem] -rotate-3 transition duration-500 ease-out group-hover:rotate-0 group-hover:scale-105" :aria-label="`Personalizează ${design.name}`">
                                <Card :design="design" :data="sampleFor(design.event_type)" class="shadow-[0_24px_40px_-18px_rgba(11,16,32,0.55)]" />
                            </Link>
                        </div>

                        <div class="p-3 sm:p-4">
                            <div class="flex flex-wrap items-baseline justify-between gap-x-2">
                                <p class="min-w-0 truncate font-display text-[15px] font-extrabold sm:text-[18px]">{{ design.name }}</p>
                                <p class="font-display text-[15px] font-extrabold text-primary sm:text-[18px]">{{ priceLabel(design.price) }}</p>
                            </div>
                            <p v-if="design.description" class="mt-0.5 hidden truncate text-[13px] text-ivt-ink-soft sm:block">{{ design.description }}</p>
                            <Link :href="route('shop.show', design.slug)" class="pressable mt-3 flex items-center justify-center gap-1.5 rounded-full bg-primary/10 py-2.5 text-[13px] font-bold text-primary transition-colors group-hover:bg-primary group-hover:text-white">
                                Personalizează <IconArrowRight class="h-4 w-4 transition-transform group-hover:translate-x-1" />
                            </Link>
                        </div>
                    </li>
                </ul>

                <div v-else class="rounded-[28px] bg-white px-6 py-12 text-center shadow-ivt-soft">
                    <IconEnvelope class="mx-auto h-10 w-10 text-primary" />
                    <p class="mt-3 font-display text-[20px] font-bold">Modelele apar în curând</p>
                </div>

                <!-- How it works -->
                <section class="mt-14">
                    <h2 class="text-center font-display text-[26px] font-extrabold tracking-tight">Gata în câteva minute</h2>
                    <ol class="mt-6 grid gap-3 md:grid-cols-3 md:gap-5">
                        <li v-for="(step, i) in steps" :key="step.title" class="relative overflow-hidden rounded-[28px] bg-white p-6 shadow-ivt-soft">
                            <span class="pointer-events-none absolute right-5 top-3 font-display text-[88px] font-extrabold leading-none text-primary/10" aria-hidden="true">{{ i + 1 }}</span>
                            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-brand text-white shadow-glow-primary"><component :is="step.icon" class="h-6 w-6" /></span>
                            <p class="mt-4 font-display text-[19px] font-bold">{{ step.title }}</p>
                            <p class="mt-1 text-[13.5px] text-ivt-ink-soft">{{ step.text }}</p>
                        </li>
                    </ol>
                    <ul class="mt-6 flex flex-wrap justify-center gap-x-6 gap-y-2 text-[13px] font-bold text-ivt-ink-soft">
                        <li v-for="item in ['O singură plată', 'Invitați nelimitați', 'Modifici oricând textul']" :key="item" class="flex items-center gap-1.5"><IconCheck class="h-4 w-4 text-primary" /> {{ item }}</li>
                    </ul>
                </section>
            </div>
        </div>
    </ClientLayout>
</template>

<style scoped>
.float {
    animation: float 6s ease-in-out infinite;
}

.rise {
    animation: rise 0.6s cubic-bezier(0.16, 1, 0.3, 1) backwards;
}

@keyframes float {
    50% {
        translate: 0 -12px;
    }
}

@keyframes rise {
    from {
        opacity: 0;
        transform: translateY(24px);
    }
}

@media (prefers-reduced-motion: reduce) {
    .float,
    .rise {
        animation: none;
    }
}
</style>
