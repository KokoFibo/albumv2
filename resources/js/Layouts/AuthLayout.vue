<script setup>
import { usePage } from '@inertiajs/vue3';
import { AUTH_IMAGE } from '../lib/assets';
usePage();
</script>

<template>
    <div class="min-h-screen lg:grid lg:grid-cols-2">
        <div class="relative hidden bg-surface2 lg:block">
            <img :src="AUTH_IMAGE" alt="" class="absolute inset-0 size-full object-cover" />
            <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent" />
            <p class="absolute bottom-10 left-10 max-w-sm text-3xl font-semibold tracking-tight text-white">Your photographs, private by design.</p>
        </div>
        <div class="grid min-h-screen place-items-center p-6">
            <div class="w-full max-w-md">
                <div class="mb-8 text-xl font-semibold tracking-tight">Album</div>
                <slot />
            </div>
        </div>
    </div>
</template>
