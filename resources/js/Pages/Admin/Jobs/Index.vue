<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus, Search, Pencil, Trash2, Eye, Share2, Check, CheckCircle2, XCircle } from 'lucide-vue-next';
import WorkspaceLayout from '@/Layouts/WorkspaceLayout.vue';
import { copyToClipboard } from '@/composables/useClipboard';

const props = defineProps({
    jobs: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const search = ref(String(props.filters.search ?? ''));
const status = ref(String(props.filters.status ?? ''));

watch(
    () => props.filters,
    (f) => {
        search.value = String(f?.search ?? '');
        status.value = String(f?.status ?? '');
    },
    { deep: true }
);

function applyFilter() {
    router.get('/admin/jobs', { search: search.value || undefined, status: status.value || undefined }, { preserveState: true, replace: true });
}

function approve(job) {
    router.post(`/admin/jobs/${job.id}/approve`, {}, { preserveScroll: true });
}

function reject(job) {
    router.post(`/admin/jobs/${job.id}/reject`, {}, { preserveScroll: true });
}

function removeJob(job) {
    if (confirm(`Hapus lowongan "${job.title}"?`)) {
        router.delete(`/admin/jobs/${job.id}`, { preserveScroll: true });
    }
}

const copiedJobId = ref(null);

async function copyUrl(job) {
    const ok = await copyToClipboard(job.public_url);
    if (ok) {
        copiedJobId.value = job.id;
        setTimeout(() => {
            if (copiedJobId.value === job.id) copiedJobId.value = null;
        }, 2000);
        return;
    }

    window.prompt('Salin tautan lowongan berikut:', job.public_url);
}

const statusTone = (st) => {
    if (st === 'published') return 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300';
    if (st === 'draft') return 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/60 dark:text-amber-300';
    return 'border-zinc-200 bg-zinc-100 text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-400';
};
</script>

<template>
    <Head title="Daftar Lowongan" />
    <WorkspaceLayout title="Daftar Lowongan">
        <div class="mx-auto max-w-6xl space-y-5">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight text-zinc-950 dark:text-white">Kelola Lowongan Pekerjaan</h2>
                    <p class="mt-0.5 text-xs text-zinc-500">Buat, tayangkan, tutup, atau bagikan tautan lowongan.</p>
                </div>
                <Link
                    href="/admin/jobs/create"
                    class="inline-flex h-8 items-center gap-1.5 rounded-md bg-brand px-3 text-xs font-medium text-white transition hover:bg-brand-hover"
                >
                    <Plus class="h-3.5 w-3.5" />
                    <span>Buat Lowongan</span>
                </Link>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap gap-1">
                    <button
                        v-for="st in [
                            { id: '', label: 'Semua' },
                            { id: 'published', label: 'Tayang' },
                            { id: 'draft', label: 'Draft' },
                            { id: 'closed', label: 'Ditutup' },
                        ]"
                        :key="st.id"
                        type="button"
                        @click="status = st.id; applyFilter()"
                        class="rounded-md px-2.5 py-1.5 text-xs font-medium"
                        :class="status === st.id ? 'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-950' : 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-900'"
                    >
                        {{ st.label }}
                    </button>
                </div>

                <form @submit.prevent="applyFilter" class="relative w-full sm:w-64">
                    <Search class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-zinc-400" />
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Cari judul atau lokasi..."
                        class="h-8 w-full rounded-md border-zinc-300 bg-white pl-8 text-xs focus:border-brand focus:ring-1 focus:ring-brand dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                    />
                </form>
            </div>

            <div class="overflow-x-auto rounded-lg border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-950">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-zinc-200 bg-zinc-50 text-[11px] font-medium uppercase tracking-wider text-zinc-500 dark:border-zinc-800 dark:bg-zinc-900/60">
                        <tr>
                            <th class="px-4 py-2.5">Posisi</th>
                            <th class="px-4 py-2.5">Lokasi & Sistem</th>
                            <th class="px-4 py-2.5">Pelamar</th>
                            <th class="px-4 py-2.5">Deadline</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-4 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        <tr v-for="job in jobs.data" :key="job.id" class="hover:bg-zinc-50/70 dark:hover:bg-zinc-900/50">
                            <td class="px-4 py-3">
                                <Link :href="`/admin/jobs/${job.id}`" class="font-semibold text-zinc-900 hover:text-brand-fg dark:text-zinc-100">
                                    {{ job.title }}
                                </Link>
                                <p class="text-[11px] text-zinc-500">{{ job.category_name }} · {{ job.salary_formatted }}</p>
                            </td>
                            <td class="px-4 py-3 text-zinc-600 dark:text-zinc-300">
                                {{ job.location_name }}
                                <span class="text-zinc-400">· {{ job.work_setting }}</span>
                            </td>
                            <td class="px-4 py-3 tabular-nums font-medium">
                                <Link
                                    :href="`/admin/jobs/${job.id}#pelamar`"
                                    class="inline-flex items-center gap-1 rounded px-2 py-0.5 text-brand-fg hover:bg-zinc-100 dark:hover:bg-zinc-800"
                                    title="Lihat daftar pelamar"
                                >
                                    {{ job.applications_count }} pelamar
                                </Link>
                            </td>
                            <td class="px-4 py-3 tabular-nums text-zinc-500">{{ job.deadline_formatted }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded border px-2 py-0.5 text-[11px] font-medium uppercase" :class="statusTone(job.status)">
                                    {{ job.status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1">
                                    <button
                                        v-if="job.status !== 'published'"
                                        type="button"
                                        @click="approve(job)"
                                        class="rounded p-1.5 text-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-950/40"
                                        title="Tayangkan"
                                    >
                                        <CheckCircle2 class="h-3.5 w-3.5" />
                                    </button>
                                    <button
                                        v-if="job.status === 'published'"
                                        type="button"
                                        @click="reject(job)"
                                        class="rounded p-1.5 text-amber-600 hover:bg-amber-50 dark:hover:bg-amber-950/40"
                                        title="Tutup Lowongan"
                                    >
                                        <XCircle class="h-3.5 w-3.5" />
                                    </button>
                                    <button type="button" @click="copyUrl(job)" class="rounded p-1.5 text-zinc-500 hover:bg-zinc-100 dark:hover:bg-zinc-800" :title="copiedJobId === job.id ? 'Tautan Disalin' : 'Salin Link'">
                                        <Check v-if="copiedJobId === job.id" class="h-3.5 w-3.5 text-brand-fg" />
                                        <Share2 v-else class="h-3.5 w-3.5" />
                                    </button>
                                    <Link :href="`/admin/jobs/${job.id}`" class="rounded p-1.5 text-zinc-500 hover:bg-zinc-100 dark:hover:bg-zinc-800" title="Detail">
                                        <Eye class="h-3.5 w-3.5" />
                                    </Link>
                                    <Link :href="`/admin/jobs/${job.id}/edit`" class="rounded p-1.5 text-zinc-500 hover:bg-zinc-100 dark:hover:bg-zinc-800" title="Edit">
                                        <Pencil class="h-3.5 w-3.5" />
                                    </Link>
                                    <button type="button" @click="removeJob(job)" class="rounded p-1.5 text-zinc-500 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/40" title="Hapus">
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!jobs.data?.length">
                            <td colspan="6" class="px-4 py-10 text-center text-zinc-500">Tidak ada lowongan ditemukan.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="jobs.links?.length > 3" class="flex flex-wrap justify-end gap-1">
                <template v-for="(link, idx) in jobs.links" :key="idx">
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
    </WorkspaceLayout>
</template>
