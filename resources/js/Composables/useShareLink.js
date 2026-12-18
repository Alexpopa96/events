/*
 * The device's share sheet exists only on HTTPS and not in every browser; where it is
 * missing the page shows its own list of apps (Components/Planning/ShareSheet.vue).
 */

/** Resolves to true when the device took care of it, the user closing the sheet included. */
export async function nativeShare({ title, text, url }) {
    if (!navigator.share) return false;

    try {
        await navigator.share({ title, text, url });
        return true;
    } catch (error) {
        return error.name === 'AbortError';
    }
}

/** The clipboard API needs HTTPS too, so there is an older way behind it. */
export async function copyText(text) {
    try {
        await navigator.clipboard.writeText(text);
        return true;
    } catch {
        const field = document.createElement('textarea');
        field.value = text;
        field.setAttribute('readonly', '');
        field.style.position = 'fixed';
        field.style.opacity = '0';
        document.body.appendChild(field);
        field.select();
        field.setSelectionRange(0, text.length);
        let copied = false;
        try {
            copied = document.execCommand('copy');
        } catch {
            // The link stays on screen, to be copied by hand.
        }
        field.remove();
        return copied;
    }
}
