<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Icon from './ui/Icon.vue';

const page = usePage();
const admin = computed(() => page.props.auth?.role === 'super_admin');
const path = computed(() => page.url.split('?')[0]);
const active = (href, exact) => (exact ? path.value === href : path.value === href || path.value.startsWith(href + '/'));

const top = computed(() => [
    { href: '/', label: 'Home', icon: 'home', exact: true },
    ...(admin.value ? [{ href: '/admin', label: 'Overview', icon: 'grid', exact: true }] : []),
    { href: '/photos', label: 'Photos', icon: 'image' },
    { href: '/albums', label: 'Albums', icon: 'folder' },
    { href: '/favorites', label: 'Favorites', icon: 'heart' },
    { href: '/shared', label: 'Shared with me', icon: 'users' },
    { href: '/trash', label: 'Trash', icon: 'trash' },
]);
const adminItems = [
    { href: '/admin/members', label: 'Members', icon: 'user' },
    { href: '/admin/invitations', label: 'Invitations', icon: 'mail' },
    { href: '/admin/storage', label: 'Storage', icon: 'drive' },
    { href: '/admin/uploads', label: 'Upload activity', icon: 'activity' },
    { href: '/admin/jobs', label: 'Background jobs', icon: 'refresh' },
    { href: '/admin/status', label: 'System status', icon: 'shield' },
    { href: '/admin/settings', label: 'Admin settings', icon: 'sliders' },
];
</script>

<template>
    <nav class="flex flex-col gap-0.5" aria-label="Main">
        <Link v-for="i in top" :key="i.href" :href="i.href" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-[15px] font-medium transition"
            :class="active(i.href, i.exact) ? 'bg-accent-soft text-accent' : 'text-fg/85 hover:bg-raised'">
            <Icon :name="i.icon" :size="20" /> {{ i.label }}
        </Link>
        <template v-if="admin">
            <p class="mt-5 mb-1 px-3 text-xs font-semibold uppercase tracking-wider text-muted">Administration</p>
            <Link v-for="i in adminItems" :key="i.href" :href="i.href" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-[15px] font-medium transition"
                :class="active(i.href) ? 'bg-accent-soft text-accent' : 'text-fg/85 hover:bg-raised'">
                <Icon :name="i.icon" :size="20" /> {{ i.label }}
            </Link>
        </template>
    </nav>
</template>
