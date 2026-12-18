<script setup>
/* The apps a link can be sent through, where the device's own share sheet is not available. */
import { computed, ref } from 'vue';
import Sheet from '@/Components/Planning/Sheet.vue';
import { copyText } from '@/Composables/useShareLink';
import { IconCheck } from '@/icons';

const props = defineProps({
    title: { type: String, required: true },
    text: { type: String, required: true },
    url: { type: String, required: true },
    // When known, WhatsApp and SMS open straight on this number.
    phone: { type: String, default: '' },
});
const emit = defineEmits(['close']);

const apps = computed(() => {
    const message = encodeURIComponent(`${props.text}\n${props.url}`);
    const url = encodeURIComponent(props.url);
    // wa.me wants the number without the plus; Romanian national numbers get the country code.
    const digits = (props.phone || '').replace(/\D/g, '').replace(/^00/, '').replace(/^0/, '40');

    return [
        { name: 'WhatsApp', short: 'W', color: '#25D366', href: `https://wa.me/${digits}?text=${message}` },
        { name: 'Telegram', short: 'T', color: '#229ED9', href: `https://t.me/share/url?url=${url}&text=${encodeURIComponent(props.text)}` },
        { name: 'Viber', short: 'V', color: '#7360F2', href: `viber://forward?text=${message}` },
        { name: 'SMS', short: 'SMS', color: '#34C759', href: `sms:${digits ? `+${digits}` : ''}?&body=${message}` },
        { name: 'Email', short: '@', color: '#0B1020', href: `mailto:?subject=${encodeURIComponent(props.title)}&body=${message}` },
    ];
});

const copied = ref(false);
const copy = async () => { copied.value = await copyText(props.url); };
</script>

<template>
    <Sheet title="Trimite prin" @close="emit('close')">
        <ul class="grid grid-cols-3 gap-3">
            <li v-for="app in apps" :key="app.name">
                <a :href="app.href" :target="app.href.startsWith('http') ? '_blank' : undefined" rel="noopener" class="pressable flex flex-col items-center gap-2 text-[12.5px] font-bold">
                    <span class="flex h-14 w-14 items-center justify-center rounded-2xl text-[16px] font-extrabold text-white" :style="{ backgroundColor: app.color }" aria-hidden="true">{{ app.short }}</span>
                    {{ app.name }}
                </a>
            </li>
            <li>
                <button type="button" class="pressable flex w-full flex-col items-center gap-2 text-[12.5px] font-bold" @click="copy">
                    <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-primary/10 text-primary">
                        <IconCheck v-if="copied" class="h-6 w-6" />
                        <span v-else class="text-[20px]" aria-hidden="true">⧉</span>
                    </span>
                    {{ copied ? 'Copiat' : 'Copiază' }}
                </button>
            </li>
        </ul>
        <p class="mt-4 select-all break-all rounded-2xl bg-ivt-paper-2 px-3 py-2.5 text-[12px] text-ivt-ink-soft">{{ url }}</p>
    </Sheet>
</template>
