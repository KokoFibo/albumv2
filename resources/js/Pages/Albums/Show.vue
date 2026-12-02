<script setup>
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';
import PhotoBrowser from '../../Components/PhotoBrowser.vue';
import ShareDialog from '../../Components/ShareDialog.vue';
import { api } from '../../lib/api';
import { useEscape } from '../../lib/esc';
import { shortDate } from '../../lib/format';
import { confirm, emit, toast } from '../../lib/ui';

const props = defineProps({ album: Object, openShare: Boolean });
const isOwner = props.album.role === 'owner', canEdit = ['owner', 'editor'].includes(props.album.role);
const more = ref(false), editing = ref(false), sharing = ref(false);
const form = useForm({ name: props.album.name, description: props.album.description || '' });

useEscape(() => { if (editing.value) editing.value = false; });
onMounted(() => { if (props.openShare) sharing.value = true; });
function startEdit() { more.value = false; form.name = props.album.name; form.description = props.album.description || ''; editing.value = true; }
const save = () => form.patch(`/albums/${props.album.id}`, { preserveScroll: true, onSuccess: () => (editing.value = false) });
async function del() {
    more.value = false;
    if (!(await confirm({ title: 'Delete this album?', message: 'Only the album is deleted. Its photos stay in your library.', confirmText: 'Delete album', danger: true }))) return;
    router.delete(`/albums/${props.album.id}`);
}
async function leave() {
    more.value = false;
    if (!(await confirm({ title: 'Leave this album?', message: 'You will lose access until the owner shares it again.', confirmText: 'Leave album', danger: true }))) return;
    try { await api(`/albums/${props.album.id}/members/${usePage().props.auth.id}`, { method: 'DELETE' }); router.visit('/shared'); } catch (e) { toast(e.message, 'error'); }
}
</script>

<template>
    <Head :title="album.name" />
    <section class="relative mb-8 flex min-h-[260px] items-end overflow-hidden rounded-3xl bg-surface2 p-6 text-white sm:min-h-[340px] lg:p-8">
        <img v-if="album.cover" :src="album.cover.md" :srcset="`${album.cover.md} 1280w, ${album.cover.lg} 2560w`" sizes="(min-width:1024px) 80vw, 100vw" alt="" class="absolute inset-0 size-full object-cover" />
        <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/20 to-transparent" />
        <div class="relative flex w-full flex-wrap items-end justify-between gap-4">
            <div>
                <Link :href="isOwner ? '/albums' : '/shared'" class="text-sm opacity-80">‹ {{ isOwner ? 'Albums' : 'Shared with Me' }}</Link>
                <h1 class="break-words text-3xl font-semibold tracking-tight sm:text-4xl">{{ album.name }}</h1>
                <p class="opacity-90">{{ album.count }} Photo{{ album.count === 1 ? '' : 's' }} · Updated {{ shortDate(album.updatedAt) }}<template v-if="!isOwner"> · Shared by {{ album.owner }} ({{ album.role === 'editor' ? 'Editor' : 'Viewer' }})</template><template v-else-if="album.sharedWith > 0"> · <button type="button" class="underline decoration-white/50 underline-offset-2" @click="sharing = true">Shared with {{ album.sharedWith }} member{{ album.sharedWith === 1 ? '' : 's' }}</button></template></p>
                <p v-if="album.description" class="mt-1 max-w-xl opacity-80">{{ album.description }}</p>
            </div>
            <div class="relative flex flex-wrap items-center gap-2">
                <button v-if="isOwner" class="btn !border-white/30 !bg-white/15 !text-white" @click="sharing = true">Share</button>
                <button v-if="canEdit" class="btn btn-p" @click="emit('open-upload', { albumId: album.id })">+ Add Photos</button>
                <button class="btn !w-11 !border-white/30 !bg-white/15 !px-0 !text-white" aria-label="More actions" :aria-expanded="more" @click="more = !more">⋯</button>
                <template v-if="more">
                    <div class="fixed inset-0 z-10" @click="more = false" />
                    <div class="absolute bottom-12 right-0 z-20 w-44 rounded-xl border border-line bg-surface p-1 text-sm text-ink shadow-xl">
                        <button v-if="canEdit" class="block w-full rounded-lg px-3 py-2.5 text-left hover:bg-surface2" @click="startEdit">Edit details</button>
                        <button v-if="isOwner" class="block w-full rounded-lg px-3 py-2.5 text-left text-red-600 hover:bg-surface2" @click="del">Delete album</button>
                        <button v-if="!isOwner" class="block w-full rounded-lg px-3 py-2.5 text-left hover:bg-surface2" @click="leave">Leave album</button>
                    </div>
                </template>
            </div>
        </div>
    </section>
    <PhotoBrowser :key="album.id" mode="album" :album-id="album.id" :role="album.role" :read-only="!canEdit" :can-download="album.canDownload" />
    <ShareDialog v-if="sharing" :album-id="album.id" :album-name="album.name" @close="sharing = false" />
    <div v-if="editing" class="fixed inset-0 z-40 grid place-items-center bg-black/50 p-4">
        <form class="w-full max-w-md space-y-4 rounded-3xl bg-surface p-6" @submit.prevent="save">
            <h2 class="text-2xl font-semibold">Edit Details</h2>
            <label class="block text-sm font-medium">Name<input v-model="form.name" class="field mt-1.5" maxlength="120" required /></label>
            <label class="block text-sm font-medium">Description<textarea v-model="form.description" class="field mt-1.5 !h-24 py-2" /></label>
            <p v-if="form.errors.name" class="text-sm text-red-600" role="alert">{{ form.errors.name }}</p>
            <div class="flex justify-end gap-2"><button type="button" class="btn" @click="editing = false">Cancel</button><button class="btn btn-p" :disabled="form.processing">Save</button></div>
        </form>
    </div>
</template>
