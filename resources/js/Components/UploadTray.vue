<script setup>
import { batch } from '../lib/upload';

defineEmits(['open']);
</script>

<template>
    <button v-if="batch.active" class="fixed bottom-4 right-4 z-30 w-64 rounded-2xl border border-line bg-surface p-3 text-left shadow-xl lg:bottom-6" @click="$emit('open')">
        <div class="flex justify-between text-sm font-medium"><span>Uploading {{ batch.done + batch.skipped + batch.failed }} of {{ batch.count }}</span><span>{{ batch.pct }}%</span></div>
        <div class="mt-2 h-1.5 rounded-full bg-line"><div class="h-full rounded-full bg-accent transition-all" :style="{ width: batch.pct + '%' }" /></div>
    </button>
</template>
