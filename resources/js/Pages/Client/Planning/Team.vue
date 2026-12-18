<script setup>
import { confirmAction } from '@/Composables/useConfirm';
import { router, useForm } from '@inertiajs/vue3';
import Shell from '@/Components/Planning/Shell.vue';

defineProps({
    hasEvent: { type: Boolean, required: true },
    isOwner: { type: Boolean, default: false },
    owner: { type: Object, default: null },
    members: { type: Array, default: () => [] },
    invitations: { type: Array, default: () => [] },
});

const initials = (name) => (name || '?').split(/[\s@.]+/).filter(Boolean).map((part) => part[0]).slice(0, 2).join('').toUpperCase();

const form = useForm({ email: '' });
const invite = () => form.post(route('planning.team.store'), { preserveScroll: true, onSuccess: () => form.reset() });
const accept = (id) => router.post(route('planning.team.accept', id));
const remove = async (id, title, label) => {
    if (await confirmAction({ title, label })) router.delete(route('planning.team.destroy', id), { preserveScroll: true });
};
</script>

<template>
    <Shell title="Echipa" active="team" :has-event="hasEvent">
        <template #hero>
            <p class="text-[13px] text-white/80">Organizați împreună: același checklist, buget, oferte și invitați.</p>
        </template>

        <div v-for="invitation in invitations" :key="invitation.id" class="rounded-[28px] bg-gradient-to-br from-primary/[0.14] via-primary/[0.06] to-white p-5 ring-2 ring-primary/40">
            <p class="font-display text-[18px] font-bold">{{ invitation.from }} te invită să organizați împreună</p>
            <p class="mt-1 text-[13px] text-ivt-ink-soft">Veți vedea amândoi cererile de ofertă, ofertele primite și bugetul fiecăruia.</p>
            <div class="mt-3 grid grid-cols-2 gap-2">
                <button type="button" class="btn-brand pressable rounded-full py-3 text-sm font-bold" @click="accept(invitation.id)">Accept</button>
                <button type="button" class="pressable rounded-full bg-ivt-paper-2 py-3 text-sm font-bold" @click="remove(invitation.id, 'Refuzi invitația?', 'Refuz')">Refuz</button>
            </div>
        </div>

        <template v-if="hasEvent">
            <ul class="space-y-2">
                <li class="flex items-center gap-3 rounded-3xl bg-gradient-to-r from-primary/[0.14] via-primary/[0.07] to-white p-4 ring-1 ring-primary/25">
                    <span class="flex h-11 w-11 flex-none items-center justify-center rounded-2xl bg-gradient-to-br from-primary to-primary-bright text-[14px] font-bold text-white">{{ initials(owner.name) }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-[14.5px] font-bold">{{ owner.name }}</p>
                        <p class="truncate text-[12px] text-ivt-ink-soft">{{ owner.email }}</p>
                    </div>
                    <span class="flex-none rounded-full bg-primary px-3 py-1 text-[11px] font-bold text-white">Organizator</span>
                </li>
                <li v-for="member in members" :key="member.id" class="flex items-center gap-3 rounded-3xl bg-white p-4 ring-1 ring-primary/15">
                    <span class="flex h-11 w-11 flex-none items-center justify-center rounded-2xl bg-primary/10 text-[14px] font-bold text-primary">{{ initials(member.name || member.email) }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-[14.5px] font-bold">{{ member.name || member.email }}</p>
                        <p class="truncate text-[12px] text-ivt-ink-faint">{{ member.accepted ? member.email : 'Invitație trimisă, fără răspuns' }}</p>
                    </div>
                    <button v-if="isOwner || member.is_me" type="button" class="flex-none rounded-full bg-ivt-paper-2 px-3 py-2 text-[12px] font-bold text-danger-700" @click="remove(member.id, member.is_me ? 'Părăsești evenimentul comun?' : 'Scoți această persoană?', member.is_me ? 'Ieși' : 'Scoate')">
                        {{ member.is_me ? 'Ieși' : 'Scoate' }}
                    </button>
                </li>
            </ul>

            <form v-if="isOwner" class="space-y-3 rounded-[28px] bg-gradient-to-br from-primary/[0.1] via-primary/[0.04] to-white p-5 ring-1 ring-primary/25" @submit.prevent="invite">
                <p class="font-display text-[17px] font-bold">Invită partenerul sau un apropiat</p>
                <input v-model="form.email" type="email" placeholder="Adresa de email" class="w-full rounded-2xl border-ivt-line focus:border-primary focus:ring-primary" required />
                <p v-if="form.errors.email" class="text-[13px] text-danger-700">{{ form.errors.email }}</p>
                <button type="submit" class="btn-brand w-full rounded-full py-3.5 text-sm font-bold" :disabled="form.processing">Trimite invitația</button>
            </form>
        </template>
    </Shell>
</template>
