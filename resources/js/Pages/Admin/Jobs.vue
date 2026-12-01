<script setup>
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { ago, bytes, when } from '../../lib/format';

defineProps({ backlog: Object, runs: Array });
const busy = ref(false);
const run = () => router.post('/admin/jobs/run', {}, { preserveScroll: true, onStart: () => (busy.value = true), onFinish: () => (busy.value = false) });
const cards = [['trashDue', 'Photos waiting to be purged'], ['stalePending', 'Abandoned uploads'], ['oldLinks', 'Expired guest links']];
const describe = (r) => (r.ok ? `${r.summary?.trashed ?? 0} photos purged · ${r.summary?.pending ?? 0} abandoned uploads · ${bytes(r.summary?.freed ?? 0)} freed` : '');
</script>

<template>
    <Head title="Background Jobs" />
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3"><p class="text-sm text-muted">The cleanup runs every day at 03:00. It removes Trash older than 30 days, abandoned uploads and expired links.</p>
        <button class="btn btn-p" :disabled="busy" @click="run">{{ busy ? 'Running…' : 'Run cleanup now' }}</button></div>
    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-3">
        <div v-for="[k, l] in cards" :key="k" :class="['card', backlog[k] > 0 && '!border-amber-500/50']"><div class="text-xs text-muted">{{ l }}</div><div class="mt-1 text-2xl font-semibold">{{ backlog[k] ?? '–' }}</div></div></div>
    <h2 class="mb-2 text-lg font-semibold">Recent runs</h2>
    <div class="overflow-x-auto rounded-2xl border border-line bg-surface"><table class="rtable w-full text-left text-sm"><thead class="text-muted"><tr><th class="p-3">Finished</th><th>Result</th><th>Details</th></tr></thead>
        <tbody><tr v-for="r in runs" :key="r.id" class="border-t border-line align-top"><td data-label="Finished" class="whitespace-nowrap p-3">{{ when(r.at) }}<div class="text-xs text-muted">{{ ago(r.at) }}</div></td>
            <td data-label="Result"><span :class="['pill', r.ok ? 'bg-emerald-500/15 text-emerald-600' : 'bg-red-500/15 text-red-600']">{{ r.ok ? 'OK' : 'Needs retry' }}</span></td>
            <td data-label="Details" class="text-muted">{{ describe(r) }}<div v-if="r.summary?.error" class="text-red-600">{{ r.summary.error }}</div></td></tr>
            <tr v-if="!runs.length"><td colspan="3" class="p-8 text-center text-muted">No runs recorded yet. Use "Run cleanup now" to start one.</td></tr></tbody></table></div>
    <p class="mt-3 text-xs text-muted">Files that could not be deleted keep their quota and are retried on the next run.</p>
</template>
