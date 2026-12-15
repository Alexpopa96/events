<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { IconCaretUpDown, IconUserCircle, IconSignOut, IconBell, IconBellOff } from '@/icons';
import { usePushNotifications } from '@/Composables/usePushNotifications';

// Sits at the bottom of the sidebar and of the mobile drawer; opens upward.
const page = usePage();
const open = ref(false);

const push = usePushNotifications();
push.checkStatus();

const nav = computed(() => page.props.providerNav);

const logout = () => router.post(route('logout'));

const initials = (name) => (name || '')
    .split(' ')
    .filter((part) => /^[\p{L}\p{N}]/u.test(part))
    .map((part) => part[0])
    .slice(0, 2)
    .join('')
    .toUpperCase();
</script>

<template>
    <div class="relative pt-3 mt-3 border-t border-ivt-line">
        <button
            type="button"
            @click="open = !open"
            class="flex w-full items-center gap-3 rounded-2xl p-2 transition-colors duration-200 hover:bg-ivt-paper-2"
            aria-haspopup="menu"
            :aria-expanded="open"
        >
            <span class="w-10 h-10 rounded-full bg-primary text-white flex items-center justify-center text-xs font-semibold flex-none shadow-md shadow-primary/25">
                {{ initials(page.props.auth.user.name) }}
            </span>
            <span class="min-w-0 text-left flex-1">
                <span class="block text-sm font-medium text-ivt-ink truncate">{{ page.props.auth.user.name }}</span>
                <span class="block text-xs text-ivt-ink-soft truncate">{{ page.props.auth.user.email }}</span>
            </span>
            <IconCaretUpDown class="w-4 h-4 text-ivt-ink-soft flex-none" />
        </button>

        <div v-if="open" class="fixed inset-0 z-30" @click="open = false"></div>

        <transition
            enter-active-class="transition ease-out duration-150"
            enter-from-class="opacity-0 translate-y-1"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition ease-in duration-100"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="open"
                role="menu"
                class="absolute bottom-full left-0 right-0 z-40 mb-2 bg-white border border-ivt-line rounded-2xl shadow-[0_12px_32px_-8px_rgba(11,16,32,0.2)] p-1.5"
            >
                <Link
                    :href="route('profile.show')"
                    class="flex items-center gap-2 px-3 py-2 rounded-xl text-sm text-ivt-ink-soft hover:bg-ivt-paper hover:text-ivt-ink transition"
                    @click="open = false"
                >
                    <IconUserCircle class="w-4 h-4" /> Contul meu
                </Link>
                <button
                    v-if="push.supported && push.status.value !== 'unsupported' && push.status.value !== 'denied'"
                    type="button"
                    :disabled="push.status.value === 'loading'"
                    class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-sm text-ivt-ink-soft transition hover:bg-ivt-paper hover:text-ivt-ink disabled:opacity-50"
                    @click="push.status.value === 'subscribed' ? push.unsubscribe() : push.subscribe()"
                >
                    <IconBellOff v-if="push.status.value === 'subscribed'" class="h-4 w-4" />
                    <IconBell v-else class="h-4 w-4" />
                    {{ push.status.value === 'subscribed' ? 'Dezactivează notificările push' : 'Activează notificările push' }}
                </button>
                <button
                    type="button"
                    @click="logout"
                    class="w-full flex items-center gap-2 px-3 py-2 rounded-xl text-sm text-danger-600 hover:bg-danger-50 transition"
                >
                    <IconSignOut class="w-4 h-4" /> Deconectare
                </button>
            </div>
        </transition>
    </div>
</template>
