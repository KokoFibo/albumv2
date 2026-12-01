<script setup>
defineProps({ modelValue: Boolean, label: String, disabled: Boolean });
defineEmits(['update:modelValue']);
</script>

<template>
    <button type="button" role="switch" :aria-checked="modelValue" :aria-label="label" :disabled="disabled"
        class="relative h-6 w-11 shrink-0 rounded-full border border-line transition disabled:opacity-50" :class="modelValue ? 'bg-accent border-accent' : 'bg-raised'" @click="$emit('update:modelValue', !modelValue)">
        <span class="absolute top-0.5 left-0.5 h-5 w-5 rounded-full bg-white shadow transition-transform" :class="modelValue ? 'translate-x-5' : ''" />
    </button>
</template>
