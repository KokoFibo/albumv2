<script setup>
import { computed, ref, watch } from 'vue';
import { dialog, dismiss, toasts } from '../lib/ui';
import Modal from './Modal.vue';

const typed = ref('');
watch(() => dialog.open, (v) => { if (v) typed.value = ''; });
const ok = computed(() => !dialog.requireText || typed.value === dialog.requireText);
function answer(v) { dialog.open = false; dialog.resolve?.(v); dialog.resolve = null; }
</script>

<template>
    <Teleport to="body">
        <div class="pointer-events-none fixed inset-x-0 top-0 z-[60] flex flex-col items-center gap-2 p-4 pt-[max(1rem,env(safe-area-inset-top))] sm:items-end" aria-live="polite">
            <div v-for="t in toasts" :key="t.id" class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-xl border border-line bg-surface px-4 py-3 text-sm shadow-xl" :role="t.type === 'error' ? 'alert' : 'status'">
                <span class="min-w-0 flex-1" :class="t.type === 'error' ? 'text-red-600' : 'text-emerald-600'">{{ t.message }}</span>
                <button type="button" class="text-muted" aria-label="Dismiss" @click="dismiss(t.id)">✕</button>
            </div>
        </div>
    </Teleport>

    <Modal :open="dialog.open" :title="dialog.title" width="max-w-md" @close="answer(false)">
        <p class="my-3 text-sm text-muted">{{ dialog.message }}<template v-if="dialog.requireText"> Type <b class="text-ink">{{ dialog.requireText }}</b> to confirm.</template></p>
        <input v-if="dialog.requireText" v-model="typed" class="field" autocomplete="off" @keydown.enter="ok && answer(true)" />
        <div class="mt-4 flex justify-end gap-2">
            <button type="button" class="btn" @click="answer(false)">Cancel</button>
            <button type="button" :class="['btn', dialog.danger ? 'btn-d' : 'btn-p']" :disabled="!ok" @click="answer(true)">{{ dialog.confirmText }}</button>
        </div>
    </Modal>
</template>
