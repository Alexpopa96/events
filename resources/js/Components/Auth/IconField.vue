<script setup>
import { computed, ref } from 'vue';
import { IconEye, IconEyeOff } from '@/icons';
import InputError from '@/Components/InputError.vue';

const props = defineProps({
    id: { type: String, required: true },
    icon: { type: [Object, Function], required: true },
    type: { type: String, default: 'text' },
    placeholder: { type: String, default: '' },
    autocomplete: { type: String, default: 'off' },
    autofocus: { type: Boolean, default: false },
    inputmode: { type: String, default: undefined },
    error: { type: String, default: '' },
    readonly: { type: Boolean, default: false },
    glass: { type: Boolean, default: false },
});

const modelValue = defineModel({ type: String, default: '' });

const showPassword = ref(false);

const resolvedType = computed(() => {
    if (props.type !== 'password') {
        return props.type;
    }

    return showPassword.value ? 'text' : 'password';
});
</script>

<template>
    <div>
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-4 flex max-sm:left-4 items-center text-ivt-ink-faint">
                <component :is="icon" class="h-5 w-5" />
            </span>

            <input
                :id="id"
                v-model="modelValue"
                :type="resolvedType"
                :placeholder="placeholder"
                :autocomplete="autocomplete"
                :autofocus="autofocus"
                :inputmode="inputmode"
                :readonly="readonly"
                :tabindex="readonly ? -1 : undefined"
                class="w-full rounded-full border border-ivt-line bg-white py-3 pl-11 pr-4 text-sm peer max-sm:h-16 max-sm:rounded-2xl max-sm:border-ivt-line/70 max-sm:shadow-sm max-sm:pl-12 max-sm:pt-5 max-sm:pb-1 max-sm:text-base max-sm:font-medium max-sm:placeholder:text-transparent text-ivt-ink placeholder:text-ivt-ink-faint transition-all duration-150 focus:border-ivt-blue focus:outline-none focus:ring-2 focus:ring-ivt-blue/20"
                :class="[
                    type === 'password' ? 'pr-11' : 'pr-4',
                    { 'border-danger-400 focus:border-danger-400 focus:ring-danger-400/20': error },
                    { 'max-sm:!border-transparent max-sm:!bg-white max-sm:!text-ivt-ink max-sm:placeholder:!text-transparent max-sm:!shadow-[0_10px_30px_-12px_rgba(20,0,80,0.5)] max-sm:focus:!ring-4 max-sm:focus:!ring-white/30': glass },
                    { 'cursor-default bg-ivt-paper-2 text-ivt-ink-soft focus:bg-ivt-paper-2 focus:ring-0': readonly },
                ]"
            />

            <!-- Phones: floating label (the placeholder doubles as the label). -->
            <span
                class="pointer-events-none absolute left-12 top-1/2 origin-left -translate-y-1/2 truncate text-base text-ivt-ink-faint transition-all duration-150 sm:hidden peer-focus:top-3 peer-focus:translate-y-0 peer-focus:text-[11px] peer-focus:font-semibold peer-focus:text-primary peer-[:not(:placeholder-shown)]:top-3 peer-[:not(:placeholder-shown)]:translate-y-0 peer-[:not(:placeholder-shown)]:text-[11px] peer-[:not(:placeholder-shown)]:font-semibold"
                :class="type === 'password' ? 'max-w-[calc(100%-6rem)]' : 'max-w-[calc(100%-4rem)]'"
            >{{ placeholder }}</span>

            <button
                v-if="type === 'password'"
                type="button"
                class="absolute inset-y-0 right-0 flex w-12 items-center justify-center text-ivt-ink-faint transition-colors duration-150 hover:text-ivt-ink"
                :class="{ 'max-sm:!text-primary/70': glass }"
                tabindex="-1"
                @click="showPassword = !showPassword"
            >
                <IconEyeOff v-if="showPassword" class="h-5 w-5" />
                <IconEye v-else class="h-5 w-5" />
            </button>
        </div>
        <InputError class="mt-1.5 px-4" :class="{ 'max-sm:rounded-lg max-sm:bg-white/90 max-sm:px-3 max-sm:py-1': glass }" :message="error" />
    </div>
</template>
