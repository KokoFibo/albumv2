<script setup>
import { Head } from '@inertiajs/vue3';
import AlbumsView from '../../Components/AlbumsView.vue';

defineProps({ albums: Array });
</script>

<template>
    <Head title="Albums" />
    <h1 class="mb-6 text-4xl font-semibold tracking-tight">Albums</h1>
    <AlbumsView :albums="albums" show-create />
</template>
