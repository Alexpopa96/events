<script setup>
import { computed, ref } from 'vue';
import { IconCheck, IconTag } from '@/icons';
import { categoryIcon } from '@/Composables/useCategoryIcon';
import { fieldClass, fieldErrorClass } from '@/Composables/useFieldClasses';
import Field from '@/Components/Provider/Field.vue';
import RichTextEditor from '@/Components/RichTextEditor.vue';

const props = defineProps({
    form: Object,
    categories: Array,
    eventTypes: { type: Array, default: () => [] },
    heading: { type: Boolean, default: true },
    bordered: { type: Boolean, default: false },
});

const childrenOf = (parentId) => props.categories.filter((c) => c.parent_id === parentId);
const parentCategories = computed(() => props.categories.filter((c) => !c.parent_id));
const groupedParents = computed(() => parentCategories.value.filter((p) => childrenOf(p.id).length > 0));
const standaloneCategories = computed(() => parentCategories.value.filter((p) => childrenOf(p.id).length === 0));

const sectionHeadingClass = 'flex items-center gap-2 text-sm font-semibold text-ivt-ink mb-5';
const iconWrapClass = 'w-7 h-7 rounded-full bg-ivt-paper-2 text-primary flex items-center justify-center flex-none';

const selected = (category) => props.form.category_id === category.id;

const proposing = ref(!!props.form.new_category);
const statusSuffix = { pending: ' · în aprobare', rejected: ' · respinsă' };

const choose = (category) => {
    props.form.category_id = category.id;
    props.form.new_category = '';
    proposing.value = false;
};

// A proposal replaces the chosen category; cancelling it brings the choice back.
let previousCategoryId = '';
const startProposal = () => {
    previousCategoryId = props.form.category_id;
    props.form.category_id = '';
    proposing.value = true;
};
const cancelProposal = () => {
    props.form.category_id = previousCategoryId;
    props.form.new_category = '';
    proposing.value = false;
};

const proposingType = ref(!!props.form.new_event_type);
const cancelTypeProposal = () => {
    props.form.new_event_type = '';
    proposingType.value = false;
};

const eventTypeSelected = (value) => props.form.event_types.includes(value);
const toggleEventType = (value) => {
    props.form.event_types = eventTypeSelected(value)
        ? props.form.event_types.filter((type) => type !== value)
        : [...props.form.event_types, value];
};
</script>

<template>
    <section :class="bordered && 'pt-6 border-t border-ivt-line'">
        <h3 v-if="heading" :class="sectionHeadingClass">
            <span :class="iconWrapClass"><IconTag class="w-4 h-4" /></span>
            Detalii principale
        </h3>

        <div class="space-y-6">
            <Field label="Titlu anunț" for="listing-title" :error="form.errors.title" :count="form.title.length" :max="255" hint="Un titlu clar, cu serviciul și ce îl face special, atrage mai multe cereri.">
                <input
                    id="listing-title"
                    v-model="form.title"
                    type="text"
                    maxlength="255"
                    placeholder="Ex: Pachet foto nuntă — o zi completă"
                    :class="[fieldClass, form.errors.title && fieldErrorClass]"
                />
            </Field>

            <Field label="Categorie" :error="form.errors.new_category || form.errors.category_id">
                <div class="space-y-4">
                    <div v-for="parent in groupedParents" :key="parent.id">
                        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-ivt-ink-soft/70">{{ parent.name }}</p>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="category in childrenOf(parent.id)"
                                :key="category.id"
                                type="button"
                                @click="choose(category)"
                                :aria-pressed="selected(category)"
                                class="inline-flex items-center gap-2 rounded-full border px-3.5 py-2 text-sm transition-all duration-150"
                                :class="selected(category)
                                    ? 'border-primary bg-primary text-white shadow-sm shadow-primary/25'
                                    : 'border-ivt-line bg-white text-ivt-ink-soft shadow-sm shadow-ivt-ink/5 hover:border-primary/40 hover:text-ivt-ink'"
                            >
                                <IconCheck v-if="selected(category)" class="h-4 w-4 flex-none" />
                                <component v-else :is="categoryIcon(category.slug)" class="h-4 w-4 flex-none" />
                                <span class="truncate">{{ category.name }}{{ statusSuffix[category.approval_status] }}</span>
                            </button>
                        </div>
                    </div>

                    <div v-if="standaloneCategories.length">
                        <p v-if="groupedParents.length" class="mb-2 text-xs font-semibold uppercase tracking-wide text-ivt-ink-soft/70">Alte categorii</p>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="category in standaloneCategories"
                                :key="category.id"
                                type="button"
                                @click="choose(category)"
                                :aria-pressed="selected(category)"
                                class="inline-flex items-center gap-2 rounded-full border px-3.5 py-2 text-sm transition-all duration-150"
                                :class="selected(category)
                                    ? 'border-primary bg-primary text-white shadow-sm shadow-primary/25'
                                    : 'border-ivt-line bg-white text-ivt-ink-soft shadow-sm shadow-ivt-ink/5 hover:border-primary/40 hover:text-ivt-ink'"
                            >
                                <IconCheck v-if="selected(category)" class="h-4 w-4 flex-none" />
                                <component v-else :is="categoryIcon(category.slug)" class="h-4 w-4 flex-none" />
                                <span class="truncate">{{ category.name }}{{ statusSuffix[category.approval_status] }}</span>
                            </button>
                        </div>
                    </div>

                    <div v-if="proposing" class="rounded-2xl border border-dashed border-primary/40 bg-primary/5 p-4">
                        <label for="new-category" class="text-sm font-semibold text-ivt-ink">Propune o categorie nouă</label>
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            <input
                                id="new-category"
                                v-model="form.new_category"
                                type="text"
                                maxlength="60"
                                placeholder="Ex: Foc de artificii"
                                :class="[fieldClass, 'min-w-0 flex-1']"
                                @keydown.enter.prevent
                            />
                            <button type="button" class="rounded-full px-3 py-2 text-sm font-medium text-ivt-ink-soft hover:text-ivt-ink" @click="cancelProposal">
                                Renunță
                            </button>
                        </div>
                        <p class="mt-2 text-xs text-ivt-ink-soft">O verificăm înainte să apară pe site. Anunțul poate fi publicat după ce categoria e aprobată.</p>
                    </div>
                    <button v-else type="button" class="text-sm font-semibold text-primary hover:underline" @click="startProposal">
                        Nu găsești categoria? Propune una nouă
                    </button>
                </div>
            </Field>

            <Field v-if="eventTypes.length" label="Tipuri de evenimente" :error="form.errors.new_event_type || form.errors.event_types" optional hint="Alege evenimentele la care oferi serviciul. Dacă nu alegi nimic, anunțul apare la toate tipurile de evenimente.">
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="type in eventTypes"
                        :key="type.value"
                        type="button"
                        @click="toggleEventType(type.value)"
                        :aria-pressed="eventTypeSelected(type.value)"
                        class="inline-flex items-center gap-2 rounded-full border px-3.5 py-2 text-sm transition-all duration-150"
                        :class="eventTypeSelected(type.value)
                            ? 'border-primary bg-primary text-white shadow-sm shadow-primary/25'
                            : 'border-ivt-line bg-white text-ivt-ink-soft shadow-sm shadow-ivt-ink/5 hover:border-primary/40 hover:text-ivt-ink'"
                    >
                        <IconCheck v-if="eventTypeSelected(type.value)" class="h-4 w-4 flex-none" />
                        <span class="truncate">{{ type.label }}{{ type.pending ? ' · în aprobare' : '' }}</span>
                    </button>
                </div>

                <div v-if="proposingType" class="mt-4 rounded-2xl border border-dashed border-primary/40 bg-primary/5 p-4">
                    <label for="new-event-type" class="text-sm font-semibold text-ivt-ink">Propune un tip de eveniment</label>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <input
                            id="new-event-type"
                            v-model="form.new_event_type"
                            type="text"
                            maxlength="60"
                            placeholder="Ex: Majorat"
                            :class="[fieldClass, 'min-w-0 flex-1']"
                            @keydown.enter.prevent
                        />
                        <button type="button" class="rounded-full px-3 py-2 text-sm font-medium text-ivt-ink-soft hover:text-ivt-ink" @click="cancelTypeProposal">
                            Renunță
                        </button>
                    </div>
                    <p class="mt-2 text-xs text-ivt-ink-soft">Îl adăugăm la anunț când salvezi. Apare pe site după aprobare.</p>
                </div>
                <button v-else type="button" class="mt-3 text-sm font-semibold text-primary hover:underline" @click="proposingType = true">
                    Nu găsești evenimentul? Propune unul nou
                </button>
            </Field>

            <Field label="Descriere" :error="form.errors.description" optional hint="Ce include serviciul, cum se desfășoară și de ce să te aleagă clienții.">
                <RichTextEditor
                    v-model="form.description"
                    placeholder="Descrie serviciul oferit, ce include, cum se desfășoară..."
                />
            </Field>
        </div>
    </section>
</template>
