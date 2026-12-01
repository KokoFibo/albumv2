<script setup>
import { computed } from 'vue';

const props = defineProps({ name: String, size: { type: [Number, String], default: 20 }, fill: Boolean });
const ring = (cx, cy, r) => `M${cx - r} ${cy}a${r} ${r} 0 1 0 ${2 * r} 0a${r} ${r} 0 1 0 ${-2 * r} 0`;
const paths = {
    menu: ['M4 6h16', 'M4 12h16', 'M4 18h16'],
    x: ['M6 6l12 12', 'M18 6L6 18'],
    plus: ['M12 5v14', 'M5 12h14'],
    search: [ring(11, 11, 7), 'M20 20l-3.5-3.5'],
    heart: ['M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z'],
    trash: ['M3 6h18', 'M8 6V4h8v2', 'M6 6l1 14h10l1-14', 'M10 10v6', 'M14 10v6'],
    download: ['M12 3v12', 'M7 10l5 5 5-5', 'M4 21h16'],
    upload: ['M12 15V3', 'M7 8l5-5 5 5', 'M4 21h16'],
    image: ['M5 3h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z', ring(9, 9, 1.5), 'M21 15l-5-5L5 21'],
    folder: ['M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z'],
    home: ['M3 11l9-8 9 8', 'M5 10v10h14V10'],
    grid: ['M4 4h7v7H4z', 'M13 4h7v7h-7z', 'M4 13h7v7H4z', 'M13 13h7v7h-7z'],
    users: [ring(9, 8, 3.5), 'M2.5 20a6.5 6.5 0 0 1 13 0', 'M16 4.6a3.5 3.5 0 0 1 0 6.8', 'M18 14a6.5 6.5 0 0 1 3.5 6'],
    user: [ring(12, 8, 4), 'M4 21a8 8 0 0 1 16 0'],
    chevL: ['M15 5l-7 7 7 7'], chevR: ['M9 5l7 7-7 7'], chevD: ['M6 9l6 6 6-6'],
    check: ['M5 12.5l4.5 4.5L19 7.5'],
    info: [ring(12, 12, 9), 'M12 16v-5', 'M12 8h.01'],
    share: [ring(6, 12, 2.5), ring(18, 6, 2.5), ring(18, 18, 2.5), 'M8.2 10.8l7.6-3.6', 'M8.2 13.2l7.6 3.6'],
    sliders: ['M4 6h9', 'M17 6h3', 'M4 12h3', 'M11 12h9', 'M4 18h11', 'M19 18h1', ring(15, 6, 2), ring(9, 12, 2), ring(17, 18, 2)],
    logout: ['M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4', 'M16 17l5-5-5-5', 'M21 12H9'],
    eye: ['M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z', ring(12, 12, 3)],
    eyeOff: ['M3 3l18 18', 'M10.6 6.2A9.8 9.8 0 0 1 12 6c6.5 0 10 6 10 6a17 17 0 0 1-3.2 3.9', 'M6.3 7.7A17 17 0 0 0 2 12s3.5 7 10 7a9.6 9.6 0 0 0 4-.9', 'M9.9 9.9a3 3 0 0 0 4.2 4.2'],
    sun: [ring(12, 12, 4), 'M12 2v2', 'M12 20v2', 'M2 12h2', 'M20 12h2', 'M4.9 4.9l1.4 1.4', 'M17.7 17.7l1.4 1.4', 'M4.9 19.1l1.4-1.4', 'M17.7 6.3l1.4-1.4'],
    moon: ['M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z'],
    camera: ['M4 8h3l2-3h6l2 3h3a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1z', ring(12, 13, 3.5)],
    mail: ['M4 5h16a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1z', 'M3 7l9 6 9-6'],
    shield: ['M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z'],
    drive: ['M3 14h18v5a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z', 'M3 14l3-8h12l3 8', 'M7 17h.01'],
    activity: ['M3 12h4l3-8 4 16 3-8h4'],
    clock: [ring(12, 12, 9), 'M12 7v5l3 2'],
    refresh: ['M21 12a9 9 0 1 1-3-6.7', 'M21 3v6h-6'],
    more: [ring(5, 12, 1), ring(12, 12, 1), ring(19, 12, 1)],
    edit: ['M12 20h9', 'M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z'],
    link: ['M10 13a5 5 0 0 0 7 0l3-3a5 5 0 0 0-7-7l-1 1', 'M14 11a5 5 0 0 0-7 0l-3 3a5 5 0 0 0 7 7l1-1'],
    copy: ['M9 9h11v11H9z', 'M5 15H4V4h11v1'],
    pin: ['M12 21s7-6.2 7-11.5a7 7 0 0 0-14 0C5 14.8 12 21 12 21z', ring(12, 9.5, 2.5)],
    restore: ['M3 12a9 9 0 1 1 3 6.7', 'M3 21v-6h6'],
    cover: ['M3 5h18v14H3z', 'M3 15l5-4 4 3 3-2 6 4'],
    alert: ['M12 3l10 18H2z', 'M12 10v5', 'M12 18h.01'],
    mapPin: ['M12 21s7-6.2 7-11.5a7 7 0 0 0-14 0C5 14.8 12 21 12 21z', ring(12, 9.5, 2.5)],
    select: ['M4 4h16v16H4z', 'M8 12.5l3 3 5-6'],
    logo: [ring(12, 12, 9), 'M12 3l3.5 6', 'M20 9.5h-7', 'M18 17l-3.5-6', 'M7 19l3.5-6', 'M4.5 14.5L8 8.5'],
};
const d = computed(() => paths[props.name] || []);
</script>

<template>
    <svg :width="size" :height="size" viewBox="0 0 24 24" :fill="fill ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="shrink-0">
        <path v-for="(p, i) in d" :key="i" :d="p" />
    </svg>
</template>
