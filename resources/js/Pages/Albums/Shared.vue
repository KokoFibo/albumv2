<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { api } from '../../lib/api';
import { shortDate } from '../../lib/format';
import { confirm, toast } from '../../lib/ui';

defineProps({ albums: Array });
async function leave(a) {
    if (!(await confirm({ title: `Leave “${a.name}”?`, message: `You will lose access until ${a.ownerName} shares it again.`, confirmText: 'Leave album', danger: true }))) return;
    try { await api(`/albums/${a.id}/members/${usePage().props.auth.id}`, { method: 'DELETE' }); toast('You left the album.'); router.reload({ only: ['albums'] }); } catch (e) { toast(e.message, 'error'); }
}
</script>

<template>
    <Head title="Shared with Me" />
    <div class="mb-6"><h1 class="text-4xl font-semibold tracking-tight">Shared with Me</h1><p class="mt-1 text-muted">Albums other members have shared with you.</p></div>
    <div v-if="!albums.length" class="py-24 text-center text-muted"><h2 class="text-2xl font-semibold text-ink">No shared albums yet</h2><p class="mt-1">When another member shares an album with you, it will appear here.</p></div>
    <div v-else class="grid grid-cols-2 gap-x-3 gap-y-8 md:grid-cols-3 xl:grid-cols-4 lg:gap-x-5">
        <div v-for="a in albums" :key="a.id" class="group">
            <Link :href="`/albums/${a.id}`" class="block">
                <div class="relative aspect-[4/3] overflow-hidden rounded-2xl bg-surface2 shadow-[0_-6px_0_-2px_var(--b),0_-11px_0_-5px_var(--s2)] transition duration-300 group-hover:-translate-y-1" :style="{ backgroundImage: a.cover?.lqip ? `url(${a.cover.lqip})` : 'none', backgroundSize: 'cover' }">
                    <img v-if="a.cover" :src="a.cover.sm" :srcset="`${a.cover.sm} 640w, ${a.cover.md} 1280w`" sizes="(min-width:1280px) 25vw, (min-width:768px) 33vw, 50vw" :alt="a.name" loading="lazy" decoding="async" class="size-full object-cover transition duration-500 group-hover:scale-105" />
                    <span class="absolute left-2.5 top-2.5 rounded-full bg-accent px-2.5 py-0.5 text-xs text-white">{{ a.role === 'editor' ? 'Editor' : 'Viewer' }}</span>
                </div>
                <h3 class="mt-3.5 text-[17px] font-medium">{{ a.name }}</h3>
                <p class="text-sm text-muted">{{ a.count }} Photo{{ a.count === 1 ? '' : 's' }} · Shared by {{ a.ownerName }}</p>
                <p class="text-xs text-muted">Updated {{ shortDate(a.updatedAt) }}</p>
            </Link>
            <button class="mt-1 text-xs text-muted hover:text-red-600" @click="leave(a)">Leave album</button>
        </div>
    </div>
</template>
