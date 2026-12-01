<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({ settings: Object });
const form = useForm({ defaultQuotaGB: props.settings.defaultQuotaGB, inviteExpiryDays: props.settings.inviteExpiryDays });
const dirty = computed(() => form.defaultQuotaGB !== props.settings.defaultQuotaGB || form.inviteExpiryDays !== props.settings.inviteExpiryDays);
const cancel = () => form.reset();
const save = () => form.put('/admin/settings', { preserveScroll: true });
</script>

<template>
    <Head title="Settings" />
    <div class="grid max-w-2xl gap-5">
        <section class="card"><h2 class="mb-1 text-lg font-semibold">Invitation defaults</h2><p class="mb-4 text-sm text-muted">These values are pre-filled when you invite a new member. You can still change them for each invitation.</p>
            <div class="grid gap-4 sm:grid-cols-2"><label class="block text-sm font-medium">Initial storage quota (GB)<input v-model.number="form.defaultQuotaGB" type="number" min="1" max="10000" class="field mt-1.5" /></label>
                <label class="block text-sm font-medium">Invitation expires after (days)<input v-model.number="form.inviteExpiryDays" type="number" min="1" max="30" class="field mt-1.5" /></label></div></section>
        <p v-if="form.errors.defaultQuotaGB || form.errors.inviteExpiryDays" class="text-sm text-red-600" role="alert">{{ form.errors.defaultQuotaGB || form.errors.inviteExpiryDays }}</p>
        <div class="flex items-center justify-end gap-2"><button class="btn" :disabled="!dirty || form.processing" @click="cancel">Cancel</button><button class="btn btn-p" :disabled="!dirty || form.processing" @click="save">{{ form.processing ? 'Saving…' : 'Save changes' }}</button></div>
    </div>
</template>
