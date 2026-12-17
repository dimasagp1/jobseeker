<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Search, Eye, Trash2, ClipboardCheck, ClipboardList } from 'lucide-vue-next';
import WorkspaceLayout from '@/Layouts/WorkspaceLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';

const props = defineProps({
    applications: { type: Object, required: true },
    jobs: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const search = ref(String(props.filters.search ?? ''));
const jobId = ref(props.filters.job_id ? String(props.filters.job_id) : '');
const status = ref(String(props.filters.status ?? ''));
const viewMode = ref(props.filters.view === 'kanban' ? 'kanban' : 'table');

watch(
    () => props.filters,
    (f) => {
        search.value = String(f?.search ?? '');
        jobId.value = f?.job_id ? String(f.job_id) : '';
        status.value = String(f?.status ?? '');
        viewMode.value = f?.view === 'kanban' ? 'kanban' : 'table';
    },
    { deep: true }
);

function applyFilter(keepPage = false) {
    router.get(
        '/admin/applications',
        {
            search: search.value || undefined,
            job_id: jobId.value || undefined,
            status: status.value || undefined,
            view: viewMode.value === 'kanban' ? 'kanban' : undefined,
            page: keepPage && props.applications?.current_page > 1 ? props.applications.current_page : undefined,
        },
        { preserveState: true, replace: true }
    );
}

function setViewMode(mode) {
    if (viewMode.value === mode) return;
    viewMode.value = mode;
    applyFilter(true);
}

function removeApp(app) {
    if (confirm(`Hapus lamaran dari "${app.candidate_name}"?`)) {
        router.delete(`/admin/applications/${app.id}`, { preserveScroll: true });
    }
}

const kanbanCols = [
    { label: 'Pending / Review', statuses: ['pending', 'reviewed'] },
    { label: 'Psikotes', statuses: ['test_invited', 'test_in_progress', 'test_completed'] },
    { label: 'Shortlist / Interview', statuses: ['shortlisted', 'interview'] },
    { label: 'Keputusan', statuses: ['accepted', 'rejected'] },
];
</script>

<template>
    <Head title="Data Lamaran Masuk" />
    <WorkspaceLayout title="Data Lamaran Masuk">
        <div class="mx-auto max-w-6xl space-y-5">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight text-zinc-950 dark:text-white">Pipeline Lamaran & Psikotes</h2>
                    <p class="mt-0.5 text-xs text-zinc-500">Tinjau berkas kandidat, progres 4 tes psikotes, dan perbarui tahap seleksi.</p>
                </div>
                <div class="flex rounded-md border border-zinc-200 bg-white p-0.5 text-xs dark:border-zinc-800 dark:bg-zinc-950">
                    <button
                        type="button"
                        @click="setViewMode('table')"
                        class="rounded px-2.5 py-1 font-medium"
                        :class="viewMode === 'table' ? 'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-950' : 'text-zinc-500'"
                    >
                        Tabel
                    </button>
                    <button
                        type="button"
                        @click="setViewMode('kanban')"
                        class="rounded px-2.5 py-1 font-medium"
                        :class="viewMode === 'kanban' ? 'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-950' : 'text-zinc-500'"
                    >
                        Kanban
                    </button>
                </div>
            </div>

            <!-- Filters -->
            <form @submit.prevent="applyFilter()" class="grid grid-cols-1 gap-2 sm:grid-cols-4">
                <div class="relative">
                    <Search class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-zinc-400" />
                    <input v-model="search" type="text" placeholder="Cari kandidat atau posisi..." class="h-8 w-full rounded-md border-zinc-300 bg-white pl-8 text-xs dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100" />
                </div>
                <select v-model="jobId" @change="applyFilter()" class="h-8 rounded-md border-zinc-300 bg-white text-xs dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                    <option value="">Semua Lowongan</option>
                    <option v-for="j in jobs" :key="j.id" :value="String(j.id)">{{ j.title }}</option>
                </select>
                <select v-model="status" @change="applyFilter()" class="h-8 rounded-md border-zinc-300 bg-white text-xs dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
                    <option value="">Semua Status</option>
                    <option value="pending">Pending</option>
                    <option value="reviewed">Ditinjau</option>
                    <option value="test_invited">Undangan Tes</option>
                    <option value="test_in_progress">Sedang Tes</option>
                    <option value="test_completed">Tes Selesai</option>
                    <option value="shortlisted">Shortlisted</option>
                    <option value="interview">Interview</option>
                    <option value="accepted">Diterima</option>
                    <option value="rejected">Ditolak</option>
                </select>
                <button type="submit" class="h-8 rounded-md bg-brand text-xs font-medium text-white hover:bg-brand-hover">Terapkan</button>
            </form>

            <!-- Table View -->
            <div v-if="viewMode === 'table'" class="overflow-x-auto rounded-lg border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-950">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-zinc-200 bg-zinc-50 text-[11px] font-medium uppercase tracking-wider text-zinc-500 dark:border-zinc-800 dark:bg-zinc-900/60">
                        <tr>
                            <th class="px-4 py-2.5">Kandidat</th>
                            <th class="px-4 py-2.5">Posisi</th>
                            <th class="px-4 py-2.5">Kuesioner</th>
                            <th class="px-4 py-2.5">Psikotes</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-4 py-2.5">Tanggal</th>
                            <th class="px-4 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        <tr v-for="app in applications.data" :key="app.id" class="hover:bg-zinc-50/70 dark:hover:bg-zinc-900/50">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2.5">
                                    <UserAvatar :src="app.candidate_avatar_url" :name="app.candidate_name" size="sm" />
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-zinc-900 dark:text-zinc-100">{{ app.candidate_name }}</p>
                                        <p class="truncate text-[11px] text-zinc-500">{{ app.candidate_email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 font-medium text-zinc-700 dark:text-zinc-300">{{ app.job_title }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-col items-start gap-1">
                                    <Link
                                        :href="`/admin/applications/${app.id}?tab=questionnaire`"
                                        class="inline-flex items-center gap-1 rounded border px-1.5 py-0.5 text-[10px] font-semibold transition hover:opacity-85"
                                        :class="app.questionnaire?.is_complete
                                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300'
                                            : app.questionnaire?.has_answers
                                                ? 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/60 dark:text-amber-300'
                                                : 'border-zinc-200 bg-zinc-50 text-zinc-400 dark:border-zinc-800 dark:bg-zinc-900'"
                                        :title="app.questionnaire?.has_answers ? 'Buka jawaban kuesioner pelamar' : 'Belum ada data kuesioner'"
                                    >
                                        <ClipboardCheck v-if="app.questionnaire?.has_answers" class="h-3 w-3" />
                                        <ClipboardList v-else class="h-3 w-3" />
                                        <span class="tabular-nums">
                                            {{ app.questionnaire?.has_answers ? `${app.questionnaire.answered}/${app.questionnaire.total}` : 'Kosong' }}
                                        </span>
                                    </Link>
                                    <span v-if="app.references_count > 0" class="text-[10px] text-zinc-500">
                                        {{ app.references_count }} referensi
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex gap-1">
                                    <span
                                        v-for="(done, key) in app.tests"
                                        :key="key"
                                        class="rounded border px-1.5 py-0.5 text-[10px] font-semibold uppercase"
                                        :class="done ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300' : 'border-zinc-200 text-zinc-400 dark:border-zinc-800'"
                                    >
                                        {{ key }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded border border-zinc-200 bg-zinc-50 px-2 py-0.5 text-[11px] font-medium dark:border-zinc-800 dark:bg-zinc-900">
                                    {{ app.status_label }}
                                </span>
                            </td>
                            <td class="px-4 py-3 tabular-nums text-zinc-500">{{ app.created_formatted }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1">
                                    <Link :href="`/admin/applications/${app.id}`" class="inline-flex items-center gap-1 rounded-md border border-zinc-200 px-2.5 py-1 font-medium hover:bg-zinc-100 dark:border-zinc-800 dark:hover:bg-zinc-800">
                                        <Eye class="h-3.5 w-3.5" /> Review
                                    </Link>
                                    <button type="button" @click="removeApp(app)" class="rounded p-1.5 text-zinc-400 hover:text-rose-600">
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!applications.data?.length">
                            <td colspan="7" class="px-4 py-10 text-center text-zinc-500">Belum ada data lamaran.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Kanban View -->
            <div v-else class="grid grid-cols-1 gap-4 md:grid-cols-4">
                <div
                    v-for="col in kanbanCols"
                    :key="col.label"
                    class="space-y-2.5 rounded-lg border border-zinc-200 bg-zinc-50/70 p-3 dark:border-zinc-800 dark:bg-zinc-900/40"
                >
                    <div class="flex items-center justify-between text-xs font-semibold">
                        <span>{{ col.label }}</span>
                        <span class="tabular-nums text-zinc-500">
                            {{ applications.data.filter((a) => col.statuses.includes(a.status)).length }}
                        </span>
                    </div>
                    <Link
                        v-for="app in applications.data.filter((a) => col.statuses.includes(a.status))"
                        :key="app.id"
                        :href="`/admin/applications/${app.id}`"
                        class="block space-y-2 rounded-md border border-zinc-200 bg-white p-3 text-xs transition hover:border-brand dark:border-zinc-800 dark:bg-zinc-950"
                    >
                        <div class="flex items-center gap-2">
                            <UserAvatar :src="app.candidate_avatar_url" :name="app.candidate_name" size="sm" />
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-zinc-900 dark:text-zinc-100">{{ app.candidate_name }}</p>
                                <p class="truncate text-[11px] text-zinc-500">{{ app.job_title }}</p>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span
                                class="inline-flex items-center gap-1 rounded border px-1.5 py-0.5 text-[10px] font-semibold"
                                :class="app.questionnaire?.is_complete
                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300'
                                    : app.questionnaire?.has_answers
                                        ? 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950/60 dark:text-amber-300'
                                        : 'border-zinc-200 text-zinc-400 dark:border-zinc-800'"
                            >
                                Kuesioner {{ app.questionnaire?.has_answers ? `${app.questionnaire.answered}/${app.questionnaire.total}` : '0' }}
                            </span>
                            <span v-if="app.references_count > 0" class="rounded border border-zinc-200 px-1.5 py-0.5 text-[10px] text-zinc-500 dark:border-zinc-800">
                                {{ app.references_count }} ref
                            </span>
                        </div>
                        <p class="text-[11px] font-medium text-brand-fg">Buka review →</p>
                    </Link>
                </div>
            </div>
        </div>
    </WorkspaceLayout>
</template>
