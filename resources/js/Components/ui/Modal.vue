<script setup>
import { onBeforeUnmount, watch } from 'vue';
import Icon from './Icon.vue';

const props = defineProps({ open: Boolean, title: String, width: { type: String, default: 'max-w-md' }, closable: { type: Boolean, default: true } });
const emit = defineEmits(['close']);

const onKey = (e) => { if (e.key === 'Escape' && props.closable) emit('close'); };
watch(() => props.open, (v) => {
    document.body.style.overflow = v ? 'hidden' : '';
    v ? window.addEventListener('keydown', onKey) : window.removeEventListener('keydown', onKey);
}, { immediate: true });
onBeforeUnmount(() => { document.body.style.overflow = ''; window.removeEventListener('keydown', onKey); });
</script>

<template>
    <Teleport to="body">
        <div v-if="open" class="fixed inset-0 z-[80] flex items-end justify-center sm:items-center sm:p-4" role="dialog" aria-modal="true" :aria-label="title">
            <div class="anim-fade absolute inset-0 bg-black/60 backdrop-blur-[2px]" @click="closable && emit('close')" />
            <!-- bottom sheet on phones, centred card from tablet up -->
            <div class="anim-sheet relative flex max-h-[92dvh] w-full flex-col overflow-hidden rounded-t-3xl border border-line bg-surface shadow-2xl sm:rounded-3xl" :class="width">
                <div class="flex items-center justify-between gap-3 px-5 pb-2 pt-5 sm:px-6">
                    <h2 class="text-lg font-semibold tracking-tight">{{ title }}</h2>
                    <button v-if="closable" type="button" class="grid h-9 w-9 place-items-center rounded-full text-muted hover:bg-raised hover:text-fg" aria-label="Close" @click="emit('close')"><Icon name="x" :size="20" /></button>
                </div>
                <div class="scroll-thin min-h-0 flex-1 overflow-y-auto px-5 pb-5 sm:px-6"><slot /></div>
                <div v-if="$slots.footer" class="pb-safe flex flex-wrap items-center justify-end gap-2 border-t border-line px-5 py-4 sm:px-6"><slot name="footer" /></div>
            </div>
        </div>
    </Teleport>
</template>
