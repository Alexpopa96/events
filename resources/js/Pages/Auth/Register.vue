<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import { IconBuilding, IconEnvelope, IconLock, IconMapPin, IconPhone, IconUser } from '@/icons';
import GuestAuthLayout from '@/Layouts/GuestAuthLayout.vue';
import IconField from '@/Components/Auth/IconField.vue';
import InputError from '@/Components/InputError.vue';
import CountyLocalitySelect from '@/Components/CountyLocalitySelect.vue';

defineProps({
    counties: { type: Array, required: true },
});

const form = useForm({
    name: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
    cui: '',
    company_name: '',
    address: '',
    county_id: null,
    locality_id: null,
    terms: false,
});

const anafStatus = ref('idle'); // idle | loading | success | error
const anafMessage = ref('');
const anafCheckedCui = ref(null);

const verifyCui = async () => {
    const cui = form.cui.trim();

    if (!cui) {
        return;
    }

    anafStatus.value = 'loading';
    anafMessage.value = '';

    try {
        const { data } = await axios.post(route('register.anaf-lookup'), { cui });

        form.company_name = data.denumire ?? form.company_name;
        form.address = data.address ?? form.address;
        form.county_id = data.county?.id ?? null;
        form.locality_id = data.locality?.id ?? null;

        anafStatus.value = 'success';
        anafCheckedCui.value = cui;
        const missing = !data.county ? 'județul și localitatea' : !data.locality ? 'localitatea' : null;
        anafMessage.value = missing
            ? `Firmă găsită: ${data.denumire}. Alege manual ${missing}.`
            : `Firmă găsită: ${data.denumire}.`;
    } catch (error) {
        anafStatus.value = 'error';
        anafCheckedCui.value = null;
        anafMessage.value = error.response?.data?.message ?? 'Nu am putut valida CUI-ul la ANAF.';
    }
};

// Enter in a field must not create the account; only the button does (buttons and links keep Enter).
const blockEnterSubmit = (event) => {
    if (event.target.tagName === 'INPUT') event.preventDefault();
};

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="Creare cont firmă" />

    <GuestAuthLayout
        immersive
        back-href="/login"
        title="Creează cont firmă"
        subtitle="Publică-ți serviciile și primește cereri de ofertă direct de la clienți."
        max-width="max-w-xl"
    >
        <form @submit.prevent="submit" @keydown.enter="blockEnterSubmit" class="space-y-4">
            <div>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-ivt-ink-faint">
                        <IconBuilding class="h-5 w-5" />
                    </span>
                    <input
                        id="cui"
                        v-model="form.cui"
                        type="text"
                        inputmode="numeric"
                        autofocus
                        placeholder="CUI firmă (ex: RO12345678)"
                        class="w-full rounded-full border border-ivt-line bg-white py-3 pl-11 pr-28 text-sm max-sm:h-14 max-sm:rounded-2xl max-sm:border-transparent max-sm:pl-12 max-sm:pr-28 max-sm:text-base max-sm:shadow-[0_10px_30px_-12px_rgba(20,0,80,0.5)] max-sm:focus:ring-4 max-sm:focus:ring-white/30 text-ivt-ink placeholder:text-ivt-ink-faint transition-all duration-150 focus:border-ivt-blue focus:outline-none focus:ring-2 focus:ring-ivt-blue/20"
                        :class="{ 'border-danger-400 focus:border-danger-400 focus:ring-danger-400/20': form.errors.cui || anafStatus === 'error' }"
                        @blur="verifyCui"
                        @keydown.enter.prevent="verifyCui"
                    />
                    <button
                        type="button"
                        :disabled="anafStatus === 'loading' || !form.cui.trim()"
                        class="absolute inset-y-1.5 right-1.5 flex-none rounded-full max-sm:rounded-xl max-sm:bg-primary bg-ivt-ink px-4 text-xs font-semibold text-ivt-paper transition-all duration-150 hover:bg-ivt-ink-2 disabled:cursor-not-allowed disabled:opacity-60"
                        @click="verifyCui"
                    >
                        {{ anafStatus === 'loading' ? 'Se verifică…' : 'Verifică' }}
                    </button>
                </div>
                <p v-if="anafStatus === 'success'" class="mt-1.5 px-4 text-sm text-ivt-teal max-sm:mx-0 max-sm:rounded-lg max-sm:bg-white/90 max-sm:px-3 max-sm:py-1">{{ anafMessage }}</p>
                <p v-else-if="anafStatus === 'error'" class="mt-1.5 px-4 text-sm text-danger-600 max-sm:rounded-lg max-sm:bg-white/90 max-sm:px-3 max-sm:py-1">{{ anafMessage }}</p>
                <InputError class="mt-1.5 px-4 max-sm:rounded-lg max-sm:bg-white/90 max-sm:px-3 max-sm:py-1" :message="form.errors.cui" />
            </div>

            <div class="grid grid-cols-1 gap-4">
                <IconField
                glass
                    id="company_name"
                    v-model="form.company_name"
                    type="text"
                    :icon="IconBuilding"
                    placeholder="Denumire firmă (automat)"
                    :error="form.errors.company_name"
                    readonly
                />

                <IconField
                glass
                    id="address"
                    v-model="form.address"
                    type="text"
                    :icon="IconMapPin"
                    placeholder="Adresă (automat)"
                    :error="form.errors.address"
                    readonly
                />
            </div>

            <CountyLocalitySelect
                glass
                v-model:county-id="form.county_id"
                v-model:locality-id="form.locality_id"
                :counties="counties"
                :county-error="form.errors.county_id"
                :locality-error="form.errors.locality_id"
            />

            <IconField
                glass
                id="name"
                v-model="form.name"
                type="text"
                :icon="IconUser"
                autocomplete="name"
                placeholder="Persoană de contact"
                :error="form.errors.name"
            />

            <IconField
                glass
                id="email"
                v-model="form.email"
                type="email"
                :icon="IconEnvelope"
                autocomplete="username"
                placeholder="Adresă de email"
                :error="form.errors.email"
            />

            <IconField
                glass
                id="phone"
                v-model="form.phone"
                type="tel"
                :icon="IconPhone"
                autocomplete="tel"
                placeholder="Telefon (ex. 0722 123 456)"
                :error="form.errors.phone"
            />

            <IconField
                glass
                id="password"
                v-model="form.password"
                type="password"
                :icon="IconLock"
                autocomplete="new-password"
                placeholder="Parolă"
                :error="form.errors.password"
            />

            <IconField
                glass
                id="password_confirmation"
                v-model="form.password_confirmation"
                type="password"
                :icon="IconLock"
                autocomplete="new-password"
                placeholder="Confirmă parola"
                :error="form.errors.password_confirmation"
            />

            <div v-if="$page.props.jetstream?.hasTermsAndPrivacyPolicyFeature">
                <label class="flex items-start gap-2.5 px-1 text-sm text-ivt-ink-soft max-sm:text-white/80 cursor-pointer select-none">
                    <input
                        v-model="form.terms"
                        type="checkbox"
                        class="mt-0.5 rounded border-ivt-line text-primary focus:ring-primary/30"
                    />
                    <span>
                        Sunt de acord cu <span class="font-semibold text-ivt-ink max-sm:text-white">Termenii și Condițiile</span>
                        și <span class="font-semibold text-ivt-ink max-sm:text-white">Politica de Confidențialitate</span>
                    </span>
                </label>
                <InputError class="mt-1.5 px-4 max-sm:rounded-lg max-sm:bg-white/90 max-sm:px-3 max-sm:py-1" :message="form.errors.terms" />
            </div>

            <button
                type="submit"
                :disabled="form.processing || anafCheckedCui !== form.cui.trim()"
                class="w-full rounded-full bg-gradient-to-b from-primary-bright to-primary px-4 py-3 text-sm font-semibold max-sm:h-14 max-sm:rounded-2xl max-sm:text-base max-sm:bg-none max-sm:bg-white max-sm:text-primary max-sm:shadow-[0_14px_30px_-10px_rgba(0,0,0,0.45)] max-sm:active:scale-[0.98] text-ivt-paper max-sm:!text-primary transition-all duration-200 hover:-translate-y-0.5 hover:shadow-[0_14px_28px_-12px_rgba(90,24,214,0.4)] active:translate-y-0 focus:outline-none focus:ring-2 focus:ring-primary/30 disabled:cursor-not-allowed disabled:opacity-60 disabled:hover:translate-y-0"
            >
                Creează cont firmă
            </button>
            <p v-if="anafCheckedCui !== form.cui.trim()" class="text-center text-xs text-ivt-ink-faint max-sm:text-white/70">
                Verifică CUI-ul firmei pentru a continua.
            </p>
        </form>

        <p class="mt-6 text-center text-sm text-ivt-ink-soft max-sm:text-white/80">
            Ai deja un cont?
            <Link href="/login" class="font-semibold text-primary max-sm:text-white transition-colors duration-150 hover:text-primary-bright">
                Conectează-te
            </Link>
        </p>

        <p class="mt-4 text-center text-xs text-ivt-ink-faint max-sm:text-white/60 max-sm:pb-2">
            Cauți furnizori pentru evenimentul tău?
            <Link href="/register/client" class="font-semibold text-primary max-sm:text-white transition-colors duration-150 hover:text-primary-bright">
                Creează cont client
            </Link>
        </p>
    </GuestAuthLayout>
</template>
