<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { bytes } from '../../lib/format';

defineProps({ s: Object });
const label = { ok: ['All systems operational', 'Healthy', 'bg-emerald-500/15 text-emerald-600'], warn: ['Needs attention', 'Attention', 'bg-amber-500/15 text-amber-600'], down: ['A system check failed', 'Problem', 'bg-red-500/15 text-red-600'] };
</script>

<template>
    <Head title="Overview" />
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <Link href="/admin/members" class="card hover:border-accent"><div class="text-sm text-muted">Members</div><div class="mt-1 text-3xl font-semibold">{{ s.members }}</div><div class="text-xs text-muted">{{ s.active }} active · {{ s.suspended }} suspended or disabled</div></Link>
        <Link href="/admin/invitations" class="card hover:border-accent"><div class="text-sm text-muted">Pending invitations</div><div class="mt-1 text-3xl font-semibold">{{ s.pendingInvites }}</div></Link>
        <Link href="/admin/storage" class="card hover:border-accent"><div class="text-sm text-muted">Storage used</div><div class="mt-1 text-3xl font-semibold">{{ bytes(s.used) }}</div><div class="text-xs text-muted">of {{ bytes(s.quota) }} allocated</div></Link>
        <div class="card"><div class="text-sm text-muted">Photos · albums</div><div class="mt-1 text-3xl font-semibold">{{ s.photos }} <span class="text-lg text-muted">· {{ s.albums }}</span></div></div>
        <Link href="/admin/uploads" class="card hover:border-accent"><div class="text-sm text-muted">Uploads, last 7 days</div><div class="mt-1 text-3xl font-semibold">{{ s.uploads7d }}</div></Link>
        <Link href="/admin/uploads" :class="['card hover:border-accent', s.failed > 0 && '!border-amber-500/50']"><div class="text-sm text-muted">Failed or stuck uploads</div><div class="mt-1 text-3xl font-semibold">{{ s.failed }}</div></Link>
    </div>
    <Link href="/admin/status" class="card mt-5 flex items-center justify-between hover:border-accent">
        <div><h2 class="text-lg font-semibold">{{ label[s.health][0] }}</h2><p class="text-sm text-muted">Database, file storage and the daily cleanup. Open System Status for details.</p></div>
        <span :class="['pill', label[s.health][2]]">{{ label[s.health][1] }}</span>
    </Link>
</template>
