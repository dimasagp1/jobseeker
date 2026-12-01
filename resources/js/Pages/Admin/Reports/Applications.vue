<script setup>
import { Head } from '@inertiajs/vue3';
import { Download } from 'lucide-vue-next';
import WorkspaceLayout from '@/Layouts/WorkspaceLayout.vue';

defineProps({
    stats: { type: Object, required: true },
});
</script>

<template>
    <Head title="Tren Lamaran" />
    <WorkspaceLayout title="Tren Lamaran">
        <div class="mx-auto max-w-5xl space-y-6 text-xs">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-zinc-950 dark:text-white">Statistik & Tren Lamaran</h2>
                    <p class="mt-0.5 text-zinc-500">Ringkasan rasio seleksi dan tren harian 30 hari terakhir.</p>
                </div>
                <a
                    href="/admin/reports/applications?export=pdf"
                    class="inline-flex h-8 items-center gap-1.5 rounded-md bg-brand px-3 font-medium text-white hover:bg-brand-hover"
                >
                    <Download class="h-3.5 w-3.5" /> Export PDF
                </a>
            </div>

            <dl class="grid grid-cols-2 divide-y divide-zinc-200 rounded-lg border border-zinc-200 bg-white dark:divide-zinc-800 dark:border-zinc-800 dark:bg-zinc-950 sm:grid-cols-5 sm:divide-x sm:divide-y-0">
                <div class="p-4"><dt class="text-zinc-500">Total</dt><dd class="mt-1 text-2xl font-semibold tabular-nums">{{ stats.total }}</dd></div>
                <div class="p-4"><dt class="text-zinc-500">Pending</dt><dd class="mt-1 text-2xl font-semibold tabular-nums">{{ stats.pending }}</dd></div>
                <div class="p-4"><dt class="text-zinc-500">Shortlisted</dt><dd class="mt-1 text-2xl font-semibold tabular-nums">{{ stats.shortlisted }}</dd></div>
                <div class="p-4"><dt class="text-zinc-500">Diterima</dt><dd class="mt-1 text-2xl font-semibold tabular-nums text-brand-fg">{{ stats.accepted }}</dd></div>
                <div class="p-4"><dt class="text-zinc-500">Ditolak</dt><dd class="mt-1 text-2xl font-semibold tabular-nums">{{ stats.rejected }}</dd></div>
            </dl>

            <section class="overflow-hidden rounded-lg border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-950">
                <div class="border-b border-zinc-200 px-4 py-3 font-semibold dark:border-zinc-800">Lamaran Masuk per Tanggal (30 Hari Terakhir)</div>
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-zinc-200 bg-zinc-50 text-[11px] uppercase text-zinc-500 dark:border-zinc-800 dark:bg-zinc-900/60">
                        <tr><th class="px-4 py-2">Tanggal</th><th class="px-4 py-2 text-right">Jumlah Lamaran</th></tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        <tr v-for="d in stats.daily_applications" :key="d.date">
                            <td class="px-4 py-2.5 tabular-nums">{{ d.date }}</td>
                            <td class="px-4 py-2.5 text-right font-semibold tabular-nums">{{ d.total }}</td>
                        </tr>
                        <tr v-if="!stats.daily_applications?.length">
                            <td colspan="2" class="px-4 py-8 text-center text-zinc-500">Belum ada data harian.</td>
                        </tr>
                    </tbody>
                </table>
            </section>
        </div>
    </WorkspaceLayout>
</template>
