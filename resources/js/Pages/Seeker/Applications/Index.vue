<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowUpRight, Trash2 } from 'lucide-vue-next';
import SeekerLayout from '@/Layouts/SeekerLayout.vue';

defineProps({
    applications: { type: Object, required: true },
});

function cancelApp(app) {
    if (confirm(`Batalkan lamaran untuk posisi "${app.job_title}"?`)) {
        router.delete(`/seeker/applications/${app.id}`, { preserveScroll: true });
    }
}

const statusTone = (status) => {
    if (['accepted', 'test_completed'].includes(status)) return 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300';
    if (['test_invited', 'test_in_progress', 'shortlisted', 'interview'].includes(status)) return 'border-brand/30 bg-brand/10 text-brand-fg';
    if (status === 'rejected') return 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-900 dark:bg-rose-950/60 dark:text-rose-300';
    return 'border-zinc-200 bg-zinc-50 text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-400';
};
</script>

<template>
    <Head title="Lamaran Saya" />
    <SeekerLayout>
        <div class="space-y-5">
            <div class="border-b border-zinc-200 pb-4 dark:border-zinc-800">
                <h1 class="text-xl font-semibold tracking-tight text-zinc-950 dark:text-white">Lamaran Saya</h1>
                <p class="mt-0.5 text-xs text-zinc-500">Pantau status seleksi dan akses tes psikotes untuk setiap lamaran.</p>
            </div>

            <div v-if="applications.data.length" class="divide-y divide-zinc-200 overflow-hidden rounded-lg border border-zinc-200 bg-white dark:divide-zinc-800 dark:border-zinc-800 dark:bg-zinc-950">
                <div v-for="app in applications.data" :key="app.id" class="flex flex-col justify-between gap-3 px-5 py-4 text-xs sm:flex-row sm:items-center">
                    <div>
                        <Link :href="`/seeker/applications/${app.id}`" class="text-sm font-semibold text-zinc-900 hover:text-brand-fg dark:text-zinc-100">
                            {{ app.job_title }}
                        </Link>
                        <p class="mt-0.5 text-zinc-500">{{ app.company_name }} · {{ app.location_name }} · Dikirim {{ app.created_formatted }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            v-if="app.questionnaire?.has_answers"
                            class="rounded border border-zinc-200 bg-zinc-50 px-2 py-0.5 text-[11px] font-medium tabular-nums text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300"
                        >
                            Kuesioner {{ app.questionnaire.answered }}/{{ app.questionnaire.total }}
                        </span>
                        <span class="rounded border px-2 py-0.5 text-[11px] font-medium" :class="statusTone(app.status)">{{ app.status_label }}</span>
                        <Link :href="`/seeker/applications/${app.id}`" class="inline-flex h-8 items-center gap-1 rounded-md border border-zinc-200 px-3 font-medium hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-900">
                            <span>Detail</span>
                            <ArrowUpRight class="h-3.5 w-3.5" />
                        </Link>
                        <button v-if="app.status === 'pending'" type="button" @click="cancelApp(app)" class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-zinc-200 text-zinc-400 hover:text-rose-600 dark:border-zinc-800" title="Batalkan Lamaran">
                            <Trash2 class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>
            </div>
            <div v-else class="rounded-lg border border-dashed border-zinc-300 bg-white p-10 text-center text-xs text-zinc-500 dark:border-zinc-800 dark:bg-zinc-950">
                Anda belum mengirim lamaran pekerjaan.
                <Link href="/seeker/jobs" class="ml-1 font-medium text-brand-fg hover:underline">Cari lowongan →</Link>
            </div>
        </div>
    </SeekerLayout>
</template>
