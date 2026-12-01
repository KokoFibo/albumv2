<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { api } from '../lib/api';
import { bytes, dateTime } from '../lib/format';
import Icon from './ui/Icon.vue';
import Spinner from './ui/Spinner.vue';

const props = defineProps({ photos: Array, index: Number, more: Boolean, guest: Boolean });
const emit = defineEmits(['close', 'update:index', 'fav', 'trash', 'need-more']);

const p = computed(() => props.photos[props.index]);
const stage = ref(null);
const scale = ref(1), tx = ref(0), ty = ref(0), dx = ref(0);
const dragging = ref(false), loaded = ref(false), showInfo = ref(false);
const detail = ref(null), infoLoading = ref(false);

const reset = () => { scale.value = 1; tx.value = ty.value = dx.value = 0; loaded.value = false; };
const go = (i) => { if (i >= 0 && i < props.photos.length) emit('update:index', i); };
const next = () => go(props.index + 1);
const prev = () => go(props.index - 1);

function preload() {
    for (const i of [props.index + 1, props.index - 1, props.index + 2]) {
        const q = props.photos[i]; if (!q) continue;
        const im = new Image(); im.sizes = '100vw'; im.srcset = `${q.md} 1280w, ${q.lg} 2560w`; im.src = q.md;
    }
}
async function loadInfo() {
    if (!showInfo.value || !p.value) return;
    infoLoading.value = true; detail.value = null;
    try { detail.value = await api(`/library/${p.value.id}`); } catch { detail.value = null; }
    infoLoading.value = false;
}
watch(() => props.index, () => { reset(); preload(); loadInfo(); if (props.more && props.index >= props.photos.length - 8) emit('need-more'); });
watch(showInfo, loadInfo);

// ---- pointers: swipe to change photo, pinch and drag to zoom, double tap to zoom
const pts = new Map();
let start = { x: 0, y: 0, tx: 0, ty: 0 }, pinch = null, moved = false, lastTap = 0;
const dist = (a, b) => Math.hypot(a.x - b.x, a.y - b.y);
const clamp = (v, a, b) => Math.min(b, Math.max(a, v));
function limitPan() {
    const w = stage.value?.clientWidth || 0, h = stage.value?.clientHeight || 0;
    const mx = ((scale.value - 1) * w) / 2, my = ((scale.value - 1) * h) / 2;
    tx.value = clamp(tx.value, -mx, mx); ty.value = clamp(ty.value, -my, my);
}
function down(e) {
    if (e.target.closest('[data-chrome]')) return;
    stage.value.setPointerCapture?.(e.pointerId);
    pts.set(e.pointerId, { x: e.clientX, y: e.clientY });
    if (pts.size === 2) { const [a, b] = [...pts.values()]; pinch = { d: dist(a, b), s: scale.value }; }
    start = { x: e.clientX, y: e.clientY, tx: tx.value, ty: ty.value }; moved = false; dragging.value = true;
}
function move(e) {
    if (!pts.has(e.pointerId)) return;
    pts.set(e.pointerId, { x: e.clientX, y: e.clientY });
    if (pts.size === 2 && pinch) {
        const [a, b] = [...pts.values()];
        scale.value = clamp((pinch.s * dist(a, b)) / pinch.d, 1, 6); moved = true;
        if (scale.value === 1) tx.value = ty.value = 0; else limitPan();
        return;
    }
    const ddx = e.clientX - start.x, ddy = e.clientY - start.y;
    if (Math.abs(ddx) + Math.abs(ddy) > 6) moved = true;
    if (scale.value > 1) { tx.value = start.tx + ddx; ty.value = start.ty + ddy; limitPan(); } else dx.value = ddx;
}
function up(e) {
    if (!pts.has(e.pointerId)) return;
    pts.delete(e.pointerId);
    if (pts.size < 2) pinch = null;
    if (pts.size) return;
    dragging.value = false;
    const d = dx.value; dx.value = 0;
    if (scale.value === 1 && d < -70) return next();
    if (scale.value === 1 && d > 70) return prev();
    if (!moved) {
        const now = Date.now();
        if (now - lastTap < 300) { scale.value > 1 ? (scale.value = 1, tx.value = ty.value = 0) : (scale.value = 2.5); lastTap = 0; } else lastTap = now;
    }
}
function wheel(e) {
    scale.value = clamp(scale.value * (e.deltaY < 0 ? 1.15 : 0.87), 1, 6);
    if (scale.value === 1) tx.value = ty.value = 0; else limitPan();
}
function key(e) {
    if (e.key === 'Escape') emit('close');
    else if (e.key === 'ArrowRight') next();
    else if (e.key === 'ArrowLeft') prev();
    else if (e.key.toLowerCase() === 'i') showInfo.value = !showInfo.value;
}
onMounted(() => { window.addEventListener('keydown', key); document.body.style.overflow = 'hidden'; preload(); });
onBeforeUnmount(() => { window.removeEventListener('keydown', key); document.body.style.overflow = ''; });
const done = (el) => { if (el && el.complete && el.naturalWidth) nextTick(() => (loaded.value = true)); };

const f = (k) => detail.value?.exif?.[k];
const camera = computed(() => [f('Make'), f('Model')].filter(Boolean).join(' ').trim());
const shot = computed(() => [f('FocalLength') ? `${Math.round(f('FocalLength'))} mm` : '', f('FNumber') ? `f/${f('FNumber')}` : '', f('ExposureTime') ? (f('ExposureTime') < 1 ? `1/${Math.round(1 / f('ExposureTime'))} s` : `${f('ExposureTime')} s`) : '', f('ISO') ? `ISO ${f('ISO')}` : ''].filter(Boolean).join(' · '));
</script>

<template>
    <Teleport to="body">
        <div v-if="p" class="fixed inset-0 z-[90] flex bg-black text-white anim-fade" role="dialog" aria-modal="true" aria-label="Photo viewer">
            <div ref="stage" class="relative min-w-0 flex-1 overflow-hidden" style="touch-action: none" @pointerdown="down" @pointermove="move" @pointerup="up" @pointercancel="up" @wheel.prevent="wheel">
                <div class="absolute inset-0" :style="{ transform: `translate3d(${tx + dx}px, ${ty}px, 0) scale(${scale})`, transition: dragging ? 'none' : 'transform .22s ease' }">
                    <img :key="p.id + 's'" :src="p.sm" alt="" class="absolute inset-0 h-full w-full object-contain" draggable="false" />
                    <img :key="p.id" :ref="done" :src="p.md" :srcset="`${p.md} 1280w, ${p.lg} 2560w`" sizes="100vw" :alt="p.name" draggable="false"
                        class="absolute inset-0 h-full w-full object-contain transition-opacity duration-300" :class="loaded ? 'opacity-100' : 'opacity-0'" @load="loaded = true" />
                </div>
                <div v-if="!loaded" class="pointer-events-none absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 text-white/80"><Spinner :size="26" /></div>

                <!-- top bar -->
                <div data-chrome class="pt-safe absolute inset-x-0 top-0 z-10 flex items-center gap-1 bg-gradient-to-b from-black/70 to-transparent px-2 pb-6 pt-2 sm:px-4">
                    <button type="button" class="grid h-11 w-11 place-items-center rounded-full hover:bg-white/15" aria-label="Close" @click="emit('close')"><Icon name="x" :size="24" /></button>
                    <div class="min-w-0 flex-1 px-2 text-center"><p class="truncate text-sm font-medium">{{ p.name }}</p><p class="text-xs text-white/60">{{ index + 1 }} / {{ photos.length }}{{ more ? '+' : '' }}</p></div>
                    <button v-if="!guest" type="button" class="grid h-11 w-11 place-items-center rounded-full hover:bg-white/15" :aria-label="p.fav ? 'Remove from favorites' : 'Add to favorites'" @click="emit('fav', p)"><Icon name="heart" :size="22" :fill="p.fav" :class="p.fav ? 'text-[#ff6b81]' : ''" /></button>
                    <a v-if="p.dl" :href="p.download || `/library/${p.id}/download`" class="grid h-11 w-11 place-items-center rounded-full hover:bg-white/15" aria-label="Download"><Icon name="download" :size="22" /></a>
                    <button v-if="p.mine" type="button" class="grid h-11 w-11 place-items-center rounded-full hover:bg-white/15" aria-label="Move to Trash" @click="emit('trash', p)"><Icon name="trash" :size="22" /></button>
                    <button v-if="!guest" type="button" class="grid h-11 w-11 place-items-center rounded-full hover:bg-white/15" :class="showInfo ? 'bg-white/20' : ''" aria-label="Photo info" @click="showInfo = !showInfo"><Icon name="info" :size="22" /></button>
                </div>

                <button v-if="index > 0" data-chrome type="button" class="absolute left-3 top-1/2 z-10 hidden h-12 w-12 -translate-y-1/2 place-items-center rounded-full bg-black/40 backdrop-blur hover:bg-black/60 md:grid" aria-label="Previous photo" @click="prev"><Icon name="chevL" :size="26" /></button>
                <button v-if="index < photos.length - 1" data-chrome type="button" class="absolute right-3 top-1/2 z-10 hidden h-12 w-12 -translate-y-1/2 place-items-center rounded-full bg-black/40 backdrop-blur hover:bg-black/60 md:grid" aria-label="Next photo" @click="next"><Icon name="chevR" :size="26" /></button>

                <!-- phones: info as a bottom sheet -->
                <div v-if="showInfo" data-chrome class="pb-safe anim-sheet absolute inset-x-0 bottom-0 z-20 max-h-[65%] overflow-y-auto rounded-t-3xl bg-[#14161b] p-5 text-sm md:hidden">
                    <div class="mx-auto mb-4 h-1 w-10 rounded-full bg-white/20" />
                    <div v-if="infoLoading" class="flex justify-center py-6"><Spinner /></div>
                    <template v-else-if="detail">
                        <p class="mb-3 break-all text-base font-semibold">{{ detail.name }}</p>
                        <dl class="grid grid-cols-[6.5rem_1fr] gap-x-3 gap-y-2 text-white/80">
                            <dt class="text-white/50">Taken</dt><dd>{{ dateTime(detail.takenAt) }}</dd>
                            <dt class="text-white/50">Size</dt><dd>{{ detail.w }} × {{ detail.h }} · {{ bytes(detail.size) }}</dd>
                            <template v-if="camera"><dt class="text-white/50">Camera</dt><dd>{{ camera }}</dd></template>
                            <template v-if="f('LensModel')"><dt class="text-white/50">Lens</dt><dd>{{ f('LensModel') }}</dd></template>
                            <template v-if="shot"><dt class="text-white/50">Exposure</dt><dd>{{ shot }}</dd></template>
                            <template v-if="detail.owner"><dt class="text-white/50">Owner</dt><dd>{{ detail.owner }}</dd></template>
                            <template v-if="detail.location"><dt class="text-white/50">Location</dt><dd><a class="text-[#9aa4ff] underline" target="_blank" rel="noopener noreferrer" :href="`https://www.openstreetmap.org/?mlat=${detail.location.lat}&mlon=${detail.location.lng}#map=15/${detail.location.lat}/${detail.location.lng}`">{{ detail.location.lat.toFixed(4) }}, {{ detail.location.lng.toFixed(4) }}</a></dd></template>
                        </dl>
                    </template>
                </div>
            </div>

            <!-- tablet and desktop: info side panel -->
            <aside v-if="showInfo" class="scroll-thin hidden w-80 shrink-0 overflow-y-auto border-l border-white/10 bg-[#14161b] p-5 text-sm md:block">
                <p class="mb-4 text-xs font-semibold uppercase tracking-wider text-white/50">Info</p>
                <div v-if="infoLoading" class="flex justify-center py-6"><Spinner /></div>
                <template v-else-if="detail">
                    <p class="mb-4 break-all text-base font-semibold">{{ detail.name }}</p>
                    <dl class="space-y-3 text-white/80">
                        <div><dt class="text-xs text-white/50">Taken</dt><dd>{{ dateTime(detail.takenAt) }}</dd></div>
                        <div><dt class="text-xs text-white/50">Size</dt><dd>{{ detail.w }} × {{ detail.h }} · {{ bytes(detail.size) }}</dd></div>
                        <div v-if="camera"><dt class="text-xs text-white/50">Camera</dt><dd>{{ camera }}</dd></div>
                        <div v-if="f('LensModel')"><dt class="text-xs text-white/50">Lens</dt><dd>{{ f('LensModel') }}</dd></div>
                        <div v-if="shot"><dt class="text-xs text-white/50">Exposure</dt><dd>{{ shot }}</dd></div>
                        <div v-if="detail.owner"><dt class="text-xs text-white/50">Owner</dt><dd>{{ detail.owner }}</dd></div>
                        <div v-if="detail.location"><dt class="text-xs text-white/50">Location</dt><dd><a class="text-[#9aa4ff] underline" target="_blank" rel="noopener noreferrer" :href="`https://www.openstreetmap.org/?mlat=${detail.location.lat}&mlon=${detail.location.lng}#map=15/${detail.location.lat}/${detail.location.lng}`">{{ detail.location.lat.toFixed(4) }}, {{ detail.location.lng.toFixed(4) }}</a></dd></div>
                    </dl>
                </template>
            </aside>
        </div>
    </Teleport>
</template>
