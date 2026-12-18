<script setup>
import { Link } from '@inertiajs/vue3';
import { IconCaretLeft } from '@/icons';
import Logo from '@/Components/Logo.vue';

defineProps({
    backHref: {
        type: String,
        default: '/',
    },
    title: {
        type: String,
        required: true,
    },
    subtitle: {
        type: String,
        default: '',
    },
    immersive: {
        type: Boolean,
        default: false,
    },
    maxWidth: {
        type: String,
        default: 'max-w-md',
    },
});
</script>

<template>
    <div class="relative min-h-[100dvh] overflow-hidden bg-ivt-paper-2 font-invita" :class="{ 'max-sm:bg-primary-deep': immersive }">
        <div class="pointer-events-none absolute inset-x-[-10%] -top-[20%] h-[70%] max-sm:hidden">
            <div class="absolute inset-0" style="background: radial-gradient(55% 55% at 25% 10%, rgba(21,99,214,0.09), transparent 60%), radial-gradient(45% 45% at 90% 5%, rgba(90,24,214,0.08), transparent 60%);" />
        </div>

        <!-- Phones: immersive gradient hero, the form rises over it like a sheet. -->
        <div
            class="absolute inset-x-0 top-0 overflow-hidden bg-gradient-to-br from-primary-deep via-primary to-ivt-blue sm:hidden"
            :class="immersive ? 'h-full' : 'h-[calc(20rem+env(safe-area-inset-top))] rounded-b-[40px]'"
        >
            <div class="absolute -right-16 -top-20 h-64 w-64 rounded-full bg-primary-bright/60 blur-3xl animate-float-slow" />
            <div class="absolute -left-10 bottom-4 h-44 w-44 rounded-full bg-ivt-blue-bright/50 blur-3xl animate-float-slower" />
            <div class="absolute right-6 top-40 h-24 w-24 rounded-full border border-white/15" />
            <div class="absolute right-14 top-48 h-10 w-10 rounded-full bg-white/10 backdrop-blur" />
            <div v-if="immersive" class="absolute -bottom-24 -right-16 h-72 w-72 rounded-full bg-primary-bright/50 blur-3xl animate-float-slower" />
        </div>

        <div class="relative flex min-h-screen flex-col items-center px-4 py-10 max-sm:px-0 max-sm:pb-0 max-sm:pt-[calc(env(safe-area-inset-top)+0.75rem)] sm:justify-center sm:py-14">
            <!-- Phone header: back, logo, title on the gradient -->
            <div class="w-full px-5 sm:hidden">
                <div class="flex items-center justify-between">
                    <Link
                        :href="backHref"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-white/15 text-white ring-1 ring-white/25 backdrop-blur transition active:scale-95"
                    >
                        <IconCaretLeft class="h-5 w-5" />
                    </Link>
                    <Link href="/"><Logo class="brightness-0 invert" /></Link>
                    <span class="h-10 w-10" />
                </div>
                <div :class="immersive ? 'mb-6 mt-12' : 'mb-12 mt-9'">
                    <h1 class="font-display leading-[1.1] text-white" :class="immersive ? 'text-[40px]' : 'text-[34px]'">{{ title }}</h1>
                    <p v-if="subtitle" class="mt-2.5 max-w-[19rem] text-[15px] leading-relaxed text-white/80">{{ subtitle }}</p>
                </div>
            </div>

            <Link href="/" class="mb-8 max-sm:hidden">
                <Logo />
            </Link>

            <div
                :class="maxWidth"
                class="app-rise w-full rounded-[24px] border border-ivt-line bg-white px-6 py-8 shadow-ivt-soft max-sm:flex max-sm:flex-1 max-sm:flex-col max-sm:justify-start max-sm:rounded-none max-sm:border-0 max-sm:bg-transparent max-sm:px-5 max-sm:pb-[max(2rem,env(safe-area-inset-bottom))] max-sm:pt-0 max-sm:shadow-none sm:px-9 sm:py-10"
            >
                <Link
                    :href="backHref"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-ivt-line text-ivt-ink transition-colors duration-150 hover:border-ivt-blue hover:text-primary max-sm:hidden"
                >
                    <IconCaretLeft class="h-5 w-5" />
                </Link>

                <div class="mt-6 text-center max-sm:hidden">
                    <h1 class="font-display text-2xl text-ivt-ink">{{ title }}</h1>
                    <p v-if="subtitle" class="mx-auto mt-2 max-w-xs text-sm leading-relaxed text-ivt-ink-soft">{{ subtitle }}</p>
                </div>

                <div class="mt-8 max-sm:mt-0">
                    <slot />
                </div>
            </div>
        </div>
    </div>
</template>
