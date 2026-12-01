<script setup>
import { computed } from 'vue';
const props = defineProps({ used: Number, total: Number });
const p = computed(() => (props.total > 0 ? Math.min(100, (props.used / props.total) * 100) : 0));
</script>
<template>
    <div class="h-2 w-full overflow-hidden rounded-full bg-raised" role="progressbar" :aria-valuenow="Math.round(p)" aria-valuemin="0" aria-valuemax="100">
        <div class="h-full rounded-full transition-[width] duration-500" :class="p > 90 ? 'bg-danger' : p > 75 ? 'bg-warn' : 'bg-accent'" :style="{ width: p + '%' }" />
    </div>
</template>
