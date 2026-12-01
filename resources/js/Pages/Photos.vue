<script setup>
import { Head } from '@inertiajs/vue3';
import PhotoBrowser from '../Components/PhotoBrowser.vue';

defineProps({ mode: String });
</script>

<template>
    <Head :title="mode === 'favorites' ? 'Favorites' : 'Photos'" />
    <template v-if="mode === 'favorites'"><h1 class="mb-1 text-4xl font-semibold tracking-tight">Favorites</h1><p class="mb-6 text-muted">Private to you.</p></template>
    <h1 v-else class="mb-6 text-4xl font-semibold tracking-tight">Photos</h1>
    <PhotoBrowser :key="mode" :mode="mode" />
</template>
