<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import Logo from '@/Components/Logo.vue';
import MobileTabBar from '@/Components/MobileTabBar.vue';

const page = usePage();
const isClient = computed(() => !!page.props.auth.user && !page.props.auth.isProvider);
</script>

<template>
    <footer class="hidden border-t border-ivt-line bg-ivt-paper-2 font-invita lg:block">
        <div class="mx-auto max-w-[1600px] px-4 pb-8 pt-10 sm:px-6 sm:pb-10 sm:pt-14 lg:px-8">
            <div class="grid grid-cols-2 gap-x-6 gap-y-9 sm:gap-10 lg:grid-cols-[1.4fr_1fr_1fr_1fr]">
                <div class="col-span-2 lg:col-span-1">
                    <Logo />
                    <p class="mt-4 max-w-xs text-sm leading-relaxed text-ivt-ink-soft">
                        Platforma de anunțuri pentru furnizori de servicii destinate evenimentelor — nunți, botezuri, aniversări și evenimente corporate.
                    </p>
                </div>

                <div>
                    <h5 class="text-[13px] font-semibold uppercase tracking-wider text-primary">Platformă</h5>
                    <ul class="mt-4 space-y-2.5">
                        <li><Link :href="route('categories.index')" class="text-sm text-ivt-ink-soft transition-colors hover:text-ivt-ink">Categorii</Link></li>
                        <li><Link :href="route('articles.index')" class="text-sm text-ivt-ink-soft transition-colors hover:text-ivt-ink">Ghiduri</Link></li>
                        <li><Link :href="route('listings.index')" class="text-sm text-ivt-ink-soft transition-colors hover:text-ivt-ink">Furnizori</Link></li>
                        <li><Link :href="route('quote-requests.browse')" class="text-sm text-ivt-ink-soft transition-colors hover:text-ivt-ink">Cereri de ofertă</Link></li>
                        <li v-if="!isClient"><Link :href="route('subscriptions.index')" class="text-sm text-ivt-ink-soft transition-colors hover:text-ivt-ink">Abonamente</Link></li>
                    </ul>
                </div>

                <div>
                    <h5 class="text-[13px] font-semibold uppercase tracking-wider text-primary">Furnizori</h5>
                    <ul class="mt-4 space-y-2.5">
                        <li><Link href="/register" class="text-sm text-ivt-ink-soft transition-colors hover:text-ivt-ink">Creează cont</Link></li>
                        <li><a href="/#cum-functioneaza" class="text-sm text-ivt-ink-soft transition-colors hover:text-ivt-ink">Ghid de publicare</a></li>
                        <li><span title="În curând" class="cursor-not-allowed text-sm text-ivt-ink-faint">Statistici &amp; dashboard</span></li>
                    </ul>
                </div>

                <div class="col-span-2 sm:col-span-1">
                    <h5 class="text-[13px] font-semibold uppercase tracking-wider text-primary">Companie</h5>
                    <ul class="mt-4 space-y-2.5">
                        <li><a href="/#despre" class="text-sm text-ivt-ink-soft transition-colors hover:text-ivt-ink">Despre noi</a></li>
                        <li><a href="mailto:contact@eventhub.ro" class="text-sm text-ivt-ink-soft transition-colors hover:text-ivt-ink">Contact</a></li>
                        <li><Link :href="route('terms.show')" class="text-sm text-ivt-ink-soft transition-colors hover:text-ivt-ink">Termeni și condiții</Link></li>
                        <li><Link :href="route('policy.show')" class="text-sm text-ivt-ink-soft transition-colors hover:text-ivt-ink">Confidențialitate</Link></li>
                    </ul>
                </div>
            </div>

            <div class="mt-10 flex flex-wrap items-center justify-between gap-3 border-t sm:mt-14 border-ivt-line pt-6 text-[12.5px] text-ivt-ink-faint">
                <span>&copy; {{ new Date().getFullYear() }} EventsHub. Toate drepturile rezervate.</span>
                <span>Platforma nu intermediază rezervări sau plăți între client și furnizor.</span>
            </div>
        </div>
    </footer>

    <MobileTabBar />
</template>
