<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Eye, EyeOff } from 'lucide-vue-next';
import AuthLayout from '@/Layouts/AuthLayout.vue';

defineOptions({ layout: AuthLayout });

defineProps({
    canResetPassword: { type: Boolean, default: true },
    status: { type: String, default: null },
});

const showPassword = ref(false);
const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit() {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head title="Masuk" />
    <div class="space-y-6">
            <div class="space-y-1">
                <h2 class="text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">Masuk ke akun Anda</h2>
                <p class="text-xs text-zinc-500 dark:text-zinc-400">
                    Gunakan email dan kata sandi yang terdaftar.
                </p>
            </div>

            <div
                v-if="status"
                class="rounded-md border border-brand/30 bg-brand/5 px-3 py-2.5 text-xs font-medium text-brand-fg"
            >
                {{ status }}
            </div>

            <form @submit.prevent="submit" class="space-y-4">
                <div>
                    <label for="email" class="mb-1 block text-xs font-medium text-zinc-700 dark:text-zinc-300">Email</label>
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="nama@email.com"
                        class="h-10 w-full rounded-md border-zinc-300 bg-white px-3 text-sm focus:border-brand focus:ring-1 focus:ring-brand dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                    />
                    <p v-if="form.errors.email" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ form.errors.email }}</p>
                </div>

                <div>
                    <div class="mb-1 flex items-center justify-between">
                        <label for="password" class="text-xs font-medium text-zinc-700 dark:text-zinc-300">Kata Sandi</label>
                        <Link
                            v-if="canResetPassword"
                            href="/forgot-password"
                            prefetch
                            class="text-xs font-medium text-zinc-500 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-100"
                        >
                            Lupa sandi?
                        </Link>
                    </div>
                    <div class="relative">
                        <input
                            id="password"
                            v-model="form.password"
                            :type="showPassword ? 'text' : 'password'"
                            required
                            autocomplete="current-password"
                            placeholder="••••••••"
                            class="h-10 w-full rounded-md border-zinc-300 bg-white px-3 pr-9 text-sm focus:border-brand focus:ring-1 focus:ring-brand dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                        />
                        <button
                            type="button"
                            @click="showPassword = !showPassword"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-zinc-400 hover:text-zinc-600 dark:hover:text-zinc-200"
                        >
                            <EyeOff v-if="showPassword" class="h-4 w-4" />
                            <Eye v-else class="h-4 w-4" />
                        </button>
                    </div>
                    <p v-if="form.errors.password" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ form.errors.password }}</p>
                </div>

                <label class="flex items-center gap-2 text-xs text-zinc-600 dark:text-zinc-400">
                    <input
                        v-model="form.remember"
                        type="checkbox"
                        class="rounded border-zinc-300 text-brand focus:ring-brand dark:border-zinc-700 dark:bg-zinc-900"
                    />
                    <span>Tetap masuk di perangkat ini</span>
                </label>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="h-10 w-full rounded-md bg-brand text-xs font-semibold text-white transition hover:bg-brand-hover disabled:opacity-60"
                >
                    {{ form.processing ? 'Memproses...' : 'Masuk' }}
                </button>
            </form>

            <p class="border-t border-zinc-200 pt-5 text-center text-xs text-zinc-500 dark:border-zinc-800 dark:text-zinc-400">
                Belum punya akun?
                <Link href="/register" prefetch class="font-medium text-brand-fg hover:underline">Daftar sebagai pelamar</Link>
            </p>
        </div>
</template>
