<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Pencil } from 'lucide-vue-next';
import WorkspaceLayout from '@/Layouts/WorkspaceLayout.vue';
import { useListReturnUrl } from '@/composables/useListFilterMemory';

defineProps({
    job: { type: Object, required: true },
});

const backUrl = useListReturnUrl('/admin/jobs');
</script>

<template>
    <Head :title="job.title" />
    <WorkspaceLayout title="Detail Lowongan">
        <div class="mx-auto max-w-4xl space-y-5 text-xs">
            <div class="flex items-center justify-between">
                <Link :href="backUrl" class="inline-flex items-center gap-1.5 font-medium text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-200">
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
        </div>
    </WorkspaceLayout>
</template>
