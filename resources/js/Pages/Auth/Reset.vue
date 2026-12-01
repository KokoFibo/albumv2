<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import PasswordField from '../../Components/PasswordField.vue';

const props = defineProps({ token: String, email: String });
const form = useForm({ token: props.token, email: props.email, password: '', password_confirmation: '' });
const submit = () => form.post('/reset-password', { onFinish: () => form.reset('password', 'password_confirmation') });
</script>

<template>
    <Head title="Set a new password" />
    <h1 class="text-3xl font-semibold tracking-tight">Set a new password</h1>
    <p class="mb-6 mt-1 text-muted">Choose a new password for your account. Use at least 8 characters.</p>
    <form class="space-y-4" @submit.prevent="submit">
        <PasswordField v-model="form.password" label="New password" autocomplete="new-password" />
        <PasswordField v-model="form.password_confirmation" label="Confirm password" autocomplete="new-password" />
        <p v-if="form.errors.email || form.errors.password" class="rounded-xl bg-red-500/10 px-3 py-2 text-sm text-red-600" role="alert">{{ form.errors.email || form.errors.password }}</p>
        <button class="btn btn-p w-full" :disabled="form.processing">{{ form.processing ? 'Please wait…' : 'Reset password' }}</button>
    </form>
    <div class="mt-5 text-sm text-muted"><Link href="/login" class="text-accent">Back to sign in</Link></div>
</template>
