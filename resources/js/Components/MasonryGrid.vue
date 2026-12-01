<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import Icon from './ui/Icon.vue';

const props = defineProps({ photos: Array, selected: { type: Object, default: () => new Set() }, selecting: Boolean });
const emit = defineEmits(['open', 'toggle', 'fav', 'hold']);

const root = ref(null);
const cols = ref(3);
let ro;
onMounted(() => {
    const f = () => { const w = root.value?.clientWidth || 0; cols.value = w < 520 ? 2 : w < 900 ? 3 : w < 1300 ? 4 : 5; };
    f(); ro = new ResizeObserver(f); ro.observe(root.value);
});
onBeforeUnmount(() => ro?.disconnect());

const ratio = (p) => Math.min(1.8, Math.max(0.6, p.h / p.w));
// Stable masonry: each photo goes to the currently shortest column, using known sizes, so nothing jumps while images load.
const columns = computed(() => {
    const n = cols.value, cs = Array.from({ length: n }, () => []), hs = Array(n).fill(0);
    props.photos.forEach((p, i) => {
        let k = 0;
        for (let j = 1; j < n; j++) if (hs[j] < hs[k]) k = j;
        cs[k].push({ p, i }); hs[k] += ratio(p);
    });
    return cs;
});
const sizes = '(min-width:1300px) 20vw, (min-width:900px) 25vw, (min-width:520px) 33vw, 50vw';
const mark = (el) => { if (el && el.complete && el.naturalWidth) el.classList.add('ready'); };

// long press (touch) starts selecting
let timer = null, held = false, sx = 0, sy = 0;
function down(p, e) {
    held = false; sx = e.clientX; sy = e.clientY;
    if (e.pointerType === 'mouse') return;
    timer = setTimeout(() => { held = true; emit('hold', p.id); navigator.vibrate?.(12); }, 450);
}
function move(e) { if (timer && Math.hypot(e.clientX - sx, e.clientY - sy) > 8) { clearTimeout(timer); timer = null; } }
function end() { clearTimeout(timer); timer = null; }
function click(p, i) {
    if (held) { held = false; return; }
    props.selecting ? emit('toggle', p.id) : emit('open', i);
}
</script>

<template>
    <div ref="root" class="flex items-start gap-1.5 sm:gap-2.5">
        <div v-for="(col, ci) in columns" :key="ci" class="flex min-w-0 flex-1 flex-col gap-1.5 sm:gap-2.5">
            <div v-for="{ p, i } in col" :key="p.id" class="group relative cursor-pointer select-none overflow-hidden rounded-lg bg-raised sm:rounded-xl" style="touch-action: pan-y; -webkit-touch-callout: none"
                :style="{ aspectRatio: `1 / ${ratio(p)}`, backgroundImage: p.lqip ? `url(${p.lqip})` : 'none', backgroundSize: 'cover' }"
                @click="click(p, i)" @pointerdown="down(p, $event)" @pointermove="move" @pointerup="end" @pointercancel="end" @pointerleave="end" @contextmenu.prevent>
                <img :ref="mark" :src="p.sm" :srcset="`${p.sm} 640w, ${p.md} 1280w`" :sizes="sizes" :width="p.w" :height="p.h" :alt="p.name" loading="lazy" decoding="async" draggable="false"
                    class="tile-img absolute inset-0 h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]" :class="selected.has(p.id) ? 'scale-[.88] rounded-lg' : ''" @load="$event.target.classList.add('ready')" />
                <div class="pointer-events-none absolute inset-x-0 top-0 h-16 bg-gradient-to-b from-black/40 to-transparent opacity-0 transition group-hover:opacity-100 hover-only" :class="selecting ? '!opacity-100' : ''" />
                <button type="button" class="absolute left-1.5 top-1.5 grid h-7 w-7 place-items-center rounded-full border-2 transition" :aria-label="selected.has(p.id) ? 'Deselect' : 'Select'"
                    :class="[selected.has(p.id) ? 'border-accent bg-accent text-white' : 'border-white/90 bg-black/20 text-transparent', selecting || selected.has(p.id) ? 'opacity-100' : 'opacity-0 group-hover:opacity-100']" @click.stop="emit('toggle', p.id)">
                    <Icon name="check" :size="16" />
                </button>
                <button type="button" class="absolute bottom-1.5 right-1.5 grid h-8 w-8 place-items-center rounded-full bg-black/35 text-white backdrop-blur transition hover:bg-black/55" :aria-label="p.fav ? 'Remove from favorites' : 'Add to favorites'"
                    :class="p.fav ? 'opacity-100' : 'opacity-0 group-hover:opacity-100 hover-only'" @click.stop="emit('fav', p)">
                    <Icon name="heart" :size="17" :fill="p.fav" :class="p.fav ? 'text-[#ff6b81]' : ''" />
                </button>
            </div>
        </div>
    </div>
</template>
