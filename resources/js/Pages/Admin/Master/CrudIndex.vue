<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Plus, Search, Pencil, Trash2, X } from 'lucide-vue-next';
import WorkspaceLayout from '@/Layouts/WorkspaceLayout.vue';

const props = defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: '' },
    endpoint: { type: String, required: true },
    usageLabel: { type: String, default: 'Item' },
    hasDescription: { type: Boolean, default: false },
    items: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const search = ref(props.filters.search || '');
const drawerOpen = ref(false);
const editing = ref(null);

const form = useForm({
    name: '',
    description: '',
    is_active: true,
});

function applySearch() {
    router.get(props.endpoint, search.value ? { search: search.value } : {}, { preserveState: true, replace: true });
}

function openCreate() {
    editing.value = null;
    form.reset();
    form.is_active = true;
    form.clearErrors();
    drawerOpen.value = true;
}

function openEdit(item) {
    editing.value = item;
    form.name = item.name;
    form.description = item.description || '';
    form.is_active = item.is_active;
    form.clearErrors();
    drawerOpen.value = true;
}

function submit() {
    if (editing.value) {
        form.put(`${props.endpoint}/${editing.value.id}`, {
            preserveScroll: true,
            onSuccess: () => (drawerOpen.value = false),
        });
    } else {
        form.post(props.endpoint, {
            preserveScroll: true,
            onSuccess: () => (drawerOpen.value = false),
        });
    }
}

function removeItem(item) {
    if (confirm(`Hapus "${item.name}"?`)) {
        router.delete(`${props.endpoint}/${item.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="title" />
    <WorkspaceLayout :title="title">
        <div class="mx-auto max-w-5xl space-y-5">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight text-zinc-950 dark:text-white">{{ title }}</h2>
                    <p class="mt-0.5 text-xs text-zinc-500">{{ subtitle }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <form @submit.prevent="applySearch" class="relative w-48 sm:w-56">
                        <Search class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-zinc-400" />
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari..."
                            class="h-8 w-full rounded-md border-zinc-300 bg-white pl-8 text-xs focus:border-brand focus:ring-1 focus:ring-brand dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                        />
                    </form>
                    <button
                        type="button"
                        @click="openCreate"
                        class="inline-flex h-8 items-center gap-1.5 rounded-md bg-brand px-3 text-xs font-medium text-white transition hover:bg-brand-hover"
                    >
                        <Plus class="h-3.5 w-3.5" />
                        <span>Tambah</span>
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto rounded-lg border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-950">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-zinc-200 bg-zinc-50 text-[11px] font-medium uppercase tracking-wider text-zinc-500 dark:border-zinc-800 dark:bg-zinc-900/60">
                        <tr>
                            <th class="px-4 py-2.5">Nama</th>
                            <th v-if="hasDescription" class="px-4 py-2.5">Keterangan</th>
                            <th class="px-4 py-2.5">Digunakan</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-4 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        <tr v-for="item in items.data" :key="item.id" class="hover:bg-zinc-50/70 dark:hover:bg-zinc-900/50">
                            <td class="px-4 py-3">
                                <p class="font-semibold text-zinc-900 dark:text-zinc-100">{{ item.name }}</p>
                                <p class="font-mono text-[11px] text-zinc-400">{{ item.slug }}</p>
                            </td>
                            <td v-if="hasDescription" class="max-w-xs truncate px-4 py-3 text-zinc-500">{{ item.description || '-' }}</td>
                            <td class="px-4 py-3 tabular-nums text-zinc-600 dark:text-zinc-300">{{ item.usage_count }} {{ usageLabel }}</td>
                            <td class="px-4 py-3">
                                <span
                                    class="rounded border px-2 py-0.5 text-[11px] font-medium"
                                    :class="
                                        item.is_active
                                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300'
                                            : 'border-zinc-200 bg-zinc-100 text-zinc-500 dark:border-zinc-800 dark:bg-zinc-900'
                                    "
                                >
                                    {{ item.is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1">
                                    <button type="button" @click="openEdit(item)" class="rounded p-1.5 text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900 dark:hover:bg-zinc-800" title="Edit">
                                        <Pencil class="h-3.5 w-3.5" />
                                    </button>
                                    <button type="button" @click="removeItem(item)" class="rounded p-1.5 text-zinc-500 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/40" title="Hapus">
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!items.data?.length">
                            <td :colspan="hasDescription ? 5 : 4" class="px-4 py-10 text-center text-zinc-500">Belum ada data.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="items.links?.length > 3" class="flex flex-wrap justify-end gap-1">
                <template v-for="(link, idx) in items.links" :key="idx">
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
                    <h3 class="text-sm font-semibold">{{ editing ? `Edit ${title}` : `Tambah ${title}` }}</h3>
                    <button type="button" @click="drawerOpen = false" class="p-1 text-zinc-500"><X class="h-4 w-4" /></button>
                </div>

                <form @submit.prevent="submit" class="flex-1 space-y-4 overflow-y-auto p-5 text-xs">
                    <div>
                        <label class="mb-1 block font-medium text-zinc-700 dark:text-zinc-300">Nama</label>
                        <input v-model="form.name" type="text" required class="h-9 w-full rounded-md border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                        <p v-if="form.errors.name" class="mt-1 text-rose-600">{{ form.errors.name }}</p>
                    </div>
                    <div v-if="hasDescription">
                        <label class="mb-1 block font-medium text-zinc-700 dark:text-zinc-300">Deskripsi / Keterangan</label>
                        <textarea v-model="form.description" rows="3" class="w-full rounded-md border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                    </div>
                    <label class="flex items-center gap-2 pt-1">
                        <input v-model="form.is_active" type="checkbox" class="rounded border-zinc-300 text-brand focus:ring-brand dark:border-zinc-700 dark:bg-zinc-900" />
                        <span>Status aktif</span>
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
