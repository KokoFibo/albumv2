<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed } from 'vue';
import { bytes } from '../../lib/format';

const props = defineProps({ series: Array, days: Number });
const rows = computed(() => props.series);
const max = computed(() => Math.max(1, ...rows.value.map((r) => r.count)));
const total = computed(() => rows.value.reduce((a, r) => a + r.count, 0));
const fails = computed(() => rows.value.reduce((a, r) => a + r.failed, 0));
const short = (d) => new Date(d + 'T00:00:00').toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
const go = (e) => router.get('/admin/uploads', { days: e.target.value }, { preserveScroll: true });
</script>

<template>
    <Head title="Upload Activity" />
    <div class="mb-4 flex flex-wrap items-center gap-3"><select :value="days" class="field !w-40" @change="go"><option :value="7">Last 7 days</option><option :value="14">Last 14 days</option><option :value="30">Last 30 days</option></select>
        <span class="text-sm text-muted">{{ total }} uploads · {{ fails }} failed or stuck</span></div>
    <div class="card mb-5"><div class="flex h-40 items-end gap-1.5" role="img" aria-label="Uploads per day">
        <div v-for="r in rows" :key="r.date" class="group flex h-full flex-1 flex-col justify-end" :title="`${short(r.date)}: ${r.count} uploads`"><div class="w-full rounded-t bg-accent/80 transition group-hover:bg-accent" :style="{ height: (r.count / max) * 100 + '%', minHeight: r.count ? '3px' : '0' }" /></div></div>
        <div class="mt-2 flex justify-between text-xs text-muted"><span>{{ rows.length ? short(rows[0].date) : '' }}</span><span>{{ rows.length ? short(rows[rows.length - 1].date) : '' }}</span></div></div>
    <div class="overflow-x-auto rounded-2xl border border-line bg-surface"><table class="rtable w-full text-left text-sm"><thead class="text-muted"><tr><th class="p-3">Day</th><th>Uploads</th><th>Size</th><th>Failed or stuck</th></tr></thead>
        <tbody><tr v-for="r in [...rows].reverse()" :key="r.date" class="border-t border-line"><td data-label="Day" class="p-3">{{ short(r.date) }}</td><td data-label="Uploads">{{ r.count }}</td><td data-label="Size">{{ bytes(r.bytes) }}</td><td data-label="Failed or stuck" :class="r.failed ? 'text-amber-600' : 'text-muted'">{{ r.failed }}</td></tr>
            <tr v-if="!rows.length"><td colspan="4" class="p-8 text-center text-muted">No data.</td></tr></tbody></table></div>
    <p class="mt-3 text-xs text-muted">"Stuck" means an upload that started more than an hour ago and never finished. They are cleaned up automatically after 24 hours.</p>
</template>
