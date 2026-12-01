<script setup>
import { Link } from '@inertiajs/vue3';
import Icon from './ui/Icon.vue';

defineProps({ album: Object });
</script>

<template>
    <Link :href="`/albums/${album.id}`" class="group block">
        <div class="aspect-[4/3] overflow-hidden rounded-2xl bg-raised" :style="{ backgroundImage: album.cover?.lqip ? `url(${album.cover.lqip})` : 'none', backgroundSize: 'cover' }">
            <img v-if="album.cover" :src="album.cover.sm" :srcset="`${album.cover.sm} 640w, ${album.cover.md} 1280w`" sizes="(min-width:1024px) 22vw, (min-width:640px) 33vw, 50vw" :alt="album.name" loading="lazy" decoding="async"
                class="tile-img h-full w-full object-cover transition duration-300 group-hover:scale-105" @load="$event.target.classList.add('ready')" />
            <div v-else class="grid h-full place-items-center text-muted"><Icon name="folder" :size="36" /></div>
        </div>
        <p class="mt-2.5 truncate font-medium">{{ album.name }}</p>
        <p class="text-xs text-muted">{{ album.count }} photo{{ album.count === 1 ? '' : 's' }}<span v-if="album.owner"> · by {{ album.owner }}</span></p>
    </Link>
</template>
