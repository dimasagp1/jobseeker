<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthLayout from '@/Layouts/AuthLayout.vue';

defineOptions({ layout: AuthLayout });

const props = defineProps({ email: { type: String, required: true }, token: { type: String, required: true } });
const form = useForm({ token: props.token, email: props.email, password: '', password_confirmation: '' });
function submit() { form.post('/reset-password', { onFinish: () => form.reset('password', 'password_confirmation') }); }
</script>

<template>
    <Head title="Sandi Baru" />
    <div class="space-y-5">
            <h2 class="text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">Atur kata sandi baru</h2>
            <form @submit.prevent="submit" class="space-y-3.5">
                <div><label class="mb-1 block text-xs font-medium text-zinc-700 dark:text-zinc-300">Email</label><input v-model="form.email" type="email" required class="h-10 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" /></div>
                <div><label class="mb-1 block text-xs font-medium text-zinc-700 dark:text-zinc-300">Kata Sandi Baru</label><input v-model="form.password" type="password" required class="h-10 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" /><p v-if="form.errors.password" class="mt-1 text-xs text-rose-600">{{ form.errors.password }}</p></div>
                <div><label class="mb-1 block text-xs font-medium text-zinc-700 dark:text-zinc-300">Konfirmasi Sandi</label><input v-model="form.password_confirmation" type="password" required class="h-10 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" /></div>
                <button type="submit" :disabled="form.processing" class="h-10 w-full rounded-md bg-brand text-xs font-semibold text-white hover:bg-brand-hover disabled:opacity-60">Simpan Sandi Baru</button>
            </form>
        </div>
</template>
