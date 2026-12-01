<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Modal from '../Components/Modal.vue';
import PasswordField from '../Components/PasswordField.vue';
import { day } from '../lib/format';
import { confirm, toast } from '../lib/ui';
import { squareAvatar } from '../lib/upload';

const props = defineProps({ profile: Object });
const nameForm = useForm({ name: props.profile.name });
const mailForm = useForm({ email: '', password: '' });
const passForm = useForm({ current: '', password: '', password_confirmation: '' });
const busy = ref(false), pwOpen = ref(false);

async function pickAvatar(e) {
    const f = e.target.files?.[0]; e.target.value = '';
    if (!f) return;
    busy.value = true;
    try {
        const blob = await squareAvatar(f);
        const fd = new FormData(); fd.append('avatar', blob, 'avatar.' + (blob.type === 'image/webp' ? 'webp' : 'jpg'));
        router.post('/profile/avatar', fd, { forceFormData: true, preserveScroll: true, onFinish: () => (busy.value = false) });
    } catch { toast('That image could not be used.', 'error'); busy.value = false; }
}
async function removeAvatar() {
    if (await confirm({ title: 'Remove profile photo?', message: 'Your initial will be shown instead.', confirmText: 'Remove', danger: true })) router.delete('/profile/avatar', { preserveScroll: true });
}
const savePass = () => passForm.put('/profile/password', { preserveScroll: true, onSuccess: () => { passForm.reset(); pwOpen.value = false; } });
const signOut = () => router.post('/logout');
</script>

<template>
    <Head title="Profile" />
    <h1 class="mb-6 text-4xl font-semibold tracking-tight">My Profile</h1>
    <div class="grid max-w-3xl gap-5">
        <section class="card flex flex-wrap items-center gap-5">
            <div class="grid size-24 place-items-center overflow-hidden rounded-full bg-accent-soft text-3xl font-semibold text-accent"><img v-if="profile.avatar" :src="profile.avatar" alt="" class="size-full object-cover" /><span v-else>{{ profile.name[0] }}</span></div>
            <div class="min-w-0 flex-1">
                <h2 class="truncate text-xl font-semibold">{{ profile.name }}</h2>
                <p class="text-muted">{{ profile.email }}</p>
                <p class="text-sm text-muted">Member since {{ day(profile.joined) }} · <span class="pill bg-emerald-500/15 text-emerald-600">Active</span></p>
            </div>
            <div class="flex gap-2">
                <label :class="['btn cursor-pointer', busy && 'pointer-events-none opacity-60']">{{ profile.avatar ? 'Change photo' : 'Upload photo' }}<input hidden type="file" accept="image/jpeg,image/png,image/webp" @change="pickAvatar" /></label>
                <button v-if="profile.avatar" class="btn btn-d" :disabled="busy" @click="removeAvatar">Remove</button>
            </div>
        </section>

        <section class="card"><h2 class="mb-3 text-lg font-semibold">Display name</h2>
            <form class="flex gap-2" @submit.prevent="nameForm.patch('/profile', { preserveScroll: true })"><input v-model="nameForm.name" class="field" maxlength="80" required /><button class="btn btn-p" :disabled="nameForm.processing || nameForm.name.trim() === profile.name">Save</button></form>
            <p v-if="nameForm.errors.name" class="mt-2 text-sm text-red-600" role="alert">{{ nameForm.errors.name }}</p></section>

        <section class="card"><h2 class="mb-1 text-lg font-semibold">Email address</h2><p class="mb-3 text-sm text-muted">We send a confirmation link to the new address before it is changed.</p>
            <form class="space-y-3" @submit.prevent="mailForm.post('/profile/email', { preserveScroll: true, onSuccess: () => mailForm.reset() })">
                <div class="flex flex-col gap-2 sm:flex-row"><input v-model="mailForm.email" type="email" required placeholder="new@example.com" class="field" /><input v-model="mailForm.password" type="password" required placeholder="Current password" autocomplete="current-password" class="field" /><button class="btn" :disabled="mailForm.processing">Change email</button></div>
            </form>
            <p v-if="mailForm.errors.email || mailForm.errors.password" class="mt-2 text-sm text-red-600" role="alert">{{ mailForm.errors.email || mailForm.errors.password }}</p></section>

        <section class="card flex flex-wrap justify-between gap-3"><div><h2 class="text-lg font-semibold">Password and session</h2><p class="text-sm text-muted">You are signed in on this device.</p></div>
            <div class="flex gap-2"><button class="btn" @click="pwOpen = true">Change password</button><button class="btn" @click="signOut">Sign out</button></div></section>
    </div>

    <Modal :open="pwOpen" persistent title="Change password" subtitle="Use at least 8 characters." @close="pwOpen = false">
        <form class="mt-4 space-y-4" @submit.prevent="savePass">
            <PasswordField v-model="passForm.current" label="Current password" autocomplete="current-password" />
            <PasswordField v-model="passForm.password" label="New password" autocomplete="new-password" />
            <PasswordField v-model="passForm.password_confirmation" label="Confirm password" autocomplete="new-password" />
            <p v-if="passForm.errors.current || passForm.errors.password" class="rounded-xl bg-red-500/10 px-3 py-2 text-sm text-red-600" role="alert">{{ passForm.errors.current || passForm.errors.password }}</p>
            <div class="flex justify-end gap-2"><button type="button" class="btn" @click="pwOpen = false">Cancel</button><button class="btn btn-p" :disabled="passForm.processing">Update password</button></div>
        </form>
    </Modal>
</template>
