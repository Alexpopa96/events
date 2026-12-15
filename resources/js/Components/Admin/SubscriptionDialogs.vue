<script setup>
import { computed, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import Modal from '@/Components/Modal.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import DatePickerModal from '@/Components/DatePickerModal.vue';
import { fieldClass, fieldErrorClass } from '@/Composables/useFieldClasses';
import SelectInput from '@/Components/SelectInput.vue';

const props = defineProps({
    // { action: 'assign' | 'extend' | 'cancel', providerId, providerName, subscription } or null.
    target: { type: Object, default: null },
    plans: { type: Array, default: () => [] },
});

const emit = defineEmits(['close']);

const form = useForm({ subscription_plan_id: '', ends_at: '' });
const canceling = ref(false);

const isForm = computed(() => ['assign', 'extend'].includes(props.target?.action));

// Kept after closing so the modal doesn't blank out while it fades.
const current = ref(null);

const pad = (value) => String(value).padStart(2, '0');
const toInput = (date) => `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
const tomorrow = new Date();
tomorrow.setDate(tomorrow.getDate() + 1);

const durations = [{ months: 1, label: '1 lună' }, { months: 3, label: '3 luni' }, { months: 12, label: '1 an' }];

// An extension adds on top of the time still left; a new plan starts today.
const endAfter = (months) => {
    const [day, month, year] = (current.value.action === 'extend' && current.value.subscription.ends_at || '').split('.').map(Number);
    const today = new Date();
    const end = year ? new Date(year, month - 1, day) : today;
    const base = end > today ? end : today;
    const result = new Date(base.getFullYear(), base.getMonth() + months, 1);
    // 31 January + 1 month is the last day of February, not early March.
    result.setDate(Math.min(base.getDate(), new Date(result.getFullYear(), result.getMonth() + 1, 0).getDate()));

    return toInput(result);
};

watch(() => props.target, (target) => {
    if (!target) return;

    current.value = target;
    form.reset();
    form.clearErrors();
});

const submit = () => {
    const { action, providerId, subscription } = current.value;
    const url = action === 'assign'
        ? route('administration.subscriptions.store', providerId)
        : route('administration.subscriptions.extend', subscription.id);

    form.post(url, { preserveScroll: true, onSuccess: () => emit('close') });
};

const cancel = () => {
    canceling.value = true;
    router.post(route('administration.subscriptions.cancel', current.value.subscription.id), {}, {
        preserveScroll: true,
        onSuccess: () => emit('close'),
        onFinish: () => (canceling.value = false),
    });
};
</script>

<template>
    <Modal :show="isForm" max-width="md" @close="emit('close')">
        <form v-if="current" class="space-y-4 p-6" @submit.prevent="submit">
            <div>
                <h3 class="font-display text-lg text-ivt-ink">
                    {{ current.action === 'assign' ? 'Atribuie un plan' : 'Prelungește abonamentul' }}
                </h3>
                <p class="mt-1 text-sm text-ivt-ink-soft">
                    {{ current.providerName }}
                    <template v-if="current.action === 'assign' && current.subscription">
                        · planul actual „{{ current.subscription.plan_name }}” va fi anulat
                    </template>
                    <template v-else-if="current.action === 'extend'">
                        · {{ current.subscription.plan_name }}, expiră {{ current.subscription.ends_at ?? 'nedeterminat' }}
                    </template>
                </p>
            </div>

            <SelectInput
                v-if="current.action === 'assign'"
                :key="current.providerId"
                v-model="form.subscription_plan_id"
                label="Plan"
                :error="form.errors.subscription_plan_id"
                required
            >
                <option value="" disabled>Alege planul</option>
                <option v-for="plan in plans" :key="plan.id" :value="plan.id">{{ plan.name }}</option>
            </SelectInput>

            <div>
                <label for="subscription-ends-at" class="mb-1.5 block text-sm font-medium text-ivt-ink">
                    {{ current.action === 'assign' ? 'Expiră la (opțional)' : 'Noua dată de expirare' }}
                </label>
                <DatePickerModal
                    id="subscription-ends-at"
                    :key="`${current.action}-${current.providerId}`"
                    v-model="form.ends_at"
                    :title="current.action === 'assign' ? 'Expiră la' : 'Noua dată de expirare'"
                    :placeholder="current.action === 'assign' ? 'Fără dată de expirare' : 'Alege data'"
                    :min-date="tomorrow"
                    :button-class="[fieldClass, form.errors.ends_at && fieldErrorClass]"
                />
                <p v-if="form.errors.ends_at" class="mt-1.5 text-sm text-danger-600" role="alert">{{ form.errors.ends_at }}</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <button
                    v-for="duration in durations"
                    :key="duration.months"
                    type="button"
                    :aria-pressed="form.ends_at === endAfter(duration.months)"
                    class="rounded-full border px-3 py-1.5 text-xs font-semibold transition-colors"
                    :class="form.ends_at === endAfter(duration.months) ? 'border-primary bg-primary/10 text-primary' : 'border-ivt-line text-ivt-ink-soft hover:border-primary/40'"
                    @click="form.ends_at = endAfter(duration.months)"
                >
                    + {{ duration.label }}
                </button>
            </div>

            <div class="flex justify-end gap-3 pt-1">
                <button type="button" class="rounded-xl px-4 py-2 text-sm font-medium text-ivt-ink-soft hover:bg-ivt-paper" @click="emit('close')">
                    Renunță
                </button>
                <button type="submit" :disabled="form.processing || (current.action === 'extend' && !form.ends_at)" class="rounded-xl bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-bright disabled:opacity-50">
                    {{ form.processing ? 'Se salvează...' : 'Salvează' }}
                </button>
            </div>
        </form>
    </Modal>

    <ConfirmDialog
        :show="target?.action === 'cancel'"
        title="Anulezi abonamentul?"
        :message="current ? `${current.providerName} trece imediat la limitele planului gratuit.` : ''"
        confirm-label="Anulează abonamentul"
        cancel-label="Renunță"
        :processing="canceling"
        @update:show="(value) => !value && emit('close')"
        @confirm="cancel"
    />
</template>
