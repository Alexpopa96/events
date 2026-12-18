import { shallowRef } from 'vue';

/* One confirmation at a time, shown by Components/Planning/ConfirmSheet.vue. */
export const pending = shallowRef(null);

/** Resolves to true only when the user presses the confirm button. */
export const confirmAction = (options) => new Promise((resolve) => {
    pending.value?.resolve(false);
    pending.value = { label: 'Șterge', danger: true, message: '', ...options, resolve };
});

export const answer = (value) => {
    pending.value?.resolve(value);
    pending.value = null;
};
