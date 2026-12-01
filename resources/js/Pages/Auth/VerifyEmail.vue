<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import AuthLayout from '@/Layouts/AuthLayout.vue';

defineOptions({ layout: AuthLayout });

defineProps({ status: { type: String, default: null } });
const form = useForm({});
</script>

<template>
    <Head title="Verifikasi Email" />
    <div class="space-y-5">
            <div class="space-y-1">
                <h2 class="text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">Verifikasi alamat email</h2>
                <p class="text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">
                    Buka tautan verifikasi yang telah kami kirim ke email Anda sebelum melanjutkan.
                </p>
            </div>
            <div v-if="status === 'verification-link-sent'" class="rounded-md border border-brand/30 bg-brand/5 px-3 py-2 text-xs text-brand-fg">
                Tautan verifikasi baru telah dikirim.
            </div>
            <div class="flex gap-2">
                <button type="button" :disabled="form.processing" @click="form.post('/email/verification-notification')" class="h-9 flex-1 rounded-md bg-brand text-xs font-semibold text-white hover:bg-brand-hover">Kirim Ulang</button>
                <button type="button" @click="router.post('/logout')" class="h-9 rounded-md border border-zinc-200 px-4 text-xs font-medium text-zinc-600 dark:border-zinc-800 dark:text-zinc-300">Keluar</button>
            </div>
        </div>
</template>
