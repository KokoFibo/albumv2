<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { ago, when } from '../../lib/format';

defineProps({ checks: Object, env: String, time: String, mailer: String, cleanup: Object });
const busy = ref(false);
const load = () => router.reload({ onStart: () => (busy.value = true), onFinish: () => (busy.value = false) });
const rows = [['database', 'Database (MySQL)'], ['storage', 'File storage (R2)']];
</script>

<template>
    <Head title="System Status" />
    <div class="mb-5 flex items-center justify-between"><p class="text-sm text-muted">Checked just now from the server.</p><button class="btn" :disabled="busy" @click="load">{{ busy ? 'Checking…' : 'Check again' }}</button></div>
    <div class="overflow-hidden rounded-2xl border border-line bg-surface"><ul class="divide-y divide-line text-sm">
        <li v-for="[k, l] in rows" :key="k" class="flex items-center justify-between gap-3 p-4"><div><b class="font-medium">{{ l }}</b><div v-if="checks[k].error" class="text-xs text-red-600">{{ checks[k].error }}</div></div>
            <div class="flex items-center gap-3"><span class="text-xs text-muted">{{ checks[k].ms }} ms</span><span :class="['pill', checks[k].ok ? 'bg-emerald-500/15 text-emerald-600' : 'bg-red-500/15 text-red-600']">{{ checks[k].ok ? 'OK' : 'Problem' }}</span></div></li>
        <li class="flex items-center justify-between gap-3 p-4"><div><b class="font-medium">Daily cleanup</b><div class="text-xs text-muted">{{ cleanup.message }} Last run: {{ cleanup.lastRun ? `${when(cleanup.lastRun)} (${ago(cleanup.lastRun)})` : 'never' }}</div></div>
            <span :class="['pill', cleanup.warn ? 'bg-amber-500/15 text-amber-600' : 'bg-emerald-500/15 text-emerald-600']">{{ cleanup.warn ? 'Attention' : 'OK' }}</span></li></ul></div>
    <p class="mt-3 text-xs text-muted">Environment: {{ env }} · mail: {{ mailer }}<template v-if="mailer === 'log'"> (e-mails are only written to the log file)</template>. <Link href="/admin/jobs" class="text-accent">Open Background Jobs</Link></p>
</template>
