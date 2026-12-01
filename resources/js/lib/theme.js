import { ref } from 'vue';

export const theme = ref(document.documentElement.dataset.theme || 'dark');
export function setTheme(t) {
    theme.value = t;
    document.documentElement.dataset.theme = t;
    try { localStorage.setItem('theme', t); } catch {}
}
export const toggleTheme = () => setTheme(theme.value === 'dark' ? 'light' : 'dark');
