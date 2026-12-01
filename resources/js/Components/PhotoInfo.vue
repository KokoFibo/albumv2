<script setup>
defineProps({ photo: Object, detail: Object, mine: Boolean });
const ex = (d, k) => d?.exif?.[k];
const expo = (v) => (v && v < 1 ? `1/${Math.round(1 / v)}s` : `${v}s`);
</script>

<template>
    <h2 class="break-words text-lg font-semibold">{{ photo.name }}</h2>
    <p class="mb-4 text-sm text-muted">{{ new Date(photo.takenAt).toLocaleString('en-US', { dateStyle: 'long', timeStyle: 'short' }) }}</p>
    <div v-if="ex(detail, 'FNumber') || ex(detail, 'ExposureTime') || ex(detail, 'ISO')" class="mb-4 grid grid-cols-3 gap-2 text-center text-sm font-medium">
        <div class="rounded-xl bg-surface2 p-2">{{ ex(detail, 'FNumber') ? 'ƒ/' + ex(detail, 'FNumber') : '–' }}<small class="block font-normal text-muted">Aperture</small></div>
        <div class="rounded-xl bg-surface2 p-2">{{ ex(detail, 'ExposureTime') ? expo(ex(detail, 'ExposureTime')) : '–' }}<small class="block font-normal text-muted">Shutter</small></div>
        <div class="rounded-xl bg-surface2 p-2">{{ ex(detail, 'ISO') || '–' }}<small class="block font-normal text-muted">ISO</small></div>
    </div>
    <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-sm">
        <dt class="text-muted">Camera</dt><dd class="text-right">{{ [ex(detail, 'Make'), ex(detail, 'Model')].filter(Boolean).join(' ') || '–' }}</dd>
        <dt class="text-muted">Lens</dt><dd class="text-right">{{ ex(detail, 'LensModel') || '–' }}</dd>
        <dt class="text-muted">Focal length</dt><dd class="text-right">{{ ex(detail, 'FocalLength') ? Math.round(ex(detail, 'FocalLength')) + ' mm' : '–' }}</dd>
        <dt class="text-muted">Size</dt><dd class="text-right">{{ photo.w }} × {{ photo.h }} · {{ (photo.size / 1048576).toFixed(1) }} MB</dd>
        <template v-if="detail?.location"><dt class="text-muted">Location</dt><dd class="text-right">{{ detail.location.lat.toFixed(4) }}, {{ detail.location.lng.toFixed(4) }}</dd></template>
    </dl>
    <p v-if="mine" class="mt-5 text-xs text-muted">Location is private to you. Shared copies never include GPS data.</p>
</template>
