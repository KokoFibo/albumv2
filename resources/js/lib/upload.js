import { computed, reactive } from 'vue';
import exifr from 'exifr';
import { api } from './api';
import { emit, toast } from './ui';

/*
 * Every photo is resized IN THE BROWSER before it is uploaded, so phones and tablets later download small files:
 *   sm  640 px   (grid thumbnails)
 *   md 1280 px   (phones, tablet viewer)
 *   lg 2560 px   (big screens, zoom)  -> still sharp, because the browser always picks the smallest size that is
 *                                        sharp enough for the screen (srcset)
 * The untouched original is uploaded as well (for the owner's download).
 */
const MAX_ORIGINAL = 50 * 1024 * 1024;
const SIZES = { sm: [640, 0.8], md: [1280, 0.82], lg: [2560, 0.86] };
const CONCURRENCY = 2;

export const uploads = reactive({ items: [] });
const aborters = new Map();   // upload id -> running XHRs, so Cancel really stops the transfer
let nextId = 0;
let running = 0;
let webpOk = null;

const toBlob = (canvas, type, q) => new Promise((res) => canvas.toBlob(res, type, q));
const blobToDataUrl = (b) => new Promise((res) => { const r = new FileReader(); r.onload = () => res(r.result); r.readAsDataURL(b); });

async function variantType() {
    if (webpOk === null) {
        const c = document.createElement('canvas'); c.width = c.height = 2;
        webpOk = (await toBlob(c, 'image/webp', 0.8))?.type === 'image/webp';   // Safari cannot encode WebP: fall back to JPEG
    }
    return webpOk ? 'image/webp' : 'image/jpeg';
}

function mimeOf(file) {
    if (['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) return file.type;
    const ext = (file.name.split('.').pop() || '').toLowerCase();
    return { jpg: 'image/jpeg', jpeg: 'image/jpeg', png: 'image/png', webp: 'image/webp' }[ext] || null;
}

async function decode(file) {
    try { return await createImageBitmap(file, { imageOrientation: 'from-image' }); }   // applies the EXIF rotation
    catch {
        return await new Promise((res, rej) => {
            const u = URL.createObjectURL(file); const i = new Image();
            i.onload = () => { URL.revokeObjectURL(u); res(i); };
            i.onerror = () => rej(new Error('This image could not be read.'));
            i.src = u;
        });
    }
}

function canvas(w, h) { const c = document.createElement('canvas'); c.width = w; c.height = h; return c; }
function draw(src, w, h, opaque) {
    const c = canvas(w, h); const g = c.getContext('2d');
    if (opaque) { g.fillStyle = '#fff'; g.fillRect(0, 0, w, h); }
    g.imageSmoothingEnabled = true; g.imageSmoothingQuality = 'high';
    g.drawImage(src, 0, 0, w, h);
    return c;
}
/** Halves step by step (much sharper than one big jump), then makes the final size. */
function scaleTo(src, sw, sh, edge, opaque) {
    const f = Math.min(1, edge / Math.max(sw, sh));
    const tw = Math.max(1, Math.round(sw * f)), th = Math.max(1, Math.round(sh * f));
    let cur = src, cw = sw, ch = sh;
    while (cw / 2 > tw && ch / 2 > th) { cw = Math.round(cw / 2); ch = Math.round(ch / 2); cur = draw(cur, cw, ch, false); }
    return draw(cur, tw, th, opaque);
}

async function readMeta(file) {
    const meta = { takenAt: new Date(file.lastModified || Date.now()).toISOString(), exif: {}, lat: null, lng: null };
    try {
        const e = await exifr.parse(file, { pick: ['Make', 'Model', 'LensModel', 'FNumber', 'ExposureTime', 'ISO', 'FocalLength', 'DateTimeOriginal'] });
        if (e) {
            if (e.DateTimeOriginal instanceof Date && !isNaN(e.DateTimeOriginal)) meta.takenAt = e.DateTimeOriginal.toISOString();
            for (const k of ['Make', 'Model', 'LensModel', 'FNumber', 'ExposureTime', 'ISO', 'FocalLength']) if (e[k] != null) meta.exif[k] = e[k];
        }
    } catch {}
    try { const g = await exifr.gps(file); if (g && g.latitude != null) { meta.lat = g.latitude; meta.lng = g.longitude; } } catch {}
    return meta;
}

async function prepareFile(file) {
    const mime = mimeOf(file);
    if (!mime) throw new Error('Unsupported format. Use JPEG, PNG or WebP.');
    if (file.size > MAX_ORIGINAL) throw new Error('This file is larger than 50 MB.');
    const src = await decode(file);
    const w = src.width || src.naturalWidth, h = src.height || src.naturalHeight;
    const type = await variantType();
    const opaque = type === 'image/jpeg';
    const out = {};
    for (const [k, [edge, q]] of Object.entries(SIZES)) {
        out[k] = await toBlob(scaleTo(src, w, h, edge, opaque), type, q);
        if (!out[k]) throw new Error('This image could not be processed.');
    }
    const lqip = await blobToDataUrl(await toBlob(scaleTo(src, w, h, 24, opaque), type, 0.5));
    src.close?.();
    return { mime, w, h, type, out, lqip, meta: await readMeta(file) };
}

function put(url, headers, blob, onProgress, id) {
    return new Promise((res, rej) => {
        const x = new XMLHttpRequest();
        if (id) (aborters.get(id) || aborters.set(id, []).get(id)).push(x);
        x.open('PUT', url);
        for (const [k, v] of Object.entries(headers || {})) x.setRequestHeader(k, v);
        x.upload.onprogress = (e) => e.lengthComputable && onProgress(e.loaded);
        x.onload = () => (x.status >= 200 && x.status < 300 ? res() : rej(new Error(`Upload was refused (${x.status}). Check the R2 bucket CORS settings.`)));
        x.onerror = () => rej(new Error('Upload failed. Check your connection and the R2 bucket CORS settings.'));
        x.onabort = () => rej(new Error('Canceled'));
        x.send(blob);
    });
}

const stop = (item) => { if (item.status === 'canceled') throw new Error('Canceled'); };
const ACTIVE = ['queued', 'preparing', 'uploading'];

/** Numbers for the whole batch: used by the overall progress bar and the "all uploaded" message. */
export const batch = computed(() => {
    const items = uploads.items.filter((i) => i.status !== 'canceled');
    const count = (st) => items.filter((i) => i.status === st).length;
    const weight = (i) => i.file.size || 1;                       // bigger files weigh more in the overall bar
    const total = items.reduce((a, i) => a + weight(i), 0);
    const got = items.reduce((a, i) => a + weight(i) * (['done', 'skipped', 'failed'].includes(i.status) ? 100 : i.progress) / 100, 0);
    const active = items.filter((i) => ACTIVE.includes(i.status)).length;
    return { count: items.length, done: count('done'), skipped: count('skipped'), failed: count('failed'), active, pct: total ? Math.round((got / total) * 100) : 0, finished: items.length > 0 && active === 0 };
});

let announced = true;
function announce() {   // one message when the whole batch is finished, even if the dialog was closed
    if (announced || running > 0 || uploads.items.some((i) => i.status === 'queued')) return;
    const b = batch.value;
    if (!b.count || b.active) return;
    announced = true;
    const s = (n) => `${n} photo${n === 1 ? '' : 's'}`;
    if (b.failed) toast(`${s(b.done)} uploaded, ${b.failed} failed. Open Add Photos to retry.`, 'error', 6000);
    else if (b.done) toast(`All ${s(b.done)} uploaded successfully.${b.skipped ? ` ${b.skipped} already in your library.` : ''}`, 'success', 5000);
    else if (b.skipped) toast(`Nothing new to upload. ${s(b.skipped)} already in your library.`, 'success', 5000);
}

async function skip(item, d) {   // the same file is already in the library: never upload it twice
    if (item.albumId && d.ready) {
        await api(`/albums/${item.albumId}/photos`, { method: 'POST', body: { ids: [d.id] } });
        emit('uploaded', { id: d.id, albumId: item.albumId });
        item.note = 'Already in your library · added to this album';
    } else item.note = d.ready ? 'Already in your library' : 'Already being uploaded';
    item.status = 'skipped'; item.progress = 100;
}

async function run(item) {
    item.status = 'preparing'; item.progress = 0; item.error = ''; item.note = '';
    const dup = await api('/library/check', { method: 'POST', body: { filename: item.file.name, size: item.file.size } });
    stop(item);
    if (dup.duplicate) return skip(item, dup);
    const p = await prepareFile(item.file);
    stop(item);
    item.status = 'uploading';
    const prep = await api('/library/prepare', { method: 'POST', body: {
        filename: item.file.name, mime: p.mime, size: item.file.size, width: p.w, height: p.h, variantMime: p.type,
        variants: { sm: p.out.sm.size, md: p.out.md.size, lg: p.out.lg.size },
    } });
    if (prep.duplicate) return skip(item, prep);
    const parts = [['original', item.file], ['sm', p.out.sm], ['md', p.out.md], ['lg', p.out.lg]];
    const total = parts.reduce((a, [, b]) => a + b.size, 0);
    const loaded = {};
    await Promise.all(parts.map(([k, blob]) => put(prep.uploads[k].url, prep.uploads[k].headers, blob, (l) => {
        loaded[k] = l;
        item.progress = Math.min(98, Math.round((Object.values(loaded).reduce((a, b) => a + b, 0) / total) * 100));
    }, item.id)));
    stop(item);
    await api(`/library/${prep.id}/complete`, { method: 'POST', body: { takenAt: p.meta.takenAt, lqip: p.lqip, exif: p.meta.exif, lat: p.meta.lat, lng: p.meta.lng } });
    if (item.albumId) await api(`/albums/${item.albumId}/photos`, { method: 'POST', body: { ids: [prep.id] } });
    item.status = 'done'; item.progress = 100;
    emit('uploaded', { id: prep.id, albumId: item.albumId });
}

function pump() {
    while (running < CONCURRENCY) {
        const item = uploads.items.find((i) => i.status === 'queued');
        if (!item) break;
        running++;
        item.status = 'preparing';
        run(item)
            .catch((e) => { if (item.status !== 'canceled') { item.status = 'failed'; item.error = e.message || 'Upload failed.'; } })
            .finally(() => { running--; aborters.delete(item.id); pump(); announce(); });
    }
    announce();
}

const drop = (list) => { list.forEach((i) => URL.revokeObjectURL(i.preview)); uploads.items = uploads.items.filter((i) => !list.includes(i)); };
/** Forget photos that were already uploaded (or skipped). Photos that failed stay, so they can be retried. */
export function clearSettled() {
    if (uploads.items.some((i) => ACTIVE.includes(i.status))) return;
    drop(uploads.items.filter((i) => ['done', 'skipped', 'canceled'].includes(i.status)));
}

/** Adds files to the queue. A file that is already in the list is ignored. Returns { bad, dup }: skipped files. */
export function enqueue(files, albumId) {
    const bad = [], dup = [];
    clearSettled();                                     // a new batch starts with a clean list: no old file names
    if (!uploads.items.some((i) => ACTIVE.includes(i.status))) announced = false;
    for (const file of files) {
        if (!mimeOf(file)) { bad.push(file); continue; }
        const key = `${file.name}|${file.size}|${file.lastModified}`;
        if (uploads.items.some((i) => i.key === key && !['failed', 'canceled'].includes(i.status))) { dup.push(file); continue; }
        drop(uploads.items.filter((i) => i.key === key));   // an old failed or canceled try of this file is replaced
        uploads.items.push({ id: ++nextId, key, file, status: 'queued', progress: 0, error: '', note: '', albumId: albumId || null, preview: URL.createObjectURL(file) });
    }
    pump();
    return { bad, dup };
}
export function retry(id) { const i = uploads.items.find((x) => x.id === id); if (i) { i.status = 'queued'; i.progress = 0; announced = false; pump(); } }
export function cancel(id) {
    const i = uploads.items.find((x) => x.id === id);
    if (!i) return;
    i.status = 'canceled';
    (aborters.get(id) || []).forEach((x) => x.abort());
}
export function remove(id) { drop(uploads.items.filter((x) => x.id === id)); }
export function clearFinished() { drop(uploads.items.filter((i) => !ACTIVE.includes(i.status))); }

/** Profile photo: centre-cropped square WebP, 256 px. */
export async function squareAvatar(file, edge = 256) {
    const src = await decode(file);
    const w = src.width || src.naturalWidth, h = src.height || src.naturalHeight, s = Math.min(w, h);
    const c = canvas(edge, edge); const g = c.getContext('2d');
    g.imageSmoothingQuality = 'high';
    g.drawImage(src, (w - s) / 2, (h - s) / 2, s, s, 0, 0, edge, edge);
    src.close?.();
    return await toBlob(c, (await variantType()), 0.88);
}
