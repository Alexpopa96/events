import { ref } from 'vue';
import { router } from '@inertiajs/vue3';

/** Sends the chosen pictures one at a time, so one that fails does not take the others down. */
export function usePhotoUpload(url, extra = () => ({})) {
    const progress = ref(null);
    const error = ref('');
    const sent = ref(0);

    const send = (file) => new Promise((resolve) => {
        router.post(url(), { ...extra(), photo: file }, {
            forceFormData: true,
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => { sent.value++; },
            onError: (errors) => { error.value = errors.photo || Object.values(errors)[0]; },
            onFinish: resolve,
        });
    });

    const upload = async (event) => {
        const files = [...event.target.files];
        event.target.value = '';
        error.value = '';
        sent.value = 0;

        for (const [index, file] of files.entries()) {
            progress.value = `${index + 1} din ${files.length}`;
            await send(file);
        }

        progress.value = null;
    };

    return { upload, progress, error, sent };
}
