<script setup>
import { onBeforeUnmount, watch } from 'vue';

const props = defineProps({ open: Boolean, title: String, subtitle: String, width: { type: String, default: 'max-w-lg' }, persistent: Boolean });
const emit = defineEmits(['close']);
const onKey = (e) => { if (e.key === 'Escape') emit('close'); };
watch(() => props.open, (v) => { v ? window.addEventListener('keydown', onKey) : window.removeEventListener('keydown', onKey); }, { immediate: true });
onBeforeUnmount(() => window.removeEventListener('keydown', onKey));
</script>

<template>
    <Teleport to="body">
        <div v-if="open" class="fixed inset-0 z-40 grid place-items-center bg-black/50 p-4" role="dialog" aria-modal="true" :aria-label="title" @click.self="!persistent && emit('close')">
            <div class="max-h-[92dvh] w-full overflow-auto rounded-3xl bg-surface p-5 shadow-2xl sm:p-6" :class="width">
                <div class="mb-1 flex justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-2xl font-semibold">{{ title }}</h2>
                        <p v-if="subtitle" class="truncate text-sm text-muted">{{ subtitle }}</p>
                    </div>
                    <button type="button" aria-label="Close" @click="emit('close')">✕</button>
                </div>
                <slot />
            </div>
        </div>
    </Teleport>
</template>
