<script setup>
import { computed, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import { IconMapPin, IconPlus, IconX, IconLock } from '@/icons';
import CountyLocalitySelect from '@/Components/CountyLocalitySelect.vue';
import InputError from '@/Components/InputError.vue';
import SearchableSelectModal from '@/Components/SearchableSelectModal.vue';
import Switcher from '@/Components/Switcher.vue';

const props = defineProps({
    form: Object,
    counties: { type: Array, default: () => [] },
    // What the plan allows: max counties (the home one included, null for no limit) and its name.
    serviceArea: { type: Object, default: () => ({ max: null, plan_name: null }) },
    heading: { type: Boolean, default: true },
    bordered: { type: Boolean, default: false },
});

const sectionHeadingClass = 'flex items-center gap-2 text-sm font-semibold text-ivt-ink mb-5';
const iconWrapClass = 'w-7 h-7 rounded-full bg-ivt-paper-2 text-primary flex items-center justify-center flex-none';

const pickerOpen = ref(false);

const limited = computed(() => props.serviceArea.max !== null);
const extraCounties = computed(() => props.form.service_county_ids
    .map((id) => props.counties.find((county) => county.id === id))
    .filter(Boolean));
const used = computed(() => extraCounties.value.length + (props.form.county_id ? 1 : 0));
const limitReached = computed(() => limited.value && used.value >= props.serviceArea.max);

// Counties still to pick: not the home county, not already added.
const available = computed(() => props.counties.filter((county) => county.id !== props.form.county_id && !props.form.service_county_ids.includes(county.id)));

const addCounty = (id) => {
    pickerOpen.value = false;
    if (!props.form.service_county_ids.includes(id)) props.form.service_county_ids = [...props.form.service_county_ids, id];
};
const removeCounty = (id) => {
    props.form.service_county_ids = props.form.service_county_ids.filter((countyId) => countyId !== id);
};

// A county that becomes the home one is no longer an extra.
watch(() => props.form.county_id, (id) => removeCounty(id));
</script>

<template>
    <section :class="bordered && 'pt-6 border-t border-ivt-line'">
        <h3 v-if="heading" :class="sectionHeadingClass">
            <span :class="iconWrapClass"><IconMapPin class="w-4 h-4" /></span>
            Locație
        </h3>

        <CountyLocalitySelect
            v-model:county-id="form.county_id"
            v-model:locality-id="form.locality_id"
            :counties="counties"
            theme="brand"
            :county-error="form.errors.county_id"
            :locality-error="form.errors.locality_id"
        />

        <div class="mt-6 border-t border-ivt-line pt-6">
            <p class="text-sm font-semibold text-ivt-ink">Lucrezi și în alte județe?</p>
            <p class="mt-1 text-sm leading-relaxed text-ivt-ink-soft">
                Apari și în căutările din județele pe care le adaugi, după anunțurile din județul de bază.
                <template v-if="limited">
                    Planul {{ serviceArea.plan_name }} include {{ serviceArea.max }} {{ serviceArea.max === 1 ? 'județ' : 'județe' }}, cel de bază inclus.
                </template>
            </p>

            <div class="mt-4 flex items-start justify-between gap-4">
                <div>
                    <p class="text-sm font-medium text-ivt-ink">Toată țara</p>
                    <p class="mt-0.5 text-xs text-ivt-ink-soft">Mă deplasez oriunde, deci apar în toate județele.</p>
                </div>
                <Switcher v-if="!limited" v-model="form.serves_nationwide" aria-label="Servesc toată țara" />
                <Link v-else :href="route('provider.subscription.index')" class="flex flex-none items-center gap-1.5 text-xs font-semibold text-primary underline">
                    <IconLock class="h-4 w-4" />
                    Alege un plan superior
                </Link>
            </div>
            <InputError class="mt-1.5" :message="form.errors.serves_nationwide" />

            <div v-if="!form.serves_nationwide" class="mt-4">
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        v-for="county in extraCounties"
                        :key="county.id"
                        class="inline-flex items-center gap-1.5 rounded-full bg-ivt-paper-2 py-1.5 pl-3 pr-2 text-sm text-ivt-ink"
                    >
                        {{ county.name }}
                        <button type="button" class="rounded-full p-0.5 text-ivt-ink-soft hover:bg-ivt-paper-3 hover:text-ivt-ink" :aria-label="`Scoate ${county.name}`" @click="removeCounty(county.id)">
                            <IconX class="h-3.5 w-3.5" />
                        </button>
                    </span>

                    <button
                        type="button"
                        :disabled="limitReached"
                        class="inline-flex items-center gap-1.5 rounded-full border border-dashed border-ivt-line px-3 py-1.5 text-sm font-medium text-primary transition-colors hover:border-primary/40 disabled:cursor-not-allowed disabled:text-ivt-ink-soft/60 disabled:hover:border-ivt-line"
                        @click="pickerOpen = true"
                    >
                        <IconPlus class="h-4 w-4" />
                        Adaugă județ
                    </button>
                </div>

                <p v-if="limited" class="mt-2 text-xs" :class="limitReached ? 'text-ivt-ink' : 'text-ivt-ink-soft'">
                    {{ used }} din {{ serviceArea.max }} {{ serviceArea.max === 1 ? 'județ' : 'județe' }} folosite
                    <template v-if="limitReached"> · pentru mai multe, treci la un plan superior</template>
                </p>
                <InputError class="mt-1.5" :message="form.errors.service_county_ids" />
            </div>
        </div>

        <SearchableSelectModal
            :show="pickerOpen"
            title="Adaugă un județ"
            search-placeholder="Caută județul…"
            :options="available"
            theme="brand"
            @select="addCounty"
            @close="pickerOpen = false"
        />
    </section>
</template>
