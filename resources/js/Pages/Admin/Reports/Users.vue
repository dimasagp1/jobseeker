<script setup>
import { Head } from '@inertiajs/vue3';
import { Download } from 'lucide-vue-next';
import WorkspaceLayout from '@/Layouts/WorkspaceLayout.vue';

defineProps({
    stats: { type: Object, required: true },
});
</script>

<template>
    <Head title="Laporan Pengguna" />
    <WorkspaceLayout title="Laporan Pengguna">
        <div class="mx-auto max-w-5xl space-y-6 text-xs">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-zinc-950 dark:text-white">Laporan Pengguna Sistem</h2>
                    <p class="mt-0.5 text-zinc-500">Eksklusif Superadmin — rincian peran dan pertumbuhan akun bulan ini.</p>
                </div>
                <a
                    href="/admin/reports/users?export=pdf"
                    class="inline-flex h-8 items-center gap-1.5 rounded-md bg-brand px-3 font-medium text-white hover:bg-brand-hover"
                >
                    <Download class="h-3.5 w-3.5" /> Export PDF
                </a>
            </div>

            <dl class="grid grid-cols-2 divide-y divide-zinc-200 rounded-lg border border-zinc-200 bg-white dark:divide-zinc-800 dark:border-zinc-800 dark:bg-zinc-950 sm:grid-cols-5 sm:divide-x sm:divide-y-0">
                <div class="p-4"><dt class="text-zinc-500">Total Akun</dt><dd class="mt-1 text-2xl font-semibold tabular-nums">{{ stats.total }}</dd></div>
                <div class="p-4"><dt class="text-zinc-500">Superadmin</dt><dd class="mt-1 text-2xl font-semibold tabular-nums text-brand-fg">{{ stats.superadmins }}</dd></div>
                <div class="p-4"><dt class="text-zinc-500">Admin HR</dt><dd class="mt-1 text-2xl font-semibold tabular-nums">{{ stats.admins }}</dd></div>
                <div class="p-4"><dt class="text-zinc-500">Pelamar (Seeker)</dt><dd class="mt-1 text-2xl font-semibold tabular-nums">{{ stats.seekers }}</dd></div>
                <div class="p-4"><dt class="text-zinc-500">Baru Bulan Ini</dt><dd class="mt-1 text-2xl font-semibold tabular-nums">+{{ stats.new_this_month }}</dd></div>
            </dl>
        </div>
    </WorkspaceLayout>
</template>
