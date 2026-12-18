<script setup>
import { computed, defineEmits, ref, watch } from 'vue';
import axios from 'axios';
import { IconCaretDown } from '@/icons';
import InputError from '@/Components/InputError.vue';
import SearchableSelectModal from '@/Components/SearchableSelectModal.vue';

const emit = defineEmits(['update:countyId', 'update:localityId']);

const props = defineProps({
    counties: { type: Array, required: true },
    // When provided, the component will display these values and update them
    // when the user makes a selection. Comes from the Inertia form.
    countyId: { type: [Number, String], default: null },
    localityId: { type: [Number, String], default: null },
    countyError: { type: String, default: '' },
    localityError: { type: String, default: '' },
    disabled: { type: Boolean, default: false },
    // 'ivt' = public site palette, 'brand' = provider dashboard palette.
    theme: { type: String, default: 'ivt' },
    // Extra classes for both trigger buttons (page-specific field styling).
    buttonClass: { type: String, default: '' },
    // Phone-only styling for forms shown over the immersive gradient (login/register).
    glass: { type: Boolean, default: false },
});

// Derived values from the external props - display the county/locality name
// when ANAF lookup has been performed (countyId/localityId are set from ANAF data)
const selectedCountyName = computed(() => {
    if (!props.countyId || !props.counties) return '';
    return props.counties.find((county) => county.id === props.countyId)?.name ?? '';
});

const selectedLocalityName = computed(() => {
    if (!props.localityId) return '';
    return localities.value.find((locality) => locality.id === props.localityId)?.name ?? '';
});

// Trigger theme classes
const triggerThemes = {
    ivt: {
        base: 'border-ivt-line bg-white text-ivt-ink hover:border-ivt-blue/60 focus:border-ivt-blue focus:ring-ivt-blue/20',
        placeholder: 'text-ivt-ink-faint',
        chevron: 'text-ivt-ink-faint',
        label: 'text-ivt-ink',
    },
    brand: {
        base: 'border-ivt-line bg-white text-ivt-ink shadow-sm shadow-ivt-ink/5 hover:border-primary/40 focus:border-primary focus:ring-primary/10',
        placeholder: 'text-ivt-ink-soft/60',
        chevron: 'text-ivt-ink-soft',
        label: 'text-ivt-ink',
    },
};

const trigger = computed(() => {
    const themeValue = props.theme || 'ivt';
    return triggerThemes[themeValue] ?? triggerThemes.ivt;
});

const triggerClasses = computed(() => [
    'flex w-full items-center justify-between gap-2 border px-4 text-left text-sm transition-all duration-150 focus:outline-none disabled:opacity-60 disabled:cursor-not-allowed',
    // The provider area uses the same rounded-xl fields as every other form; the public site keeps pills.
    props.theme === 'brand' ? 'rounded-xl py-3 focus:ring-4' : 'rounded-full py-3 focus:ring-2',
    props.glass ? 'max-sm:h-14 max-sm:rounded-2xl max-sm:border-transparent max-sm:text-base max-sm:shadow-[0_10px_30px_-12px_rgba(20,0,80,0.5)]' : '',
]);

function selectCounty(id) {
    countyModalOpen.value = false;
    if (id === props.countyId) return;
    openLocalityAfterLoad.value = true;
    // Emit update to parent component
    emit('update:countyId', id);
}

function selectLocality(id) {
    // Emit update to parent component
    emit('update:localityId', id);
    localityModalOpen.value = false;
}

// Observed localities (fetched when user selects a county)
const localities = ref([]);
const loadingLocalities = ref(false);

// Modal state
const countyModalOpen = ref(false);
const localityModalOpen = ref(false);
// Set when the user picks a county so the locality picker opens right after
// its options finish loading, instead of making them click a second time.
const openLocalityAfterLoad = ref(false);

// Load localities when the county prop changes (from ANAF or user selection)
watch(() => props.countyId, async (countyId) => {
    if (!countyId) {
        localities.value = [];
        return;
    }

    loadingLocalities.value = true;
    try {
        const { data } = await axios.get('/localitati', { params: { judet_id: countyId } });
        localities.value = data;
    } catch (error) {
        localities.value = [];
    } finally {
        loadingLocalities.value = false;
    }

    // Drop a locality left over from the previously selected county.
    if (props.localityId && !localities.value.some((locality) => locality.id === props.localityId)) {
        emit('update:localityId', null);
    }

    if (openLocalityAfterLoad.value) {
        localityModalOpen.value = true;
    }
    openLocalityAfterLoad.value = false;
}, { immediate: true });
</script>

<template>
    <div class="grid gap-4" :class="theme === 'brand' ? 'grid-cols-1 sm:grid-cols-2' : 'grid-cols-2'">
        <div>
            <label for="county_id" class="block text-sm font-medium mb-1.5" :class="[trigger.label, { 'max-sm:text-white/90': glass }]">Județ</label>
            <button
                id="county_id"
                type="button"
                aria-haspopup="dialog"
                :disabled="disabled"
                :class="[triggerClasses, trigger.base, buttonClass, { 'border-danger-400 focus:border-danger-400 focus:ring-danger-400/20': countyError }]"
                @click="countyModalOpen = true"
            >
                <span class="truncate" :class="selectedCountyName ? '' : trigger.placeholder">{{ selectedCountyName || 'Alege județul' }}</span>
                <IconCaretDown class="h-4 w-4 shrink-0" :class="trigger.chevron" />
            </button>
            <InputError class="mt-1.5" :class="{ 'max-sm:rounded-lg max-sm:bg-white/90 max-sm:px-3 max-sm:py-1': glass }" :message="countyError" />
        </div>

        <div>
            <label for="locality_id" class="block text-sm font-medium mb-1.5" :class="[trigger.label, { 'max-sm:text-white/90': glass }]">Localitate</label>
            <button
                id="locality_id"
                type="button"
                aria-haspopup="dialog"
                :disabled="disabled || !props.countyId || loadingLocalities"
                :class="[triggerClasses, trigger.base, buttonClass, { 'border-danger-400 focus:border-danger-400 focus:ring-danger-400/20': localityError }]"
                @click="localityModalOpen = true"
            >
                <span class="truncate" :class="selectedLocalityName ? '' : trigger.placeholder">
                    {{ loadingLocalities ? 'Se încarcă…' : (selectedLocalityName || 'Alege localitatea') }}
                </span>
                <IconCaretDown class="h-4 w-4 shrink-0" :class="trigger.chevron" />
            </button>
            <InputError class="mt-1.5" :class="{ 'max-sm:rounded-lg max-sm:bg-white/90 max-sm:px-3 max-sm:py-1': glass }" :message="localityError" />
        </div>
    </div>

    <SearchableSelectModal
        :show="countyModalOpen"
        title="Alege județul"
        search-placeholder="Caută județul…"
        :options="counties"
        :model-value="countyId"
        :theme="theme"
        @select="selectCounty"
        @close="countyModalOpen = false"
    />

    <SearchableSelectModal
        :show="localityModalOpen"
        :title="selectedCountyName ? `Alege localitatea — ${selectedCountyName}` : 'Alege localitatea'"
        search-placeholder="Caută localitatea…"
        :options="localities"
        :model-value="localityId"
        :theme="theme"
        :loading="loadingLocalities"
        @select="selectLocality"
        @close="localityModalOpen = false"
    />
</template>

<style scoped>
/* Style adjustments for the modal trigger buttons */
.truncate {
    max-width: 200px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.modal-pop {
    animation: modal-pop 220ms cubic-bezier(0.16, 1, 0.3, 1);
}

@keyframes modal-pop {
    from {
        opacity: 0;
        transform: translateY(-14px) scale(0.97);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}
</style>