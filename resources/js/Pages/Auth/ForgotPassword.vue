<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthLayout from '@/Layouts/AuthLayout.vue';

defineOptions({ layout: AuthLayout });

defineProps({ status: { type: String, default: null } });
const form = useForm({ email: '' });
function submit() { form.post('/forgot-password'); }
</script>

<template>
    <Head title="Lupa Sandi" />
    <div class="space-y-5">
            <div class="space-y-1">
                <h2 class="text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">Reset kata sandi</h2>
                <p class="text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">
                    Masukkan email akun Anda untuk menerima tautan pengaturan ulang kata sandi.
                </p>
            </div>
            <div v-if="status" class="rounded-md border border-brand/30 bg-brand/5 px-3 py-2 text-xs text-brand-fg">{{ status }}</div>
            <form @submit.prevent="submit" class="space-y-4">
                <div>
                    <label for="email" class="mb-1 block text-xs font-medium text-zinc-700 dark:text-zinc-300">Email</label>
                    <input id="email" v-model="form.email" type="email" required autofocus class="h-10 w-full rounded-md border-zinc-300 bg-white px-3 text-sm focus:border-brand focus:ring-1 focus:ring-brand dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                    <p v-if="form.errors.email" class="mt-1 text-xs text-rose-600">{{ form.errors.email }}</p>
                </div>
                <button type="submit" :disabled="form.processing" class="h-10 w-full rounded-md bg-brand text-xs font-semibold text-white hover:bg-brand-hover disabled:opacity-60">Kirim Tautan Reset</button>
            </form>
            <p class="text-center text-xs"><Link href="/login" prefetch class="font-medium text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-200">← Kembali ke Masuk</Link></p>
        </div>
</template>
