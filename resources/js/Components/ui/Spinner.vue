<script setup>
defineProps({ size: { type: Number, default: 18 } });
</script>
<template>
    <svg :width="size" :height="size" viewBox="0 0 24 24" fill="none" class="animate-spin" aria-label="Loading">
        <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".22" stroke-width="3" />
        <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
    </svg>
</template>
