import { ref } from 'vue';

/**
 * Copy text to clipboard with a textarea fallback for non-HTTPS origins
 * where navigator.clipboard is undefined or restricted.
 */
export async function copyToClipboard(text) {
    if (!text) return false;

    if (typeof navigator !== 'undefined' && navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
        try {
            await navigator.clipboard.writeText(text);
            return true;
        } catch {
            // Fall through to legacy textarea + execCommand copy
        }
    }

    if (typeof document === 'undefined') {
        return false;
    }

    const activeElement = document.activeElement;
    const textarea = document.createElement('textarea');
    textarea.value = text;
    textarea.setAttribute('readonly', '');
    textarea.style.position = 'fixed';
    textarea.style.top = '-9999px';
    textarea.style.left = '-9999px';
    textarea.style.opacity = '0';

    document.body.appendChild(textarea);

    try {
        textarea.focus();
        textarea.select();
        textarea.setSelectionRange(0, text.length);
        return document.execCommand('copy');
    } catch {
        return false;
    } finally {
        document.body.removeChild(textarea);
        if (activeElement && typeof activeElement.focus === 'function') {
            activeElement.focus();
        }
    }
}

export function useClipboard(resetDelay = 2200) {
    const copied = ref(false);
    const copyFailed = ref(false);
    let timer = null;

    async function copy(text) {
        if (timer) clearTimeout(timer);
        copyFailed.value = false;

        const ok = await copyToClipboard(text);
        if (ok) {
            copied.value = true;
            timer = setTimeout(() => {
                copied.value = false;
            }, resetDelay);
            return true;
        }

        copyFailed.value = true;
        return false;
    }

    return { copied, copyFailed, copy };
}
