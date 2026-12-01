<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import { Download } from 'lucide-vue-next';
import WorkspaceLayout from '@/Layouts/WorkspaceLayout.vue';

const props = defineProps({
    stats: { type: Object, required: true },
});

const maxCat = computed(() => Math.max(1, ...(props.stats.by_category || []).map((c) => Number(c.total))));
</script>

<template>
    <Head title="Laporan Lowongan" />
    <WorkspaceLayout title="Laporan Lowongan">
        <div class="mx-auto max-w-5xl space-y-6 text-xs">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-zinc-950 dark:text-white">Statistik Lowongan Pekerjaan</h2>
                    <p class="mt-0.5 text-zinc-500">Rekap status dan distribusi lowongan per kategori.</p>
                </div>
                <a
                    href="/admin/reports/jobs?export=pdf"
                    class="inline-flex h-8 items-center gap-1.5 rounded-md bg-brand px-3 font-medium text-white hover:bg-brand-hover"
                >
                    <Download class="h-3.5 w-3.5" /> Export PDF
                </a>
            </div>

            <dl class="grid grid-cols-3 divide-x divide-zinc-200 rounded-lg border border-zinc-200 bg-white dark:divide-zinc-800 dark:border-zinc-800 dark:bg-zinc-950">
                <div class="p-4"><dt class="text-zinc-500">Total Lowongan</dt><dd class="mt-1 text-2xl font-semibold tabular-nums">{{ stats.total }}</dd></div>
                <div class="p-4"><dt class="text-zinc-500">Aktif Tayang</dt><dd class="mt-1 text-2xl font-semibold tabular-nums text-brand-fg">{{ stats.active }}</dd></div>
                <div class="p-4"><dt class="text-zinc-500">Kedaluwarsa</dt><dd class="mt-1 text-2xl font-semibold tabular-nums">{{ stats.expired }}</dd></div>
            </dl>

            <section class="space-y-4 rounded-lg border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-950">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Distribusi per Kategori</h3>
                <div v-if="stats.by_category?.length" class="space-y-3">
                    <div v-for="cat in stats.by_category" :key="cat.name" class="space-y-1">
                        <div class="flex justify-between">
                            <span class="font-medium text-zinc-700 dark:text-zinc-300">{{ cat.name }}</span>
                            <span class="font-semibold tabular-nums">{{ cat.total }}</span>
                        </div>
                        <div class="h-2 w-full overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                            <div class="h-full rounded-full bg-brand" :style="{ width: `${Math.round((Number(cat.total) / maxCat) * 100)}%` }" />
                        </div>
                    </div>
                </div>
                <p v-else class="text-zinc-500">Belum ada data kategori.</p>
            </section>
        </div>
    </WorkspaceLayout>
</template>
