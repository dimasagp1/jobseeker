<script setup>
import { computed } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import WorkspaceLayout from '@/Layouts/WorkspaceLayout.vue';
import SeekerLayout from '@/Layouts/SeekerLayout.vue';

const props = defineProps({
    user: { type: Object, required: true },
    status: { type: String, default: null },
});

const page = usePage();
const isStaff = computed(() => Boolean(page.props.auth?.user?.is_staff));
const LayoutComponent = computed(() => (isStaff.value ? WorkspaceLayout : SeekerLayout));

const profileForm = useForm({
    name: props.user.name,
    email: props.user.email,
});

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

function updateProfile() {
    profileForm.patch('/profile', { preserveScroll: true });
}

function updatePassword() {
    passwordForm.put('/password', {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
    });
}
</script>

<template>
    <Head title="Pengaturan Akun" />
    <component :is="LayoutComponent" title="Pengaturan Akun">
        <div class="mx-auto max-w-2xl space-y-6 text-xs">
            <form @submit.prevent="updateProfile" class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
                <div>
                    <h2 class="text-sm font-semibold text-zinc-950 dark:text-white">Informasi Profil</h2>
                    <p class="text-zinc-500">Perbarui nama dan alamat email akun Anda.</p>
                </div>
                <div>
                    <label class="mb-1 block font-medium">Nama</label>
                    <input v-model="profileForm.name" type="text" required class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                    <p v-if="profileForm.errors.name" class="mt-1 text-rose-600">{{ profileForm.errors.name }}</p>
                </div>
                <div>
                    <label class="mb-1 block font-medium">Email</label>
                    <input v-model="profileForm.email" type="email" required class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                    <p v-if="profileForm.errors.email" class="mt-1 text-rose-600">{{ profileForm.errors.email }}</p>
                </div>
                <button type="submit" :disabled="profileForm.processing" class="h-9 rounded-md bg-brand px-4 font-semibold text-white hover:bg-brand-hover">
                    Simpan Profil
                </button>
            </form>

            <form @submit.prevent="updatePassword" class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
                <div>
                    <h2 class="text-sm font-semibold text-zinc-950 dark:text-white">Ubah Kata Sandi</h2>
                    <p class="text-zinc-500">Pastikan akun Anda menggunakan kata sandi yang kuat.</p>
                </div>
                <div>
                    <label class="mb-1 block font-medium">Kata Sandi Saat Ini</label>
                    <input v-model="passwordForm.current_password" type="password" required class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                    <p v-if="passwordForm.errors.current_password" class="mt-1 text-rose-600">{{ passwordForm.errors.current_password }}</p>
                </div>
                <div>
                    <label class="mb-1 block font-medium">Kata Sandi Baru</label>
                    <input v-model="passwordForm.password" type="password" required class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                    <p v-if="passwordForm.errors.password" class="mt-1 text-rose-600">{{ passwordForm.errors.password }}</p>
                </div>
                <div>
                    <label class="mb-1 block font-medium">Konfirmasi Kata Sandi Baru</label>
                    <input v-model="passwordForm.password_confirmation" type="password" required class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                </div>
                <button type="submit" :disabled="passwordForm.processing" class="h-9 rounded-md bg-brand px-4 font-semibold text-white hover:bg-brand-hover">
                    Perbarui Kata Sandi
                </button>
            </form>
        </div>
    </component>
</template>
