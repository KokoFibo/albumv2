<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import UiHost from '../Components/UiHost.vue';
import UploadModal from '../Components/UploadModal.vue';
import UploadTray from '../Components/UploadTray.vue';
import { size } from '../lib/format';
import { theme, toggleTheme } from '../lib/theme';
import { emit, on, refreshAuth, toast } from '../lib/ui';

const page = usePage();
const user = computed(() => page.props.auth);
const cur = computed(() => page.url.split('?')[0]);
const menu = ref(false);   // hamburger menu (phones and tablets)
const upload = ref(false), albumId = ref();
const isAdmin = computed(() => user.value?.role === 'super_admin');
const dark = computed(() => theme.value === 'dark');

const onPath = (p) => (p === '/' ? cur.value === '/' : cur.value.startsWith(p));
const nav = computed(() => [
    ['/', 'Home'],
    ...(isAdmin.value ? [['/admin', 'Overview']] : []),
    ['/photos', 'Photos'], ['/albums', 'Albums'], ['/favorites', 'Favorites'], ['/shared', 'Shared with Me'], ['/trash', 'Trash'],
]);

watch(() => page.url, () => (menu.value = false));
watch(menu, (v) => { document.body.style.overflow = v ? 'hidden' : ''; });   // no scrolling behind the open menu
watch(() => page.props.flash?.toast, (t) => t && toast(t.message, t.type), { immediate: true });

const esc = (e) => { if (e.key === 'Escape') menu.value = false; };
let off = [];
onMounted(() => {
    window.addEventListener('keydown', esc);
    off = [on('open-upload', (d) => { albumId.value = d?.albumId; upload.value = true; }), on('uploaded', refreshAuth), on('photos-changed', refreshAuth)];
});
onBeforeUnmount(() => { window.removeEventListener('keydown', esc); off.forEach((f) => f()); document.body.style.overflow = ''; });

function headerUpload() {
    const m = cur.value.match(/^\/albums\/([^/]+)/);
    emit('open-upload', { albumId: m && ['owner', 'editor'].includes(page.props.album?.role) ? m[1] : undefined });
}
const signOut = () => router.post('/logout');
</script>

<template>
    <div v-if="menu" class="fixed inset-0 z-40 bg-black/50 lg:hidden" aria-hidden="true" @click="menu = false" />
    <aside id="main-menu" aria-label="Main menu"
        :class="['fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] flex-col gap-1 overflow-y-auto border-r border-line bg-surface p-4 pb-[calc(1rem+env(safe-area-inset-bottom))] transition-[transform,visibility] duration-200 lg:z-auto lg:w-60 lg:translate-x-0 lg:visible', menu ? 'translate-x-0' : '-translate-x-full invisible']">
        <div class="flex items-center justify-between px-3 pb-5">
            <span class="text-xl font-semibold tracking-tight">Album</span>
            <button class="grid size-9 place-items-center rounded-full text-muted hover:bg-surface2 lg:hidden" aria-label="Close menu" @click="menu = false">✕</button>
        </div>
        <Link v-for="[href, label] in nav" :key="href" :href="href" :class="['rounded-xl px-3 py-2.5 font-medium lg:py-2', onPath(href) ? 'bg-accent-soft text-accent' : 'text-muted hover:bg-surface2 hover:text-ink']">{{ label }}</Link>
        <div class="mt-auto rounded-2xl bg-surface2 p-4 text-sm">
            <div class="text-muted">Storage</div>
            <div class="my-2 h-1.5 rounded-full bg-line"><div class="h-full rounded-full bg-accent" :style="{ width: Math.min(100, (user.used / (user.quota || 1)) * 100) + '%' }" /></div>
            {{ size(user.used) }} <span class="text-muted">of {{ size(user.quota) }} used</span>
        </div>
        <Link v-if="user" href="/profile" class="flex items-center gap-2 px-3 pt-2 text-sm text-muted">
            <span class="grid size-7 shrink-0 place-items-center overflow-hidden rounded-full bg-accent-soft text-xs font-semibold text-accent"><img v-if="user.avatar" :src="user.avatar" alt="" class="size-full object-cover" /><span v-else>{{ user.name[0] }}</span></span>
            <span class="truncate">{{ user.name }}</span>
        </Link>
        <Link href="/profile" class="rounded-xl px-3 py-2.5 font-medium text-muted hover:bg-surface2 lg:py-2">Profile</Link>
        <Link href="/settings" class="rounded-xl px-3 py-2.5 font-medium text-muted hover:bg-surface2 lg:py-2">Settings</Link>
        <button class="rounded-xl px-3 py-2.5 text-left font-medium text-muted hover:bg-surface2 lg:py-2" @click="signOut">Sign Out</button>
        <button class="rounded-xl px-3 py-2.5 text-left font-medium text-muted hover:bg-surface2 lg:py-2" @click="toggleTheme">{{ dark ? 'Light' : 'Dark' }} mode</button>
    </aside>

    <header class="sticky top-0 z-20 flex items-center gap-2 bg-bg/80 px-4 py-3 backdrop-blur lg:ml-60 lg:justify-end lg:px-10">
        <button class="grid size-10 place-items-center rounded-xl border border-line bg-surface text-lg lg:hidden" aria-label="Open menu" aria-controls="main-menu" :aria-expanded="menu" @click="menu = true">☰</button>
        <span class="text-lg font-semibold tracking-tight lg:hidden">Album</span>
        <span class="flex-1 lg:hidden" />
        <button class="h-10 rounded-xl bg-accent px-4 font-medium text-white hover:brightness-110" @click="headerUpload">+ Add Photos</button>
    </header>

    <main class="max-w-[1500px] px-4 pb-16 pt-6 lg:ml-60 lg:px-10"><slot /></main>

    <UploadTray @open="upload = true" />
    <UploadModal v-if="upload" :album-id="albumId" @close="upload = false" />
    <UiHost />
</template>
