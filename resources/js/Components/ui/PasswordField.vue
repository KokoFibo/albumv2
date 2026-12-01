<script setup>
import { ref, useId } from 'vue';
import Icon from './Icon.vue';

defineProps({ modelValue: String, label: String, error: String, hint: String, autocomplete: { type: String, default: 'current-password' }, placeholder: String });
defineEmits(['update:modelValue']);
const show = ref(false);
const id = useId();
</script>

<template>
    <div class="space-y-1.5">
        <label v-if="label" :for="id" class="block text-sm font-medium text-fg">{{ label }}</label>
        <div class="relative">
            <input :id="id" :type="show ? 'text' : 'password'" :value="modelValue" :autocomplete="autocomplete" :placeholder="placeholder"
                class="h-11 w-full rounded-xl border bg-raised pl-3.5 pr-12 text-[15px] text-fg placeholder:text-muted outline-none transition focus:border-accent focus:ring-4 focus:ring-accent-soft"
                :class="error ? 'border-danger' : 'border-line'" @input="$emit('update:modelValue', $event.target.value)" />
            <button type="button" class="absolute right-1.5 top-1.5 grid h-8 w-9 place-items-center rounded-lg text-muted hover:text-fg hover:bg-surface" :aria-label="show ? 'Hide password' : 'Show password'" @click="show = !show">
                <Icon :name="show ? 'eyeOff' : 'eye'" :size="18" />
            </button>
        </div>
        <p v-if="error" class="text-sm text-danger">{{ error }}</p>
        <p v-else-if="hint" class="text-xs text-muted">{{ hint }}</p>
    </div>
</template>
