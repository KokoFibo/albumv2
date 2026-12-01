<script setup>
import { computed } from 'vue';
import Icon from './Icon.vue';
import Spinner from './Spinner.vue';

const props = defineProps({
    variant: { type: String, default: 'secondary' },   // primary | secondary | ghost | danger
    size: { type: String, default: 'md' },             // sm | md | lg
    icon: String, loading: Boolean, disabled: Boolean, block: Boolean,
    type: { type: String, default: 'button' }, href: String, download: Boolean,
});
const cls = computed(() => [
    'inline-flex items-center justify-center gap-2 font-medium rounded-xl select-none transition active:scale-[.98] disabled:opacity-50 disabled:pointer-events-none whitespace-nowrap',
    { sm: 'h-9 px-3 text-sm', md: 'h-11 px-4 text-sm', lg: 'h-12 px-6 text-base' }[props.size],
    props.block ? 'w-full' : '',
    {
        primary: 'bg-accent text-white hover:brightness-110 shadow-sm shadow-accent/20',
        secondary: 'bg-raised text-fg hover:brightness-125 border border-line',
        ghost: 'bg-transparent text-fg hover:bg-raised',
        danger: 'bg-danger text-white hover:brightness-110',
    }[props.variant],
]);
</script>

<template>
    <a v-if="href" :href="href" :download="download || undefined" :class="cls"><Icon v-if="icon" :name="icon" :size="18" /><slot /></a>
    <button v-else :type="type" :disabled="disabled || loading" :class="cls">
        <Spinner v-if="loading" :size="16" /><Icon v-else-if="icon" :name="icon" :size="18" /><slot />
    </button>
</template>
