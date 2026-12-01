<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { bytes, cap, statusStyle } from '../../lib/format';

defineProps({ members: Array, totals: Object });
</script>

<template>
    <Head title="Storage Management" />
    <div class="card mb-5"><div class="text-sm text-muted">Total storage used</div><div class="mt-1 text-3xl font-semibold">{{ bytes(totals.used) }} <span class="text-lg font-normal text-muted">of {{ bytes(totals.quota) }} allocated</span></div>
        <div class="mt-3 h-2 rounded-full bg-line"><div class="h-full rounded-full bg-accent" :style="{ width: Math.min(100, (totals.used / (totals.quota || 1)) * 100) + '%' }" /></div></div>
    <div class="overflow-x-auto rounded-2xl border border-line bg-surface"><table class="rtable w-full text-left text-sm">
        <thead class="text-muted"><tr><th class="p-3">Member</th><th>Status</th><th class="min-w-48">Usage</th><th>Photos</th><th /></tr></thead>
        <tbody>
            <tr v-for="m in members" :key="m.id" class="border-t border-line"><td data-primary class="p-3"><b class="font-medium">{{ m.name }}</b><div class="text-muted">{{ m.email }}</div></td>
                <td data-label="Status"><span :class="['pill', statusStyle[cap(m.status)]]">{{ cap(m.status) }}</span></td>
                <td data-label="Usage"><div class="h-1.5 w-40 rounded-full bg-line"><div :class="['h-full rounded-full', m.used / (m.quota || 1) > 0.9 ? 'bg-amber-500' : 'bg-accent']" :style="{ width: Math.min(100, (m.used / (m.quota || 1)) * 100) + '%' }" /></div><div class="mt-1 text-xs text-muted">{{ bytes(m.used) }} of {{ bytes(m.quota) }}</div></td>
                <td data-label="Photos">{{ m.photos }}</td><td data-actions class="p-2 text-right"><Link href="/admin/members" class="btn !h-8">Change quota</Link></td></tr>
            <tr v-if="!members.length"><td colspan="5" class="p-8 text-center text-muted">No members yet.</td></tr></tbody></table></div>
    <p class="mt-3 text-xs text-muted">Totals only. Administrators cannot see members' photos, albums or locations.</p>
</template>
