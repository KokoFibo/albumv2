<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import PasswordField from '../../Components/PasswordField.vue';

const props = defineProps({ token: String, email: String, valid: Boolean });
const form = useForm({ token: props.token, name: '', password: '', password_confirmation: '' });
const submit = () => form.post('/accept-invitation', { onFinish: () => form.reset('password', 'password_confirmation') });
</script>

<template>
    <Head title="Create your account" />
    <template v-if="valid">
        <h1 class="text-3xl font-semibold tracking-tight">You're invited</h1>
        <p class="mb-6 mt-1 text-muted">Choose your name and a strong password (at least 8 characters).</p>
        <div class="mb-4 rounded-xl border border-line bg-surface2 px-4 py-3 text-sm">Invitation for <b>{{ email }}</b></div>
        <form class="space-y-4" @submit.prevent="submit">
            <label class="block text-sm font-medium">Email<input :value="email" type="email" class="field mt-1.5" readonly /></label>
            <label class="block text-sm font-medium">Display name<input v-model="form.name" class="field mt-1.5" required maxlength="80" /></label>
            <PasswordField v-model="form.password" label="New password" autocomplete="new-password" />
            <PasswordField v-model="form.password_confirmation" label="Confirm password" autocomplete="new-password" />
            <p v-if="form.errors.name || form.errors.password" class="rounded-xl bg-red-500/10 px-3 py-2 text-sm text-red-600" role="alert">{{ form.errors.name || form.errors.password }}</p>
            <button class="btn btn-p w-full" :disabled="form.processing">{{ form.processing ? 'Please wait…' : 'Create account' }}</button>
        </form>
    </template>
    <template v-else>
        <h1 class="text-3xl font-semibold tracking-tight">You're invited</h1>
        <p class="mb-6 mt-1 text-muted">Checking your invitation…</p>
        <p class="rounded-xl bg-red-500/10 px-3 py-2 text-sm text-red-600" role="alert">This invitation is invalid or has expired. Ask the administrator for a new one.</p>
    </template>
    <div class="mt-5 text-sm text-muted"><Link href="/login" class="text-accent">Back to sign in</Link></div>
</template>
