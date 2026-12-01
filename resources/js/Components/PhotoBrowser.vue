<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { api } from '../lib/api';
import { monthYear } from '../lib/format';
import { confirm, emit as busEmit, on, toast } from '../lib/ui';
import AlbumPicker from './AlbumPicker.vue';
import PhotoInfo from './PhotoInfo.vue';

const props = defineProps({ mode: String, albumId: String, role: String, compact: Boolean, readOnly: Boolean, canDownload: Boolean });
const SIZE = 60;
const items = ref([]), loading = ref(true), more = ref(true), page = ref(0);
const q = ref(''), sort = ref('new'), sel = ref(false), chk = ref(new Set());
const open = ref(null), detail = ref(null), info = ref(true), sheet = ref(false), loaded = ref(false);
const scale = ref(1), ox = ref(0), oy = ref(0), dragging = ref(false), imgEl = ref(), stage = ref();
const ncol = () => (innerWidth >= 1280 ? 4 : innerWidth >= 640 ? 3 : 2);
const cols = ref(typeof innerWidth === 'undefined' ? 2 : ncol());
const onResize = () => { cols.value = ncol(); };
const picker = ref(false);
const sentinel = ref(), box = ref();
let io, timer, off = [];

const loadingAll = ref(false);
const allSelected = computed(() => !more.value && items.value.length > 0 && chk.value.size === items.value.length);
async function selectAll() {   // loads every page first, so the whole album is selected, not only what is on screen
    loadingAll.value = true;
    while (more.value) { const n = items.value.length; await load(); if (items.value.length === n) break; }
    chk.value = new Set(items.value.map((x) => x.id)); loadingAll.value = false;
}
const chunks = (a, n = 500) => { const o = []; for (let i = 0; i < a.length; i += n) o.push(a.slice(i, i + n)); return o; };

async function load(reset = false) {
    if (reset) { items.value = []; page.value = 0; more.value = true; chk.value = new Set(); }
    if (!more.value) return;
    loading.value = true;
    const params = new URLSearchParams({ mode: props.mode, sort: sort.value, page: String(page.value), limit: props.compact ? '12' : String(SIZE) });
    if (props.albumId) params.set('albumId', props.albumId);
    if (q.value.trim()) params.set('q', q.value.trim());
    try {
        const r = await api(`/library?${params}`);
        items.value.push(...r.photos); page.value++; more.value = !props.compact && r.more;
    } catch { toast('Photos could not be loaded.', 'error'); more.value = false; }
    loading.value = false;
}
const reload = () => load(true);
const type = () => { clearTimeout(timer); timer = setTimeout(reload, 300); };

const idx = computed(() => new Map(items.value.map((p, i) => [p.id, i])));
// Masonry columns are filled in order, so photos that are already on screen never jump when more load
const split = (list) => {
    const n = cols.value, out = Array.from({ length: n }, () => []), h = new Array(n).fill(0);
    for (const p of list) { let k = 0; for (let j = 1; j < n; j++) if (h[j] < h[k] - 0.001) k = j; out[k].push(p); h[k] += (p.h || 2) / (p.w || 3); }
    return out;
};
const groups = computed(() => {
    if (sort.value === 'name' || props.compact) return [{ label: '', cols: split(items.value) }];
    const g = [];
    for (const p of items.value) {
        const l = monthYear(p.takenAt);
        if (!g.length || g[g.length - 1].label !== l) g.push({ label: l, items: [], cols: [] });
        g[g.length - 1].items.push(p);
    }
    for (const x of g) x.cols = split(x.items);
    return g;
});
const cur = computed(() => (open.value === null ? null : items.value[open.value]));
const sizes = '(min-width:1280px) 25vw, (min-width:640px) 33vw, 50vw';

let last = null;   // last clicked photo, for Shift+click range selection
function toggleSelect() { sel.value = !sel.value; chk.value = new Set(); last = null; }
function click(i, e) {
    if (!sel.value) { open.value = i; return; }
    const s = new Set(chk.value), id = items.value[i].id;
    if (e?.shiftKey && last !== null) { for (let k = Math.min(last, i); k <= Math.max(last, i); k++) s.add(items.value[k].id); }
    else s.has(id) ? s.delete(id) : s.add(id);
    last = i; chk.value = s;
}
const monthOf = (p) => monthYear(p.takenAt);
const monthAll = (gr) => !!gr.items?.length && gr.items.every((p) => chk.value.has(p.id));
async function selectMonth(label) {   // the last month may continue on the next page, so load until it ends
    loadingAll.value = true;
    while (more.value && items.value.length && monthOf(items.value[items.value.length - 1]) === label) { const n = items.value.length; await load(); if (items.value.length === n) break; }
    loadingAll.value = false;
    const ids = items.value.filter((p) => monthOf(p) === label).map((p) => p.id);
    const s = new Set(chk.value), all = ids.every((id) => s.has(id));
    ids.forEach((id) => (all ? s.delete(id) : s.add(id)));
    chk.value = s;
}
watch(open, async (i) => {
    document.body.style.overflow = i === null ? '' : 'hidden';   // no page scrolling behind the viewer
    detail.value = null; loaded.value = false; resetZoom();
    if (i === null) { sheet.value = false; return; }
    const p = items.value[i];
    preload(i);
    const d = await api(`/library/${p.id}`).catch(() => null);
    if (open.value === i) detail.value = d;
});
function preload(i) {
    for (const k of [i + 1, i - 1]) {
        const p = items.value[k]; if (!p) continue;
        const im = new Image(); im.sizes = '100vw'; im.srcset = `${p.md} 1280w, ${p.lg} 2560w`; im.src = p.md;
    }
    if (more.value && i >= items.value.length - 6 && !loading.value && !props.compact) load();
}
const step = (d) => { if (open.value !== null && items.value.length) open.value = (open.value + d + items.value.length) % items.value.length; };
const keys = (e) => { if (open.value === null) return; if (e.key === 'Escape') open.value = null; else if (e.key === 'ArrowRight') step(1); else if (e.key === 'ArrowLeft') step(-1); };

// Touch and mouse gestures on the picture: pinch or double-tap to zoom, drag to pan, swipe sideways to change photo
const pts = new Map();
const g = { dist: 0, scale: 1, ox: 0, oy: 0, sx: 0, sy: 0, moved: false, pinch: false, lastTap: 0 };
function clampPan() {
    const el = imgEl.value, st = stage.value; if (!el || !st) return;
    const mx = Math.max(0, (el.clientWidth * scale.value - st.clientWidth) / 2), my = Math.max(0, (el.clientHeight * scale.value - st.clientHeight) / 2);
    ox.value = Math.min(mx, Math.max(-mx, ox.value)); oy.value = Math.min(my, Math.max(-my, oy.value));
}
function resetZoom() { scale.value = 1; ox.value = 0; oy.value = 0; }
function setScale(v) { scale.value = Math.min(5, Math.max(1, v)); if (scale.value === 1) { ox.value = 0; oy.value = 0; } else clampPan(); }
function down(e) {
    if (e.target.closest('button, a, [data-nogesture]')) return;
    pts.set(e.pointerId, { x: e.clientX, y: e.clientY }); dragging.value = true;
    if (pts.size === 1) Object.assign(g, { sx: e.clientX, sy: e.clientY, ox: ox.value, oy: oy.value, moved: false, pinch: false });
    else if (pts.size === 2) { const [a, b] = [...pts.values()]; Object.assign(g, { dist: Math.hypot(a.x - b.x, a.y - b.y), scale: scale.value, pinch: true, moved: true }); }
}
function move(e) {
    if (!pts.has(e.pointerId)) return;
    pts.set(e.pointerId, { x: e.clientX, y: e.clientY });
    if (pts.size >= 2) { const [a, b] = [...pts.values()]; setScale(g.scale * Math.hypot(a.x - b.x, a.y - b.y) / (g.dist || 1)); return; }
    const dx = e.clientX - g.sx, dy = e.clientY - g.sy;
    if (Math.abs(dx) + Math.abs(dy) > 8) g.moved = true;
    if (scale.value > 1 && !g.pinch) { ox.value = g.ox + dx; oy.value = g.oy + dy; clampPan(); }
}
function up(e) {
    if (!pts.has(e.pointerId)) return;
    pts.delete(e.pointerId);
    if (pts.size > 0) return;                                  // the other finger of a pinch is still down
    dragging.value = false;
    if (g.pinch) { if (scale.value < 1.05) resetZoom(); return; }
    const dx = e.clientX - g.sx, dy = e.clientY - g.sy;
    if (g.moved) { if (scale.value === 1 && Math.abs(dx) > 60 && Math.abs(dx) > Math.abs(dy) * 1.5) step(dx < 0 ? 1 : -1); return; }
    if (!e.target.closest('[data-pic]')) return;               // a tap beside the picture closes it (see closeBackdrop)
    if (e.pointerType === 'mouse') return setScale(scale.value > 1 ? 1 : 2);
    const now = Date.now();
    if (now - g.lastTap < 300) { setScale(scale.value > 1 ? 1 : 2.5); g.lastTap = 0; } else g.lastTap = now;
}
const cancelPtr = () => { pts.clear(); dragging.value = false; };
const wheel = (e) => setScale(scale.value * Math.exp(-e.deltaY * 0.0025));
const closeBackdrop = () => { if (!g.moved) open.value = null; };
const toggleInfo = () => { if (matchMedia('(min-width: 768px)').matches) info.value = !info.value; else sheet.value = !sheet.value; };
const full = () => { document.fullscreenElement ? document.exitFullscreen() : box.value?.requestFullscreen?.(); };
function download(p) { const a = document.createElement('a'); a.href = `/library/${p.id}/download`; a.click(); }
const mark = (el) => { imgEl.value = el; };
const done = (el) => { if (el && el.complete && el.naturalWidth) loaded.value = true; };

async function fav(p) {
    const was = p.fav;
    try {
        await api(`/favorites/${p.id}`, { method: was ? 'DELETE' : 'PUT' });
        p.fav = !was;
        if (props.mode === 'favorites' && was) { open.value = null; items.value = items.value.filter((x) => x.id !== p.id); }
    } catch { toast('Favorites could not be updated.', 'error'); }
}
const ids = () => [...chk.value];
const finished = (m) => { toast(m); busEmit('photos-changed'); };
async function trash() {
    if (!(await confirm({ title: 'Move to Trash?', message: `Move ${chk.value.size} photo(s) to Trash? You can restore them within 30 days.`, confirmText: 'Move to Trash', danger: true }))) return;
    try { for (const part of chunks(ids())) await api('/library/trash', { method: 'POST', body: { ids: part } }); finished('Moved to Trash.'); } catch (e) { toast(e.message || 'Photos could not be moved to Trash.', 'error'); }
}
async function removeFromAlbum() {
    try { for (const part of chunks(ids())) await api(`/albums/${props.albumId}/photos`, { method: 'DELETE', body: { ids: part } }); finished('Removed from album.'); } catch { toast('Photos could not be removed.', 'error'); }
}
async function setCover() {
    try { await api(`/albums/${props.albumId}/cover`, { method: 'PUT', body: { photoId: ids()[0] } }); finished('Album cover updated.'); } catch { toast('The cover could not be changed.', 'error'); }
}
async function addTo(albumId) {
    picker.value = false;
    try { for (const part of chunks(ids())) await api(`/albums/${albumId}/photos`, { method: 'POST', body: { ids: part } }); finished('Added to album.'); } catch (e) { toast(e.message || 'Photos could not be added.', 'error'); }
}

onMounted(async () => {
    await load();
    io = new IntersectionObserver((e) => { if (e[0].isIntersecting && !loading.value && !loadingAll.value && more.value) load(); }, { rootMargin: '600px' });
    if (sentinel.value) io.observe(sentinel.value);
    addEventListener('keydown', keys); addEventListener('resize', onResize);
    off = [on('photos-changed', reload), on('uploaded', (d) => { if (props.mode === 'photos' || d?.albumId === props.albumId) reload(); })];
});
onBeforeUnmount(() => { io?.disconnect(); document.body.style.overflow = ''; removeEventListener('resize', onResize); removeEventListener('keydown', keys); off.forEach((f) => f()); clearTimeout(timer); });
</script>

<template>
    <div v-if="!compact" class="mb-5 flex flex-wrap items-center gap-2">
        <input v-model="q" class="field max-w-xs" placeholder="Search by filename" @input="type" />
        <select v-model="sort" class="field w-36" @change="reload"><option value="new">Newest</option><option value="old">Oldest</option><option value="name">Filename</option></select>
        <button v-if="!readOnly" :class="['btn', sel && 'btn-p']" @click="toggleSelect">{{ sel ? 'Done' : 'Select' }}</button>
        <button v-if="sel" class="btn" :disabled="loadingAll || !items.length" @click="allSelected ? (chk = new Set()) : selectAll()">{{ loadingAll ? 'Selecting…' : allSelected ? 'Clear selection' : 'Select all' }}</button>
    </div>
    <div v-if="sel && chk.size" class="h-20" />
    <div v-if="sel && chk.size" class="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-surface/95 px-4 pb-[calc(0.75rem+env(safe-area-inset-bottom))] pt-3 backdrop-blur lg:left-60">
        <div class="mx-auto flex max-w-[1500px] flex-wrap items-center gap-2">
            <span class="mr-auto text-sm font-medium">{{ chk.size }} selected</span>
            <button v-if="mode !== 'album'" class="btn" @click="picker = true">Add to album</button>
            <template v-if="mode === 'album'"><button class="btn" @click="removeFromAlbum">Remove from album</button><button v-if="chk.size === 1 && role === 'owner'" class="btn" @click="setCover">Set as cover</button></template>
            <button v-if="mode !== 'album' || role === 'owner'" class="btn btn-d" @click="trash">Move to Trash</button>
        </div>
    </div>

    <div v-if="loading && !items.length" class="columns-2 gap-2 sm:columns-3 sm:gap-3.5 xl:columns-4"><div v-for="n in 8" :key="n" class="mb-3 animate-pulse rounded-xl bg-surface2" :style="{ height: 140 + ((n * 53) % 120) + 'px' }" /></div>
    <div v-else-if="!items.length" class="py-20 text-center text-muted">
        <h2 class="text-2xl font-semibold text-ink">{{ q ? 'No matching photos' : mode === 'favorites' ? 'No favorites yet' : mode === 'album' ? 'No photos in this album' : 'No photos yet' }}</h2>
        <p class="mt-1">{{ q ? 'Try a different filename.' : mode === 'favorites' ? 'Tap the heart on any photo to keep it here.' : 'Use Add Photos to upload from your device.' }}</p>
    </div>
    <template v-for="gr in groups" :key="gr.label">
        <h3 v-if="gr.label" class="mb-3 mt-8 flex items-center gap-3 text-sm font-semibold text-muted">{{ gr.label }}<button v-if="sel" type="button" class="rounded-full border border-line px-2.5 py-0.5 text-xs font-medium text-accent" :disabled="loadingAll" @click="selectMonth(gr.label)">{{ monthAll(gr) ? 'Deselect month' : 'Select month' }}</button></h3>
        <div class="flex items-start gap-2 sm:gap-3.5">
            <div v-for="(col, ci) in gr.cols" :key="ci" class="flex min-w-0 flex-1 flex-col gap-2 sm:gap-3.5">
                <div v-for="p in col" :key="p.id" role="button" tabindex="0" :class="['group relative block w-full cursor-pointer select-none overflow-hidden rounded-xl bg-surface2', chk.has(p.id) && 'outline outline-[3px] -outline-offset-[3px] outline-[var(--a)]']"
                    :style="{ aspectRatio: `${p.w || 3} / ${p.h || 2}`, backgroundImage: p.lqip ? `url(${p.lqip})` : 'none', backgroundSize: 'cover' }" @click="click(idx.get(p.id), $event)" @keydown.enter="click(idx.get(p.id))">
                    <img :src="p.sm" :srcset="`${p.sm} 640w, ${p.md} 1280w`" :sizes="sizes" :width="p.w" :height="p.h" :alt="p.name" loading="lazy" decoding="async" class="size-full object-cover transition duration-500 group-hover:scale-105" />
                    <span v-if="sel" :class="['absolute left-2 top-2 grid size-7 place-items-center rounded-full border-2 border-white text-xs text-white sm:size-6', chk.has(p.id) ? 'bg-accent' : 'bg-black/30']">{{ chk.has(p.id) ? '✓' : '' }}</span>
                    <button :aria-label="p.fav ? 'Remove from favorites' : 'Add to favorites'" :class="['absolute right-2 top-2 grid size-9 place-items-center rounded-full bg-black/40 backdrop-blur transition sm:size-8', p.fav ? 'text-rose-400 opacity-100' : 'text-white opacity-0 group-hover:opacity-100 [@media(hover:none)]:opacity-100']" @click.stop="fav(p)">{{ p.fav ? '♥' : '♡' }}</button>
                    <span class="absolute inset-x-0 bottom-0 truncate bg-gradient-to-t from-black/60 to-transparent p-3 pt-8 text-left text-sm text-white opacity-0 transition group-hover:opacity-100">{{ p.name }}</span>
                </div>
            </div>
        </div>
    </template>
    <div ref="sentinel" class="h-8" />

    <div v-if="cur" ref="box" class="fixed inset-0 z-30 flex bg-black/95 text-white">
        <div ref="stage" class="relative grid min-w-0 flex-1 touch-none place-items-center overflow-hidden" @click.self="closeBackdrop" @pointerdown="down" @pointermove="move" @pointerup="up" @pointercancel="cancelPtr" @wheel.prevent="wheel">
            <div class="absolute inset-x-0 top-0 z-10 flex items-center gap-2 pb-3 pl-[max(0.75rem,env(safe-area-inset-left))] pr-[max(0.75rem,env(safe-area-inset-right))] pt-[max(0.75rem,env(safe-area-inset-top))]">
                <button class="size-10 rounded-full bg-white/10" aria-label="Close" @click="open = null">✕</button><span class="min-w-0 flex-1 truncate text-sm opacity-80">{{ cur.name }}</span>
                <button class="size-10 rounded-full bg-white/10" :class="cur.fav && 'text-rose-400'" aria-label="Favorite" @click="fav(cur)">{{ cur.fav ? '♥' : '♡' }}</button>
                <button v-if="cur.mine || canDownload" class="size-10 rounded-full bg-white/10" aria-label="Download" @click="download(cur)">⤓</button>
                <button class="hidden size-10 rounded-full bg-white/10 sm:block" aria-label="Full screen" @click="full">⛶</button>
                <button class="size-10 rounded-full bg-white/10" aria-label="Photo information" @click="toggleInfo">ⓘ</button>
            </div>
            <button class="absolute left-3 z-10 hidden size-11 rounded-full bg-white/10 md:block" aria-label="Previous" @click="step(-1)">‹</button>
            <!-- the small copy shows at once, the sharp copy fades in over it; the browser picks 1280 px or 2560 px by screen -->
            <div :key="cur.id" :ref="mark" data-pic :class="['relative overflow-hidden rounded md:rounded-none md:!w-[min(100%,calc(100dvh*var(--r)))]', !dragging && 'transition-transform duration-200', scale > 1 ? 'cursor-grab' : 'cursor-zoom-in']"
                :style="{ '--r': (cur.w || 3) / (cur.h || 2), aspectRatio: `${cur.w || 3} / ${cur.h || 2}`, width: 'min(94%, calc(88dvh * var(--r)))', transform: `translate(${ox}px, ${oy}px) scale(${scale})` }">
                <img :src="cur.sm" alt="" draggable="false" class="absolute inset-0 size-full select-none object-cover" />
                <img :ref="done" :src="cur.md" :srcset="`${cur.md} 1280w, ${cur.lg} 2560w`" sizes="100vw" :alt="cur.name" decoding="async" draggable="false" :class="['absolute inset-0 size-full select-none object-cover transition-opacity duration-300', loaded ? 'opacity-100' : 'opacity-0']" @load="loaded = true" />
            </div>
            <button class="absolute right-3 z-10 hidden size-11 rounded-full bg-white/10 md:block" aria-label="Next" @click="step(1)">›</button>
            <div v-if="sheet" data-nogesture class="absolute inset-x-0 bottom-0 z-20 max-h-[70dvh] overflow-auto rounded-t-3xl bg-surface p-5 pb-[calc(1.25rem+env(safe-area-inset-bottom))] text-ink md:hidden">
                <button class="mx-auto mb-4 block h-1.5 w-12 rounded-full bg-line" aria-label="Close information" @click="sheet = false" />
                <PhotoInfo :photo="cur" :detail="detail" :mine="cur.mine" />
            </div>
        </div>
        <aside v-if="info" class="hidden w-80 overflow-auto bg-surface p-6 pt-16 text-ink md:block"><PhotoInfo :photo="cur" :detail="detail" :mine="cur.mine" /></aside>
    </div>

    <AlbumPicker :open="picker" @close="picker = false" @pick="addTo" />
</template>
