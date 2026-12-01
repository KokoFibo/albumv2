<script setup>
import { computed, onMounted, ref } from 'vue';
import { useEscape } from '../lib/esc';
import { batch, cancel, clearFinished, clearSettled, enqueue, remove, retry, uploads } from '../lib/upload';

const props = defineProps({ albumId: String });
const emit = defineEmits(['close']);
useEscape(() => emit('close'));
const drag = ref(false), note = ref('');
const b = batch;
onMounted(clearSettled);   // opening the dialog for a new upload: photos that are already uploaded are not listed again

const add = (fs) => {
    if (!fs) return;
    const { bad, dup } = enqueue(fs, props.albumId);
    const parts = [];
    if (bad.length) parts.push(`${bad.length} file(s) skipped: only JPEG, PNG and WebP are supported (HEIC is not supported yet).`);
    if (dup.length) parts.push(`${dup.length} file(s) skipped: already in the list.`);
    note.value = parts.join(' ');
};
const pick = (e) => { add(e.target.files); e.target.value = ''; };
const label = (i) => ({ queued: 'Waiting…', preparing: 'Preparing…', uploading: `Uploading ${i.progress}%`, done: 'Uploaded', failed: i.error, canceled: 'Canceled', skipped: i.note })[i.status];
const s = (n) => `${n} photo${n === 1 ? '' : 's'}`;
const headline = computed(() => (b.value.active ? `Uploading ${b.value.done + b.value.skipped + b.value.failed} of ${b.value.count}…` : b.value.failed ? 'Finished, with problems' : 'Upload complete'));
</script>

<template>
    <div class="fixed inset-0 z-40 grid place-items-center bg-black/50 p-4">
        <div class="max-h-[92dvh] w-full max-w-xl overflow-auto rounded-3xl bg-surface p-5 shadow-2xl sm:p-6">
            <div class="flex justify-between"><h2 class="text-2xl font-semibold">Add Photos</h2><button aria-label="Close" @click="emit('close')">✕</button></div>
            <p v-if="albumId" class="mt-1 text-sm text-muted">New photos will also be added to this album.</p>
            <div :class="['my-5 rounded-2xl border-2 border-dashed p-8 text-center text-muted', drag ? 'border-accent bg-accent-soft' : 'border-line']"
                @dragover.prevent="drag = true" @dragleave="drag = false" @drop.prevent="drag = false; add($event.dataTransfer?.files ?? null)">
                <p class="hidden font-medium text-ink [@media(hover:hover)]:block">Drag and drop photos here</p>
                <p class="text-sm">JPEG, PNG or WebP · originals are kept untouched</p>
                <label class="btn btn-p mr-2 mt-3 cursor-pointer">Select Photos<input hidden type="file" accept="image/*" multiple @change="pick" /></label>
                <label class="btn mt-3 cursor-pointer">Take Photo<input hidden type="file" accept="image/*" capture="environment" @change="pick" /></label>
            </div>
            <p v-if="note" class="mb-3 text-sm text-amber-600" role="status">{{ note }}</p>

            <template v-if="uploads.items.length">
                <!-- overall progress for the whole batch -->
                <div class="mb-3 rounded-2xl border border-line bg-surface2 p-4">
                    <div class="flex justify-between gap-3 text-sm font-medium"><span>{{ headline }}</span><span>{{ b.pct }}%</span></div>
                    <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-line" role="progressbar" :aria-valuenow="b.pct" aria-valuemin="0" aria-valuemax="100" aria-label="Overall upload progress">
                        <div :class="['h-full rounded-full transition-all duration-300', b.finished ? (b.failed ? 'bg-amber-500' : 'bg-emerald-500') : 'bg-accent']" :style="{ width: b.pct + '%' }" />
                    </div>
                    <p class="mt-2 text-xs text-muted">{{ b.done }} uploaded<template v-if="b.skipped"> · {{ b.skipped }} already in your library</template><template v-if="b.active"> · {{ b.active }} left</template><template v-if="b.failed"> · {{ b.failed }} need attention</template></p>
                </div>
                <p v-if="b.finished && !b.failed && b.done + b.skipped > 0" class="mb-3 rounded-xl bg-emerald-500/10 px-3 py-2.5 text-sm font-medium text-emerald-600" role="status">✓ {{ b.done ? `All ${s(b.done)} uploaded successfully.` : 'Nothing new to upload.' }}<template v-if="b.skipped"> {{ s(b.skipped) }} already in your library, so not uploaded again.</template></p>
                <p v-else-if="b.finished && b.failed" class="mb-3 rounded-xl bg-amber-500/10 px-3 py-2.5 text-sm text-amber-600" role="alert">{{ s(b.done) }} uploaded, {{ b.failed }} failed. Use Retry on the files below.</p>

                <div v-for="i in uploads.items" :key="i.id" class="flex items-center gap-3 py-2 text-sm">
                    <img :src="i.preview" class="size-11 rounded-lg object-cover" alt="" />
                    <div class="min-w-0 flex-1"><b class="block truncate font-medium">{{ i.file.name }}</b>
                        <div class="mt-1 h-1.5 rounded-full bg-line"><div :class="['h-full rounded-full', i.status === 'failed' ? 'bg-red-500' : i.status === 'done' ? 'bg-emerald-500' : 'bg-accent']" :style="{ width: (['done', 'failed', 'skipped'].includes(i.status) ? 100 : i.progress) + '%' }" /></div>
                        <span :class="['text-xs', i.status === 'failed' ? 'text-red-600' : i.status === 'done' ? 'text-emerald-600' : 'text-muted']">{{ label(i) }}</span></div>
                    <button v-if="i.status === 'failed'" class="btn !h-8" @click="retry(i.id)">Retry</button>
                    <button v-if="['queued', 'preparing', 'uploading'].includes(i.status)" class="btn !h-8" @click="cancel(i.id)">Cancel</button>
                    <button v-else aria-label="Remove" @click="remove(i.id)">✕</button>
                </div>
                <div class="mt-4 flex justify-end gap-2"><button class="btn" @click="clearFinished">Clear finished</button><button class="btn btn-p" @click="emit('close')">Done</button></div>
            </template>
        </div>
    </div>
</template>
