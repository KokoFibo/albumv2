<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import PasswordField from '../../Components/PasswordField.vue';

const form = useForm({ email: '', password: '', remember: true });
const flash = computed(() => usePage().props.flash?.toast);
const submit = () => form.post('/login', { onFinish: () => form.reset('password') });
</script>

<template>
    <Head title="Sign in" />
    <h1 class="text-3xl font-semibold tracking-tight">Welcome back</h1>
    <p class="mb-6 mt-1 text-muted">Sign in to your private library.</p>
    <form class="space-y-4" @submit.prevent="submit">
        <label class="block text-sm font-medium">Email<input v-model="form.email" type="email" class="field mt-1.5" autocomplete="email" required /></label>
        <PasswordField v-model="form.password" label="Password" autocomplete="current-password" />
        <p v-if="form.errors.email || form.errors.password" class="rounded-xl bg-red-500/10 px-3 py-2 text-sm text-red-600" role="alert">{{ form.errors.email || form.errors.password }}</p>
        <p v-if="flash" :class="['rounded-xl px-3 py-2 text-sm', flash.type === 'error' ? 'bg-red-500/10 text-red-600' : 'bg-emerald-500/10 text-emerald-600']" role="status">{{ flash.message }}</p>
        <button class="btn btn-p w-full" :disabled="form.processing">{{ form.processing ? 'Please wait…' : 'Sign in' }}</button>
    </form>
    <div class="mt-5 text-sm text-muted">
        <Link href="/forgot-password" class="text-accent">Forgot your password?</Link>
        <p class="mt-3">Album is invitation-only. Ask the administrator for an invitation.</p>
    </div>
</template>
