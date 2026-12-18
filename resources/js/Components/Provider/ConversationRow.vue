<script setup>
import { Link } from '@inertiajs/vue3';
import { IconCheck, IconChecks } from '@/icons';

defineProps({
    conversation: { type: Object, required: true },
    href: { type: String, required: true },
    initials: { type: String, required: true },
    selected: { type: Boolean, default: false },
});
</script>

<template>
    <Link
        :href="href"
        preserve-scroll
        class="relative flex items-start gap-3 px-4 py-3.5 transition-colors duration-150"
        :class="selected ? 'bg-primary/[0.07]' : 'hover:bg-ivt-paper-2/70'"
        :aria-current="selected ? 'true' : undefined"
    >
        <span v-if="selected" class="absolute inset-y-2.5 left-0 w-1 rounded-r-full bg-brand" />

        <span class="relative flex-none">
            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-primary/10 text-sm font-bold text-primary">
                {{ initials }}
            </span>
            <img
                v-if="conversation.listing.cover_url"
                :src="conversation.listing.cover_url"
                alt=""
                class="absolute -bottom-1 -right-1 h-6 w-6 rounded-full object-cover ring-2 ring-white"
            />
        </span>

        <span class="min-w-0 flex-1">
            <span class="flex items-baseline justify-between gap-2">
                <span class="truncate text-[15px] text-ivt-ink lg:text-sm" :class="conversation.unread ? 'font-bold' : 'font-semibold'">
                    {{ conversation.counterpart.name }}
                </span>
                <span class="flex-none text-[11px] tabular-nums" :class="conversation.unread ? 'font-semibold text-primary' : 'text-ivt-ink-faint'">
                    {{ conversation.last_message_at }}
                </span>
            </span>
            <span class="mt-0.5 flex items-center gap-2">
                <span class="line-clamp-1 flex-1 text-sm lg:text-[13px]" :class="conversation.unread ? 'font-medium text-ivt-ink' : 'text-ivt-ink-soft'">
                    <template v-if="conversation.last_message?.mine">
                        <IconChecks v-if="conversation.last_message.seen" class="mr-1 inline h-4 w-4 align-text-bottom text-success-500" aria-label="Citit" role="img" />
                        <IconCheck v-else class="mr-1 inline h-3.5 w-3.5 align-text-bottom" aria-label="Trimis" role="img" />
                    </template>{{ conversation.last_message?.body }}
                </span>
                <span v-if="conversation.unread" class="flex h-[18px] min-w-[18px] flex-none items-center justify-center rounded-full bg-primary px-1 text-[10px] font-bold text-white">
                    {{ conversation.unread > 99 ? '99+' : conversation.unread }}
                </span>
            </span>
            <span class="mt-1.5 inline-block max-w-full truncate rounded-full bg-ivt-paper-2 px-2.5 py-0.5 align-top text-[11px] font-medium text-ivt-ink-soft">
                {{ conversation.listing.title }}
            </span>
        </span>
    </Link>
</template>
