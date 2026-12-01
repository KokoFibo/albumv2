<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { api } from '../../lib/api';
import { useEscape } from '../../lib/esc';
import { cap, day, statusStyle } from '../../lib/format';

const GB = 1073741824;
const props = defineProps({ members: Array, defaults: Object });
const q = ref(''), f = ref('All'), sel = ref(null), dName = ref(''), dQuota = ref(1), del = ref(''), dErr = ref('');
const shown = computed(() => props.members.filter((m) => (f.value === 'All' || m.status === f.value.toLowerCase()) && (m.name + ' ' + m.email).toLowerCase().includes(q.value.trim().toLowerCase())));
const cur = computed(() => props.members.find((m) => m.id === sel.value));
const isSuper = computed(() => cur.value?.role === 'super_admin');
const open = (m) => { sel.value = m.id; dName.value = m.name; dQuota.value = Math.max(1, Math.round(m.quota / GB)); del.value = ''; dErr.value = ''; };
const done = { preserveScroll: true, onSuccess: () => (sel.value = null) };
const save = () => router.patch(`/admin/members/${cur.value.id}`, { name: dName.value, quotaGB: Number(dQuota.value) }, { ...done, onError: (e) => (dErr.value = e.quotaGB || e.name || 'The changes could not be saved.') });
const toggle = () => router.patch(`/admin/members/${cur.value.id}`, { status: cur.value.status === 'active' ? 'suspended' : 'active' }, done);
const remove = () => router.delete(`/admin/members/${cur.value.id}`, done);

// Add user: the person gets an invitation e-mail and chooses their own password
const addOpen = ref(false), aEmail = ref(''), aQuota = ref(50), aDays = ref(7), aBusy = ref(false), aErr = ref(''), aMsg = ref(''), aLink = ref('');
function openAdd() { aEmail.value = ''; aQuota.value = props.defaults.quotaGB; aDays.value = props.defaults.days; aErr.value = aMsg.value = aLink.value = ''; addOpen.value = true; }
async function invite() {
    aErr.value = aMsg.value = aLink.value = ''; aBusy.value = true;
    try {
        const r = await api('/admin/invitations', { method: 'POST', body: { email: aEmail.value.trim(), quotaGB: Number(aQuota.value), days: Number(aDays.value) } });
        aEmail.value = '';
        if (r.link && !r.mailed) { aLink.value = r.link; aMsg.value = 'The email could not be sent. Send this link to the person yourself.'; }
        else aMsg.value = 'Invitation sent. They will appear in this list after they create their password.';
    } catch (e) { aErr.value = e.message; }
    aBusy.value = false;
}
useEscape(() => { if (addOpen.value) addOpen.value = false; else sel.value = null; });
</script>

<template>
    <Head title="Members" />
    <div class="mb-4 flex flex-wrap gap-2"><input v-model="q" placeholder="Search by name or email" class="field max-w-xs" />
        <select v-model="f" class="field w-40"><option>All</option><option>Active</option><option>Suspended</option></select>
        <button class="btn btn-p ml-auto" @click="openAdd">+ Add user</button></div>
    <div class="overflow-x-auto rounded-2xl border border-line bg-surface"><table class="rtable w-full text-left text-sm">
        <thead class="text-muted"><tr><th class="p-3">Member</th><th>Status</th><th>Storage</th><th>Created</th><th>Last activity</th></tr></thead>
        <tbody><tr v-for="m in shown" :key="m.id" class="cursor-pointer border-t border-line hover:bg-surface2" @click="open(m)">
            <td data-primary class="p-3"><b class="font-medium">{{ m.name }}</b><div class="text-muted">{{ m.email }}</div></td>
            <td data-label="Status"><span :class="['pill', statusStyle[cap(m.status)]]">{{ cap(m.status) }}</span></td>
            <td data-label="Storage">{{ (m.used / GB).toFixed(1) }} / {{ Math.round(m.quota / GB) }} GB</td><td data-label="Created">{{ day(m.createdAt) }}</td><td data-label="Last activity">{{ day(m.lastActive) }}</td></tr>
            <tr v-if="!shown.length"><td colspan="5" class="p-8 text-center text-muted">No members match your search.</td></tr></tbody></table></div>

    <div v-if="cur" class="fixed inset-0 z-40 flex justify-end bg-black/40"><div class="w-full max-w-md overflow-auto bg-surface p-6">
        <div class="flex justify-between"><h2 class="text-2xl font-semibold">Member details</h2><button aria-label="Close" @click="sel = null">✕</button></div>
        <label class="mt-5 block text-sm font-medium">Display name<input v-model="dName" class="field mt-1.5" maxlength="80" /></label>
        <p class="mt-3 text-sm text-muted">{{ cur.email }} · created {{ day(cur.createdAt) }} · last active {{ day(cur.lastActive) }}</p>
        <label class="mt-4 block text-sm font-medium">Storage quota (GB)<input v-model.number="dQuota" type="number" min="1" max="10000" class="field mt-1.5" /></label>
        <div class="my-3 h-2 rounded-full bg-line"><div class="h-full rounded-full bg-accent" :style="{ width: Math.min(100, (cur.used / (cur.quota || 1)) * 100) + '%' }" /></div>
        <p class="text-sm text-muted">{{ (cur.used / GB).toFixed(1) }} GB used. Only totals are visible to administrators.</p>
        <p v-if="dErr" class="mt-3 rounded-xl bg-red-500/10 px-3 py-2 text-sm text-red-600" role="alert">{{ dErr }}</p>
        <div class="mt-5 flex gap-2"><button v-if="!isSuper" class="btn" @click="toggle">{{ cur.status === 'active' ? 'Suspend' : 'Activate' }}</button><button class="btn btn-p" @click="save">Save</button></div>
        <p v-if="isSuper" class="mt-3 text-xs text-muted">A Super Admin account cannot be suspended or deleted here.</p>
        <div v-if="!isSuper" class="mt-8 rounded-xl border border-red-500/30 p-4"><h3 class="font-semibold text-red-600">Delete account</h3><p class="my-2 text-sm text-muted">Type <b>DELETE</b> to confirm. This permanently removes the member and their library.</p>
            <input v-model="del" class="field" /><button class="btn btn-d mt-2" :disabled="del !== 'DELETE'" @click="remove">Delete member</button></div></div></div>

    <div v-if="addOpen" class="fixed inset-0 z-40 grid place-items-center bg-black/50 p-4">
        <form class="w-full max-w-md space-y-4 rounded-3xl bg-surface p-6" @submit.prevent="invite">
            <div class="flex justify-between"><h2 class="text-2xl font-semibold">Add user</h2><button type="button" aria-label="Close" @click="addOpen = false">✕</button></div>
            <p class="text-sm text-muted">We send an invitation by email. The person chooses their own password the first time. If they forget it later, they can use "Forgot your password?".</p>
            <label class="block text-sm font-medium">Email address<input v-model="aEmail" type="email" required placeholder="name@example.com" class="field mt-1.5" /></label>
            <div class="grid grid-cols-2 gap-3">
                <label class="block text-sm font-medium">Storage quota (GB)<input v-model.number="aQuota" type="number" min="1" max="10000" class="field mt-1.5" /></label>
                <label class="block text-sm font-medium">Invitation expires in<select v-model.number="aDays" class="field mt-1.5"><option :value="1">1 day</option><option :value="3">3 days</option><option :value="7">7 days</option><option :value="14">14 days</option><option :value="30">30 days</option></select></label>
            </div>
            <p v-if="aErr" class="rounded-xl bg-red-500/10 px-3 py-2 text-sm text-red-600" role="alert">{{ aErr }}</p>
            <p v-if="aMsg" class="rounded-xl bg-emerald-500/10 px-3 py-2 text-sm text-emerald-600" role="status">{{ aMsg }}</p>
            <p v-if="aLink" class="break-all rounded-xl border border-line bg-surface2 p-3 text-sm">Invitation link: <a :href="aLink" class="text-accent">{{ aLink }}</a></p>
            <div class="flex items-center justify-between gap-2"><a href="/admin/invitations" class="text-sm text-accent">View all invitations</a>
                <div class="flex gap-2"><button type="button" class="btn" @click="addOpen = false">Close</button><button class="btn btn-p" :disabled="aBusy">{{ aBusy ? 'Sending…' : 'Send invitation' }}</button></div></div>
        </form>
    </div>
</template>
