<script setup>
import { computed, ref, watch } from 'vue';
import { dialog, dismiss, toasts } from '../../lib/ui';
import Btn from './Btn.vue';
import Icon from './Icon.vue';
import Modal from './Modal.vue';

const typed = ref('');
watch(() => dialog.open, (v) => { if (v) typed.value = ''; });
const canConfirm = computed(() => !dialog.requireText || typed.value === dialog.requireText);
function answer(v) { dialog.open = false; dialog.resolve?.(v); dialog.resolve = null; }
const tone = { success: 'text-ok', error: 'text-danger', info: 'text-accent' };
const icon = { success: 'check', error: 'alert', info: 'info' };
</script>

<template>
    <!-- our own toasts: bottom centre on phones, top right on larger screens -->
    <Teleport to="body">
        <div class="pointer-events-none fixed inset-x-0 bottom-0 z-[100] flex flex-col items-center gap-2 p-4 pb-safe sm:inset-x-auto sm:right-0 sm:top-0 sm:bottom-auto sm:items-end sm:pt-5" aria-live="polite">
            <div v-for="t in toasts" :key="t.id" class="anim-toast pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-2xl border border-line bg-raised px-4 py-3 text-sm shadow-2xl">
                <Icon :name="icon[t.type] || 'info'" :size="18" :class="tone[t.type]" class="mt-0.5" />
                <p class="min-w-0 flex-1 leading-snug">{{ t.message }}</p>
                <button type="button" class="text-muted hover:text-fg" aria-label="Dismiss" @click="dismiss(t.id)"><Icon name="x" :size="16" /></button>
            </div>
        </div>
    </Teleport>

    <!-- our own confirm dialog -->
    <Modal :open="dialog.open" :title="dialog.title" width="max-w-sm" @close="answer(false)">
        <p class="text-sm leading-relaxed text-muted">{{ dialog.message }}</p>
        <div v-if="dialog.requireText" class="mt-4">
            <label class="mb-1.5 block text-sm">Type <b class="font-semibold">{{ dialog.requireText }}</b> to continue</label>
            <input v-model="typed" autocomplete="off" class="h-11 w-full rounded-xl border border-line bg-raised px-3.5 text-[15px] outline-none focus:border-accent focus:ring-4 focus:ring-accent-soft" @keydown.enter="canConfirm && answer(true)" />
        </div>
        <template #footer>
            <Btn variant="ghost" @click="answer(false)">Cancel</Btn>
            <Btn :variant="dialog.danger ? 'danger' : 'primary'" :disabled="!canConfirm" @click="answer(true)">{{ dialog.confirmText }}</Btn>
        </template>
    </Modal>
</template>
