<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthLayout from '@/Layouts/AuthLayout.vue';

defineOptions({ layout: AuthLayout });

const form = useForm({ password: '' });
</script>

<template>
    <Head title="Konfirmasi Sandi" />
    <div class="space-y-5">
            <div class="space-y-1">
                <h2 class="text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">Konfirmasi kata sandi</h2>
                <p class="text-xs text-zinc-500 dark:text-zinc-400">Masukkan kembali kata sandi Anda untuk melanjutkan.</p>
            </div>
            <form @submit.prevent="form.post('/confirm-password', { onFinish: () => form.reset() })" class="space-y-4">
                <div>
                    <label class="mb-1 block text-xs font-medium text-zinc-700 dark:text-zinc-300">Kata Sandi</label>
                    <input v-model="form.password" type="password" required autofocus class="h-10 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                    <p v-if="form.errors.password" class="mt-1 text-xs text-rose-600">{{ form.errors.password }}</p>
                </div>
                <button type="submit" :disabled="form.processing" class="h-10 w-full rounded-md bg-brand text-xs font-semibold text-white hover:bg-brand-hover">Konfirmasi</button>
            </form>
        </div>
</template>
