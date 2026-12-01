<script setup>
import { ref, watch } from 'vue';
import { api } from '../lib/api';

const props = defineProps({ open: Boolean });
const emit = defineEmits(['close', 'pick']);
const albums = ref([]);
watch(() => props.open, async (v) => { if (v) albums.value = (await api('/albums/list').catch(() => [])).filter((a) => a.mine); });
</script>

<template>
    <div v-if="open" class="fixed inset-0 z-40 grid place-items-center bg-black/50 p-4" @click.self="emit('close')">
        <div class="w-full max-w-sm rounded-3xl bg-surface p-6">
            <h2 class="mb-3 text-xl font-semibold">Add to album</h2>
            <p v-if="!albums.length" class="text-sm text-muted">You have no albums yet. Create one from the Albums page.</p>
            <button v-for="a in albums" :key="a.id" class="block w-full rounded-xl px-3 py-2 text-left hover:bg-surface2" @click="emit('pick', a.id)">{{ a.name }}</button>
        </div>
    </div>
</template>
