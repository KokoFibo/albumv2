<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AlbumsView from '../Components/AlbumsView.vue';
import PhotoBrowser from '../Components/PhotoBrowser.vue';
import { gb } from '../lib/format';
import { emit } from '../lib/ui';

defineProps({ albums: Array });
const user = computed(() => usePage().props.auth);
const hello = () => { const h = new Date().getHours(); return h < 5 ? 'Good evening' : h < 12 ? 'Good morning' : h < 18 ? 'Good afternoon' : 'Good evening'; };
const quick = [['/favorites', 'Favorites'], ['/shared', 'Shared albums'], ['/photos', 'Recent uploads'], ['/trash', 'Trash']];
</script>

<template>
    <Head title="Home" />
    <div class="flex flex-wrap items-end justify-between gap-6">
        <div><h1 class="text-4xl font-semibold tracking-tight">{{ hello() }}<span v-if="user.name">, {{ user.name }}</span>.</h1><p class="mt-1 text-lg text-muted">Your library, beautifully kept.</p></div>
        <div class="flex gap-2"><button class="btn btn-p" @click="emit('open-upload', {})">Upload Photos</button><Link href="/albums?new=1" class="btn">Create Album</Link></div>
    </div>
    <div class="mt-6 max-w-md rounded-2xl bg-surface2 p-4 text-sm">
        <div class="flex justify-between"><span class="text-muted">Storage</span><span>{{ gb(user.used) }} of {{ gb(user.quota) }} GB used · {{ gb(Math.max(0, user.quota - user.used)) }} GB left</span></div>
        <div class="mt-2 h-1.5 rounded-full bg-line"><div class="h-full rounded-full bg-accent" :style="{ width: Math.min(100, (user.used / (user.quota || 1)) * 100) + '%' }" /></div>
    </div>
    <div class="mb-4 mt-12 flex items-baseline justify-between"><h2 class="text-2xl font-semibold">Albums</h2><Link href="/albums" class="text-sm text-accent">See all</Link></div>
    <AlbumsView :albums="albums" />
    <div class="mb-4 mt-12 flex items-baseline justify-between"><h2 class="text-2xl font-semibold">Recently added</h2><Link href="/photos" class="text-sm text-accent">All photos</Link></div>
    <PhotoBrowser mode="photos" compact />
    <div class="mb-4 mt-12"><h2 class="text-2xl font-semibold">Quick access</h2></div>
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4"><Link v-for="[h, l] in quick" :key="h" :href="h" class="card !p-4 font-medium hover:border-accent">{{ l }}</Link></div>
</template>
