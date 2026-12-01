<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';

defineProps({ align: { type: String, default: 'right' }, width: { type: String, default: 'w-60' } });
const open = ref(false);
const root = ref(null);
const close = () => (open.value = false);
const onDoc = (e) => { if (root.value && !root.value.contains(e.target)) close(); };
const onKey = (e) => { if (e.key === 'Escape') close(); };
onMounted(() => { document.addEventListener('pointerdown', onDoc); document.addEventListener('keydown', onKey); });
onBeforeUnmount(() => { document.removeEventListener('pointerdown', onDoc); document.removeEventListener('keydown', onKey); });
</script>

<template>
    <div ref="root" class="relative">
        <slot name="trigger" :open="open" :toggle="() => (open = !open)" />
        <div v-if="open" class="anim-pop absolute z-50 mt-2 rounded-2xl border border-line bg-surface p-1.5 shadow-2xl" :class="[width, align === 'right' ? 'right-0' : 'left-0']" @click="close">
            <slot :close="close" />
        </div>
    </div>
</template>
