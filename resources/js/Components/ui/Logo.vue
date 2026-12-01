<script setup>
import Icon from './Icon.vue';
defineProps({ size: { type: Number, default: 30 }, text: { type: Boolean, default: true } });
</script>
<template>
    <span class="inline-flex items-center gap-2.5 font-semibold tracking-tight text-fg">
        <span class="grid place-items-center rounded-[10px] text-white" :style="{ width: size + 'px', height: size + 'px', background: 'linear-gradient(135deg, #7480ff, #b36bff)' }"><Icon name="logo" :size="size * 0.66" /></span>
        <span v-if="text" class="text-lg">Album</span>
    </span>
</template>
