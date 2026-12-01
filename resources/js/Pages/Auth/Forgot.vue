<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const form = useForm({ email: '' });
const flash = computed(() => usePage().props.flash?.toast);
const submit = () => form.post('/forgot-password', { preserveScroll: true });
</script>

<template>
    <Head title="Forgot password" />
    <h1 class="text-3xl font-semibold tracking-tight">Forgot your password?</h1>
    <p class="mb-6 mt-1 text-muted">Enter your email and we'll send a reset link.</p>
    <form class="space-y-4" @submit.prevent="submit">
        <label class="block text-sm font-medium">Email<input v-model="form.email" type="email" class="field mt-1.5" autocomplete="email" required /></label>
        <p v-if="form.errors.email" class="rounded-xl bg-red-500/10 px-3 py-2 text-sm text-red-600" role="alert">{{ form.errors.email }}</p>
        <p v-if="flash" class="rounded-xl bg-emerald-500/10 px-3 py-2 text-sm text-emerald-600" role="status">{{ flash.message }}</p>
        <button class="btn btn-p w-full" :disabled="form.processing">{{ form.processing ? 'Please wait…' : 'Send reset link' }}</button>
    </form>
    <div class="mt-5 text-sm text-muted"><Link href="/login" class="text-accent">Back to sign in</Link></div>
</template>
