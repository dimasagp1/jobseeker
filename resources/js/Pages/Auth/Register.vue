<script setup>
import { ref, computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { Eye, EyeOff } from 'lucide-vue-next';
import AuthLayout from '@/Layouts/AuthLayout.vue';

defineOptions({ layout: AuthLayout });

const page = usePage();
const site = computed(() => page.props.siteSettings || {});
const showPassword = ref(false);

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

function submit() {
    form.post('/register', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head title="Daftar" />
    <div class="space-y-6">
            <div class="space-y-1">
                <h2 class="text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">
                    {{ site.register_title || 'Buat akun pelamar' }}
                </h2>
                <p class="text-xs text-zinc-500 dark:text-zinc-400">
                    {{ site.register_description || 'Isi data dasar untuk mulai melamar lowongan yang tersedia.' }}
                </p>
            </div>

            <form @submit.prevent="submit" class="space-y-3.5">
                <div>
                    <label for="name" class="mb-1 block text-xs font-medium text-zinc-700 dark:text-zinc-300">Nama Lengkap</label>
                    <input
                        id="name"
                        v-model="form.name"
                        type="text"
                        required
                        autofocus
                        placeholder="Sesuai kartu identitas"
                        class="h-10 w-full rounded-md border-zinc-300 bg-white px-3 text-sm focus:border-brand focus:ring-1 focus:ring-brand dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                    />
                    <p v-if="form.errors.name" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ form.errors.name }}</p>
                </div>

                <div>
                    <label for="email" class="mb-1 block text-xs font-medium text-zinc-700 dark:text-zinc-300">Email</label>
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        required
                        placeholder="nama@email.com"
                        class="h-10 w-full rounded-md border-zinc-300 bg-white px-3 text-sm focus:border-brand focus:ring-1 focus:ring-brand dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                    />
                    <p v-if="form.errors.email" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ form.errors.email }}</p>
                </div>

                <div>
                    <label for="password" class="mb-1 block text-xs font-medium text-zinc-700 dark:text-zinc-300">Kata Sandi</label>
                    <div class="relative">
                        <input
                            id="password"
                            v-model="form.password"
                            :type="showPassword ? 'text' : 'password'"
                            required
                            placeholder="Minimal 8 karakter"
                            class="h-10 w-full rounded-md border-zinc-300 bg-white px-3 pr-9 text-sm focus:border-brand focus:ring-1 focus:ring-brand dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                        />
                        <button
                            type="button"
                            @click="showPassword = !showPassword"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-zinc-400"
                        >
                            <EyeOff v-if="showPassword" class="h-4 w-4" />
                            <Eye v-else class="h-4 w-4" />
                        </button>
                    </div>
                    <p v-if="form.errors.password" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ form.errors.password }}</p>
                </div>

                <div>
                    <label for="password_confirmation" class="mb-1 block text-xs font-medium text-zinc-700 dark:text-zinc-300">Konfirmasi Kata Sandi</label>
                    <input
                        id="password_confirmation"
                        v-model="form.password_confirmation"
                        :type="showPassword ? 'text' : 'password'"
                        required
                        placeholder="Ulangi kata sandi"
                        class="h-10 w-full rounded-md border-zinc-300 bg-white px-3 text-sm focus:border-brand focus:ring-1 focus:ring-brand dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                    />
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="mt-1 h-10 w-full rounded-md bg-brand text-xs font-semibold text-white transition hover:bg-brand-hover disabled:opacity-60"
                >
                    {{ form.processing ? 'Mendaftarkan...' : 'Buat Akun' }}
                </button>
            </form>

            <p class="border-t border-zinc-200 pt-5 text-center text-xs text-zinc-500 dark:border-zinc-800 dark:text-zinc-400">
                Sudah punya akun?
                <Link href="/login" prefetch class="font-medium text-brand-fg hover:underline">Masuk</Link>
            </p>
        </div>
</template>
