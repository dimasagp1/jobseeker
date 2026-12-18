<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Download, ExternalLink, Eye, FileText, Pencil, Search, Users } from 'lucide-vue-next';
import WorkspaceLayout from '@/Layouts/WorkspaceLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';

const props = defineProps({
    job: { type: Object, required: true },
    applications: { type: Object, default: () => ({ data: [], links: [] }) },
    filters: { type: Object, default: () => ({}) },
});

const page = usePage();
const isAdmin = computed(() => Boolean(page.props.auth?.user?.is_admin || page.props.auth?.user?.is_superadmin));

const search = ref(props.filters?.search || '');
const status = ref(props.filters?.status || '');

function applyFilter() {
    router.get(
        `/admin/jobs/${props.job.id}`,
        {
            search: search.value || undefined,
            status: status.value || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true }
    );
}

const statusTone = (st) => {
    if (st === 'accepted') return 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300';
    if (st === 'rejected') return 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-900 dark:bg-rose-950/60 dark:text-rose-300';
    if (['shortlisted', 'interview', 'test_completed'].includes(st)) return 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950/60 dark:text-sky-300';
    return 'border-zinc-200 bg-zinc-100 text-zinc-700 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300';
};
</script>

<template>
    <Head :title="job.title" />
    <WorkspaceLayout title="Detail Lowongan">
        <div class="mx-auto max-w-5xl space-y-5 text-xs">
            <div class="flex items-center justify-between">
                <Link href="/admin/jobs" class="inline-flex items-center gap-1.5 font-medium text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-200">
                    <ArrowLeft class="h-3.5 w-3.5" /> Kembali
                </Link>
                <Link :href="`/admin/jobs/${job.id}/edit`" class="inline-flex h-8 items-center gap-1.5 rounded-md bg-brand px-3 font-medium text-white hover:bg-brand-hover">
                    <Pencil class="h-3.5 w-3.5" /> Edit Lowongan
                </Link>
            </div>

            <div class="space-y-5 rounded-lg border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-950">
                <div class="border-b border-zinc-200 pb-4 dark:border-zinc-800">
                    <h2 class="text-xl font-semibold text-zinc-950 dark:text-white">{{ job.title }}</h2>
                    <p class="mt-1 text-zinc-500">{{ job.category_name }} · {{ job.location_name }} · {{ job.work_setting }} · {{ job.applications_count }} pelamar</p>
                </div>
                <dl class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                    <div><dt class="text-zinc-500">Gaji</dt><dd class="mt-1 font-semibold">{{ job.salary_formatted }}</dd></div>
                    <div><dt class="text-zinc-500">Status</dt><dd class="mt-1 font-semibold uppercase">{{ job.status }}</dd></div>
                    <div><dt class="text-zinc-500">Deadline</dt><dd class="mt-1 font-semibold">{{ job.deadline_formatted }}</dd></div>
                    <div><dt class="text-zinc-500">Kuota</dt><dd class="mt-1 font-semibold">{{ job.vacancy }} posisi</dd></div>
                </dl>
                <div class="space-y-4 border-t border-zinc-200 pt-4 text-sm leading-relaxed text-zinc-700 dark:border-zinc-800 dark:text-zinc-300">
                    <div><h3 class="mb-1 text-xs font-semibold uppercase text-zinc-500">Deskripsi</h3><div class="whitespace-pre-line">{{ job.description }}</div></div>
                    <div v-if="job.requirements"><h3 class="mb-1 text-xs font-semibold uppercase text-zinc-500">Kualifikasi</h3><div class="whitespace-pre-line">{{ job.requirements }}</div></div>
                </div>
            </div>

            <!-- Daftar Pelamar (Khusus Admin) -->
            <div v-if="isAdmin" id="pelamar" class="space-y-4 rounded-lg border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-950">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-200 pb-4 dark:border-zinc-800">
                    <div class="flex items-center gap-2">
                        <Users class="h-4 w-4 text-brand-fg" />
                        <div>
                            <h3 class="text-sm font-semibold text-zinc-950 dark:text-white">Daftar Pelamar ({{ job.applications_count }})</h3>
                            <p class="text-[11px] text-zinc-500">Lihat kandidat yang melamar pada lowongan ini dan buka berkas yang mereka kumpulkan.</p>
                        </div>
                    </div>

                    <form @submit.prevent="applyFilter" class="flex flex-wrap items-center gap-2">
                        <div class="relative">
                            <Search class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-zinc-400" />
                            <input
                                v-model="search"
                                type="text"
                                placeholder="Cari nama atau email..."
                                class="h-8 w-48 rounded-md border-zinc-300 bg-white pl-8 text-xs focus:border-brand focus:ring-1 focus:ring-brand dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                            />
                        </div>
                        <select
                            v-model="status"
                            @change="applyFilter"
                            class="h-8 rounded-md border-zinc-300 bg-white text-xs dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                        >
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
                        <button type="submit" class="h-8 rounded-md bg-brand px-3 text-xs font-medium text-white hover:bg-brand-hover">
                            Filter
                        </button>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-zinc-200 bg-zinc-50 text-[11px] font-medium uppercase tracking-wider text-zinc-500 dark:border-zinc-800 dark:bg-zinc-900/60">
                            <tr>
                                <th class="px-3 py-2.5">Kandidat</th>
                                <th class="px-3 py-2.5">Berkas Dikumpulkan</th>
                                <th class="px-3 py-2.5">Psikotes</th>
                                <th class="px-3 py-2.5">Status</th>
                                <th class="px-3 py-2.5">Tanggal</th>
                                <th class="px-3 py-2.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                            <tr v-for="app in applications.data" :key="app.id" class="hover:bg-zinc-50/70 dark:hover:bg-zinc-900/50">
                                <td class="px-3 py-3">
                                    <div class="flex items-center gap-2.5">
                                        <UserAvatar :src="app.candidate_avatar_url" :name="app.candidate_name" size="sm" />
                                        <div class="min-w-0">
                                            <Link :href="app.show_url" class="block truncate font-semibold text-zinc-900 hover:text-brand-fg dark:text-zinc-100">
                                                {{ app.candidate_name }}
                                            </Link>
                                            <p class="truncate text-[11px] text-zinc-500">{{ app.candidate_email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-3">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <a
                                            v-if="app.has_cv && app.cv_is_pdf && app.cv_url"
                                            :href="app.cv_url"
                                            target="_blank"
                                            rel="noopener"
                                            class="inline-flex items-center gap-1 rounded border border-zinc-200 bg-white px-2 py-1 text-[11px] font-medium text-zinc-700 hover:border-brand hover:text-brand-fg dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200"
                                            title="Buka CV di tab baru"
                                        >
                                            <ExternalLink class="h-3 w-3" /> Buka CV
                                        </a>
                                        <a
                                            v-if="app.has_cv && app.download_cv_url"
                                            :href="app.download_cv_url"
                                            class="inline-flex items-center gap-1 rounded border border-zinc-200 bg-white px-2 py-1 text-[11px] font-medium text-zinc-700 hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
                                            title="Unduh CV"
                                        >
                                            <Download class="h-3 w-3" /> {{ app.cv_is_pdf ? 'Unduh' : 'CV' }}
                                        </a>
                                        <a
                                            v-if="app.has_cover_letter_file && app.cover_letter_is_pdf && app.cover_letter_url"
                                            :href="app.cover_letter_url"
                                            target="_blank"
                                            rel="noopener"
                                            class="inline-flex items-center gap-1 rounded border border-zinc-200 bg-white px-2 py-1 text-[11px] font-medium text-zinc-700 hover:border-brand hover:text-brand-fg dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200"
                                            title="Buka Surat Lamaran"
                                        >
                                            <FileText class="h-3 w-3" /> Surat
                                        </a>
                                        <a
                                            v-else-if="app.has_cover_letter_file && app.download_cover_letter_url"
                                            :href="app.download_cover_letter_url"
                                            class="inline-flex items-center gap-1 rounded border border-zinc-200 bg-white px-2 py-1 text-[11px] font-medium text-zinc-700 hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
                                            title="Unduh Surat Lamaran"
                                        >
                                            <Download class="h-3 w-3" /> Surat
                                        </a>
                                        <span v-if="!app.has_cv && !app.has_cover_letter_file" class="text-[11px] text-zinc-400">
                                            Belum ada file
                                        </span>
                                    </div>
                                    <p v-if="app.references_count > 0 || app.questionnaire?.has_answers" class="mt-1 text-[11px] text-zinc-500">
                                        <span v-if="app.questionnaire?.has_answers">Kuesioner terisi</span>
                                        <span v-if="app.questionnaire?.has_answers && app.references_count > 0"> · </span>
                                        <span v-if="app.references_count > 0">{{ app.references_count }} referensi</span>
                                    </p>
                                </td>
                                <td class="px-3 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        <span
                                            v-for="t in [
                                                { key: 'kra', label: 'Kra' },
                                                { key: 'disc', label: 'DISC' },
                                                { key: 'msdt', label: 'MSDT' },
                                                { key: 'papi', label: 'PAPI' },
                                            ]"
                                            :key="t.key"
                                            class="rounded px-1.5 py-0.5 text-[10px] font-medium"
                                            :class="app.tests?.[t.key]
                                                ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                                : 'bg-zinc-100 text-zinc-400 dark:bg-zinc-900 dark:text-zinc-600'"
                                        >
                                            {{ t.label }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-3 py-3">
                                    <span class="inline-block rounded border px-2 py-0.5 text-[11px] font-medium" :class="statusTone(app.status)">
                                        {{ app.status_label }}
                                    </span>
                                </td>
                                <td class="px-3 py-3 tabular-nums text-zinc-500">{{ app.created_formatted }}</td>
                                <td class="px-3 py-3 text-right">
                                    <Link
                                        :href="app.show_url"
                                        class="inline-flex items-center gap-1 rounded-md border border-zinc-200 bg-white px-2.5 py-1 text-[11px] font-medium text-zinc-700 hover:border-brand hover:text-brand-fg dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200"
                                    >
                                        <Eye class="h-3 w-3" /> Detail
                                    </Link>
                                </td>
                            </tr>
                            <tr v-if="!applications.data?.length">
                                <td colspan="6" class="px-3 py-8 text-center text-zinc-500">
                                    Belum ada pelamar untuk lowongan ini.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="applications.links?.length > 3" class="flex flex-wrap justify-end gap-1 pt-2">
                    <template v-for="(link, idx) in applications.links" :key="idx">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-scroll
                            class="rounded border px-2.5 py-1 text-[11px]"
                            :class="link.active
                                ? 'border-brand bg-brand text-white'
                                : 'border-zinc-200 text-zinc-600 hover:bg-zinc-50 dark:border-zinc-800 dark:text-zinc-400 dark:hover:bg-zinc-900'"
                            v-html="link.label"
                        />
                        <span
                            v-else
                            class="rounded border border-zinc-200 px-2.5 py-1 text-[11px] text-zinc-400 dark:border-zinc-800 dark:text-zinc-600"
                            v-html="link.label"
                        />
                    </template>
                </div>
            </div>
        </div>
    </WorkspaceLayout>
</template>
