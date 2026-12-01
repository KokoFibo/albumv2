<script setup>
import { useId } from 'vue';

defineProps({ modelValue: [String, Number], label: String, error: String, hint: String, type: { type: String, default: 'text' }, placeholder: String, autocomplete: String, disabled: Boolean, inputmode: String });
defineEmits(['update:modelValue']);
const id = useId();
</script>

<template>
    <div class="space-y-1.5">
        <label v-if="label" :for="id" class="block text-sm font-medium text-fg">{{ label }}</label>
        <div class="relative">
            <input :id="id" :type="type" :value="modelValue" :placeholder="placeholder" :autocomplete="autocomplete" :disabled="disabled" :inputmode="inputmode"
                class="h-11 w-full rounded-xl border bg-raised px-3.5 text-[15px] text-fg placeholder:text-muted outline-none transition focus:border-accent focus:ring-4 focus:ring-accent-soft disabled:opacity-60"
                :class="error ? 'border-danger' : 'border-line'" @input="$emit('update:modelValue', $event.target.value)" />
            <slot name="end" />
        </div>
        <p v-if="error" class="text-sm text-danger">{{ error }}</p>
        <p v-else-if="hint" class="text-xs text-muted">{{ hint }}</p>
    </div>
</template>
