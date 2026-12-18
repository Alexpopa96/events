<script setup>
import Field from '@/Components/Provider/Field.vue';
import { fieldClass, fieldErrorClass } from '@/Composables/useFieldClasses';

/* Advance at booking: none, a percentage of the price or a fixed sum. Writes form.deposit_type and form.deposit_value. */
const props = defineProps({
    form: { type: Object, required: true },
    hint: { type: String, default: '' },
});

const types = [
    { value: 'none', label: 'Fără avans' },
    { value: 'percent', label: 'Procent' },
    { value: 'fixed', label: 'Sumă fixă' },
];

const choose = (type) => {
    if (props.form.deposit_type === type) return;
    props.form.deposit_type = type;
    props.form.deposit_value = '';
};
</script>

<template>
    <div class="space-y-4">
        <Field label="Avans la rezervare" :error="form.errors.deposit_type" :hint="hint">
            <div class="grid grid-cols-3 gap-1 rounded-full bg-ivt-paper-2 p-1.5 sm:inline-flex" role="radiogroup" aria-label="Avans la rezervare">
                <button
                    v-for="type in types"
                    :key="type.value"
                    type="button"
                    role="radio"
                    :aria-checked="form.deposit_type === type.value"
                    @click="choose(type.value)"
                    class="whitespace-nowrap rounded-full px-4 py-2 text-sm font-medium transition-all duration-150"
                    :class="form.deposit_type === type.value
                        ? 'bg-white text-primary shadow-sm shadow-ivt-ink/10'
                        : 'text-ivt-ink-soft hover:text-ivt-ink'"
                >
                    {{ type.label }}
                </button>
            </div>
        </Field>

        <div v-if="form.deposit_type === 'percent' || form.deposit_type === 'fixed'" class="grid gap-4 sm:grid-cols-2">
            <Field :label="form.deposit_type === 'percent' ? 'Procent din preț' : 'Valoare avans'" for="deposit-value" :error="form.errors.deposit_value">
                <div class="relative">
                    <input id="deposit-value" v-model="form.deposit_value" type="number" min="1" :max="form.deposit_type === 'percent' ? 100 : undefined" step="any" inputmode="decimal" :placeholder="form.deposit_type === 'percent' ? '30' : '500'" :class="[fieldClass, 'pr-14', form.errors.deposit_value && fieldErrorClass]" />
                    <span class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-xs font-semibold text-ivt-ink-soft/60">{{ form.deposit_type === 'percent' ? '%' : 'RON' }}</span>
                </div>
            </Field>
        </div>
    </div>
</template>
