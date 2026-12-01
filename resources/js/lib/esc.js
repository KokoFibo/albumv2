import { onBeforeUnmount, onMounted } from 'vue';

/** Close a modal with the Esc key. (Modals with forms do not close by clicking outside them.) */
export function useEscape(fn) {
    const h = (e) => { if (e.key === 'Escape') fn(e); };
    onMounted(() => addEventListener('keydown', h));
    onBeforeUnmount(() => removeEventListener('keydown', h));
}
