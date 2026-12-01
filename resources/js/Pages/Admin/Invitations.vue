<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { api } from '../../lib/api';
import { cap, day, statusStyle } from '../../lib/format';
import { confirm } from '../../lib/ui';

const props = defineProps({ invitations: Array, defaults: Object });
const email = ref(''), quota = ref(props.defaults.quotaGB), days = ref(props.defaults.days);
const busy = ref(false), err = ref(''), msg = ref(''), devLink = ref(''), q = ref(''), f = ref('All');
const shown = computed(() => props.invitations.filter((i) => (f.value === 'All' || i.state === f.value.toLowerCase()) && i.email.toLowerCase().includes(q.value.trim().toLowerCase())));
const reload = () => router.reload({ only: ['invitations'], preserveScroll: true });

async function run(fn, ok) {
    err.value = msg.value = devLink.value = ''; busy.value = true;
    try { const r = await fn(); if (r?.link && !r.mailed) devLink.value = r.link; msg.value = r?.link && !r.mailed ? 'The email could not be sent. Use the link below.' : ok; reload(); } catch (e) { err.value = e.message; }
    busy.value = false;
}
const create = () => run(async () => { const r = await api('/admin/invitations', { method: 'POST', body: { email: email.value.trim(), quotaGB: Number(quota.value), days: Number(days.value) } }); email.value = ''; return r; }, 'Invitation sent.');
const resend = (i) => run(() => api(`/admin/invitations/${i.id}/resend`, { method: 'POST' }), 'Invitation sent again.');
async function revoke(i) {
    if (!(await confirm({ title: 'Revoke invitation?', message: `${i.email} will no longer be able to use the link.`, confirmText: 'Revoke', danger: true }))) return;
    run(() => api(`/admin/invitations/${i.id}`, { method: 'DELETE' }), 'Invitation revoked.');
}
</script>

<template>
    <Head title="Invitations" />
    <form class="card mb-6 grid gap-3 sm:grid-cols-[1fr_110px_120px_auto] sm:items-end" @submit.prevent="create">
        <label class="block text-sm font-medium">Email address<input v-model="email" type="email" required placeholder="name@example.com" class="field mt-1.5" /></label>
        <label class="block text-sm font-medium">Quota (GB)<input v-model.number="quota" type="number" min="1" max="10000" class="field mt-1.5" /></label>
        <label class="block text-sm font-medium">Expires in<select v-model.number="days" class="field mt-1.5"><option :value="1">1 day</option><option :value="3">3 days</option><option :value="7">7 days</option><option :value="14">14 days</option><option :value="30">30 days</option></select></label>
        <button class="btn btn-p" :disabled="busy">Send invitation</button></form>
    <p v-if="err" class="mb-3 text-sm text-red-600" role="alert">{{ err }}</p>
    <p v-if="msg" class="mb-3 text-sm text-emerald-600" role="status">{{ msg }}</p>
    <p v-if="devLink" class="mb-3 break-all rounded-xl border border-line bg-surface2 p-3 text-sm">Invitation link: <a :href="devLink" class="text-accent">{{ devLink }}</a></p>
    <div class="mb-4 flex flex-wrap gap-2"><input v-model="q" placeholder="Search invitations" class="field max-w-xs" /><select v-model="f" class="field w-40"><option>All</option><option>Pending</option><option>Accepted</option><option>Expired</option><option>Revoked</option></select></div>
    <div class="overflow-x-auto rounded-2xl border border-line bg-surface"><table class="rtable w-full text-left text-sm"><thead class="text-muted"><tr><th class="p-3">Email</th><th>Status</th><th>Quota</th><th>Created</th><th>Expires</th><th>Accepted</th><th /></tr></thead>
        <tbody><tr v-for="i in shown" :key="i.id" class="border-t border-line"><td data-primary class="break-all p-3">{{ i.email }}</td><td data-label="Status"><span :class="['pill', statusStyle[cap(i.state)]]">{{ cap(i.state) }}</span></td><td data-label="Quota">{{ i.quotaGB }} GB</td><td data-label="Created">{{ day(i.createdAt) }}</td><td data-label="Expires">{{ day(i.expiresAt) }}</td><td data-label="Accepted">{{ day(i.acceptedAt) }}</td>
            <td data-actions class="space-x-1 whitespace-nowrap p-2 text-right"><button v-if="['pending', 'expired', 'revoked'].includes(i.state)" class="btn !h-8" :disabled="busy" @click="resend(i)">Resend</button><button v-if="i.state === 'pending'" class="btn btn-d !h-8" :disabled="busy" @click="revoke(i)">Revoke</button></td></tr>
            <tr v-if="!shown.length"><td colspan="7" class="p-8 text-center text-muted">No invitations found.</td></tr></tbody></table></div>
</template>
