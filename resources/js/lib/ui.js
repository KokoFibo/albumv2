import { reactive } from 'vue';
import { router } from '@inertiajs/vue3';

/** Toasts: toast('Saved'), toast('Failed', 'error') */
export const toasts = reactive([]);
let nextId = 0;
export function dismiss(id) { const i = toasts.findIndex((t) => t.id === id); if (i > -1) toasts.splice(i, 1); }
export function toast(message, type = 'success', ms = 3200) {
    const id = ++nextId;
    toasts.push({ id, message, type });
    if (ms) setTimeout(() => dismiss(id), ms);
}

/** Dialog: await confirm({ title, message, confirmText, danger, requireText }) -> true | false */
export const dialog = reactive({ open: false, title: '', message: '', confirmText: 'Confirm', danger: false, requireText: '', resolve: null });
export function confirm(opts) {
    return new Promise((resolve) => {
        Object.assign(dialog, { open: true, title: '', message: '', confirmText: 'Confirm', danger: false, requireText: '', ...opts, resolve });
    });
}

/** Tiny event bus: 'open-upload', 'uploaded', 'photos-changed' */
export const bus = new EventTarget();
export const emit = (name, detail) => bus.dispatchEvent(new CustomEvent(name, { detail }));
export const on = (name, fn) => { const h = (e) => fn(e.detail); bus.addEventListener(name, h); return () => bus.removeEventListener(name, h); };

/** Refresh the storage numbers in the menu after uploads, trash, etc. */
export const refreshAuth = () => router.reload({ only: ['auth'], preserveScroll: true, preserveState: true });
