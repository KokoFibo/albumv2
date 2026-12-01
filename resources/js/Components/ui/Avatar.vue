<script setup>
import { computed } from 'vue';

const props = defineProps({ src: String, name: { type: String, default: '?' }, size: { type: Number, default: 36 } });
const initials = computed(() => props.name.trim().split(/\s+/).slice(0, 2).map((w) => w[0]?.toUpperCase()).join('') || '?');
const hue = computed(() => [...props.name].reduce((a, c) => (a * 31 + c.charCodeAt(0)) % 360, 7));
</script>

<template>
    <span class="inline-grid shrink-0 place-items-center overflow-hidden rounded-full font-semibold text-white select-none" :style="{ width: size + 'px', height: size + 'px', fontSize: size * 0.38 + 'px', background: src ? 'var(--raised)' : `hsl(${hue} 55% 48%)` }">
        <img v-if="src" :src="src" :alt="name" class="h-full w-full object-cover" loading="lazy" decoding="async" />
        <template v-else>{{ initials }}</template>
    </span>
</template>
