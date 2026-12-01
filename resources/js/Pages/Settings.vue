<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { size } from '../lib/format';
import { setTheme, theme } from '../lib/theme';

const props = defineProps({ me: Object, storage: Object, sessions: Array });
const form = useForm({ name: props.me.name });
const draftTheme = ref(theme.value), saving = ref(false);
const dirty = computed(() => form.name.trim() !== props.me.name || draftTheme.value !== theme.value);
const st = computed(() => props.storage);
const pct = (n) => Math.min(100, (n / (st.value.quota || 1)) * 100);
const browser = (ua) => (/edg/i.test(ua) ? 'Edge' : /chrome|crios/i.test(ua) ? 'Chrome' : /firefox|fxios/i.test(ua) ? 'Firefox' : /safari/i.test(ua) ? 'Safari' : 'Browser');

function save() {
    setTheme(draftTheme.value);
    if (form.name.trim() === props.me.name) return;
    saving.value = true;
    form.patch('/profile', { preserveScroll: true, onFinish: () => (saving.value = false) });
}
function cancel() { form.name = props.me.name; draftTheme.value = theme.value; }
const signOut = () => router.post('/logout');
const signOutOthers = () => router.post('/settings/sign-out-others', {}, { preserveScroll: true });
</script>

<template>
    <Head title="Settings" />
    <h1 class="mb-6 text-4xl font-semibold tracking-tight">Settings</h1>
    <div class="grid max-w-3xl gap-5">
        <section class="card"><h2 class="mb-3 text-lg font-semibold">Personal information</h2>
            <label class="block text-sm font-medium">Display name<input v-model="form.name" class="field mt-1.5" maxlength="80" /></label>
            <p v-if="form.errors.name" class="mt-2 text-sm text-red-600" role="alert">{{ form.errors.name }}</p>
            <p class="mt-3 text-sm text-muted">Email: {{ me.email }} · <a href="/profile" class="text-accent">Change photo or email</a></p></section>

        <section class="card"><h2 class="mb-3 text-lg font-semibold">Security</h2>
            <ul class="space-y-2 text-sm">
                <li class="flex justify-between"><span class="text-muted">Email verification</span><span :class="['pill', me.verified ? 'bg-emerald-500/15 text-emerald-600' : 'bg-amber-500/15 text-amber-600']">{{ me.verified ? 'Verified' : 'Not verified' }}</span></li>
                <li class="flex justify-between"><span class="text-muted">Active sessions</span><span>{{ sessions.length || 1 }}</span></li>
                <li v-for="s in sessions" :key="s.id" class="flex justify-between gap-3 text-muted"><span class="truncate">{{ browser(s.agent) }}<template v-if="s.current"> · this device</template></span><span class="shrink-0">{{ new Date(s.at).toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) }}</span></li>
            </ul>
            <div class="mt-4 flex flex-wrap gap-2"><a href="/profile" class="btn">Change password</a><button v-if="sessions.length > 1" class="btn" @click="signOutOthers">Sign out other devices</button><button class="btn" @click="signOut">Sign out</button></div></section>

        <section class="card"><h2 class="mb-3 text-lg font-semibold">Appearance</h2>
            <div class="flex gap-3"><label v-for="t in ['light', 'dark']" :key="t" :class="['flex-1 cursor-pointer rounded-xl border p-3 capitalize', draftTheme === t ? 'border-accent bg-accent-soft' : 'border-line']"><input v-model="draftTheme" type="radio" :value="t" class="mr-2" />{{ t }} mode</label></div></section>

        <section class="card"><h2 class="mb-3 text-lg font-semibold">Storage</h2>
            <p><b class="text-2xl font-semibold">{{ size(st.used) }}</b> <span class="text-muted">of {{ size(st.quota) }} used · {{ size(Math.max(0, st.quota - st.used)) }} remaining</span></p>
            <div class="my-3 flex h-2.5 overflow-hidden rounded-full bg-line"><div class="bg-accent" :style="{ width: pct(st.originals) + '%' }" /><div class="bg-sky-400" :style="{ width: pct(st.variants) + '%' }" /><div class="bg-amber-400" :style="{ width: pct(st.trash) + '%' }" /></div>
            <ul class="space-y-1 text-sm text-muted">
                <li class="flex justify-between"><span><i class="mr-2 inline-block size-2 rounded-full bg-accent" />Original photos ({{ st.photos }})</span><span>{{ size(st.originals) }}</span></li>
                <li class="flex justify-between"><span><i class="mr-2 inline-block size-2 rounded-full bg-sky-400" />Generated sizes</span><span>{{ size(st.variants) }}</span></li>
                <li class="flex justify-between"><span><i class="mr-2 inline-block size-2 rounded-full bg-amber-400" />Trash</span><span>{{ size(st.trash) }}</span></li>
                <li class="flex justify-between"><span>Albums</span><span>{{ st.albums }}</span></li>
            </ul>
            <p class="mt-3 text-xs text-muted">Profile photos are not counted toward your storage.</p></section>

        <div class="flex items-center justify-end gap-2"><button class="btn" :disabled="!dirty || saving" @click="cancel">Cancel</button><button class="btn btn-p" :disabled="!dirty || saving" @click="save">{{ saving ? 'Saving…' : 'Save changes' }}</button></div>
    </div>
</template>
