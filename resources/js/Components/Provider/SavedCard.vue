<script setup>
import { ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import Button from '@/Components/Provider/Ui/Button.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { IconCheckCircle, IconLock, IconPlus, IconTrash } from '@/icons';

/* The card used for renewals. Simulated: it is picked from test cards, nothing is typed in. */
const props = defineProps({ card: { type: Object, default: null } });

const testCards = [
    { key: 'visa', brand: 'Visa', last4: '4242', hint: 'plata reușește' },
    { key: 'mastercard', brand: 'Mastercard', last4: '4444', hint: 'plata reușește' },
    { key: 'declined', brand: 'Visa', last4: '0002', hint: 'plata este refuzată' },
];

const page = usePage();
const picking = ref(false);
const busy = ref(false);
const removeOpen = ref(false);

const options = () => ({
    preserveScroll: true,
    onStart: () => { busy.value = true; },
    onFinish: () => { busy.value = false; removeOpen.value = false; },
});

const save = (key) => router.post(route('provider.subscription.card.store'), { card: key }, { ...options(), onSuccess: () => { picking.value = false; } });
const toggle = () => router.patch(route('provider.subscription.card.update'), { auto_renew: !props.card.auto_renew }, options());
const remove = () => router.delete(route('provider.subscription.card.destroy'), options());
const renew = () => router.post(route('provider.subscription.card.renew'), {}, options());
</script>

<template>
    <section class="rounded-3xl bg-white p-5 shadow-md shadow-ivt-ink/10 ring-1 ring-ivt-ink/10 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-display text-lg text-ivt-ink">Card pentru plată recurentă</h3>
                <p class="text-sm text-ivt-ink-soft">Abonamentul se reînnoiește singur la final de perioadă.</p>
            </div>
            <span class="rounded-full bg-warning-100 px-3 py-1 text-xs font-semibold text-warning-700">Mod simulat · nu se încasează bani</span>
        </div>

        <div class="mt-5 grid gap-5 md:grid-cols-[18rem_1fr] md:items-center xl:grid-cols-1 2xl:grid-cols-[18rem_1fr]">
            <!-- The card itself -->
            <div v-if="card" class="relative aspect-[1.6/1] w-full max-w-xs overflow-hidden rounded-3xl bg-brand p-5 text-white shadow-lg shadow-primary/30">
                <span class="pointer-events-none absolute -right-8 -top-10 h-36 w-36 rounded-full bg-white/15 blur-xl" aria-hidden="true" />
                <div class="relative flex h-full flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <span class="h-8 w-11 rounded-lg bg-white/30" aria-hidden="true" />
                        <span class="text-lg font-bold italic">{{ card.brand }}</span>
                    </div>
                    <p class="text-xl font-semibold tabular-nums tracking-[0.12em]">•••• •••• •••• {{ card.last4 }}</p>
                    <div class="flex items-center justify-between text-xs text-white/80">
                        <span>Expiră {{ card.expires }}</span>
                        <IconLock class="h-4 w-4" />
                    </div>
                </div>
            </div>
            <button
                v-else
                type="button"
                class="flex aspect-[1.6/1] w-full max-w-xs flex-col items-center justify-center gap-2 rounded-3xl border-2 border-dashed border-primary/30 text-sm font-semibold text-primary transition-colors hover:border-primary hover:bg-primary/5"
                @click="picking = true"
            >
                <IconPlus class="h-6 w-6" /> Adaugă un card
            </button>

            <div class="space-y-4">
                <template v-if="card">
                    <div class="flex items-center justify-between gap-4 rounded-2xl bg-ivt-paper-2/70 px-4 py-3">
                        <div>
                            <p class="text-sm font-semibold text-ivt-ink">Reînnoire automată</p>
                            <p class="text-xs text-ivt-ink-soft">{{ card.auto_renew ? 'Cardul este debitat cu o zi înainte de expirare.' : 'Abonamentul expiră dacă nu îl plătești.' }}</p>
                        </div>
                        <button type="button" role="switch" :aria-checked="card.auto_renew" aria-label="Reînnoire automată" :disabled="busy" class="relative h-7 w-12 flex-none rounded-full transition-colors disabled:opacity-60" :class="card.auto_renew ? 'bg-primary' : 'bg-ivt-paper-3'" @click="toggle">
                            <span class="absolute left-1 top-1 h-5 w-5 rounded-full bg-white shadow transition-transform" :class="card.auto_renew && 'translate-x-5'" />
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <Button variant="outline" size="sm" @click="picking = !picking">Schimbă cardul</Button>
                        <Button variant="soft" size="sm" :disabled="busy || !card.auto_renew" @click="renew">Simulează reînnoirea acum</Button>
                        <button type="button" class="ml-auto inline-flex items-center gap-1.5 text-sm font-semibold text-danger-600 hover:text-danger-700" @click="removeOpen = true">
                            <IconTrash class="h-4 w-4" /> Șterge
                        </button>
                    </div>
                </template>
                <p v-else class="text-sm text-ivt-ink-soft">Nu ai niciun card salvat.</p>

                <p v-if="page.props.errors?.card" class="rounded-xl bg-danger-50 px-3.5 py-2.5 text-sm text-danger-700" role="alert">{{ page.props.errors.card }}</p>
            </div>
        </div>

        <div v-if="picking" class="mt-5 border-t border-ivt-line pt-4">
            <p class="text-sm font-semibold text-ivt-ink">Alege un card de test</p>
            <div class="mt-2 grid gap-2 sm:grid-cols-3">
                <button v-for="test in testCards" :key="test.key" type="button" :disabled="busy" class="rounded-2xl border border-ivt-line px-4 py-3 text-left transition-colors hover:border-primary hover:bg-primary/5 disabled:opacity-60" @click="save(test.key)">
                    <span class="flex items-center gap-1.5 text-sm font-semibold text-ivt-ink"><IconCheckCircle class="h-4 w-4 text-primary" /> {{ test.brand }} •••• {{ test.last4 }}</span>
                    <span class="text-xs text-ivt-ink-soft">{{ test.hint }}</span>
                </button>
            </div>
        </div>

        <ConfirmDialog
            v-model:show="removeOpen"
            title="Ștergi cardul?"
            message="Abonamentul nu se va mai reînnoi automat."
            confirm-label="Șterge cardul"
            :processing="busy"
            @confirm="remove"
        />
    </section>
</template>
