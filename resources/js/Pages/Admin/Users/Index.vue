<script setup>
import { ref, reactive } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Plus, Search, Pencil, Trash2, X, Eye } from 'lucide-vue-next';
import WorkspaceLayout from '@/Layouts/WorkspaceLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';

const props = defineProps({
    users: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    counts: { type: Object, default: () => ({}) },
});

const search = ref(props.filters.search || '');
const roleFilter = ref(props.filters.role || '');

function applyFilter() {
    router.get(
        '/admin/users',
        { search: search.value || undefined, role: roleFilter.value || undefined },
        { preserveState: true, replace: true }
    );
}

// Slide-Over Drawer for Create / Edit
const drawerOpen = ref(false);
const editingUser = ref(null);

const form = useForm({
    name: '',
    email: '',
    role: 'admin',
    password: '',
    password_confirmation: '',
    is_active: true,
});

function openCreate() {
    editingUser.value = null;
    form.reset();
    form.role = 'admin';
    form.is_active = true;
    form.clearErrors();
    drawerOpen.value = true;
}

function openEdit(user) {
    editingUser.value = user;
    form.name = user.name;
    form.email = user.email;
    form.role = user.role;
    form.password = '';
    form.password_confirmation = '';
    form.is_active = user.is_active;
    form.clearErrors();
    drawerOpen.value = true;
}

function submitForm() {
    if (editingUser.value) {
        form.put(`/admin/users/${editingUser.value.id}`, {
            preserveScroll: true,
            onSuccess: () => (drawerOpen.value = false),
        });
    } else {
        form.post('/admin/users', {
            preserveScroll: true,
            onSuccess: () => (drawerOpen.value = false),
        });
    }
}

function toggleStatus(user) {
    router.post(`/admin/users/${user.id}/toggle-status`, {}, { preserveScroll: true });
}

function deleteUser(user) {
    if (confirm(`Hapus permanen pengguna "${user.name}"?`)) {
        router.delete(`/admin/users/${user.id}`, { preserveScroll: true });
    }
}

const roleBadge = (role) => {
    if (role === 'superadmin') return 'border-brand/40 bg-brand/10 text-brand-fg';
    if (role === 'admin') return 'border-zinc-300 bg-zinc-100 text-zinc-800 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200';
    return 'border-zinc-200 bg-white text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-400';
};
</script>

<template>
    <Head title="Manajemen Pengguna" />
    <WorkspaceLayout title="Manajemen Pengguna">
        <div class="mx-auto max-w-6xl space-y-5">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight text-zinc-950 dark:text-white">Pengguna Sistem</h2>
                    <p class="mt-0.5 text-xs text-zinc-500">Kontrol eksklusif Superadmin untuk akun Superadmin, Admin HR, dan Pelamar.</p>
                </div>
                <button
                    type="button"
                    @click="openCreate"
                    class="inline-flex h-8 items-center gap-1.5 rounded-md bg-brand px-3 text-xs font-medium text-white transition hover:bg-brand-hover"
                >
                    <Plus class="h-3.5 w-3.5" />
                    <span>Tambah Pengguna</span>
                </button>
            </div>

            <!-- Role Tabs + Search -->
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                <div class="flex flex-wrap gap-1">
                    <button
                        v-for="tab in [
                            { id: '', label: `Semua (${counts.all || 0})` },
                            { id: 'superadmin', label: `Superadmin (${counts.superadmin || 0})` },
                            { id: 'admin', label: `Admin HR (${counts.admin || 0})` },
                            { id: 'seeker', label: `Pelamar (${counts.seeker || 0})` },
                        ]"
                        :key="tab.id"
                        type="button"
                        @click="roleFilter = tab.id; applyFilter()"
                        class="rounded-md px-2.5 py-1.5 text-xs font-medium transition"
                        :class="
                            roleFilter === tab.id
                                ? 'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-950'
                                : 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-900'
                        "
                    >
                        {{ tab.label }}
                    </button>
                </div>

                <form @submit.prevent="applyFilter" class="relative w-full sm:w-64">
                    <Search class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-zinc-400" />
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Cari nama atau email..."
                        class="h-8 w-full rounded-md border-zinc-300 bg-white pl-8 text-xs focus:border-brand focus:ring-1 focus:ring-brand dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                    />
                </form>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto rounded-lg border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-950">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-zinc-200 bg-zinc-50 text-[11px] font-medium uppercase tracking-wider text-zinc-500 dark:border-zinc-800 dark:bg-zinc-900/60">
                        <tr>
                            <th class="px-4 py-2.5">Pengguna</th>
                            <th class="px-4 py-2.5">Peran</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-4 py-2.5">Bergabung</th>
                            <th class="px-4 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        <tr v-for="u in users.data" :key="u.id" class="hover:bg-zinc-50/70 dark:hover:bg-zinc-900/50">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2.5">
                                    <UserAvatar :src="u.avatar_url" :name="u.name" size="sm" />
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-zinc-900 dark:text-zinc-100">{{ u.name }}</p>
                                        <p class="truncate text-[11px] text-zinc-500">{{ u.email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded border px-2 py-0.5 text-[11px] font-medium uppercase" :class="roleBadge(u.role)">
                                    {{ u.role }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <button
                                    type="button"
                                    @click="toggleStatus(u)"
                                    class="rounded border px-2 py-0.5 text-[11px] font-medium transition"
                                    :class="
                                        u.is_active
                                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300'
                                            : 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-900 dark:bg-rose-950/60 dark:text-rose-300'
                                    "
                                >
                                    {{ u.is_active ? 'Aktif' : 'Nonaktif' }}
                                </button>
                            </td>
                            <td class="px-4 py-3 tabular-nums text-zinc-500">{{ u.created_formatted }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1">
                                    <Link
                                        v-if="u.role === 'seeker'"
                                        :href="`/admin/users/${u.id}`"
                                        class="rounded p-1.5 text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900 dark:hover:bg-zinc-800"
                                        title="Lihat Profil Pelamar"
                                    >
                                        <Eye class="h-3.5 w-3.5" />
                                    </Link>
                                    <button
                                        type="button"
                                        @click="openEdit(u)"
                                        class="rounded p-1.5 text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900 dark:hover:bg-zinc-800"
                                        title="Edit"
                                    >
                                        <Pencil class="h-3.5 w-3.5" />
                                    </button>
                                    <button
                                        type="button"
                                        @click="deleteUser(u)"
                                        class="rounded p-1.5 text-zinc-500 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/40"
                                        title="Hapus"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="users.links?.length > 3" class="flex flex-wrap justify-end gap-1">
                <template v-for="(link, idx) in users.links" :key="idx">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        v-html="link.label"
                        class="rounded-md border px-2.5 py-1 text-xs font-medium"
                        :class="link.active ? 'border-brand bg-brand text-white' : 'border-zinc-200 bg-white text-zinc-600 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-300'"
                    />
                </template>
            </div>
        </div>

        <!-- Slide-Over Drawer -->
        <div v-if="drawerOpen" class="fixed inset-0 z-50 flex justify-end bg-black/40">
            <div class="flex h-full w-full max-w-md flex-col border-l border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-950">
                <div class="flex items-center justify-between border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
                    <h3 class="text-sm font-semibold">{{ editingUser ? 'Edit Pengguna' : 'Tambah Pengguna Baru' }}</h3>
                    <button type="button" @click="drawerOpen = false" class="p-1 text-zinc-500 hover:text-zinc-900"><X class="h-4 w-4" /></button>
                </div>

                <form @submit.prevent="submitForm" class="flex-1 space-y-4 overflow-y-auto p-5 text-xs">
                    <div>
                        <label class="mb-1 block font-medium text-zinc-700 dark:text-zinc-300">Nama Lengkap</label>
                        <input v-model="form.name" type="text" required class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                        <p v-if="form.errors.name" class="mt-1 text-rose-600">{{ form.errors.name }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block font-medium text-zinc-700 dark:text-zinc-300">Email</label>
                        <input v-model="form.email" type="email" required class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                        <p v-if="form.errors.email" class="mt-1 text-rose-600">{{ form.errors.email }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block font-medium text-zinc-700 dark:text-zinc-300">Peran (Role)</label>
                        <select v-model="form.role" class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                            <option value="superadmin">Superadmin (Kontrol Penuh Data Master)</option>
                            <option value="admin">Admin HR (Rekrutmen, Lokasi & Referensi)</option>
                            <option value="seeker">Pelamar (Seeker)</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-medium text-zinc-700 dark:text-zinc-300">
                            Kata Sandi {{ editingUser ? '(Opsional)' : '' }}
                        </label>
                        <input v-model="form.password" type="password" :required="!editingUser" class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                        <p v-if="form.errors.password" class="mt-1 text-rose-600">{{ form.errors.password }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block font-medium text-zinc-700 dark:text-zinc-300">Konfirmasi Kata Sandi</label>
                        <input v-model="form.password_confirmation" type="password" :required="!editingUser || !!form.password" class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                    </div>
                    <label v-if="editingUser" class="flex items-center gap-2 pt-1">
                        <input v-model="form.is_active" type="checkbox" class="rounded border-zinc-300 text-brand focus:ring-brand dark:border-zinc-700 dark:bg-zinc-900" />
                        <span>Akun aktif</span>
                    </label>

                    <div class="flex justify-end gap-2 border-t border-zinc-200 pt-4 dark:border-zinc-800">
                        <button type="button" @click="drawerOpen = false" class="h-9 rounded-md border border-zinc-200 px-3.5 font-medium dark:border-zinc-800">Batal</button>
                        <button type="submit" :disabled="form.processing" class="h-9 rounded-md bg-brand px-4 font-semibold text-white hover:bg-brand-hover disabled:opacity-60">
                            {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </WorkspaceLayout>
</template>
