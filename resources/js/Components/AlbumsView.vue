<script setup>
import { Link, router } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';
import { shortDate } from '../lib/format';
import { useEscape } from '../lib/esc';
import { confirm } from '../lib/ui';

const props = defineProps({ albums: Array, showCreate: Boolean });
const menu = ref(null), editing = ref(null), fName = ref(''), fDesc = ref(''), busy = ref(false);

function edit(a) { editing.value = a; fName.value = a === 'new' ? '' : a.name; fDesc.value = a === 'new' ? '' : a.description ?? ''; menu.value = null; }
function save() {
    const name = fName.value.trim(); if (!name) return;
    busy.value = true;
    const body = { name, description: fDesc.value.trim() };
    const opts = { preserveScroll: true, onSuccess: () => (editing.value = null), onFinish: () => (busy.value = false) };
    editing.value === 'new' ? router.post('/albums', body, opts) : router.patch(`/albums/${editing.value.id}`, body, opts);
}
async function del(a) {
    menu.value = null;
    if (!(await confirm({ title: `Delete “${a.name}”?`, message: 'Only the album is deleted. Its photos stay in your library.', confirmText: 'Delete album', danger: true }))) return;
    router.delete(`/albums/${a.id}`, { preserveScroll: true });
}
useEscape(() => { if (editing.value) editing.value = null; });
onMounted(() => { if (props.showCreate && location.search.includes('new=1')) edit('new'); });
</script>

<template>
    <div v-if="showCreate" class="mb-6 flex justify-end"><button class="btn btn-p" @click="edit('new')">+ New Album</button></div>
    <div v-if="!albums.length" class="py-16 text-center text-muted"><h2 class="text-2xl font-semibold text-ink">No albums yet</h2><p class="mt-1">Create an album to organize your photos.</p>
        <button v-if="showCreate" class="btn btn-p mt-4" @click="edit('new')">Create Album</button></div>
    <div v-else class="grid grid-cols-2 gap-x-3 gap-y-8 md:grid-cols-3 xl:grid-cols-4 lg:gap-x-5">
        <div v-if="menu" class="fixed inset-0 z-10" @click="menu = null" />
        <div v-for="a in albums" :key="a.id" class="group relative">
            <Link :href="`/albums/${a.id}`" class="block">
                <div class="relative aspect-[4/3] overflow-hidden rounded-2xl bg-surface2 shadow-[0_-6px_0_-2px_var(--b),0_-11px_0_-5px_var(--s2)] transition duration-300 group-hover:-translate-y-1" :style="{ backgroundImage: a.cover?.lqip ? `url(${a.cover.lqip})` : 'none', backgroundSize: 'cover' }">
                    <img v-if="a.cover" :src="a.cover.sm" :srcset="`${a.cover.sm} 640w, ${a.cover.md} 1280w`" sizes="(min-width:1280px) 25vw, (min-width:768px) 33vw, 50vw" :alt="a.name" loading="lazy" decoding="async" class="size-full object-cover transition duration-500 group-hover:scale-105" />
                    <span v-if="!a.mine" class="absolute left-2.5 top-2.5 rounded-full bg-black/55 px-2.5 py-0.5 text-xs text-white backdrop-blur">Shared</span>
                    <span v-else-if="a.sharedWith > 0" class="absolute left-2.5 top-2.5 rounded-full bg-accent px-2.5 py-0.5 text-xs text-white shadow" :title="`Shared with ${a.sharedWith} member${a.sharedWith === 1 ? '' : 's'}`">Shared with {{ a.sharedWith }}</span>
                </div>
                <h3 class="mt-3.5 pr-10 text-[17px] font-medium">{{ a.name }}</h3>
                <p class="pr-10 text-sm text-muted">{{ a.count }} Photo{{ a.count === 1 ? '' : 's' }} · Updated {{ shortDate(a.updatedAt) }}</p>
            </Link>
            <button class="absolute bottom-0 right-0 size-10 rounded-full text-muted hover:bg-surface2" aria-label="Album options" @click="menu = menu === a.id ? null : a.id">⋯</button>
            <div v-if="menu === a.id" class="absolute bottom-11 right-0 z-20 w-44 rounded-xl border border-line bg-surface p-1 text-sm shadow-xl">
                <Link :href="`/albums/${a.id}`" class="block rounded-lg px-3 py-2 hover:bg-surface2">Open Album</Link>
                <template v-if="a.mine">
                    <button class="block w-full rounded-lg px-3 py-2 text-left hover:bg-surface2" @click="edit(a)">Edit Details</button>
                    <Link :href="`/albums/${a.id}`" class="block rounded-lg px-3 py-2 hover:bg-surface2">Change Cover</Link>
                    <Link :href="`/albums/${a.id}?share=1`" class="block rounded-lg px-3 py-2 hover:bg-surface2">Share Album</Link>
                    <button class="block w-full rounded-lg px-3 py-2 text-left text-red-600 hover:bg-surface2" @click="del(a)">Delete Album</button>
                </template>
            </div>
        </div>
    </div>
    <div v-if="editing" class="fixed inset-0 z-40 grid place-items-center bg-black/50 p-4">
        <form class="w-full max-w-md space-y-4 rounded-3xl bg-surface p-6" @submit.prevent="save">
            <h2 class="text-2xl font-semibold">{{ editing === 'new' ? 'New Album' : 'Edit Details' }}</h2>
            <label class="block text-sm font-medium">Name<input v-model="fName" class="field mt-1.5" maxlength="120" required /></label>
            <label class="block text-sm font-medium">Description<textarea v-model="fDesc" class="field mt-1.5 !h-24 py-2" /></label>
            <div class="flex justify-end gap-2"><button type="button" class="btn" @click="editing = null">Cancel</button><button class="btn btn-p" :disabled="busy">Save</button></div>
        </form>
    </div>
</template>
