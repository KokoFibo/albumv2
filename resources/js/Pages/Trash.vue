<script setup>
import { Head } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import { api } from '../lib/api';
import { size } from '../lib/format';
import { confirm, emit, toast } from '../lib/ui';

defineProps({ days: Number });
const photos = ref([]), loading = ref(true), busy = ref(false), chkP = ref(new Set());
const emptyOpen = ref(false), typed = ref(''), err = ref('');
const picked = computed(() => chkP.value.size), empty = computed(() => !photos.value.length);

async function load() {
    loading.value = true;
    try { photos.value = await api('/trash/items'); } catch (e) { err.value = e.message; }
    chkP.value = new Set(); loading.value = false;
}
const allPicked = computed(() => photos.value.length > 0 && chkP.value.size === photos.value.length);
let lastP = null;   // Shift+click selects a range
function pick(id, i, e) {
    const s = new Set(chkP.value);
    if (e?.shiftKey && lastP !== null) { for (let k = Math.min(lastP, i); k <= Math.max(lastP, i); k++) s.add(photos.value[k].id); }
    else s.has(id) ? s.delete(id) : s.add(id);
    lastP = i; chkP.value = s;
}
const toggleAll = () => { chkP.value = allPicked.value ? new Set() : new Set(photos.value.map((p) => p.id)); lastP = null; };
async function run(fn, ok) {
    err.value = ''; busy.value = true;
    try { const r = await fn(); toast(typeof ok === 'function' ? ok(r) : ok); emit('photos-changed'); emptyOpen.value = false; await load(); } catch (e) { err.value = e.message; }
    busy.value = false;
}
const restore = () => run(() => api('/trash/restore', { method: 'POST', body: { ids: [...chkP.value] } }), 'Restored.');
async function purge(what) {
    if (what === 'all' && typed.value !== 'DELETE') return;
    if (what === 'selected' && !(await confirm({ title: `Delete ${picked.value} photo${picked.value > 1 ? 's' : ''} forever?`, message: 'They are removed permanently. This cannot be undone.', confirmText: 'Delete forever', danger: true }))) return;
    return run(() => (what === 'all' ? api('/trash/empty', { method: 'POST' }) : api('/trash/delete', { method: 'POST', body: { ids: [...chkP.value] } })), (r) => `Deleted forever. ${size(r.freed)} freed.`);
}
onMounted(load);
</script>

<template>
    <Head title="Trash" />
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div><h1 class="text-4xl font-semibold tracking-tight">Trash</h1><p class="mt-1 text-muted">Items are removed permanently after {{ days }} days.<span v-if="picked"> · {{ picked }} selected</span></p></div>
        <div v-if="!empty" class="flex flex-wrap gap-2">
            <button class="btn" :disabled="busy" @click="toggleAll">{{ allPicked ? 'Clear selection' : 'Select all' }}</button>
            <button class="btn" :disabled="!picked || busy" @click="restore">Restore{{ picked ? ` (${picked})` : '' }}</button>
            <button class="btn btn-d" :disabled="!picked || busy" @click="purge('selected')">{{ busy ? 'Working…' : 'Delete forever' }}</button>
            <button class="btn btn-d" :disabled="busy || picked > 0" :title="picked > 0 ? 'Clear your selection to empty the whole Trash' : ''" @click="emptyOpen = true; typed = ''; err = ''">Empty Trash</button>
        </div>
    </div>
    <p v-if="err && !emptyOpen" class="mb-3 text-sm text-red-600" role="alert">{{ err }}</p>

    <div v-if="loading" class="columns-2 gap-3 sm:columns-3 xl:columns-4"><div v-for="n in 6" :key="n" class="mb-3 h-40 animate-pulse rounded-xl bg-surface2" /></div>
    <div v-else-if="empty" class="py-24 text-center text-muted"><h2 class="text-2xl font-semibold text-ink">Trash is empty</h2><p class="mt-1">Deleted photos stay here for {{ days }} days before they are removed.</p></div>
    <template v-else>
        <h2 class="mb-3 text-sm font-semibold text-muted">Photos</h2>
        <div class="columns-2 gap-2 sm:columns-3 sm:gap-3.5 xl:columns-4">
            <div v-for="(p, i) in photos" :key="p.id" role="button" tabindex="0"
                :class="['group relative mb-2 block cursor-pointer select-none overflow-hidden rounded-xl bg-surface2 [break-inside:avoid] sm:mb-3.5', chkP.has(p.id) && 'outline outline-[3px] -outline-offset-[3px] outline-[var(--a)]']"
                :style="{ aspectRatio: `${p.w || 3} / ${p.h || 2}`, backgroundImage: p.lqip ? `url(${p.lqip})` : 'none', backgroundSize: 'cover' }" @click="pick(p.id, i, $event)" @keydown.enter="pick(p.id, i)">
                <img :src="p.sm" :srcset="`${p.sm} 640w, ${p.md} 1280w`" sizes="(min-width:1280px) 25vw, (min-width:640px) 33vw, 50vw" :alt="p.name" loading="lazy" decoding="async" class="size-full object-cover opacity-80" />
                <span :class="['absolute left-2 top-2 grid size-6 place-items-center rounded-full border-2 border-white text-xs text-white', chkP.has(p.id) ? 'bg-accent' : 'bg-black/30']">{{ chkP.has(p.id) ? '✓' : '' }}</span>
                <span class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/70 to-transparent p-2 pt-6 text-xs text-white">{{ p.daysLeft }} days left</span>
            </div>
        </div>
    </template>

    <div v-if="emptyOpen" class="fixed inset-0 z-40 grid place-items-center bg-black/50 p-4" @click.self="emptyOpen = false">
        <div class="w-full max-w-md rounded-3xl bg-surface p-6">
            <h2 class="text-2xl font-semibold">Empty Trash</h2>
            <p class="my-3 text-sm text-muted">Everything in Trash will be deleted permanently. This cannot be undone. Type <b>DELETE</b> to confirm.</p>
            <input v-model="typed" class="field" autocomplete="off" @keydown.enter="purge('all')" />
            <p v-if="err" class="mt-3 text-sm text-red-600" role="alert">{{ err }}</p>
            <div class="mt-4 flex justify-end gap-2"><button class="btn" @click="emptyOpen = false">Cancel</button><button class="btn btn-d" :disabled="typed !== 'DELETE' || busy" @click="purge('all')">{{ busy ? 'Deleting…' : 'Empty Trash' }}</button></div>
        </div>
    </div>
</template>
